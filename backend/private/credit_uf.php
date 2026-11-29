<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/** Presencia del modelo persistente; no habilita por sí sola crédito indexado. */
function creditUFLedgerTables(PDO $db):array{
    $s=$db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('credit_uf_accounts','credit_uf_payment_snapshots')");
    $names=$s->fetchAll(PDO::FETCH_COLUMN);$s->closeCursor();return $names;
}
function creditUFLedgerReady(PDO $db):bool{return count(creditUFLedgerTables($db))===2;}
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
        return respond($response,['ledger_ready'=>count($tables)===2,'tables_installed'=>count($tables),'indexed_accounts'=>$count,'indexed_payments'=>$payments,'operational_enabled'=>false]);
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
