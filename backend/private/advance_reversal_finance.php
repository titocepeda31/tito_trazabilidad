<?php
declare(strict_types=1);

/** Development estimate only. Never records money, commission or DTE.
 * Integer-only proportional rounding avoids overflow and residual pesos.
 */
function advanceFinanceClp(mixed $n):int{
    if(is_string($n)&&preg_match('/^[0-9]{1,13}$/D',$n))$n=(int)$n;
    if(!is_int($n)||$n<0||$n>1000000000000)throw new InvalidArgumentException('Importe histórico fuera de rango.');
    return $n;
}
function advanceFinanceShare(int $total,int $part,int $whole):int{
    advanceFinanceClp($total);advanceQuantity($part);advanceQuantity($whole);
    if(!$whole||$part>$whole)throw new InvalidArgumentException('Proporción inválida.');
    // Binary accumulation of quotient/remainder of total * part / whole.
    // Each remainder is < whole and each quotient <= total.
    $q=0;$r=0;$xq=intdiv($total,$whole);$xr=$total%$whole;$n=$part;
    while($n>0){
        if($n%2===1){
            $q+=$xq;$r+=$xr;
            if($r>=$whole){$q++;$r-=$whole;}
        }
        $n=intdiv($n,2);
        if(!$n)break;
        $xq*=2;$xr*=2;
        if($xr>=$whole){$xq++;$xr-=$whole;}
    }
    return $q+($r*2>=$whole?1:0);
}
function advanceFinanceEstimate(array $balances,array $original,array $lines,int $saleTotal):array{
    advanceFinanceClp($saleTotal);
    if(!$balances||count($balances)!==count($original)||!$lines)throw new InvalidArgumentException('Detalle financiero incompleto.');
    $sum=0;$taken=[];
    foreach($balances as $id=>$b){
        if(!isset($original[$id])||$original[$id]['sold']!==$b['sold'])throw new InvalidArgumentException('Cantidad histórica inconsistente.');
        $subtotal=advanceFinanceClp($original[$id]['subtotal_clp']);
        $sum=advanceFinanceClp($sum+$subtotal);
        $taken[$id]=advanceQuantity($b['cancelled']+$b['returned']);
        if($taken[$id]>$b['sold'])throw new InvalidArgumentException('Reversión histórica inconsistente.');
    }
    if($sum!==$saleTotal)throw new InvalidArgumentException('Total de venta no coincide con sus líneas.');
    $out=[];$total=0;$cancel=0;$return=0;
    foreach($lines as $l){
        $id=$l['sale_item_id'];
        if(!isset($balances[$id]))throw new InvalidArgumentException('Línea financiera ajena a la venta.');
        $a=$l['cancel_milli'];$b=$l['return_milli'];
        advanceQuantity($a);advanceQuantity($b);
        if(($a>0)==($b>0))throw new InvalidArgumentException('Reversión financiera inválida.');
        $sold=$balances[$id]['sold'];$subtotal=advanceFinanceClp($original[$id]['subtotal_clp']);
        $before=$taken[$id];$after=advanceQuantity($before+$a+$b);
        $amount=advanceFinanceShare($subtotal,$after,$sold)-advanceFinanceShare($subtotal,$before,$sold);
        $taken[$id]=$after;$total=advanceFinanceClp($total+$amount);
        if($a>0)$cancel+=$amount;else $return+=$amount;
        $out[]=['sale_item_id'=>$id,'dispatch_id'=>$l['dispatch_id'],'estimated_gross_clp'=>$amount];
    }
    return ['available'=>true,'scope'=>'original_gross_estimate_only','sale_total_clp'=>$saleTotal,
        'estimated_gross_clp'=>$total,'estimated_cancellation_clp'=>$cancel,'estimated_return_clp'=>$return,
        'lines'=>$out,'refund_confirmed'=>false,'fiscal_confirmed'=>false,'commission_confirmed'=>false];
}
function advanceFinancePreview(PDO $db,int $biz,int $sale,array $context,array $snapshot):array{
    if(!$db->inTransaction())throw new RuntimeException('Requiere transacción.');
    $q=$db->prepare("SELECT total_clp FROM sales WHERE business_id=? AND id=? AND status='completed' FOR UPDATE");
    $q->execute([$biz,$sale]);$total=$q->fetchColumn();$q->closeCursor();
    if($total===false)fail('Venta financiera no encontrada.',409);
    $q=$db->prepare('SELECT i.id,i.quantity,i.subtotal_clp FROM sale_items i JOIN sales s ON s.id=i.sale_id AND s.business_id=? WHERE i.sale_id=? ORDER BY i.id FOR UPDATE');
    $q->execute([$biz,$sale]);$original=[];
    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row)$original[(int)$row['id']]=['sold'=>advanceMilli($row['quantity']),'subtotal_clp'=>$row['subtotal_clp']];
    $q->closeCursor();
    try{return advanceFinanceEstimate($context['balances'],$original,$snapshot['lines'],advanceFinanceClp($total));}
    catch(InvalidArgumentException $e){return ['available'=>false,'reason'=>'Importes históricos no conciliados. Requiere revisión financiera.','refund_confirmed'=>false,'fiscal_confirmed'=>false,'commission_confirmed'=>false];}
}
