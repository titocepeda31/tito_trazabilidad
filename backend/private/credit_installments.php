<?php
declare(strict_types=1);
require_once __DIR__.'/credit_mixed_initial.php';
require_once __DIR__.'/bank_transfers.php';

// RT-010: cuotas derivadas del mismo libro de abonos; no se crea una segunda deuda.
function creditPlanReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_installment_plans'");$ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function creditPlanParse(mixed $raw):array{
    if(!is_array($raw)||array_diff(array_keys($raw),['initial_payment_clp','initial_payment_method','initial_payment_reference','initial_payments','installments']))fail('Plan de cuotas inválido.',422);
    $pie=titoCreditUnsigned($raw['initial_payment_clp']??null,'pie inicial',1);
    $method=$raw['initial_payment_method']??null;
    $parts=null;
    if(array_key_exists('initial_payments',$raw)){
        if($method!=='mixto'||($raw['initial_payment_reference']??null)!==null)fail('Pie mixto inválido.',422);
        $parts=creditMixedPieParse($raw['initial_payments'],$pie);
    }elseif(!in_array($method,['efectivo','transferencia','tarjeta','otro'],true))fail('Medio de pago inicial inválido.',422);
    $ref=titoCreditString($raw,'initial_payment_reference',120);
    if($method==='transferencia'&&$ref===null)fail('Ingresa la referencia de transferencia.',422);
    return ['initial_payment_clp'=>$pie,'initial_payment_method'=>$method,'initial_payment_reference'=>$ref,'installments'=>creditPlanParseSchedule($raw['installments']??null)]+($parts===null?[]:['initial_payments'=>$parts]);
}
function creditPlanParseSchedule(mixed $rows):array{
    if(!is_array($rows)||!array_is_list($rows)||count($rows)<1||count($rows)>36)fail('Selecciona entre 1 y 36 cuotas.',422);
    $out=[];$previous='';$sum=0;
    foreach($rows as $row){
        if(!is_array($row)||array_diff(array_keys($row),['due_on','amount_clp']))fail('Cuota inválida.',422);
        $date=titoCreditDate($row['due_on']??null);
        if($date===null||$date<=$previous)fail('Las fechas de cuotas deben ser crecientes y distintas.',422);
        $amount=titoCreditUnsigned($row['amount_clp']??null,'cuota',1);
        $sum+=$amount;if($sum>1000000000000)fail('Plan de cuotas fuera de rango.',422);
        $out[]=['due_on'=>$date,'amount_clp'=>$amount];$previous=$date;
    }
    return $out;
}
function creditPlanCheck(array $plan,int $total,string $today):void{
    $pie=$plan['initial_payment_clp'];
    if($pie<=0||$pie>=$total||array_sum(array_column($plan['installments'],'amount_clp'))!==$total-$pie)fail('La suma de cuotas debe ser igual al saldo después del pie inicial.',422);
    if($plan['installments'][0]['due_on']<$today)fail('Las cuotas no pueden comenzar en el pasado.',422);
}
function creditPlanStore(PDO $db,int $biz,int $uid,int $accountId,int $cashSessionIdOrZero,string $requestId,array $plan):void{
    if(!$db->inTransaction())throw new RuntimeException('Plan fuera de transacción.');
    $pie=$plan['initial_payment_clp'];$method=$plan['initial_payment_method'];$ref=$plan['initial_payment_reference'];$cash=$cashSessionIdOrZero?:null;
    if(isset($plan['initial_payments'])){
        $pid=creditMixedPieStore($db,$biz,$uid,$accountId,$cashSessionIdOrZero,$requestId,$plan);
        creditPlanStoreCalendar($db,$biz,$uid,$accountId,$pid,$pie,$plan['installments']);return;
    }
    if($method==='efectivo'&&$cash===null)fail('Abre un turno de caja antes de recibir efectivo.',409);
    if($method==='transferencia')bankTransferAssertLegacyReceiptAvailable($db,$biz,$ref);
    $hash=hash('sha256',json_encode([$accountId,$pie,$method,$ref],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
    $s=$db->prepare('INSERT INTO credit_payments(business_id,account_id,created_by,request_id,payload_hash,amount_clp,method,reference,cash_session_id) VALUES(?,?,?,?,?,?,?,?,?)');
    $s->execute([$biz,$accountId,$uid,$requestId,$hash,$pie,$method,$ref,$cash]);$pid=(int)$db->lastInsertId();
    if($method==='efectivo')titoCashRegisterExternal($db,$biz,$uid,$cash,'credit_payment',$pid,$pie);
    creditPlanStoreCalendar($db,$biz,$uid,$accountId,$pid,$pie,$plan['installments']);
}
function creditPlanStoreCalendar(PDO $db,int $biz,int $uid,int $accountId,int $paymentId,int $paymentAmount,array $rows):void{
    if(!$db->inTransaction()||$paymentId<=0||$paymentAmount<=0)throw new RuntimeException('Calendario sin abono inicial confirmado.');
    $s=$db->prepare('INSERT INTO credit_installment_plans(account_id,business_id,initial_payment_id,initial_payment_clp,installments_json,created_by) VALUES(?,?,?,?,?,?)');
    $s->execute([$accountId,$biz,$paymentId,$paymentAmount,json_encode($rows,JSON_THROW_ON_ERROR),$uid]);
}
function creditPlanProject(array $rows,int $pie,int $paid,int $adjusted,bool $voided,string $today):array{
    // Política propuesta: ajustes reducen últimas cuotas; abonos posteriores al pie cubren primero las más antiguas.
    $reduce=max(0,$adjusted);$remainingPayment=max(0,$paid-$pie);$discounts=[];
    for($i=count($rows)-1;$i>=0;$i--){$discounts[$i]=min((int)$rows[$i]['amount_clp'],$reduce);$reduce-=$discounts[$i];}
    $next=null;$balance=0;$overdue=0;$result=[];
    foreach($rows as $i=>$r){
        $original=(int)$r['amount_clp'];$net=$original-$discounts[$i];$applied=min($net,$remainingPayment);$remainingPayment-=$applied;$left=$voided?0:$net-$applied;
        $status=$voided?'voided':($net===0?'adjusted':($left===0?'paid':($r['due_on']<$today?'overdue':($applied>0?'partial':'pending'))));
        if($left>0){$next=$next??$r['due_on'];$balance+=$left;if($r['due_on']<$today)$overdue+=$left;}
        $result[]=['number'=>$i+1,'due_on'=>$r['due_on'],'amount_clp'=>$original,'adjusted_clp'=>$discounts[$i],'paid_clp'=>$applied,'balance_clp'=>$left,'status'=>$status];
    }
    return ['initial_payment_clp'=>$pie,'rows'=>$result,'next_due_on'=>$next,'balance_clp'=>$balance,'overdue_clp'=>$overdue];
}
// A quote advance and a mixed initial payment are distinct flows. Preserve
// their ledger origins and reject an unsupported combination before projecting.
function creditPlanInitialAmounts(array $p,array $parts):array{
    $anchor=(int)$p['initial_payment_clp'];
    $otherAdvance=(int)$p['other_advance_clp'];
    if($parts&&($p['anchor_advance_quote_id']!==null||$otherAdvance!==0))throw new RuntimeException('Pie mixto y anticipos de cotización aún no compatibles.');
    if(creditMixedPieAmount($parts,(int)$p['initial_payment_id'],(int)$p['payment_amount'])!==$anchor)throw new RuntimeException('Plan de cuotas inconsistente.');
    $advance=$otherAdvance+($p['anchor_advance_quote_id']!==null?$anchor:0);
    $pie=$anchor+$otherAdvance;
    return ['initial_payment_clp'=>$pie,'advance_applied_clp'=>$advance,'new_initial_payment_clp'=>$pie-$advance];
}
function creditPlanEnrich(PDO $db,int $biz,array $accounts,string $today):array{
    if(!$accounts||!creditPlanReady($db))return $accounts;
    // Only read plans in the authorized company. The account ledger remains authoritative.
    $s=$db->prepare('SELECT p.account_id,p.initial_payment_id,p.initial_payment_clp,p.installments_json,c.amount_clp AS payment_amount,c.advance_quote_id AS anchor_advance_quote_id,COALESCE((SELECT SUM(x.amount_clp) FROM credit_payments x WHERE x.business_id=p.business_id AND x.account_id=p.account_id AND x.advance_quote_id IS NOT NULL AND x.id<>p.initial_payment_id),0) AS other_advance_clp FROM credit_installment_plans p JOIN credit_payments c ON c.id=p.initial_payment_id AND c.account_id=p.account_id AND c.business_id=p.business_id WHERE p.business_id=?');
    $s->execute([$biz]);$plans=[];foreach($s->fetchAll() as $p)$plans[(int)$p['account_id']]=$p;$s->closeCursor();
    foreach($accounts as &$a){
        $p=$plans[(int)$a['id']]??null;if(!$p)continue;
        if((int)$a['business_id']!==$biz||($a['credit_mode']??'CLP_FIXED')!=='CLP_FIXED')throw new RuntimeException('Plan de cuotas incompatible.');
        $rows=json_decode($p['installments_json'],true,512,JSON_THROW_ON_ERROR);$anchor=(int)$p['initial_payment_clp'];
        $parts=(int)$p['payment_amount']!==$anchor?creditMixedPieRead($db,$biz,(int)$a['id']):[];
        $initial=creditPlanInitialAmounts($p,$parts);$pie=$initial['initial_payment_clp'];
        if(!is_array($rows)||array_sum(array_column($rows,'amount_clp'))+$pie!==(int)$a['original_total_clp'])throw new RuntimeException('Plan de cuotas inconsistente.');
        $plan=creditPlanProject($rows,$pie,(int)$a['paid_clp'],(int)$a['adjusted_clp'],$a['status']==='voided',$today)+$initial;
        if($plan['balance_clp']!==(int)$a['balance_clp'])throw new RuntimeException('Saldo del calendario no concilia con la cuenta.');
        if($parts)$plan['initial_payments']=$parts;
        $a['original_due_date']=$a['due_date'];$a['due_date']=$plan['next_due_on'];$a['installment_plan']=$plan;
    }unset($a);
    return $accounts;
}
