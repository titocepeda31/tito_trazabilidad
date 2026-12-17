<?php
declare(strict_types=1);
require_once __DIR__.'/credit_installments.php';
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/** Presencia del modelo persistente; no habilita por sí sola crédito indexado. */
function creditUFLedgerTables(PDO $db):array{
    $s=$db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('credit_uf_accounts','credit_uf_payment_snapshots')");
    $names=$s->fetchAll(PDO::FETCH_COLUMN);$s->closeCursor();return $names;
}
function creditUFLedgerReady(PDO $db):bool{return count(creditUFLedgerTables($db))===2;}
// No activar hasta completar cartera, reportes, reversas y DTE.
function creditUFOperationalEnabled(PDO $db):bool{return false;}
function creditUFMode(mixed $mode):string{
    if(!is_string($mode)||!in_array($mode,['CLP_FIXED','UF_INDEXED'],true))fail('Modalidad de deuda inválida.',422);
    return $mode;
}
function creditUFOpen(PDO $db,int $biz,int $accountId,int $saleId,int $uid):void{
    if(!$db->inTransaction()||!creditUFLedgerReady($db)||!creditUFOperationalEnabled($db))fail('Crédito reajustable aún no habilitado.',409);
    $v=dteOne($db,"SELECT s.id,s.agreed_total_uf,s.settlement_date,s.uf_rate_id,s.total_clp,s.snapshot_json,a.original_total_clp FROM sale_commercial_snapshots s JOIN credit_accounts a ON a.sale_id=s.sale_id AND a.business_id=s.business_id WHERE s.business_id=? AND s.sale_id=? AND a.id=? AND s.operation_unit='UF'",[$biz,$saleId,$accountId]);
    if(!$v||!$v['uf_rate_id']||(int)$v['total_clp']!==(int)$v['original_total_clp']||quoteAdvanceUFScaled((string)$v['agreed_total_uf'])<=0)fail('Origen UF inconsistente.',409);
    $snapshot=json_decode($v['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    if(isset($snapshot['uf_advance_review'])||isset($snapshot['advance_available_clp']))fail('Crédito UF con anticipos requiere liquidación integrada.',409);
    $s=$db->prepare('INSERT INTO credit_uf_accounts(account_id,business_id,sale_snapshot_id,principal_uf,origin_date,origin_uf_rate_id,origin_reference_clp,created_by) VALUES(?,?,?,?,?,?,?,?)');
    $s->execute([$accountId,$biz,$v['id'],$v['agreed_total_uf'],$v['settlement_date'],$v['uf_rate_id'],$v['total_clp'],$uid]);
}
function creditUFAccount(PDO $db,int $biz,int $id):?array{
    if(!in_array('credit_uf_accounts',creditUFLedgerTables($db),true))return null;
    if(!creditUFLedgerReady($db))fail('Instalación del libro UF incompleta.',503);
    return dteOne($db,'SELECT account_id,principal_uf,origin_date,origin_reference_clp FROM credit_uf_accounts WHERE business_id=? AND account_id=?',[$biz,$id]);
}
function creditUFBook(PDO $db,int $biz,int $id,array $account,?int $cutoff=null):array{
    $remaining=quoteAdvanceUFScaled((string)$account['principal_uf']);$received=0;$last=$account['origin_date'];$history=[];
    $where=$cutoff===null?'':' AND UNIX_TIMESTAMP(p.created_at)<?';
    $s=$db->prepare('SELECT p.id,p.amount_clp AS received_clp,p.advance_quote_id,u.paid_on,u.uf_rate_id,u.clp_per_uf,u.amount_clp,u.before_uf,u.paid_uf,u.remaining_uf FROM credit_payments p LEFT JOIN credit_uf_payment_snapshots u ON u.payment_id=p.id AND u.business_id=p.business_id AND u.account_id=p.account_id WHERE p.business_id=? AND p.account_id=?'.$where.' ORDER BY p.id');
    $params=[$biz,$id];if($cutoff!==null)$params[]=$cutoff;$s->execute($params);$rows=$s->fetchAll();$s->closeCursor();
    foreach($rows as $r){
        if($r['uf_rate_id']===null||$r['advance_quote_id']!==null||$r['paid_on']<$last||(int)$r['received_clp']!==(int)$r['amount_clp']||quoteAdvanceUFScaled((string)$r['before_uf'])!==$remaining)fail('Libro UF inconsistente: falta respaldo de un pago.',409);
        $amount=(int)$r['amount_clp'];$paid=quoteAdvanceUFCredit($amount,titoCurrencyScaled((string)$r['clp_per_uf'],2,6),$remaining);
        if($paid!==quoteAdvanceUFScaled((string)$r['paid_uf'])||$remaining-$paid!==quoteAdvanceUFScaled((string)$r['remaining_uf'])||$amount>1000000000000-$received)fail('Cadena de abonos UF inconsistente.',409);
        $remaining-=$paid;$received+=$amount;$last=$r['paid_on'];$history[]=$r;
    }
    return ['remaining_micros'=>$remaining,'remaining_uf'=>titoDraftDecimal($remaining,6),'received_clp'=>$received,'last_paid_on'=>$last,'payments'=>$history];
}
function creditUFPreparePayment(PDO $db,int $biz,int $id,array $account,int $amount,mixed $expectedRate):array{
    if(!$db->inTransaction()||!creditUFOperationalEnabled($db))fail('Cobranza reajustable UF aún no habilitada.',409);
    $book=creditUFBook($db,$biz,$id,$account);$day=quoteToday();$rate=titoCurrencyRate($db,$biz,$day);
    if(!$rate||!is_int($expectedRate)||$expectedRate!==(int)$rate['id']||$day<$book['last_paid_on'])fail('La UF del día cambió o no está disponible; actualiza la cuenta.',409);
    $before=$book['remaining_micros'];$cents=titoCurrencyScaled((string)$rate['clp_per_uf'],2,6);
    $paid=quoteAdvanceUFCredit($amount,$cents,$before);
    return ['paid_on'=>$day,'uf_rate_id'=>$expectedRate,'clp_per_uf'=>$rate['clp_per_uf'],'amount_clp'=>$amount,'before_uf'=>titoDraftDecimal($before,6),'paid_uf'=>titoDraftDecimal($paid,6),'remaining_uf'=>titoDraftDecimal($before-$paid,6),'balance_clp'=>quoteAdvanceUFClp($before-$paid,$cents)];
}
function creditUFStorePayment(PDO $db,int $biz,int $id,int $paymentId,array $v):void{
    if(!$db->inTransaction())throw new RuntimeException('Abono UF fuera de transacción.');
    $s=$db->prepare('INSERT INTO credit_uf_payment_snapshots(payment_id,account_id,business_id,paid_on,uf_rate_id,clp_per_uf,amount_clp,before_uf,paid_uf,remaining_uf) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $s->execute([$paymentId,$id,$biz,$v['paid_on'],$v['uf_rate_id'],$v['clp_per_uf'],$v['amount_clp'],$v['before_uf'],$v['paid_uf'],$v['remaining_uf']]);
}
/** Lectura compartida por cupo, cartera, detalle y resumen. Sin revalorizar pagos anteriores. */
function creditUFEnrichAccounts(PDO $db,int $biz,array $rows):array{
    if(!$rows)return [];
    $tables=creditUFLedgerTables($db);
    $indexed=[];
    if(in_array('credit_uf_accounts',$tables,true)){
        if(count($tables)!==2)fail('Instalación del libro UF incompleta.',503);
        $s=$db->prepare('SELECT account_id,principal_uf,origin_date,origin_reference_clp FROM credit_uf_accounts WHERE business_id=?');$s->execute([$biz]);
        foreach($s->fetchAll() as $a)$indexed[(int)$a['account_id']]=$a;$s->closeCursor();
    }
    $day=quoteToday();$rate=null;$rateLoaded=false;
    foreach($rows as &$r){
        if((int)$r['business_id']!==$biz)throw new RuntimeException('Cartera de empresa incorrecta.');
        $r['credit_mode']='CLP_FIXED';$r['uf_balance']=null;
        $a=$indexed[(int)$r['id']]??null;if(!$a)continue;
        if($r['status']!=='active'||(int)$r['adjusted_clp']!==0||(int)$r['refunded_clp']!==0)fail('Cuenta UF con ajustes aún no soportados.',409);
        $book=creditUFBook($db,$biz,(int)$r['id'],$a);
        if($book['received_clp']!==(int)$r['paid_clp'])fail('Libro UF y cobros inconsistentes.',409);
        if(!$rateLoaded){$rate=titoCurrencyRate($db,$biz,$day);$rateLoaded=true;}
        $micros=$book['remaining_micros'];
        $value=$micros===0?0:($rate?quoteAdvanceUFClp($micros,titoCurrencyScaled((string)$rate['clp_per_uf'],2,6)):null);
        $r['credit_mode']='UF_INDEXED';$r['balance_clp']=$value;$r['refund_due_clp']=0;
        $r['uf_balance']=['principal_uf'=>$a['principal_uf'],'remaining_uf'=>$book['remaining_uf'],'remaining_micros'=>$micros,'paid_clp'=>$book['received_clp'],'as_of'=>$day,'rate_id'=>$rate?(int)$rate['id']:null,'clp_per_uf'=>$rate?(string)$rate['clp_per_uf']:null,'operational_enabled'=>creditUFOperationalEnabled($db),'payments'=>$book['payments']];
    }unset($r);
    return creditPlanEnrich($db,$biz,$rows,$day);
}
function creditPortfolioSummarize(array $rows):array{
    $fixed=0;$ufClp=0;$uf=0;$refunds=0;$complete=true;
    foreach($rows as $r){
        if(($r['credit_mode']??'CLP_FIXED')==='UF_INDEXED'){
            $m=(int)$r['uf_balance']['remaining_micros'];if($m<0||$uf>PHP_INT_MAX-$m)fail('Cartera UF fuera de rango.',409);$uf+=$m;
            if($r['balance_clp']===null)$complete=false;else $ufClp+=(int)$r['balance_clp'];
        }else{$fixed+=(int)$r['balance_clp'];$refunds+=(int)$r['refund_due_clp'];}
    }
    return ['fixed_clp'=>$fixed,'indexed_uf'=>titoDraftDecimal($uf,6),'indexed_clp'=>$complete?$ufClp:null,'outstanding_clp'=>$complete?$fixed+$ufClp:null,'refund_due_clp'=>$refunds,'valuation_complete'=>$complete];
}
function creditPortfolioRows(PDO $db,int $biz,?int $clientId=null):array{
    $sql=titoCreditAccountListSql($db).' WHERE a.business_id=?';$params=[$biz];
    if($clientId!==null){$sql.=' AND a.client_id=?';$params[]=$clientId;}
    $s=$db->prepare($sql);$s->execute($params);$rows=$s->fetchAll();$s->closeCursor();
    return creditUFEnrichAccounts($db,$biz,$rows);
}
function creditPortfolioOutstanding(PDO $db,int $biz,int $clientId):int{
    $summary=creditPortfolioSummarize(creditPortfolioRows($db,$biz,$clientId));
    if(!$summary['valuation_complete'])fail('Falta UF de hoy para calcular el cupo disponible.',409);
    return $summary['outstanding_clp'];
}
function creditUFAssertFixed(PDO $db,int $biz,int $accountId):void{
    if(!in_array('credit_uf_accounts',creditUFLedgerTables($db),true))return;
    $s=$db->prepare('SELECT 1 FROM credit_uf_accounts WHERE business_id=? AND account_id=? LIMIT 1');$s->execute([$biz,$accountId]);$indexed=$s->fetchColumn();$s->closeCursor();
    if($indexed)fail('Cuenta reajustable UF: operación CLP fija no permitida.',409);
}
function creditUFAssertFixedPortfolio(PDO $db,int $biz):void{
    if(!in_array('credit_uf_accounts',creditUFLedgerTables($db),true))return;
    $s=$db->prepare('SELECT 1 FROM credit_uf_accounts WHERE business_id=? LIMIT 1');$s->execute([$biz]);$indexed=$s->fetchColumn();$s->closeCursor();
    if($indexed)fail('La cartera contiene deuda UF; falta habilitar su integración a este cálculo CLP.',409);
}
/** Motor de amortización UF. No escribe ventas, cuentas ni caja. */
function creditUFProject(string $principal,array $payments,array $currentRate,int $originalClp,string $originDate):array{
    $initial=quoteAdvanceUFScaled($principal);$remaining=$initial;$received=0;$history=[];$last=$originDate;
    if($initial<=0||$originalClp<=0||$originalClp>1000000000000||count($payments)>100)fail('Capital o número de abonos fuera de rango.',422);
    foreach($payments as $p){
        $day=$p['date'];$rate=$p['rate'];$amount=$p['amount_clp'];
        if($day<$last||$day>$currentRate['rate_on']||$day!==$rate['rate_on'])fail('Los abonos deben tener fecha válida, cronológica y su propia tasa.',422);
        if(!is_int($amount)||$amount<=0||$amount>1000000000000-$received)fail('Monto de abono fuera de rango.',422);
        $cents=titoCurrencyScaled((string)$rate['clp_per_uf'],2,6);
        $before=$remaining;
        $applied=quoteAdvanceUFCredit($amount,$cents,$remaining);
        $remaining-=$applied;$received+=$amount;$last=$day;
        $history[]=['date'=>$day,'rate_id'=>(int)$rate['id'],'clp_per_uf'=>(string)$rate['clp_per_uf'],'amount_clp'=>$amount,'before_uf'=>titoDraftDecimal($before,6),'paid_uf'=>titoDraftDecimal($applied,6),'remaining_uf'=>titoDraftDecimal($remaining,6)];
    }
    if($currentRate['rate_on']<$last)fail('Fecha de revisión anterior al último abono.',422);
    $current=quoteAdvanceUFClp($remaining,titoCurrencyScaled((string)$currentRate['clp_per_uf'],2,6));
    if($current>1000000000000-$received)fail('Total proyectado fuera de rango.',422);
    return ['preview_only'=>true,'origin_date'=>$originDate,'original_uf'=>titoDraftDecimal($initial,6),'original_reference_clp'=>$originalClp,'paid_uf'=>titoDraftDecimal($initial-$remaining,6),'received_clp'=>$received,'remaining_uf'=>titoDraftDecimal($remaining,6),'remaining_clp_today'=>$current,'as_of'=>$currentRate['rate_on'],'rate_id'=>(int)$currentRate['id'],'clp_per_uf'=>(string)$currentRate['clp_per_uf'],'projected_total_clp'=>$received+$current,'difference_from_origin_clp'=>$received+$current-$originalClp,'payments'=>$history];
}
function registerCreditUFPreviewRoutes(RouteCollectorProxy $group):void{
    $group->get('/credit/uf/status',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$db=db();$biz=(int)$a['business_id'];
        $tables=creditUFLedgerTables($db);$count=null;$payments=null;
        if(in_array('credit_uf_accounts',$tables,true)){
            $s=$db->prepare('SELECT COUNT(*) FROM credit_uf_accounts WHERE business_id=?');$s->execute([$biz]);$count=(int)$s->fetchColumn();$s->closeCursor();
        }
        if(in_array('credit_uf_payment_snapshots',$tables,true)){
            $s=$db->prepare('SELECT COUNT(*) FROM credit_uf_payment_snapshots WHERE business_id=?');$s->execute([$biz]);$payments=(int)$s->fetchColumn();$s->closeCursor();
        }
        return respond($response,['ledger_ready'=>count($tables)===2,'tables_installed'=>count($tables),'indexed_accounts'=>$count,'indexed_payments'=>$payments,'operational_enabled'=>creditUFOperationalEnabled($db)]);
    });
    $group->post('/credit/accounts/{id:[0-9]+}/uf-simulation',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['payments'])||!is_array($b['payments']??null)||!array_is_list($b['payments'])||count($b['payments'])>100)fail('Envía hasta 100 abonos de simulación.',422);
        $db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);
            if(!quoteSaleCommercialTable($db))fail('No se encuentra el historial comercial.',409);
            $a=dteOne($db,'SELECT a.id,a.status,a.original_total_clp,s.operation_unit,s.agreed_total_uf,s.settlement_date,s.snapshot_json FROM credit_accounts a JOIN sale_commercial_snapshots s ON s.sale_id=a.sale_id AND s.business_id=a.business_id WHERE a.business_id=? AND a.id=?',[$biz,$id]);
            if(!$a||$a['operation_unit']!=='UF')fail('La simulación requiere una cuenta originada en una venta UF de esta empresa.',404);
            if($a['status']!=='active')fail('No se simulan cuentas anuladas.',409);
            $snapshot=json_decode($a['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            if(isset($snapshot['uf_advance_review']))fail('La simulación de cuentas con anticipos UF requiere conciliación previa.',409);
            $today=quoteToday();$current=titoCurrencyRate($db,$biz,$today);
            if(!$current)fail('No hay UF registrada para hoy.',409);
            $payments=[];
            foreach($b['payments'] as $p){
                if(!is_array($p)||array_diff(array_keys($p),['date','amount_clp']))fail('Abono de simulación inválido.',422);
                $day=titoCurrencyDay($p['date']??null);
                if($day<$a['settlement_date'])fail('La fecha de abono no puede preceder a la venta.',422);
                $amount=titoCreditUnsigned($p['amount_clp']??null,'abono simulado',1);
                $rate=titoCurrencyRate($db,$biz,$day);
                if(!$rate)fail('No hay UF registrada para '.$day.'. Sincroniza esa fecha antes de simular.',409);
                $payments[]=['date'=>$day,'amount_clp'=>$amount,'rate'=>$rate];
            }
            $result=creditUFProject((string)$a['agreed_total_uf'],$payments,$current,(int)$a['original_total_clp'],$a['settlement_date']);
            $db->rollBack();return respond($response,['simulation'=>$result]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
