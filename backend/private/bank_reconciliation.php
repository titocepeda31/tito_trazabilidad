<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
require_once __DIR__.'/mixed_refunds.php';
require_once __DIR__.'/credit_refund_allocations.php';
require_once __DIR__.'/credit_cheque_collections.php';
require_once __DIR__.'/bank_transfers.php';

function bankReconReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('bank_statement_entries','bank_reconciliation_matches')");
    $n=(int)$s->fetchColumn();$s->closeCursor();return $n===2;
}
function bankMixedSourceReady(PDO $db,string $table,string $kind='sale_payment_line'):bool{
    if(!in_array($kind,['sale_payment_line','sale_refund_line'],true)||!in_array($table,['bank_reconciliation_matches','bank_card_settlement_lines'],true)||!mixedPaymentReady($db)||($kind==='sale_refund_line'&&!mixedRefundReady($db)))return false;
    $s=$db->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME='source_kind'");
    $s->execute([$table]);$type=$s->fetchColumn();$s->closeCursor();return is_string($type)&&str_contains($type,"'".$kind."'");
}
function bankTransferReconSourceReady(PDO $db):bool{
    if(!bankTransferReady($db))return false;
    $s=$db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='bank_reconciliation_matches' AND COLUMN_NAME='source_kind'");
    $type=$s->fetchColumn();$s->closeCursor();return is_string($type)&&str_contains($type,"'bank_transfer_receipt'");
}
function bankReconInstrument(string $method):string{
    // Existing bank/card settlement rules and stored method enum remain compatible.
    return $method==='cheque'?'transferencia':(in_array($method,['debito','tarjeta_credito'],true)?'tarjeta':$method);
}
function bankReconSources(PDO $db,int $biz,array $w):array{
    $from=$w['from'];$to=$w['to'];$p=[$biz,$from,$to];$range=static fn($c)=>"UNIX_TIMESTAMP($c)>=? AND UNIX_TIMESTAMP($c)<?";
    $creditPay=creditInstrumentSql($db,'payment');$creditRefund=creditInstrumentSql($db,'refund');
    $spec=[
        ['sale','in',"SELECT s.id,s.total_clp AS amount_clp,s.payment_method AS method,UNIX_TIMESTAMP(s.created_at) AS event_epoch,s.status AS source_status,NULL AS reference FROM sales s LEFT JOIN credit_accounts a ON a.sale_id=s.id AND a.business_id=s.business_id WHERE s.business_id=? AND a.id IS NULL AND ".$range('s.created_at')." AND s.payment_method IN ('transferencia','tarjeta')",$p],
        ['credit_payment','in',"SELECT p.id,p.amount_clp,{$creditPay['method']} AS method,UNIX_TIMESTAMP(p.created_at) AS event_epoch,NULL AS source_status,p.reference FROM {$creditPay['from']} WHERE p.business_id=? AND p.advance_quote_id IS NULL AND ".$range('p.created_at')." AND p.method IN ('transferencia','tarjeta')",$p],
        ['advance_receipt','in',"SELECT id,amount_clp,method,UNIX_TIMESTAMP(created_at) AS event_epoch,NULL AS source_status,reference FROM quote_advance_movements WHERE business_id=? AND kind='receipt' AND ".$range('created_at')." AND method IN ('transferencia','tarjeta')",$p],
        ['advance_refund','out',"SELECT id,amount_clp,method,UNIX_TIMESTAMP(created_at) AS event_epoch,NULL AS source_status,reference FROM quote_advance_movements WHERE business_id=? AND kind='refund' AND ".$range('created_at')." AND method IN ('transferencia','tarjeta')",$p],
        ['credit_refund','out',"SELECT p.id,p.amount_clp,{$creditRefund['method']} AS method,UNIX_TIMESTAMP(p.created_at) AS event_epoch,NULL AS source_status,p.reference FROM {$creditRefund['from']} WHERE p.business_id=? AND ".$range('p.created_at')." AND p.method IN ('transferencia','tarjeta')",$p],
        ['customer_refund','out',"SELECT id,amount_clp,refund_method AS method,refunded_at AS event_utc,NULL AS source_status,refund_reference AS reference FROM customer_returns WHERE business_id=? AND resolution='refund' AND refund_status='confirmed' AND refunded_at>=? AND refunded_at<? AND refund_method IN ('transferencia','tarjeta')",[$biz,gmdate('Y-m-d H:i:s',$from),gmdate('Y-m-d H:i:s',$to)]]
    ];
    if(mixedPaymentReady($db)){
        $spec[0][2].=' AND NOT EXISTS(SELECT 1 FROM sale_payment_lines p WHERE p.business_id=s.business_id AND p.sale_id=s.id)';
        // Use the original sale date, not the time a migration was installed.
        $spec[]=['sale_payment_line','in',"SELECT p.id,p.amount_clp,p.method,UNIX_TIMESTAMP(s.created_at) AS event_epoch,s.status AS source_status,p.reference,s.id AS sale_id FROM sale_payment_lines p JOIN sales s ON s.id=p.sale_id AND s.business_id=p.business_id LEFT JOIN credit_accounts a ON a.sale_id=s.id AND a.business_id=s.business_id WHERE s.business_id=? AND a.id IS NULL AND ".$range('s.created_at')." AND p.method IN ('transferencia','debito','tarjeta_credito')",$p];
    }
    if(mixedRefundReady($db)){
        $spec[5][2].=' AND NOT EXISTS(SELECT 1 FROM sale_refund_lines l WHERE l.business_id=customer_returns.business_id AND l.return_id=customer_returns.id)';
        $spec[]=['sale_refund_line','out',"SELECT l.id,l.amount_clp,p.method,r.refunded_at AS event_utc,NULL AS source_status,l.reference,r.sale_id FROM sale_refund_lines l JOIN customer_returns r ON r.id=l.return_id AND r.business_id=l.business_id JOIN sale_payment_lines p ON p.id=l.payment_line_id AND p.business_id=l.business_id AND p.sale_id=r.sale_id WHERE r.business_id=? AND r.refund_status='confirmed' AND r.refunded_at>=? AND r.refunded_at<? AND p.method IN ('transferencia','debito','tarjeta_credito')",[$biz,gmdate('Y-m-d H:i:s',$from),gmdate('Y-m-d H:i:s',$to)]];
    }
    // A cleared cheque is a credit_payment with legacy method 'otro'.
    // The regular credit_payment source excludes it; reuse its original ID.
    if(creditChequeCollectionReady($db))$spec[]=['credit_payment','in',"SELECT p.id,p.amount_clp,'cheque' AS method,UNIX_TIMESTAMP(p.created_at) AS event_epoch,NULL AS source_status,p.reference,c.sale_id FROM credit_cheque_collections l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id AND p.account_id=l.account_id JOIN credit_accounts c ON c.id=p.account_id AND c.business_id=p.business_id WHERE l.business_id=? AND p.method='otro' AND p.advance_quote_id IS NULL AND ".$range('p.created_at'),$p];
    // The bank sees the full receipt once, never the individual debt applications.
    if(bankTransferReady($db)){
        $spec[0][2]=str_replace('NULL AS reference FROM sales s','tr.bank_reference AS reference FROM sales s',$spec[0][2]);
        $spec[0][2]=str_replace(' WHERE s.business_id=?',' LEFT JOIN bank_transfer_sale_references tr ON tr.sale_id=s.id AND tr.business_id=s.business_id WHERE s.business_id=?',$spec[0][2]);
        if(!bankTransferReconSourceReady($db))fail('Falta ampliar fuentes de conciliación de SQL 100.',503);
        $spec[1][2].=' AND NOT EXISTS(SELECT 1 FROM bank_transfer_allocations l WHERE l.business_id=p.business_id AND l.payment_id=p.id)';
        $spec[]=['bank_transfer_receipt','in',"SELECT r.id,r.amount_clp,'transferencia' AS method,r.received_on AS event_day,NULL AS source_status,r.bank_reference AS reference,r.bank_entry_id FROM bank_transfer_receipts r WHERE r.business_id=? AND r.received_on>=? AND r.received_on<?",[$biz,$w['from_day'],$w['next_month_day']]];
    }
    $rows=[];$tz=new DateTimeZone('America/Santiago');
    foreach($spec as [$kind,$dir,$sql,$params]){
        $s=$db->prepare($sql.' LIMIT 2001');$s->execute($params);$items=$s->fetchAll();$s->closeCursor();
        if(count($rows)+count($items)>2000)fail('Más de 2000 movimientos del mes; requiere paginación de conciliación.',409);
        foreach($items as $r){
            $epoch=isset($r['event_day'])?null:(isset($r['event_epoch'])?(int)$r['event_epoch']:(new DateTimeImmutable($r['event_utc'],new DateTimeZone('UTC')))->getTimestamp());
            $amount=(int)$r['amount_clp'];if($amount<0)fail('Monto de origen inconsistente.',409);if(!$amount)continue;
            $rows[]=['kind'=>$kind,'id'=>(int)$r['id'],'direction'=>$dir,'method'=>bankReconInstrument($r['method']),'instrument'=>$r['method'],'sale_id'=>isset($r['sale_id'])?(int)$r['sale_id']:($kind==='sale'?(int)$r['id']:null),'amount_clp'=>$amount,'date'=>$r['event_day']??(new DateTimeImmutable('@'.$epoch))->setTimezone($tz)->format('Y-m-d'),'bank_entry_id'=>isset($r['bank_entry_id'])?(int)$r['bank_entry_id']:null,'source_status'=>$r['source_status'],'reference'=>$r['reference']];
        }
    }
    usort($rows,static fn($a,$b)=>[$a['date'],$a['kind'],$a['id']]<=>[$b['date'],$b['kind'],$b['id']]);return $rows;
}
// Solo ingresos por transferencia real; los cheques y liquidaciones tienen otra identidad.
function bankReconAssertTransferReference(array $source,array $bank):void{
    if(($source['direction']??null)!=='in'||($source['instrument']??null)!=='transferencia')return;
    $ref=strtoupper(trim((string)($source['reference']??'')));
    if($ref!==''&&$ref!==strtoupper(trim((string)($bank['bank_reference']??''))))fail('La referencia del cobro no coincide con el movimiento bancario.',409);
}
function bankReconExpected(array $source,int $fee):int{
    if($fee<0||$fee>=$source['amount_clp']||($fee>0&&($source['method']!=='tarjeta'||$source['direction']!=='in')))fail('Comisión inválida: solo cobro de tarjeta, menor al importe.',422);
    return $source['amount_clp']-$fee;
}
/** El mes seleccionado identifica la cartola; opcionalmente incluye orígenes
 * del mes inmediatamente anterior. No modifica fechas ni movimientos de origen. */
function bankReconSourceWindow(array $w,bool $previous):array{
    if(!$previous)return $w;
    $tz=new DateTimeZone('America/Santiago');
    $start=(new DateTimeImmutable($w['from_day'].' 00:00:00',$tz))->modify('-1 month');
    return array_replace($w,['from'=>$start->getTimestamp(),'from_day'=>$start->format('Y-m-d')]);
}
function bankReconPrevious(mixed $raw):bool{
    if(!is_bool($raw))fail('Indicador de mes anterior inválido.',422);return $raw;
}
function bankReconLoad(PDO $db,int $biz,array $w,bool $previous=false):array{
    if(!bankReconReady($db))return ['enabled'=>false,'sources'=>[],'entries'=>[],'matches'=>[]];
    $sourceWindow=bankReconSourceWindow($w,$previous);
    $sources=bankReconSources($db,$biz,$sourceWindow);
    $s=$db->prepare('SELECT id,account_label,bank_reference,booked_on,direction,amount_clp,note FROM bank_statement_entries WHERE business_id=? AND booked_on>=? AND booked_on<? ORDER BY booked_on,id LIMIT 2001');
    $s->execute([$biz,$w['from_day'],$w['next_month_day']]);$entries=$s->fetchAll();$s->closeCursor();if(count($entries)>2000)fail('Más de 2000 movimientos de cartola; requiere paginación.',409);
    $s=$db->prepare('SELECT m.*,b.booked_on,b.bank_reference,b.account_label,b.amount_clp AS bank_amount_clp FROM bank_reconciliation_matches m JOIN bank_statement_entries b ON b.id=m.bank_entry_id AND b.business_id=m.business_id WHERE m.business_id=? AND ((m.source_on>=? AND m.source_on<?) OR (b.booked_on>=? AND b.booked_on<?)) ORDER BY m.id DESC LIMIT 4001');
    $s->execute([$biz,$sourceWindow['from_day'],$w['next_month_day'],$w['from_day'],$w['next_month_day']]);$matches=$s->fetchAll();$s->closeCursor();if(count($matches)>4000)fail('Historial demasiado grande; requiere paginación.',409);
    $bySource=[];$byBank=[];foreach($matches as $m)if($m['active_slot']!==null){$bySource[$m['source_kind'].':'.$m['source_id']]=(int)$m['id'];$byBank[(int)$m['bank_entry_id']]=(int)$m['id'];}
    $cardReady=bankCardReady($db);$settlements=bankCardHistory($db,$biz,$w['month'],$sourceWindow['from_day'],$w['next_month_day']);
    foreach($settlements as $g)if($g['active_slot']!==null){
        $bid=(int)$g['bank_entry_id'];if(isset($byBank[$bid]))fail('Depósito conciliado dos veces.',409);$byBank[$bid]='card:'.$g['id'];
        foreach($g['lines'] as $l){$k=$l['source_kind'].':'.$l['source_id'];if(isset($bySource[$k]))fail('Cobro conciliado dos veces.',409);$bySource[$k]='card:'.$g['id'];}
    }
    foreach($sources as &$r)$r['match_id']=$bySource[$r['kind'].':'.$r['id']]??null;unset($r);
    $reserved=[];
    if(bankTransferReady($db)){
        $s=$db->prepare('SELECT r.id,r.bank_entry_id FROM bank_transfer_receipts r JOIN bank_statement_entries b ON b.id=r.bank_entry_id AND b.business_id=r.business_id WHERE r.business_id=? AND b.booked_on>=? AND b.booked_on<?');
        $s->execute([$biz,$w['from_day'],$w['next_month_day']]);foreach($s->fetchAll() as $r)$reserved[(int)$r['bank_entry_id']]=(int)$r['id'];$s->closeCursor();
    }
    foreach($entries as &$r){$r['match_id']=$byBank[(int)$r['id']]??null;$r['reserved_transfer_id']=$reserved[(int)$r['id']]??null;$r['bank_account_key']=bankTransferAccountKey($biz,(string)$r['account_label']);}unset($r);
    return ['enabled'=>true,'sources'=>$sources,'entries'=>$entries,'matches'=>$matches,'card_enabled'=>$cardReady,'mixed_source_enabled'=>bankMixedSourceReady($db,'bank_reconciliation_matches'),'mixed_refund_enabled'=>bankMixedSourceReady($db,'bank_reconciliation_matches','sale_refund_line'),'mixed_card_enabled'=>$cardReady&&bankMixedSourceReady($db,'bank_card_settlement_lines'),'card_settlements'=>$settlements,'include_previous'=>$previous,'source_from_day'=>$sourceWindow['from_day']];
}
function registerBankReconRoutes(RouteCollectorProxy $group):void{
    $group->get('/reports/bank-reconciliation',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$q=$request->getQueryParams();if(array_diff(array_keys($q),['month','include_previous'])||!is_string($q['month']??null)||!in_array($q['include_previous']??'0',['0','1'],true))fail('Mes o alcance inválido.',422);
        $previous=($q['include_previous']??'0')==='1';
        $w=titoMonthlyWindow($q['month']);$db=db();$db->beginTransaction();try{originLockCompany($db,(int)$a['business_id']);$r=bankReconLoad($db,(int)$a['business_id'],$w,$previous);$db->rollBack();return respond($response,['month'=>$w['month'],'business_id'=>(int)$a['business_id'],'consulted_at'=>(new DateTimeImmutable('now',new DateTimeZone('America/Santiago')))->format(DateTimeInterface::ATOM)]+$r);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/reports/bank-reconciliation/entries',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','account_label','bank_reference','booked_on','direction','amount_clp','note']))fail('Campos de cartola inválidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$account=titoCreditString($b,'account_label',80,true);$ref=titoCreditString($b,'bank_reference',120,true);$day=titoCreditDate($b['booked_on']??null);$dir=$b['direction']??null;
        if(!$day||$day>quoteToday()||!in_array($dir,['in','out'],true))fail('Fecha o sentido inválido.',422);
        $amount=titoCreditUnsigned($b['amount_clp']??null,'importe cartola',1);$note=titoCreditString($b,'note',250);
        $hash=hash('sha256',monthlyClosureJson([$uid,$account,$ref,$day,$dir,$amount,$note]));$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);if(!bankReconReady($db))fail('Instala SQL 047.',503);
            $s=$db->prepare('SELECT id,payload_hash FROM bank_statement_entries WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();if($prior){if(!hash_equals($prior['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'entry_id'=>(int)$prior['id']]);}
            $s=$db->prepare('SELECT id FROM bank_statement_entries WHERE business_id=? AND account_label=? AND bank_reference=?');$s->execute([$biz,$account,$ref]);$prior=$s->fetch();$s->closeCursor();if($prior)fail('Referencia de cartola ya registrada para esa cuenta.',409);
            $s=$db->prepare('INSERT INTO bank_statement_entries(business_id,account_label,bank_reference,booked_on,direction,amount_clp,note,created_by,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?)');$s->execute([$biz,$account,$ref,$day,$dir,$amount,$note,$uid,$rid,$hash]);$id=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'entry_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/reports/bank-reconciliation/match',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','month','source_kind','source_id','bank_entry_id','fee_clp','reason','include_previous'])||!is_string($b['month']??null)||!in_array($b['source_kind']??null,['sale','credit_payment','advance_receipt','advance_refund','credit_refund','customer_refund','sale_payment_line','sale_refund_line','bank_transfer_receipt'],true))fail('Vínculo inválido.',422);
        $w=titoMonthlyWindow($b['month']);$sid=titoCreditUnsigned($b['source_id']??null,'origen',1);$bid=titoCreditUnsigned($b['bank_entry_id']??null,'cartola',1);$kind=$b['source_kind'];$fee=titoCreditUnsigned($b['fee_clp']??0,'comisión');$reason=titoCreditString($b,'reason',250,true);$rid=titoCreditUuid($b['request_id']??null);
        $previous=bankReconPrevious($b['include_previous']??false);$canonical=[$uid,$w['month'],$kind,$sid,$bid,$fee,$reason];if($previous)$canonical[]=['include_previous'=>true];$hash=hash('sha256',monthlyClosureJson($canonical));$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);if(!bankReconReady($db))fail('Instala SQL 047.',503);
            $s=$db->prepare('SELECT id,payload_hash FROM bank_reconciliation_matches WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();if($prior){if(!hash_equals($prior['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'match_id'=>(int)$prior['id']]);}
            $data=bankReconLoad($db,$biz,$w,$previous);$source=null;$bank=null;foreach($data['sources'] as $r)if($r['kind']===$kind&&$r['id']===$sid)$source=$r;foreach($data['entries'] as $r)if((int)$r['id']===$bid)$bank=$r;
            if(!$source||!$bank||$source['match_id']||$bank['match_id'])fail('Movimiento no disponible o ya conciliado.',409);
            if(in_array($kind,['sale_payment_line','sale_refund_line'],true)&&!bankMixedSourceReady($db,'bank_reconciliation_matches',$kind))fail('Falta SQL 094/095 para conciliar este componente.',503);
            if(($kind==='bank_transfer_receipt'&&($source['bank_entry_id']!==$bid||($bank['reserved_transfer_id']??null)!==$sid))||($kind!=='bank_transfer_receipt'&&($bank['reserved_transfer_id']??null)!==null))fail('El movimiento está reservado para su transferencia original.',409);
            bankReconAssertTransferReference($source,$bank);
            if($source['direction']!==$bank['direction']||bankReconExpected($source,$fee)!==(int)$bank['amount_clp'])fail('Diferencia de monto o sentido; no se concilió.',409);
            $s=$db->prepare('INSERT INTO bank_reconciliation_matches(business_id,bank_entry_id,source_kind,source_id,source_amount_clp,source_method,source_direction,source_on,fee_clp,reason,created_by,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');$s->execute([$biz,$bid,$kind,$sid,$source['amount_clp'],$source['method'],$source['direction'],$source['date'],$fee,$reason,$uid,$rid,$hash]);$id=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'match_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/reports/bank-reconciliation/reverse',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','match_id','reason']))fail('Reversa inválida.',422);
        $id=titoCreditUnsigned($b['match_id']??null,'conciliación',1);$rid=titoCreditUuid($b['request_id']??null);$reason=titoCreditString($b,'reason',250,true);if(mb_strlen($reason)<5)fail('Explica el motivo de desvinculación.',422);
        $hash=hash('sha256',monthlyClosureJson([$uid,$id,$reason]));$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);if(!bankReconReady($db))fail('Instala SQL 047.',503);
            $s=$db->prepare('SELECT id,reverse_payload_hash FROM bank_reconciliation_matches WHERE business_id=? AND reverse_request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();if($prior){if(!hash_equals($prior['reverse_payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'match_id'=>(int)$prior['id']]);}
            $s=$db->prepare('UPDATE bank_reconciliation_matches SET active_slot=NULL,reversed_by=?,reversed_at=CURRENT_TIMESTAMP,reverse_reason=?,reverse_request_id=?,reverse_payload_hash=? WHERE business_id=? AND id=? AND active_slot=1');$s->execute([$uid,$reason,$rid,$hash,$biz,$id]);if($s->rowCount()!==1)fail('Conciliación vigente no encontrada.',409);$db->commit();return respond($response,['ok'=>true,'match_id'=>$id]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
