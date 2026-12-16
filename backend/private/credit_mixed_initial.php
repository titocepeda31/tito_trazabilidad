<?php
declare(strict_types=1);
require_once __DIR__.'/mixed_payments.php';

function creditMixedPieReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_initial_payment_lines' AND COLUMN_NAME IN ('payment_id','business_id','account_id','line_number','instrument')");
    $ok=(int)$s->fetchColumn()===5;$s->closeCursor();return $ok;
}
function creditMixedPieParse(mixed $raw,int $pie):array{
    return mixedPaymentPlan($raw,$pie,0)['lines'];
}
function creditMixedPieUuid(string $rid,int $index):string{
    if($index===0)return $rid;
    $hex=hash('sha256','credit-pie-v1:'.$rid.':'.$index);
    return substr($hex,0,8).'-'.substr($hex,8,4).'-4'.substr($hex,13,3).'-8'.substr($hex,17,3).'-'.substr($hex,20,12);
}
function creditMixedPieStore(PDO $db,int $biz,int $uid,int $accountId,int $session,string $rid,array $plan):int{
    if(!$db->inTransaction())throw new RuntimeException('Pie mixto fuera de transacción.');
    if($session<=0)fail('Se requiere turno abierto.',409);
    $parts=creditMixedPieParse($plan['initial_payments'],$plan['initial_payment_clp']);
    foreach($parts as $p)if($p['method']==='transferencia')bankTransferAssertLegacyReceiptAvailable($db,$biz,$p['reference']);
    $pay=$db->prepare('INSERT INTO credit_payments(business_id,account_id,created_by,request_id,payload_hash,amount_clp,method,reference,cash_session_id) VALUES(?,?,?,?,?,?,?,?,?)');
    $link=$db->prepare('INSERT INTO credit_initial_payment_lines(payment_id,business_id,account_id,line_number,instrument) VALUES(?,?,?,?,?)');
    $anchor=0;
    foreach($parts as $i=>$p){
        $method=in_array($p['method'],['debito','tarjeta_credito'],true)?'tarjeta':$p['method'];
        $hash=hash('sha256',json_encode([$accountId,$i,$p],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        $pay->execute([$biz,$accountId,$uid,creditMixedPieUuid($rid,$i),$hash,$p['amount_clp'],$method,$p['reference'],$session]);
        $pid=(int)$db->lastInsertId();if(!$anchor)$anchor=$pid;
        $link->execute([$pid,$biz,$accountId,$i+1,$p['method']]);
        if($method==='efectivo')titoCashRegisterExternal($db,$biz,$uid,$session,'credit_payment',$pid,$p['amount_clp']);
    }
    return $anchor;
}
function creditMixedPieRead(PDO $db,int $biz,int $accountId):array{
    if(!creditMixedPieReady($db))return [];
    $s=$db->prepare('SELECT l.payment_id,l.line_number,l.instrument AS method,p.amount_clp,p.reference FROM credit_initial_payment_lines l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id AND p.account_id=l.account_id WHERE l.business_id=? AND l.account_id=? ORDER BY l.line_number');
    $s->execute([$biz,$accountId]);$rows=$s->fetchAll();$s->closeCursor();
    foreach($rows as &$r){$r['payment_id']=(int)$r['payment_id'];$r['amount_clp']=(int)$r['amount_clp'];}unset($r);return $rows;
}
function creditMixedPieAmount(array $parts,int $anchor,int $legacyAmount):int{
    if(!$parts)return $legacyAmount;
    if(count($parts)<2||$parts[0]['payment_id']!==$anchor)throw new RuntimeException('Vínculo del pie inicial inconsistente.');
    return array_sum(array_column($parts,'amount_clp'));
}
