<?php
declare(strict_types=1);
require_once __DIR__.'/credit_mixed_initial.php';
require_once __DIR__.'/bank_transfers.php';
function creditRefundLinkReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_refund_payment_links' AND COLUMN_NAME IN ('refund_id','business_id','account_id','payment_id','instrument')");
    $ok=(int)$s->fetchColumn()===5;$s->closeCursor();return $ok;
}
function creditRefundIsMixed(PDO $db,int $biz,int $accountId):bool{
    if(creditMixedPieRead($db,$biz,$accountId))return true;
    // Fail closed if the plan anchor indicates a distributed pie but the links are missing.
    if(!creditPlanReady($db))return false;
    $s=$db->prepare('SELECT p.initial_payment_clp,c.amount_clp FROM credit_installment_plans p JOIN credit_payments c ON c.id=p.initial_payment_id AND c.business_id=p.business_id AND c.account_id=p.account_id WHERE p.business_id=? AND p.account_id=?');
    $s->execute([$biz,$accountId]);$row=$s->fetch();$s->closeCursor();
    return $row&&(int)$row['initial_payment_clp']!==(int)$row['amount_clp'];
}
function creditRefundDistribution(PDO $db,int $biz,int $accountId):array{
    if(!creditRefundIsMixed($db,$biz,$accountId))return ['mixed'=>false,'ready'=>true,'payments'=>[]];
    if(!creditMixedPieReady($db)||!creditRefundLinkReady($db))return ['mixed'=>true,'ready'=>false,'payments'=>[]];
    $s=$db->prepare('SELECT COUNT(*) FROM credit_refunds r LEFT JOIN credit_refund_payment_links l ON l.refund_id=r.id AND l.business_id=r.business_id AND l.account_id=r.account_id WHERE r.business_id=? AND r.account_id=? AND l.refund_id IS NULL');
    $s->execute([$biz,$accountId]);$unlinked=(int)$s->fetchColumn();$s->closeCursor();
    if($unlinked)return ['mixed'=>true,'ready'=>false,'payments'=>[]];
    $s=$db->prepare('SELECT p.id AS payment_id,p.amount_clp,p.reference,COALESCE(i.instrument,p.method) AS instrument,p.advance_quote_id,COALESCE((SELECT SUM(r.amount_clp) FROM credit_refund_payment_links l JOIN credit_refunds r ON r.id=l.refund_id AND r.business_id=l.business_id AND r.account_id=l.account_id WHERE l.business_id=p.business_id AND l.account_id=p.account_id AND l.payment_id=p.id),0) AS refunded_clp FROM credit_payments p LEFT JOIN credit_initial_payment_lines i ON i.payment_id=p.id AND i.business_id=p.business_id AND i.account_id=p.account_id WHERE p.business_id=? AND p.account_id=?'.bankTransferActivePaymentClause($db).' ORDER BY p.id');
    $s->execute([$biz,$accountId]);$rows=$s->fetchAll();$s->closeCursor();
    if(count(creditMixedPieRead($db,$biz,$accountId))<2)return ['mixed'=>true,'ready'=>false,'payments'=>[]];
    foreach($rows as &$row){
        if($row['advance_quote_id']!==null)return ['mixed'=>true,'ready'=>false,'payments'=>[]];
        $row['payment_id']=(int)$row['payment_id'];$row['amount_clp']=(int)$row['amount_clp'];$row['refunded_clp']=(int)$row['refunded_clp'];$row['available_clp']=$row['amount_clp']-$row['refunded_clp'];
        if($row['available_clp']<0)fail('Historial de reembolsos inconsistente.',409);
    }unset($row);
    return ['mixed'=>true,'ready'=>true,'payments'=>$rows];
}
function creditRefundSelect(array $distribution,?int $paymentId,int $amount,int $due,string $method,?string $ref):?array{
    if($amount<=0||$amount>$due)fail('El reembolso excede el saldo a favor del cliente.',409);
    if(!$distribution['mixed']){
        if($paymentId!==null)fail('Esta cuenta no usa reembolso por componente.',422);
        return null;
    }
    if(!$distribution['ready'])fail('Verifica SQL 096/097 y la trazabilidad de los abonos antes de reembolsar.',503);
    foreach($distribution['payments'] as $p){
        if($p['payment_id']!==$paymentId)continue;
        $instrument=$p['instrument'];$expected=in_array($instrument,['debito','tarjeta_credito'],true)?'tarjeta':$instrument;
        if($method!==$expected||$amount>$p['available_clp'])fail('El medio o importe no coincide con el abono original disponible.',409);
        if($method!=='efectivo'&&($ref===null||trim($ref)===''))fail('Indica la referencia del reembolso realizado.',422);
        return $p;
    }
    fail('Selecciona un abono original de esta cuenta.',422);
}
function creditRefundLinkStore(PDO $db,int $biz,int $accountId,int $refundId,array $p):void{
    if(!$db->inTransaction())throw new RuntimeException('Vínculo de reembolso fuera de transacción.');
    $s=$db->prepare('INSERT INTO credit_refund_payment_links(refund_id,business_id,account_id,payment_id,instrument) VALUES(?,?,?,?,?)');
    $s->execute([$refundId,$biz,$accountId,$p['payment_id'],$p['instrument']]);$s->closeCursor();
}

// One row per ledger movement; metadata joins never create a second cash flow.
function creditInstrumentSql(PDO $db,string $kind):array{
    if($kind==='payment'){
        $table='credit_payments';
        $join=creditMixedPieReady($db)?' LEFT JOIN credit_initial_payment_lines i ON i.payment_id=p.id AND i.business_id=p.business_id AND i.account_id=p.account_id':'';
    }elseif($kind==='refund'){
        $table='credit_refunds';
        $join=creditRefundLinkReady($db)?' LEFT JOIN credit_refund_payment_links i ON i.refund_id=p.id AND i.business_id=p.business_id AND i.account_id=p.account_id':'';
    }else throw new InvalidArgumentException('Libro desconocido.');
    return ['from'=>$table.' p'.$join,'method'=>$join?'COALESCE(i.instrument,p.method)':'p.method'];
}
