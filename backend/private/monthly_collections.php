<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/** Vista operativa de cobranza por mes. No es un cierre contable ni bloquea registros. */
function titoMonthlyWindow(string $month,?DateTimeImmutable $now=null):array{
    $tz=new DateTimeZone('America/Santiago');$now=$now?$now->setTimezone($tz):new DateTimeImmutable('now',$tz);
    if(!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month)||$month>$now->format('Y-m'))fail('Mes inválido o futuro.',422);
    $start=new DateTimeImmutable($month.'-01 00:00:00',$tz);$end=$start->modify('+1 month');
    $cutoff=min($end->getTimestamp(),$now->getTimestamp()+1);
    return ['month'=>$month,'from'=>$start->getTimestamp(),'to'=>$cutoff,'from_day'=>$start->format('Y-m-d'),'next_month_day'=>$end->format('Y-m-d'),'cutoff_local'=>(new DateTimeImmutable('@'.$cutoff))->setTimezone($tz)->format(DateTimeInterface::ATOM),'provisional'=>$cutoff<$end->getTimestamp()];
}
function titoMonthlyCreditBalance(int $principal,int $adjusted,int $paid):int{
    if($principal<0||$adjusted<0||$paid<0||$adjusted>$principal)fail('Cuenta por cobrar inconsistente en el período.',409);
    return max(0,$principal-$adjusted-$paid);
}
function titoMonthlyCollections(PDO $db,int $biz,array $w):array{
    // Hasta habilitar integración UF real, no presentar un saldo UF como CLP fijo.
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_uf_accounts'");
    $exists=(int)$s->fetchColumn()===1;$s->closeCursor();
    if($exists){$s=$db->prepare('SELECT COUNT(*) FROM credit_uf_accounts WHERE business_id=?');$s->execute([$biz]);$n=(int)$s->fetchColumn();$s->closeCursor();if($n)fail('Hay cuentas reajustables: falta integrar su valorización al informe mensual.',409);}
    $from=$w['from'];$to=$w['to'];
    $sum=static function(string $sql,array $p)use($db):int{$s=$db->prepare($sql);$s->execute($p);$n=(int)$s->fetchColumn();$s->closeCursor();return $n;};
    $range=static fn(string $c)=>"UNIX_TIMESTAMP($c)>=? AND UNIX_TIMESTAMP($c)<?";
    $sales=$sum('SELECT COALESCE(SUM(total_clp),0) FROM sales WHERE business_id=? AND '.$range('created_at'),[$biz,$from,$to]);
    $cash=$sum('SELECT COALESCE(SUM(s.total_clp),0) FROM sales s LEFT JOIN credit_accounts a ON a.sale_id=s.id AND a.business_id=s.business_id WHERE s.business_id=? AND a.id IS NULL AND '.$range('s.created_at'),[$biz,$from,$to]);
    $payments=$sum('SELECT COALESCE(SUM(amount_clp),0) FROM credit_payments WHERE business_id=? AND advance_quote_id IS NULL AND '.$range('created_at'),[$biz,$from,$to]);
    $advances=$sum("SELECT COALESCE(SUM(amount_clp),0) FROM quote_advance_movements WHERE business_id=? AND kind='receipt' AND ".$range('created_at'),[$biz,$from,$to]);
    $refundAdvances=$sum("SELECT COALESCE(SUM(amount_clp),0) FROM quote_advance_movements WHERE business_id=? AND kind='refund' AND ".$range('created_at'),[$biz,$from,$to]);
    $refundCredit=$sum('SELECT COALESCE(SUM(amount_clp),0) FROM credit_refunds WHERE business_id=? AND '.$range('created_at'),[$biz,$from,$to]);
    $refundDirect=$sum("SELECT COALESCE(SUM(amount_clp),0) FROM customer_returns WHERE business_id=? AND resolution='refund' AND refund_status='confirmed' AND refunded_at>=? AND refunded_at<?",[$biz,gmdate('Y-m-d H:i:s',$from),gmdate('Y-m-d H:i:s',$to)]);
    // Deuda al corte reconstruida con movimientos registrados antes del corte, sin usar saldo actual.
    $s=$db->prepare("SELECT a.id,a.client_id,a.due_date,a.original_total_clp,a.created_at,c.name AS client_name,COALESCE(p.paid,0) paid,COALESCE(j.adjusted,0) adjusted FROM credit_accounts a JOIN habitual_clients c ON c.id=a.client_id AND c.business_id=a.business_id LEFT JOIN (SELECT account_id,SUM(amount_clp) paid FROM credit_payments WHERE business_id=? AND UNIX_TIMESTAMP(created_at)<? GROUP BY account_id) p ON p.account_id=a.id LEFT JOIN (SELECT account_id,SUM(amount_clp) adjusted FROM credit_adjustments WHERE business_id=? AND UNIX_TIMESTAMP(created_at)<? GROUP BY account_id) j ON j.account_id=a.id WHERE a.business_id=? AND UNIX_TIMESTAMP(a.created_at)<? ORDER BY a.id");
    $s->execute([$biz,$to,$biz,$to,$biz,$to]);
    $buckets=['overdue_previous_clp'=>0,'due_this_month_clp'=>0,'future_clp'=>0,'undated_clp'=>0];$customers=[];
    while($a=$s->fetch()){
        $balance=titoMonthlyCreditBalance((int)$a['original_total_clp'],(int)$a['adjusted'],(int)$a['paid']);
        if(!$balance)continue;$date=$a['due_date'];
        $key=$date===null?'undated_clp':($date<$w['from_day']?'overdue_previous_clp':($date<$w['next_month_day']?'due_this_month_clp':'future_clp'));
        $buckets[$key]+=$balance;$id=(int)$a['client_id'];
        if(!isset($customers[$id]))$customers[$id]=['client_id'=>$id,'name'=>$a['client_name'],'total_clp'=>0,'overdue_previous_clp'=>0,'due_this_month_clp'=>0,'future_clp'=>0,'undated_clp'=>0];
        $customers[$id][$key]+=$balance;$customers[$id]['total_clp']+=$balance;
    }$s->closeCursor();
    uasort($customers,static fn($a,$b)=>$b['total_clp']<=>$a['total_clp']);
    return ['period'=>$w,'sales_original_clp'=>$sales,'immediate_declared_clp'=>$cash,'credit_receipts_clp'=>$payments,'advance_receipts_clp'=>$advances,'refunds_confirmed_clp'=>$refundAdvances+$refundCredit+$refundDirect,'net_declared_clp'=>$cash+$payments+$advances-$refundAdvances-$refundCredit-$refundDirect,'receivables_at_cutoff_clp'=>array_sum($buckets),'buckets'=>$buckets,'clients'=>array_values($customers),'preview_only'=>true];
}
function registerMonthlyCollectionsRoutes(RouteCollectorProxy $group):void{
    $group->get('/reports/monthly-collections',static function(Request $request,Response $response):Response{
        $actor=adminOnly($request);$q=$request->getQueryParams();
        if(array_diff(array_keys($q),['month'])||!is_string($q['month']??null))fail('Selecciona un mes.',422);
        $w=titoMonthlyWindow($q['month']);$db=db();$db->beginTransaction();try{
            originLockCompany($db,(int)$actor['business_id']);$result=titoMonthlyCollections($db,(int)$actor['business_id'],$w);
            $db->rollBack();return respond($response,['report'=>$result]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
