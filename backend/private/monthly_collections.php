<?php
declare(strict_types=1);
require_once __DIR__.'/mixed_refunds.php';
require_once __DIR__.'/credit_refund_allocations.php';
require_once __DIR__.'/credit_cheque_collections.php';
require_once __DIR__.'/bank_transfers.php';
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
/** Capital y movimientos al corte exclusivo. La tasa pertenece al último día incluido,
 * no a la fecha de consulta. La consulta retrospectiva aún no congela versiones. */
function titoMonthlyPortfolio(PDO $db,int $biz,int $cutoff,array $w):array{
    $day=(new DateTimeImmutable('@'.($cutoff-1)))->setTimezone(new DateTimeZone('America/Santiago'))->format('Y-m-d');
    $tables=creditUFLedgerTables($db);$indexed=[];
    if(in_array('credit_uf_accounts',$tables,true)){
        if(count($tables)!==2)fail('Instalación del libro UF incompleta.',503);
        $s=$db->prepare('SELECT account_id,principal_uf,origin_date,origin_reference_clp FROM credit_uf_accounts WHERE business_id=? AND UNIX_TIMESTAMP(created_at)<?');
        $s->execute([$biz,$cutoff]);foreach($s->fetchAll() as $r)$indexed[(int)$r['account_id']]=$r;$s->closeCursor();
    }
    // Debt at the historical cutoff uses the application date and reversal date.
    $reversalGuard=bankTransferReady($db)?' AND NOT EXISTS(SELECT 1 FROM bank_transfer_allocations tr WHERE tr.business_id=cp.business_id AND tr.payment_id=cp.id AND tr.reversed_at IS NOT NULL AND UNIX_TIMESTAMP(tr.reversed_at)<?)':'';
    $s=$db->prepare("SELECT a.id,a.client_id,a.due_date,a.original_total_clp,c.name AS client_name,COALESCE(p.paid,0) paid,COALESCE(j.adjusted,0) adjusted,COALESCE(f.refunded,0) refunded FROM credit_accounts a JOIN habitual_clients c ON c.id=a.client_id AND c.business_id=a.business_id LEFT JOIN (SELECT cp.account_id,SUM(cp.amount_clp) paid FROM credit_payments cp WHERE cp.business_id=? AND UNIX_TIMESTAMP(cp.created_at)<?".$reversalGuard." GROUP BY cp.account_id) p ON p.account_id=a.id LEFT JOIN (SELECT account_id,SUM(amount_clp) adjusted FROM credit_adjustments WHERE business_id=? AND UNIX_TIMESTAMP(created_at)<? GROUP BY account_id) j ON j.account_id=a.id LEFT JOIN (SELECT account_id,SUM(amount_clp) refunded FROM credit_refunds WHERE business_id=? AND UNIX_TIMESTAMP(created_at)<? GROUP BY account_id) f ON f.account_id=a.id WHERE a.business_id=? AND UNIX_TIMESTAMP(a.created_at)<? ORDER BY a.id");
    $s->execute(array_merge([$biz,$cutoff],$reversalGuard?[$cutoff]:[],[$biz,$cutoff,$biz,$cutoff,$biz,$cutoff]));$rows=$s->fetchAll();$s->closeCursor();
    $buckets=['overdue_previous_clp'=>0,'due_this_month_clp'=>0,'future_clp'=>0,'undated_clp'=>0];$customers=[];$rate=null;$fixed=0;$ufClp=0;$uf=0;$ufPaid=0;
    foreach($rows as $a){
        $u=$indexed[(int)$a['id']]??null;$micros=0;$fixedBalance=0;$ufBalance=0;
        if($u){
            if((int)$a['adjusted']!==0||(int)$a['refunded']!==0)fail('Ajustes de crédito UF aún no soportados en el informe.',409);
            $book=creditUFBook($db,$biz,(int)$a['id'],$u,$cutoff);
            if($book['received_clp']!==(int)$a['paid'])fail('Cobros UF inconsistentes al corte.',409);
            $micros=$book['remaining_micros'];$ufPaid+=$book['received_clp'];
            if($micros>0){
                $rate??=titoCurrencyRate($db,$biz,$day);
                if(!$rate)fail('Falta UF del '.$day.' para valorizar la cartera al corte. Sincroniza esa fecha.',409);
                $ufBalance=quoteAdvanceUFClp($micros,titoCurrencyScaled((string)$rate['clp_per_uf'],2,6));
            }
            if($micros<0||$uf>PHP_INT_MAX-$micros)fail('Cartera UF fuera de rango.',409);
            $uf+=$micros;$ufClp+=$ufBalance;
        }else{
            $fixedBalance=titoMonthlyCreditBalance((int)$a['original_total_clp'],(int)$a['adjusted'],(int)$a['paid']);$fixed+=$fixedBalance;
        }
        $balance=$fixedBalance+$ufBalance;
        if(!$balance&&!$micros)continue;
        $date=$a['due_date'];$key=$date===null?'undated_clp':($date<$w['from_day']?'overdue_previous_clp':($date<$w['next_month_day']?'due_this_month_clp':'future_clp'));
        $buckets[$key]+=$balance;$id=(int)$a['client_id'];
        if(!isset($customers[$id]))$customers[$id]=['client_id'=>$id,'name'=>$a['client_name'],'total_clp'=>0,'fixed_clp'=>0,'indexed_clp'=>0,'uf_micros'=>0,'overdue_previous_clp'=>0,'due_this_month_clp'=>0,'future_clp'=>0,'undated_clp'=>0];
        $customers[$id][$key]+=$balance;$customers[$id]['total_clp']+=$balance;$customers[$id]['fixed_clp']+=$fixedBalance;$customers[$id]['indexed_clp']+=$ufBalance;$customers[$id]['uf_micros']+=$micros;
    }
    foreach($customers as &$c){$c['indexed_uf']=titoDraftDecimal($c['uf_micros'],6);unset($c['uf_micros']);}unset($c);
    uasort($customers,static fn($a,$b)=>$b['total_clp']<=>$a['total_clp']);
    return ['fixed_clp'=>$fixed,'indexed_uf'=>titoDraftDecimal($uf,6),'indexed_clp'=>$ufClp,'total_clp'=>$fixed+$ufClp,'valuation_date'=>$day,'uf_rate_id'=>$rate?(int)$rate['id']:null,'clp_per_uf'=>$rate?(string)$rate['clp_per_uf']:null,'indexed_received_cumulative_clp'=>$ufPaid,'buckets'=>$buckets,'clients'=>array_values($customers)];
}
/** Transfer receipts are dated by the bank's Chilean calendar date, not application time. */
function titoMonthlyTransferDates(int $from,int $to):array{
    $tz=new DateTimeZone('America/Santiago');
    $start=(new DateTimeImmutable('@'.$from))->setTimezone($tz);
    $last=(new DateTimeImmutable('@'.($to-1)))->setTimezone($tz);
    return [$start->format('Y-m-d'),$last->format('Y-m-d')];
}
/** Totales declarados por medio, sin imputar automáticamente un medio a datos históricos faltantes. */
function titoMonthlyPaymentMethods(PDO $db,int $biz,int $from,int $to):array{
    $methods=['efectivo','transferencia','tarjeta','otro','sin_identificar'];$result=[];
    $fields=['immediate_clp','credit_clp','advances_clp','refund_direct_clp','refund_credit_clp','refund_advances_clp'];
    foreach($methods as $m)$result[$m]=['method'=>$m]+array_fill_keys($fields,0);
    $window=static fn(string $c)=>"UNIX_TIMESTAMP($c)>=? AND UNIX_TIMESTAMP($c)<?";
    $collect=static function(string $field,string $sql,array $params)use($db,&$result,$fields):void{
        $s=$db->prepare($sql);$s->execute($params);$rows=$s->fetchAll();$s->closeCursor();
        foreach($rows as $r){$m=(string)($r['method']??'');if(!isset($result[$m])&&in_array($m,['debito','tarjeta_credito'],true))$result[$m]=['method'=>$m]+array_fill_keys($fields,0);if(!isset($result[$m]))$m='sin_identificar';$v=(int)$r['amount'];if($v<0)fail('Importe de cobro inconsistente.',409);$result[$m][$field]+=$v;}
    };
    $p=[$biz,$from,$to];
    $mixed=mixedPaymentReady($db);
    $exclude=$mixed?' AND NOT EXISTS(SELECT 1 FROM sale_payment_lines p WHERE p.business_id=s.business_id AND p.sale_id=s.id)':'';
    $collect('immediate_clp','SELECT s.payment_method AS method,COALESCE(SUM(s.total_clp),0) amount FROM sales s LEFT JOIN credit_accounts a ON a.sale_id=s.id AND a.business_id=s.business_id WHERE s.business_id=? AND a.id IS NULL AND '.$window('s.created_at').$exclude.' GROUP BY s.payment_method',$p);
    if($mixed)$collect('immediate_clp','SELECT p.method,COALESCE(SUM(p.amount_clp),0) amount FROM sale_payment_lines p JOIN sales s ON s.id=p.sale_id AND s.business_id=p.business_id LEFT JOIN credit_accounts a ON a.sale_id=s.id AND a.business_id=s.business_id WHERE s.business_id=? AND a.id IS NULL AND '.$window('s.created_at').' GROUP BY p.method ORDER BY p.method',$p);
    $transferReady=bankTransferReady($db);
    $transferGuard=$transferReady?' AND NOT EXISTS(SELECT 1 FROM bank_transfer_allocations tr WHERE tr.business_id=p.business_id AND tr.payment_id=p.id)':'';
    $creditPay=creditInstrumentSql($db,'payment');
    $collect('credit_clp',"SELECT {$creditPay['method']} AS method,COALESCE(SUM(p.amount_clp),0) amount FROM {$creditPay['from']} WHERE p.business_id=? AND p.advance_quote_id IS NULL AND ".$window('p.created_at').$transferGuard." GROUP BY {$creditPay['method']}",$p);
    if($transferReady)$collect('credit_clp',"SELECT 'transferencia' AS method,COALESCE(SUM(amount_clp),0) amount FROM bank_transfer_receipts WHERE business_id=? AND received_on>=? AND received_on<=?",array_merge([$biz],titoMonthlyTransferDates($from,$to)));
    $collect('advances_clp',"SELECT method,COALESCE(SUM(amount_clp),0) amount FROM quote_advance_movements WHERE business_id=? AND kind='receipt' AND ".$window('created_at').' GROUP BY method',$p);
    $collect('refund_advances_clp',"SELECT method,COALESCE(SUM(amount_clp),0) amount FROM quote_advance_movements WHERE business_id=? AND kind='refund' AND ".$window('created_at').' GROUP BY method',$p);
    $creditRefund=creditInstrumentSql($db,'refund');
    $collect('refund_credit_clp',"SELECT {$creditRefund['method']} AS method,COALESCE(SUM(p.amount_clp),0) amount FROM {$creditRefund['from']} WHERE p.business_id=? AND ".$window('p.created_at')." GROUP BY {$creditRefund['method']}",$p);
    $mixedRefund=mixedRefundReady($db);$refundParams=[$biz,gmdate('Y-m-d H:i:s',$from),gmdate('Y-m-d H:i:s',$to)];
    $excludeRefund=$mixedRefund?" AND NOT EXISTS(SELECT 1 FROM sale_refund_lines l WHERE l.business_id=r.business_id AND l.return_id=r.id)":"";
    $collect('refund_direct_clp',"SELECT r.refund_method AS method,COALESCE(SUM(r.amount_clp),0) amount FROM customer_returns r WHERE r.business_id=? AND r.resolution='refund' AND r.refund_status='confirmed' AND r.refunded_at>=? AND r.refunded_at<?".$excludeRefund." GROUP BY r.refund_method",$refundParams);
    if($mixedRefund)$collect('refund_direct_clp',"SELECT p.method,COALESCE(SUM(l.amount_clp),0) amount FROM sale_refund_lines l JOIN customer_returns r ON r.id=l.return_id AND r.business_id=l.business_id JOIN sale_payment_lines p ON p.id=l.payment_line_id AND p.business_id=l.business_id AND p.sale_id=r.sale_id WHERE r.business_id=? AND r.resolution='refund' AND r.refund_status='confirmed' AND r.refunded_at>=? AND r.refunded_at<? GROUP BY p.method",$refundParams);
    // Reclassify existing credit receipts, never add a second receipt.
    if(creditChequeCollectionReady($db)){
        $s=$db->prepare("SELECT COALESCE(SUM(p.amount_clp),0) FROM credit_cheque_collections l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id AND p.account_id=l.account_id WHERE l.business_id=? AND p.method='otro' AND p.advance_quote_id IS NULL AND ".$window('p.created_at'));
        $s->execute($p);$cheques=(int)$s->fetchColumn();$s->closeCursor();
        if($cheques>$result['otro']['credit_clp'])fail('Los cheques cobrados no concilian con los abonos.',409);
        if($cheques){$result['otro']['credit_clp']-=$cheques;$result['cheque']=['method'=>'cheque']+array_fill_keys($fields,0);$result['cheque']['credit_clp']=$cheques;}
    }
    foreach($result as &$r){$r['receipts_clp']=$r['immediate_clp']+$r['credit_clp']+$r['advances_clp'];$r['refunds_clp']=$r['refund_direct_clp']+$r['refund_credit_clp']+$r['refund_advances_clp'];$r['net_clp']=$r['receipts_clp']-$r['refunds_clp'];}unset($r);
    return array_values($result);
}
function titoMonthlyCollections(PDO $db,int $biz,array $w):array{
    $from=$w['from'];$to=$w['to'];
    $sum=static function(string $sql,array $p)use($db):int{$s=$db->prepare($sql);$s->execute($p);$n=(int)$s->fetchColumn();$s->closeCursor();return $n;};
    $range=static fn(string $c)=>"UNIX_TIMESTAMP($c)>=? AND UNIX_TIMESTAMP($c)<?";
    $sales=$sum('SELECT COALESCE(SUM(total_clp),0) FROM sales WHERE business_id=? AND '.$range('created_at'),[$biz,$from,$to]);
    $cash=$sum('SELECT COALESCE(SUM(s.total_clp),0) FROM sales s LEFT JOIN credit_accounts a ON a.sale_id=s.id AND a.business_id=s.business_id WHERE s.business_id=? AND a.id IS NULL AND '.$range('s.created_at'),[$biz,$from,$to]);
    $transferReady=bankTransferReady($db);
    $transferGuard=$transferReady?' AND NOT EXISTS(SELECT 1 FROM bank_transfer_allocations tr WHERE tr.business_id=p.business_id AND tr.payment_id=p.id)':'';
    $bankReceived=$transferReady?$sum('SELECT COALESCE(SUM(amount_clp),0) FROM bank_transfer_receipts WHERE business_id=? AND received_on>=? AND received_on<=?',array_merge([$biz],titoMonthlyTransferDates($from,$to))):0;
    $payments=$sum('SELECT COALESCE(SUM(p.amount_clp),0) FROM credit_payments p WHERE p.business_id=? AND p.advance_quote_id IS NULL AND '.$range('p.created_at').$transferGuard,[$biz,$from,$to])+$bankReceived;
    $advances=$sum("SELECT COALESCE(SUM(amount_clp),0) FROM quote_advance_movements WHERE business_id=? AND kind='receipt' AND ".$range('created_at'),[$biz,$from,$to]);
    $refundAdvances=$sum("SELECT COALESCE(SUM(amount_clp),0) FROM quote_advance_movements WHERE business_id=? AND kind='refund' AND ".$range('created_at'),[$biz,$from,$to]);
    $refundCredit=$sum('SELECT COALESCE(SUM(amount_clp),0) FROM credit_refunds WHERE business_id=? AND '.$range('created_at'),[$biz,$from,$to]);
    $refundDirect=$sum("SELECT COALESCE(SUM(amount_clp),0) FROM customer_returns WHERE business_id=? AND resolution='refund' AND refund_status='confirmed' AND refunded_at>=? AND refunded_at<?",[$biz,gmdate('Y-m-d H:i:s',$from),gmdate('Y-m-d H:i:s',$to)]);
    $methods=titoMonthlyPaymentMethods($db,$biz,$from,$to);
    foreach(['immediate_clp'=>$cash,'credit_clp'=>$payments,'advances_clp'=>$advances,'refund_advances_clp'=>$refundAdvances,'refund_credit_clp'=>$refundCredit,'refund_direct_clp'=>$refundDirect] as $field=>$expected){if(array_sum(array_column($methods,$field))!==$expected)fail('El desglose por medio de pago no coincide con el resumen.',409);}
    $opening=titoMonthlyPortfolio($db,$biz,$from,$w);
    $closing=titoMonthlyPortfolio($db,$biz,$to,$w);
    $indexedReceipts=$closing['indexed_received_cumulative_clp']-$opening['indexed_received_cumulative_clp'];
    if($indexedReceipts<0||$indexedReceipts>$payments)fail('Abonos UF del período inconsistentes.',409);
    return ['period'=>$w,'sales_original_clp'=>$sales,'immediate_declared_clp'=>$cash,'credit_receipts_clp'=>$payments,'bank_transfer_received_clp'=>$bankReceived,'indexed_credit_receipts_clp'=>$indexedReceipts,'fixed_credit_receipts_clp'=>$payments-$indexedReceipts,'advance_receipts_clp'=>$advances,'refunds_confirmed_clp'=>$refundAdvances+$refundCredit+$refundDirect,'net_declared_clp'=>$cash+$payments+$advances-$refundAdvances-$refundCredit-$refundDirect,'receivables_at_cutoff_clp'=>$closing['total_clp'],'opening_portfolio'=>array_diff_key($opening,['clients'=>true,'buckets'=>true]),'closing_portfolio'=>array_diff_key($closing,['clients'=>true,'buckets'=>true]),'buckets'=>$closing['buckets'],'clients'=>$closing['clients'],'payment_methods'=>$methods,'preview_only'=>true];
}
function registerMonthlyCollectionsRoutes(RouteCollectorProxy $group):void{
    $group->get('/reports/monthly-collections',static function(Request $request,Response $response):Response{
        $actor=adminOnly($request);$q=$request->getQueryParams();
        if(array_diff(array_keys($q),['month','closure_id'])||!is_string($q['month']??null))fail('Selecciona un mes.',422);
        $id=null;if(isset($q['closure_id'])){$id=filter_var($q['closure_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($id===false)fail('Versión inválida.',422);}
        $w=titoMonthlyWindow($q['month']);$db=db();$db->beginTransaction();try{
            originLockCompany($db,(int)$actor['business_id']);$result=monthlyClosureReport($db,(int)$actor['business_id'],$w,$id);
            $db->rollBack();return respond($response,$result);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
