<?php
declare(strict_types=1);
// Metadata of cleared cheques only; the credit_payments ledger is authoritative.
function creditChequeCollectionReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_cheque_collections' AND COLUMN_NAME IN ('cheque_id','business_id','account_id','payment_id','collected_by','collected_at')");
    $ok=(int)$s->fetchColumn()===6;$s->closeCursor();return $ok;
}
function creditChequeCollectionCheck(string $status,int $amount,int $balance,?string $ref,bool $confirmed):void{
    if($status!=='deposited'||!$confirmed)fail('Confirma que el banco abonó efectivamente el cheque depositado.',409);
    if($ref===null||trim($ref)==='')fail('Indica la referencia bancaria del cobro.',422);
    if($amount<=0||$balance<$amount)fail('El importe del cheque supera el saldo pendiente. No se registra un abono parcial ni un excedente automático.',409);
}
function creditChequeCollectionStore(PDO $db,int $biz,int $uid,int $id,array $cheque,int $balance,string $rid,string $hash,?string $ref):int{
    if(!$db->inTransaction())throw new RuntimeException('Cobro de cheque fuera de transacción.');
    if(!creditChequeCollectionReady($db))fail('Instala SQL 099.',503);
    $account=(int)$cheque['account_id'];$amount=(int)$cheque['amount_clp'];
    creditChequeCollectionCheck($cheque['status'],$amount,$balance,$ref,true);
    bankTransferAssertLegacyReceiptAvailable($db,$biz,$ref);
    $s=$db->prepare('SELECT id FROM credit_payments WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetchColumn();$s->closeCursor();if($prior)fail('Identificador ya utilizado en otro abono.',409);
    $s=$db->prepare("INSERT INTO credit_payments(business_id,account_id,created_by,request_id,payload_hash,amount_clp,method,reference,cash_session_id) VALUES(?,?,?,?,?,?,'otro',?,NULL)");
    $s->execute([$biz,$account,$uid,$rid,$hash,$amount,$ref]);$payment=(int)$db->lastInsertId();$s->closeCursor();
    $s=$db->prepare('INSERT INTO credit_cheque_collections(cheque_id,business_id,account_id,payment_id,collected_by) VALUES(?,?,?,?,?)');$s->execute([$id,$biz,$account,$payment,$uid]);$s->closeCursor();
    return $payment;
}
