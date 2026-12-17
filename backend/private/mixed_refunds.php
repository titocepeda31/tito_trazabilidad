<?php
declare(strict_types=1);
require_once __DIR__.'/mixed_payments.php';

function mixedRefundReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_refund_lines' AND COLUMN_NAME IN ('id','business_id','return_id','payment_line_id','amount_clp','reference','created_by','created_at')");
    $ok=(int)$s->fetchColumn()===8;$s->closeCursor();return $ok;
}
function mixedRefundAvailable(PDO $db,int $biz,int $saleId,int $returnId):array{
    if(!mixedRefundReady($db))fail('Falta instalar SQL 095 para reembolsos mixtos.',503);
    $s=$db->prepare("SELECT p.id,p.method,p.amount_clp,p.reference,COALESCE((SELECT SUM(l.amount_clp) FROM sale_refund_lines l JOIN customer_returns r ON r.id=l.return_id AND r.business_id=l.business_id WHERE l.business_id=p.business_id AND l.payment_line_id=p.id AND r.sale_id=p.sale_id AND r.refund_status='confirmed' AND r.id<>?),0) AS refunded_clp FROM sale_payment_lines p WHERE p.business_id=? AND p.sale_id=? ORDER BY p.line_number");
    $s->execute([$returnId,$biz,$saleId]);$rows=$s->fetchAll();$s->closeCursor();
    foreach($rows as &$r){$r['id']=(int)$r['id'];$r['amount_clp']=(int)$r['amount_clp'];$r['refunded_clp']=(int)$r['refunded_clp'];$r['available_clp']=$r['amount_clp']-$r['refunded_clp'];if($r['available_clp']<0)fail('Historial de reembolso inconsistente.',409);}unset($r);
    return $rows;
}
function mixedRefundPlan(mixed $raw,array $available,int $total):array{
    if($total<=0||!is_array($raw)||!array_is_list($raw)||count($raw)<1||count($raw)>12)fail('Distribución de reembolso inválida.',422);
    $map=[];foreach($available as $p)$map[(int)$p['id']]=$p;
    $out=[];$sum=0;$cash=0;
    foreach($raw as $r){
        if(!is_array($r)||array_diff(array_keys($r),['payment_line_id','amount_clp','reference']))fail('Componente de reembolso inválido.',422);
        $id=titoCreditUnsigned($r['payment_line_id']??null,'pago original',1);
        if(!isset($map[$id])||isset($out[$id]))fail('Pago original repetido o ajeno a la venta.',422);
        $p=$map[$id];$amount=titoCreditUnsigned($r['amount_clp']??null,'reembolso',1);
        if($amount>(int)$p['available_clp']||$amount>$total-$sum)fail('El reembolso excede el importe disponible.',409);
        $ref=$r['reference']??null;
        if($ref!==null&&(!is_string($ref)||mb_strlen(trim($ref))>120))fail('Referencia inválida.',422);
        $ref=$ref===null||trim($ref)===''?null:trim($ref);
        if($p['method']!=='efectivo'&&$ref===null)fail('Indica comprobante del reembolso no efectivo.',422);
        $sum+=$amount;if($p['method']==='efectivo')$cash+=$amount;
        $out[$id]=['payment_line_id'=>$id,'amount_clp'=>$amount,'reference'=>$ref];
    }
    if($sum!==$total)fail('La suma de reembolsos debe coincidir con la devolución.',422);
    ksort($out,SORT_NUMERIC);return ['lines'=>array_values($out),'cash_clp'=>$cash];
}
function mixedRefundStored(PDO $db,int $biz,int $returnId):array{
    if(!mixedRefundReady($db))return [];
    $s=$db->prepare('SELECT l.id,l.payment_line_id,l.amount_clp,l.reference,p.method FROM sale_refund_lines l JOIN sale_payment_lines p ON p.id=l.payment_line_id AND p.business_id=l.business_id WHERE l.business_id=? AND l.return_id=? ORDER BY l.payment_line_id');
    $s->execute([$biz,$returnId]);$rows=$s->fetchAll();$s->closeCursor();foreach($rows as &$r){$r['id']=(int)$r['id'];$r['payment_line_id']=(int)$r['payment_line_id'];$r['amount_clp']=(int)$r['amount_clp'];}unset($r);return $rows;
}
function mixedRefundConfirm(PDO $db,array $admin,\Psr\Http\Message\ServerRequestInterface $request,array $r,mixed $raw):array{
    if(!$db->inTransaction())throw new RuntimeException('Reembolso sin transacción.');
    $biz=(int)$admin['business_id'];$uid=(int)$admin['id'];$id=(int)$r['id'];
    $plan=mixedRefundPlan($raw,mixedRefundAvailable($db,$biz,(int)$r['sale_id'],$id),(int)$r['amount_clp']);
    if($r['refund_status']==='confirmed'){
        $existing=array_map(static fn($l)=>['payment_line_id'=>$l['payment_line_id'],'amount_clp'=>$l['amount_clp'],'reference'=>$l['reference']],mixedRefundStored($db,$biz,$id));
        if($existing!==$plan['lines'])fail('Reembolso ya confirmado con otra distribución.',409);
        return ['already_recorded'=>true];
    }
    if($r['refund_status']!=='pending')fail('Estado de reembolso inválido.',409);
    $session=titoCashSessionForReceipt($db,$admin,$request);
    if($plan['cash_clp']>0&&$session===null)fail('Abre un turno para reembolsar efectivo.',409);
    $s=$db->prepare('INSERT INTO sale_refund_lines(business_id,return_id,payment_line_id,amount_clp,reference,created_by) VALUES(?,?,?,?,?,?)');
    foreach($plan['lines'] as $l)$s->execute([$biz,$id,$l['payment_line_id'],$l['amount_clp'],$l['reference'],$uid]);$s->closeCursor();
    $s=$db->prepare("UPDATE customer_returns SET refund_status='confirmed',refund_method='otro',refund_reference=NULL,refunded_by=?,refund_cash_session_id=?,refunded_at=UTC_TIMESTAMP() WHERE id=? AND business_id=? AND refund_status='pending'");
    $s->execute([$uid,$session,$id,$biz]);if($s->rowCount()!==1)fail('Estado de reembolso inválido.',409);
    if($plan['cash_clp']>0)titoCashRegisterExternal($db,$biz,$uid,$session,'customer_refund',$id,$plan['cash_clp']);
    return ['refund_status'=>'confirmed'];
}

/** A complete reversal at cash-sale level reuses the return ledger, not a
 * second stock mutation or a deletion of the historical sale. */
function mixedFullReturnCheck(array $payments,array $saleLines,array $already,array $wanted,int $saleTotal,int $refundTotal):void{
    if(count($payments)<2||!$saleLines||$already)fail('La devolución total mixta requiere una venta sin devoluciones previas.',409);
    if($saleTotal<=0||array_sum(array_column($payments,'amount_clp'))!==$saleTotal||$refundTotal!==$saleTotal)fail('Los cobros y el reembolso total no concilian con la venta.',409);
    if(count($wanted)!==count($saleLines))fail('Selecciona todas las líneas de la venta.',422);
    foreach($saleLines as $line){
        $id=(int)$line['id'];
        if(!isset($wanted[$id])||abs((float)$wanted[$id]-(float)$line['quantity'])>0.000001)fail('Selecciona la cantidad completa de cada producto.',422);
    }
}
