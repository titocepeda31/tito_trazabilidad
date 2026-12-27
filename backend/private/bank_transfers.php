<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
require_once __DIR__.'/bank_transfer_allocations.php';
require_once __DIR__.'/credit_sale_documents.php';

// Server-only, opt-in gate scoped to the authenticated company; no global fallback.
function bankTransferOperationalEnabled(int $biz):bool{
    return $biz>0 && getenv('TITO_BANK_TRANSFERS_ENABLED_'.$biz)==='1';
}
// La referencia de un cobro individual no depende de habilitar imputaciones múltiples.
function bankTransferRequiredReference(?string $value):string{
    $ref=strtoupper(trim($value??''));
    if(!preg_match('/^[A-Z0-9._:-]{1,120}$/D',$ref))fail('Indica una referencia bancaria válida (número de operación).',422);
    return $ref;
}
function bankTransferReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ((TABLE_NAME='bank_transfer_receipts' AND COLUMN_NAME IN ('id','business_id','client_id','bank_entry_id','bank_account_key','bank_reference','amount_clp','received_on','created_by','request_id','payload_hash','created_at')) OR (TABLE_NAME='bank_transfer_batches' AND COLUMN_NAME IN ('id','business_id','transfer_id','created_by','request_id','payload_hash','applied_clp','remaining_clp','created_at')) OR (TABLE_NAME='bank_transfer_allocations' AND COLUMN_NAME IN ('id','business_id','transfer_id','batch_id','account_id','payment_id','created_by','created_at','reversed_by','reversed_at','reverse_reason','reverse_request_id','reverse_payload_hash')) OR (TABLE_NAME='bank_transfer_sale_references' AND COLUMN_NAME IN ('sale_id','business_id','bank_reference','created_by','created_at')))");
    $ok=(int)$s->fetchColumn()===39;$s->closeCursor();return $ok;
}
function bankTransferAssertOperational(PDO $db,int $biz):void{
    if(!bankTransferOperationalEnabled($biz))fail('Transferencias múltiples no habilitadas para esta empresa. El registro, los abonos y las reversas están bloqueados.',409);
    if(!bankTransferReady($db))fail('Instala SQL 100.',503);
}
function bankTransferHash(array $value):string{return hash('sha256',json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));}
// A physical bank account is identified by an administrator-configured stable alias.
// Do not infer identity from a free-text statement label or expose account numbers.
// TITO_BANK_ACCOUNT_ALIASES_<business_id> is a JSON object: label => stable opaque key.
function bankTransferAccountKey(int $biz,string $label):?string{
    $raw=getenv('TITO_BANK_ACCOUNT_ALIASES_'.$biz);
    if($raw===false||trim($raw)==='')return null;
    try{$map=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(JsonException $e){return null;}
    if(!is_array($map)||array_is_list($map))return null;
    $normalized=[];
    foreach($map as $alias=>$key){
        $alias=mb_strtoupper(trim((string)$alias),'UTF-8');
        if($alias===''||isset($normalized[$alias])||!is_string($key)||!preg_match('/^[A-Z0-9._:-]{1,80}$/D',$key))return null;
        $normalized[$alias]=$key;
    }
    return $normalized[mb_strtoupper(trim($label),'UTF-8')]??null;
}
function bankTransferReceiptParse(array $b):array{
    if(array_diff(array_keys($b),['request_id','client_id','bank_entry_id','bank_account_key','bank_reference','amount_clp','received_on','bank_confirmed']))fail('Campos de transferencia no permitidos.',422);
    if(($b['bank_confirmed']??null)!==true)fail('Confirma el depósito efectivo en la cartola bancaria.',422);
    $key=titoCreditString($b,'bank_account_key',80,true);$ref=titoCreditString($b,'bank_reference',120,true);
    if(!preg_match('/^[A-Za-z0-9._:-]{1,80}$/D',$key)||!preg_match('/^[A-Za-z0-9._:-]{1,120}$/D',$ref))fail('Identificadores bancarios inválidos.',422);
    $date=titoCreditDate($b['received_on']??null);if($date===null)fail('Indica la fecha del abono bancario.',422);
    return ['bank_entry_id'=>titoCreditUnsigned($b['bank_entry_id']??null,'movimiento bancario',1),'client_id'=>titoCreditUnsigned($b['client_id']??null,'cliente',1),'bank_account_key'=>strtoupper($key),'bank_reference'=>strtoupper($ref),'amount_clp'=>titoCreditUnsigned($b['amount_clp']??null,'transferencia',1),'received_on'=>$date];
}
function bankTransferItems(mixed $items):array{
    if(!is_array($items)||!array_is_list($items)||count($items)<1||count($items)>100)fail('Indica entre 1 y 100 cuentas.',422);
    $seen=[];$out=[];
    foreach($items as $row){
        if(!is_array($row)||count($row)!==2||!isset($row['account_id'],$row['amount_clp']))fail('Aplicación inválida.',422);
        $id=titoCreditUnsigned($row['account_id'],'cuenta',1);$amount=titoCreditUnsigned($row['amount_clp'],'abono',1);
        if(isset($seen[$id]))fail('No repitas cuentas en una aplicación.',422);
        $seen[$id]=true;$out[]=['account_id'=>$id,'amount_clp'=>$amount];
    }
    usort($out,static fn(array $a,array $b):int=>$a['account_id']<=>$b['account_id']);return $out;
}
function bankTransferPaymentUuid():string{
    $h=bin2hex(random_bytes(16));return substr($h,0,8).'-'.substr($h,8,4).'-4'.substr($h,13,3).'-8'.substr($h,17,3).'-'.substr($h,20,12);
}
// SQL fragment for existing ledger readers. The original credit payment remains immutable.
function bankTransferActivePaymentClause(PDO $db,string $alias='p'):string{
    if(!preg_match('/^[a-z][a-z0-9_]*$/D',$alias))throw new LogicException('Alias inválido.');
    if(!bankTransferReady($db))return '';
    return ' AND NOT EXISTS(SELECT 1 FROM bank_transfer_allocations trv WHERE trv.business_id='.$alias.'.business_id AND trv.payment_id='.$alias.'.id AND trv.reversed_at IS NOT NULL)';
}
// An allocated deposit is still bank money. Do not turn it into an unlinked
// legacy refund or void until the corresponding bank refund workflow exists.
function bankTransferAccountHasActiveAllocations(PDO $db,int $biz,int $accountId):bool{
    if(!bankTransferReady($db))return false;
    $s=$db->prepare('SELECT id FROM bank_transfer_allocations WHERE business_id=? AND account_id=? AND reversed_at IS NULL LIMIT 1');
    $s->execute([$biz,$accountId]);$found=$s->fetchColumn();$s->closeCursor();return $found!==false;
}
function bankTransferGuardLegacyAdjustment(PDO $db,int $biz,int $accountId):void{
    if(!$db->inTransaction())throw new LogicException('Ajuste fuera de transacción.');
    if(bankTransferAccountHasActiveAllocations($db,$biz,$accountId))fail('La cuenta tiene imputaciones de transferencias múltiples. Revisa y revierte las imputaciones antes de ajustar la venta; no se devuelve dinero automáticamente.',409);
}
function bankTransferApplied(PDO $db,int $biz,int $id):int{
    $s=$db->prepare('SELECT COALESCE(SUM(p.amount_clp),0) FROM bank_transfer_allocations l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id AND p.account_id=l.account_id WHERE l.business_id=? AND l.transfer_id=? AND l.reversed_at IS NULL');$s->execute([$biz,$id]);$n=(int)$s->fetchColumn();$s->closeCursor();return $n;
}
// Legacy receipts have no canonical bank-account identifier. Reject exact normalized
// references anywhere in the company rather than risk posting the same money twice.
function bankTransferAssertNoHistoricalReference(PDO $db,int $biz,string $reference):void{
    $sources=[
        "SELECT p.id FROM credit_payments p WHERE p.business_id=? AND p.method='transferencia' AND UPPER(TRIM(p.reference))=? AND NOT EXISTS(SELECT 1 FROM bank_transfer_allocations l WHERE l.business_id=p.business_id AND l.payment_id=p.id) LIMIT 1",
        "SELECT id FROM quote_advance_movements WHERE business_id=? AND kind='receipt' AND method='transferencia' AND UPPER(TRIM(reference))=? LIMIT 1",
        "SELECT id FROM sale_payment_lines WHERE business_id=? AND method='transferencia' AND UPPER(TRIM(reference))=? LIMIT 1",
        "SELECT sale_id FROM bank_transfer_sale_references WHERE business_id=? AND bank_reference=? LIMIT 1"
    ];
    if(creditChequeCollectionReady($db))$sources[]="SELECT p.id FROM credit_cheque_collections c JOIN credit_payments p ON p.id=c.payment_id AND p.business_id=c.business_id AND p.account_id=c.account_id WHERE p.business_id=? AND UPPER(TRIM(p.reference))=? LIMIT 1";
    foreach($sources as $sql){
        $s=$db->prepare($sql);$s->execute([$biz,$reference]);$found=$s->fetchColumn();$s->closeCursor();
        if($found!==false)fail('Referencia ya presente en un cobro histórico. Revisa la conciliación antes de registrar.',409);
    }
}
// Exact reference-free matches are not proof of duplication. Block ambiguous unmatched
// legacy receipts rather than silently post a second collection. No automatic migration.
function bankTransferAssertNoAmbiguousLegacyAmount(PDO $db,int $biz,int $amount):void{
    $sources=[
        ['credit_payment',"SELECT p.id FROM credit_payments p WHERE p.business_id=? AND p.method='transferencia' AND p.advance_quote_id IS NULL AND p.amount_clp=? AND NULLIF(TRIM(p.reference),'') IS NULL AND NOT EXISTS(SELECT 1 FROM bank_transfer_allocations l WHERE l.business_id=p.business_id AND l.payment_id=p.id)"],
        ['advance_receipt',"SELECT p.id FROM quote_advance_movements p WHERE p.business_id=? AND p.kind='receipt' AND p.method='transferencia' AND p.amount_clp=? AND NULLIF(TRIM(p.reference),'') IS NULL"],
        ['sale_payment_line',"SELECT p.id FROM sale_payment_lines p WHERE p.business_id=? AND p.method='transferencia' AND p.amount_clp=? AND NULLIF(TRIM(p.reference),'') IS NULL"],
        ['sale',"SELECT p.id FROM sales p WHERE p.business_id=? AND p.payment_method='transferencia' AND p.total_clp=? AND NOT EXISTS(SELECT 1 FROM credit_accounts c WHERE c.business_id=p.business_id AND c.sale_id=p.id) AND NOT EXISTS(SELECT 1 FROM sale_payment_lines l WHERE l.business_id=p.business_id AND l.sale_id=p.id) AND NOT EXISTS(SELECT 1 FROM bank_transfer_sale_references r WHERE r.business_id=p.business_id AND r.sale_id=p.id)"]
    ];
    foreach($sources as [$kind,$sql]){
        $s=$db->prepare($sql.' AND NOT EXISTS(SELECT 1 FROM bank_reconciliation_matches m WHERE m.business_id=p.business_id AND m.source_kind=? AND m.source_id=p.id AND m.active_slot=1) LIMIT 1');
        $s->execute([$biz,$amount,$kind]);$found=$s->fetchColumn();$s->closeCursor();
        if($found!==false)fail('Hay un cobro anterior sin referencia, del mismo monto y sin conciliación. Revisa ese origen antes de registrar el depósito.',409);
    }
}
// Existing direct-sale flow has no reference. Reject an ambiguous equal-amount receipt
// when the new subsystem has data; do not disable legacy POS before SQL 100 is installed.
function bankTransferDirectReference(array $body,string $method):?string{
    if(!array_key_exists('bank_reference',$body))return null;
    if($method!=='transferencia')fail('La referencia bancaria requiere pago por transferencia.',422);
    $ref=titoCreditString($body,'bank_reference',120,true);
    if(!preg_match('/^[A-Za-z0-9._:-]{1,120}$/D',$ref))fail('Referencia bancaria inválida.',422);
    return strtoupper($ref);
}
function bankTransferStoreDirectReference(PDO $db,int $biz,int $uid,int $saleId,int $amount,?string $ref):void{
    if(!$db->inTransaction())throw new LogicException('Referencia fuera de transacción.');
    $ref=bankTransferRequiredReference($ref);
    if(!bankTransferReady($db))fail('Registro de referencias requiere SQL 100.',503);
    bankTransferAssertLegacyReceiptAvailable($db,$biz,$ref);
    $s=$db->prepare('INSERT INTO bank_transfer_sale_references(sale_id,business_id,bank_reference,created_by) VALUES(?,?,?,?)');$s->execute([$saleId,$biz,$ref,$uid]);$s->closeCursor();
}
function bankTransferAssertDirectAmountAvailable(PDO $db,int $biz,int $amount):void{
    if(!$db->inTransaction())throw new LogicException('Validación de transferencia fuera de transacción.');
    if(!bankTransferReady($db))return;
    $s=$db->prepare('SELECT id FROM bank_transfer_receipts WHERE business_id=? AND amount_clp=? LIMIT 1');$s->execute([$biz,$amount]);$found=$s->fetchColumn();$s->closeCursor();
    if($found!==false)fail('Existe un depósito registrado por ese monto. Revisa Clientes → Transferencias antes de confirmar otro cobro.',409);
}
// Called after the existing writer has acquired the company lock and checked idempotency.
// A reference assigned to a bank receipt may only be allocated through RT-014.
function bankTransferAssertLegacyReceiptAvailable(PDO $db,int $biz,?string $reference):void{
    if(!$db->inTransaction())throw new LogicException('Validación de transferencia fuera de transacción.');
    $ref=bankTransferRequiredReference($reference);
    if(!bankTransferReady($db))fail('Validación de referencias requiere SQL 100.',503);
    $s=$db->prepare('SELECT id FROM bank_transfer_receipts WHERE business_id=? AND bank_reference=? LIMIT 1');$s->execute([$biz,$ref]);$found=$s->fetchColumn();$s->closeCursor();
    if($found!==false)fail('La referencia corresponde a una transferencia registrada. Usa Clientes → Transferencias para aplicar su saldo.',409);
    $s=$db->prepare('SELECT sale_id FROM bank_transfer_sale_references WHERE business_id=? AND bank_reference=? LIMIT 1');$s->execute([$biz,$ref]);$found=$s->fetchColumn();$s->closeCursor();
    if($found!==false)fail('Referencia ya utilizada en una venta al contado.',409);
    bankTransferAssertNoHistoricalReference($db,$biz,$ref);
    // Un cobro histórico sin referencia puede haber sido identificado en cartola.
    if(bankReconReady($db)){
        $s=$db->prepare("SELECT m.id FROM bank_reconciliation_matches m JOIN bank_statement_entries b ON b.id=m.bank_entry_id AND b.business_id=m.business_id WHERE m.business_id=? AND m.active_slot=1 AND b.direction='in' AND UPPER(TRIM(b.bank_reference))=? LIMIT 1");
        $s->execute([$biz,$ref]);$found=$s->fetchColumn();$s->closeCursor();
        if($found!==false)fail('La referencia ya identifica un ingreso conciliado.',409);
    }
}
// Check all transfer components before any of the batch is inserted.
function bankTransferAssertLegacyBatchAvailable(PDO $db,int $biz,array $lines):void{
    $seen=[];
    foreach($lines as $line){
        if(($line['method']??null)!=='transferencia')continue;
        $ref=strtoupper(trim((string)($line['reference']??'')));
        if($ref!==''&&isset($seen[$ref]))fail('No repitas la referencia bancaria; reúne el importe en un solo componente.',422);
        if($ref!=='')$seen[$ref]=true;
        bankTransferAssertLegacyReceiptAvailable($db,$biz,$line['reference']??null);
    }
}
// Snapshot of deposits, applied money and unapplied balance; no cash movement.
function bankTransferCompanySummary(PDO $db,int $biz):array{
    $s=$db->prepare('SELECT COALESCE(SUM(r.amount_clp),0) AS received_clp,COALESCE(SUM(COALESCE(a.applied_clp,0)),0) AS applied_clp,COALESCE(SUM(CASE WHEN COALESCE(a.applied_clp,0)<r.amount_clp THEN 1 ELSE 0 END),0) AS pending_count,COALESCE(SUM(CASE WHEN COALESCE(a.applied_clp,0)>r.amount_clp THEN 1 ELSE 0 END),0) AS invalid_count FROM bank_transfer_receipts r LEFT JOIN (SELECT l.business_id,l.transfer_id,SUM(p.amount_clp) AS applied_clp FROM bank_transfer_allocations l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id AND p.account_id=l.account_id WHERE l.business_id=? AND l.reversed_at IS NULL GROUP BY l.business_id,l.transfer_id) a ON a.business_id=r.business_id AND a.transfer_id=r.id WHERE r.business_id=?');$s->execute([$biz,$biz]);$row=$s->fetch();$s->closeCursor();
    if((int)$row['invalid_count']>0)fail('Transferencias con distribución inconsistente. Requiere revisión.',409);
    $received=(int)$row['received_clp'];$applied=(int)$row['applied_clp'];
    return ['received_clp'=>$received,'applied_clp'=>$applied,'remaining_clp'=>$received-$applied,'pending_count'=>(int)$row['pending_count']];
}
function registerBankTransferRoutes(RouteCollectorProxy $group):void{
    $group->get('/sales/bank-transfer-settings',static function(Request $request,Response $response):Response{
        return respond($response,['reference_ready'=>bankTransferReady(db()),'reference_required'=>true]);
    });
    // Read-only audit of a single receipt, scoped to the authenticated company.
    $group->get('/credit/bank-transfers/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();
        if(!bankTransferReady($db))fail('Instala SQL 100.',503);
        $db->beginTransaction();try{
            $s=$db->prepare('SELECT r.id,r.client_id,h.name AS client_name,r.bank_entry_id,r.bank_account_key,r.bank_reference,r.amount_clp,r.received_on,r.created_at,r.created_by FROM bank_transfer_receipts r JOIN habitual_clients h ON h.id=r.client_id AND h.business_id=r.business_id WHERE r.business_id=? AND r.id=?');$s->execute([$biz,$id]);$receipt=$s->fetch();$s->closeCursor();if(!$receipt)fail('Transferencia no encontrada.',404);
            $s=$db->prepare('SELECT l.id,l.batch_id,l.account_id,c.sale_id,l.payment_id,p.amount_clp,l.created_at,l.created_by,l.reversed_at,l.reversed_by,l.reverse_reason FROM bank_transfer_allocations l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id AND p.account_id=l.account_id JOIN credit_accounts c ON c.id=l.account_id AND c.business_id=l.business_id WHERE l.business_id=? AND l.transfer_id=? ORDER BY l.id LIMIT 1001');$s->execute([$biz,$id]);$allocations=$s->fetchAll();$s->closeCursor();
            if(count($allocations)>1000)fail('Historial demasiado extenso; requiere paginación.',409);
            $receipt['applied_clp']=bankTransferApplied($db,$biz,$id);$receipt['remaining_clp']=(int)$receipt['amount_clp']-$receipt['applied_clp'];
            $allocations=creditSaleDocumentReferences($db,$biz,$allocations);
            $db->commit();return respond($response,['transfer'=>$receipt,'allocations'=>$allocations]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/credit/bank-transfers',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();$ready=bankTransferReady($db);
        if(!$ready)return respond($response,['ready'=>false,'enabled'=>false,'transfers'=>[],'total'=>0]);
        $q=$request->getQueryParams();if(array_diff(array_keys($q),['page','pending'])||!in_array($q['pending']??'0',['0','1'],true))fail('Filtro inválido.',422);
        $page=filter_var($q['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);if($page===false)fail('Página inválida.',422);
        $db->beginTransaction();try{
            $summary=bankTransferCompanySummary($db,$biz);
            $pending=($q['pending']??'0')==='1';
            $join=' FROM bank_transfer_receipts r JOIN habitual_clients h ON h.id=r.client_id AND h.business_id=r.business_id LEFT JOIN (SELECT l.business_id,l.transfer_id,SUM(p.amount_clp) AS applied_clp FROM bank_transfer_allocations l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id AND p.account_id=l.account_id WHERE l.business_id=? AND l.reversed_at IS NULL GROUP BY l.business_id,l.transfer_id) a ON a.business_id=r.business_id AND a.transfer_id=r.id WHERE r.business_id=?';
            if($pending)$join.=' AND COALESCE(a.applied_clp,0)<r.amount_clp';
            $s=$db->prepare('SELECT COUNT(*)'.$join);$s->execute([$biz,$biz]);$total=(int)$s->fetchColumn();$s->closeCursor();
            $s=$db->prepare('SELECT r.id,r.client_id,r.bank_entry_id,h.name AS client_name,r.bank_account_key,r.bank_reference,r.amount_clp,r.received_on,r.created_at,COALESCE(a.applied_clp,0) AS applied_clp'.$join.' ORDER BY r.id DESC LIMIT 50 OFFSET '.(($page-1)*50));$s->execute([$biz,$biz]);$rows=$s->fetchAll();$s->closeCursor();
            foreach($rows as &$r){$r['applied_clp']=(int)$r['applied_clp'];$r['remaining_clp']=(int)$r['amount_clp']-$r['applied_clp'];}unset($r);
            $db->commit();return respond($response,['ready'=>true,'enabled'=>bankTransferOperationalEnabled($biz),'transfers'=>$rows,'total'=>$total,'page'=>$page,'summary'=>$summary]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    // Read-only simulation of a proposed receipt, even while monetary writes are disabled.
    $group->post('/credit/bank-transfers/preview',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();$b=requestBody($request);
        if(array_diff(array_keys($b),['client_id','amount_clp','transfer_id','items']))fail('Campos no permitidos.',422);
        $client=titoCreditUnsigned($b['client_id']??null,'cliente',1);$total=titoCreditUnsigned($b['amount_clp']??null,'transferencia',1);
        $items=bankTransferItems($b['items']??null);$id=array_key_exists('transfer_id',$b)?titoCreditUnsigned($b['transfer_id'],'transferencia',1):null;
        try{
            $db->beginTransaction();originLockCompany($db,$biz);$applied=0;
            if($id!==null){
                if(!bankTransferReady($db))fail('Instala SQL 100.',503);
                $s=$db->prepare('SELECT client_id,amount_clp FROM bank_transfer_receipts WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$id]);$receipt=$s->fetch();$s->closeCursor();
                if(!$receipt||(int)$receipt['client_id']!==$client||(int)$receipt['amount_clp']!==$total)fail('Transferencia no encontrada o cambió.',409);
                $applied=bankTransferApplied($db,$biz,$id);
            }
            $balances=[];$sales=[];
            foreach($items as $item){
                $accountId=$item['account_id'];$account=titoCreditAccountLock($db,$biz,$accountId);
                if((int)$account['client_id']!==$client||$account['status']!=='active'||$account['sale_status']!=='completed')fail('Selecciona cuentas vigentes del mismo cliente.',409);
                if(creditMixedPieRead($db,$biz,$accountId))fail('Cuenta con pie mixto no habilitada.',409);
                $tot=titoCreditTotals($db,$biz,$accountId,(int)$account['original_total_clp']);$balances[$accountId]=$tot['balance_clp'];$sales[$accountId]=(int)$account['sale_id'];
            }
            try{$plan=bankTransferAllocationPlan($total,$applied,$items,$balances);}catch(InvalidArgumentException $e){fail($e->getMessage(),409);}
            $rows=[];foreach($plan['allocations'] as $item){$accountId=$item['account_id'];$rows[]=$item+['sale_id'=>$sales[$accountId],'balance_before_clp'=>$balances[$accountId],'balance_after_clp'=>$balances[$accountId]-$item['amount_clp']];}
            $rows=creditSaleDocumentReferences($db,$biz,$rows);
            $db->rollBack();return respond($response,['preview_only'=>true,'allocations'=>$rows,'applied_clp'=>$plan['applied_clp'],'remaining_clp'=>$plan['remaining_clp']]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/credit/bank-transfers',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$db=db();bankTransferAssertOperational($db,$biz);
        $b=requestBody($request);$rid=titoCreditUuid($b['request_id']??null);$p=bankTransferReceiptParse($b);$hash=bankTransferHash(['receive',$p]);
        try{
            $db->beginTransaction();originLockCompany($db,$biz);
            $s=$db->prepare('SELECT id,payload_hash FROM bank_transfer_receipts WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();
            if($prior){if(!hash_equals($prior['payload_hash'],$hash))fail('Identificador reutilizado con otros datos.',409);$db->commit();return respond($response,['transfer_id'=>(int)$prior['id'],'already_recorded'=>true]);}
            if($p['received_on']>quoteToday())fail('La fecha bancaria no puede ser futura.',422);
            $s=$db->prepare('SELECT id FROM habitual_clients WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$p['client_id']]);$client=$s->fetchColumn();$s->closeCursor();if(!$client)fail('Cliente no encontrado.',404);
            if(!bankReconReady($db)||!bankCardReady($db))fail('Instala conciliación bancaria y liquidaciones antes de registrar.',503);
            $s=$db->prepare('SELECT account_label,bank_reference,booked_on,direction,amount_clp FROM bank_statement_entries WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$p['bank_entry_id']]);$entry=$s->fetch();$s->closeCursor();
            if(!$entry||$entry['direction']!=='in'||(int)$entry['amount_clp']!==$p['amount_clp']||$entry['booked_on']!==$p['received_on']||bankTransferAccountKey($biz,(string)$entry['account_label'])!==$p['bank_account_key']||strtoupper(trim($entry['bank_reference']))!==$p['bank_reference'])fail('El depósito debe coincidir con un movimiento de cartola de la empresa.',409);
            foreach(['bank_reconciliation_matches','bank_card_settlements'] as $table){
                $s=$db->prepare("SELECT id FROM $table WHERE business_id=? AND bank_entry_id=? AND active_slot=1");$s->execute([$biz,$p['bank_entry_id']]);$used=$s->fetchColumn();$s->closeCursor();if($used)fail('Movimiento bancario ya conciliado.',409);
            }
            $s=$db->prepare('SELECT id FROM bank_transfer_receipts WHERE business_id=? AND bank_entry_id=?');$s->execute([$biz,$p['bank_entry_id']]);$used=$s->fetchColumn();$s->closeCursor();if($used)fail('Depósito bancario ya registrado.',409);
            $s=$db->prepare('SELECT id FROM bank_transfer_receipts WHERE business_id=? AND bank_reference=?');$s->execute([$biz,$p['bank_reference']]);$duplicate=$s->fetchColumn();$s->closeCursor();if($duplicate)fail('Transferencia bancaria ya registrada.',409);
            bankTransferAssertNoHistoricalReference($db,$biz,$p['bank_reference']);
            bankTransferAssertNoAmbiguousLegacyAmount($db,$biz,$p['amount_clp']);
            // Distinct authoritative bank references identify distinct deposits even on
            // the same day and for the same amount. An unknown account or malformed
            // reference remains ambiguous; an alias of the same physical account
            // with the same reference is a duplicate.
            $s=$db->prepare("SELECT id,account_label,bank_reference FROM bank_statement_entries WHERE business_id=? AND id<>? AND direction='in' AND booked_on=? AND amount_clp=? LIMIT 501");$s->execute([$biz,$p['bank_entry_id'],$p['received_on'],$p['amount_clp']]);$similar=$s->fetchAll();$s->closeCursor();
            if(count($similar)>500)fail('Demasiados depósitos similares. Revisa la cartola.',409);
            foreach($similar as $other){
                $key=bankTransferAccountKey($biz,(string)$other['account_label']);
                $reference=strtoupper(trim((string)$other['bank_reference']));
                if($key===null||!preg_match('/^[A-Z0-9._:-]{1,120}$/D',$reference)||$reference===$p['bank_reference'])fail('Existe otro depósito de monto y fecha iguales cuya identidad no se puede distinguir. Requiere revisión bancaria.',409);
            }
            $s=$db->prepare('INSERT INTO bank_transfer_receipts(business_id,client_id,bank_entry_id,bank_account_key,bank_reference,amount_clp,received_on,created_by,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$p['client_id'],$p['bank_entry_id'],$p['bank_account_key'],$p['bank_reference'],$p['amount_clp'],$p['received_on'],$uid,$rid,$hash]);$id=(int)$db->lastInsertId();$s->closeCursor();
            $db->commit();return respond($response,['transfer_id'=>$id,'remaining_clp'=>$p['amount_clp']],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    // Reverse a complete application, not the bank receipt or an actual refund.
    // Keep the original payment and audit who reversed it, when and why.
    $group->post('/credit/bank-transfers/{id:[0-9]+}/allocations/{allocation_id:[0-9]+}/reverse',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$db=db();bankTransferAssertOperational($db,$biz);
        $id=(int)$args['id'];$allocationId=(int)$args['allocation_id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','reason']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$reason=titoCreditString($b,'reason',250,true);
        if(mb_strlen($reason)<3)fail('Indica un motivo de reversa.',422);
        $hash=bankTransferHash(['reverse-allocation',$id,$allocationId,$uid,$reason]);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $s=$db->prepare('SELECT id,transfer_id,reverse_payload_hash FROM bank_transfer_allocations WHERE business_id=? AND reverse_request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();
            if($prior){
                if((int)$prior['id']!==$allocationId||(int)$prior['transfer_id']!==$id||!hash_equals((string)$prior['reverse_payload_hash'],$hash))fail('Solicitud de reversa reutilizada con otros datos.',409);
                $db->commit();return respond($response,['allocation_id'=>$allocationId,'already_reversed'=>true]);
            }
            $s=$db->prepare('SELECT id,client_id,amount_clp FROM bank_transfer_receipts WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$id]);$receipt=$s->fetch();$s->closeCursor();if(!$receipt)fail('Transferencia no encontrada.',404);
            $s=$db->prepare('SELECT l.id,l.account_id,l.payment_id,l.reversed_at,p.amount_clp,p.method,p.advance_quote_id,p.cash_session_id FROM bank_transfer_allocations l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id AND p.account_id=l.account_id WHERE l.business_id=? AND l.transfer_id=? AND l.id=? FOR UPDATE');$s->execute([$biz,$id,$allocationId]);$line=$s->fetch();$s->closeCursor();
            if(!$line)fail('Aplicación no encontrada.',404);
            if($line['reversed_at']!==null)fail('Aplicación ya revertida.',409);
            if($line['method']!=='transferencia'||$line['advance_quote_id']!==null||$line['cash_session_id']!==null||(int)$line['amount_clp']<=0)fail('Origen de aplicación inconsistente.',409);
            $accountId=(int)$line['account_id'];$account=titoCreditAccountLock($db,$biz,$accountId);
            if((int)$account['client_id']!==(int)$receipt['client_id']||$account['status']!=='active'||$account['sale_status']!=='completed'||creditMixedPieRead($db,$biz,$accountId))fail('Cuenta no habilitada para reversa de imputación.',409);
            // Conservative first scope: never change a payment already involved in a refund,
            // a returned sale or a posted bank match of an individual payment.
            foreach(['credit_adjustments','credit_refunds'] as $table){
                $s=$db->prepare('SELECT id FROM '.$table.' WHERE business_id=? AND account_id=? LIMIT 1');$s->execute([$biz,$accountId]);$found=$s->fetchColumn();$s->closeCursor();if($found!==false)fail('Cuenta con devoluciones o ajustes: requiere regularización específica.',409);
            }
            $s=$db->prepare("SELECT id FROM bank_reconciliation_matches WHERE business_id=? AND source_kind='credit_payment' AND source_id=? AND active_slot=1 LIMIT 1");$s->execute([$biz,(int)$line['payment_id']]);$found=$s->fetchColumn();$s->closeCursor();if($found!==false)fail('Abono conciliado individualmente: requiere revisión.',409);
            $before=titoCreditTotals($db,$biz,$accountId,(int)$account['original_total_clp']);
            $s=$db->prepare('UPDATE bank_transfer_allocations SET reversed_by=?,reversed_at=CURRENT_TIMESTAMP,reverse_reason=?,reverse_request_id=?,reverse_payload_hash=? WHERE business_id=? AND transfer_id=? AND id=? AND reversed_at IS NULL');$s->execute([$uid,$reason,$rid,$hash,$biz,$id,$allocationId]);if($s->rowCount()!==1)fail('La aplicación cambió; actualiza y revisa.',409);
            $after=titoCreditTotals($db,$biz,$accountId,(int)$account['original_total_clp']);
            if((int)$after['balance_clp']-(int)$before['balance_clp']!==(int)$line['amount_clp'])fail('La reversa no concilia con la deuda.',409);
            $remaining=(int)$receipt['amount_clp']-bankTransferApplied($db,$biz,$id);
            if($remaining<0||$remaining>(int)$receipt['amount_clp'])fail('Saldo de transferencia inconsistente.',409);
            $db->commit();return respond($response,['allocation_id'=>$allocationId,'reversed_clp'=>(int)$line['amount_clp'],'balance_clp'=>(int)$after['balance_clp'],'remaining_clp'=>$remaining]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/credit/bank-transfers/{id:[0-9]+}/allocations',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$db=db();bankTransferAssertOperational($db,$biz);$id=(int)$args['id'];
        $b=requestBody($request);if(array_diff(array_keys($b),['request_id','items']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$items=bankTransferItems($b['items']??null);$hash=bankTransferHash(['allocate',$id,$items]);
        try{
            $db->beginTransaction();originLockCompany($db,$biz);
            $s=$db->prepare('SELECT id,transfer_id,payload_hash,applied_clp,remaining_clp FROM bank_transfer_batches WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();
            if($prior){if((int)$prior['transfer_id']!==$id||!hash_equals($prior['payload_hash'],$hash))fail('Identificador reutilizado con otros datos.',409);$db->commit();return respond($response,['batch_id'=>(int)$prior['id'],'applied_clp'=>(int)$prior['applied_clp'],'remaining_clp'=>(int)$prior['remaining_clp'],'already_recorded'=>true]);}
            $s=$db->prepare('SELECT id,client_id,bank_reference,amount_clp FROM bank_transfer_receipts WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$id]);$receipt=$s->fetch();$s->closeCursor();if(!$receipt)fail('Transferencia no encontrada.',404);
            $balances=[];
            foreach($items as $item){
                $accountId=$item['account_id'];$account=titoCreditAccountLock($db,$biz,$accountId);
                if((int)$account['client_id']!==(int)$receipt['client_id']||$account['status']!=='active'||$account['sale_status']!=='completed')fail('Cuenta no vigente o no pertenece al cliente.',409);
                if(creditMixedPieRead($db,$biz,$accountId))fail('Cuenta con pie mixto no habilitada para transferencias múltiples.',409);
                foreach(['credit_adjustments','credit_refunds'] as $table){
                    $s=$db->prepare('SELECT id FROM '.$table.' WHERE business_id=? AND account_id=? LIMIT 1');$s->execute([$biz,$accountId]);$found=$s->fetchColumn();$s->closeCursor();if($found!==false)fail('Cuenta con ajustes o reembolsos: requiere regularización específica.',409);
                }
                $tot=titoCreditTotals($db,$biz,$accountId,(int)$account['original_total_clp']);$balances[$accountId]=$tot['balance_clp'];
            }
            try{$plan=bankTransferAllocationPlan((int)$receipt['amount_clp'],bankTransferApplied($db,$biz,$id),$items,$balances);}catch(InvalidArgumentException $e){fail($e->getMessage(),409);}
            $s=$db->prepare('INSERT INTO bank_transfer_batches(business_id,transfer_id,created_by,request_id,payload_hash,applied_clp,remaining_clp) VALUES(?,?,?,?,?,?,?)');$s->execute([$biz,$id,$uid,$rid,$hash,$plan['applied_clp'],$plan['remaining_clp']]);$batch=(int)$db->lastInsertId();$s->closeCursor();
            foreach($plan['allocations'] as $item){
                $accountId=$item['account_id'];$amount=$item['amount_clp'];$paymentRid=bankTransferPaymentUuid();
                $paymentHash=bankTransferHash(['transfer',$id,$batch,$accountId,$amount]);
                $s=$db->prepare("INSERT INTO credit_payments(business_id,account_id,created_by,request_id,payload_hash,amount_clp,method,reference,cash_session_id) VALUES(?,?,?,?,?,?,'transferencia',?,NULL)");
                $s->execute([$biz,$accountId,$uid,$paymentRid,$paymentHash,$amount,$receipt['bank_reference']]);$payment=(int)$db->lastInsertId();$s->closeCursor();
                $s=$db->prepare('INSERT INTO bank_transfer_allocations(business_id,transfer_id,batch_id,account_id,payment_id,created_by) VALUES(?,?,?,?,?,?)');$s->execute([$biz,$id,$batch,$accountId,$payment,$uid]);$s->closeCursor();
            }
            $db->commit();return respond($response,['batch_id'=>$batch,'applied_clp'=>$plan['applied_clp'],'remaining_clp'=>$plan['remaining_clp']],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
