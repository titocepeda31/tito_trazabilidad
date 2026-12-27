<?php
declare(strict_types=1);

/** Test-only reconciliation. A confirmed NC is evidence, never a second payment. */
function advanceRefundNote(PDO $db,int $biz,int $sale,int $return,int $amount):?array{
    $r=dteOne($db,'SELECT id FROM dte_sale_test_attempts WHERE business_id=? AND sale_id=? AND source_key=?',[$biz,$sale,'return:'.$return]);
    if(!$r)return null;
    $a=dteSaleTestAttempt($db,$biz,(int)$r['id']);
    if($a['status']!=='provider_confirmed'||!$a['xml_bytes'])return null;
    if(!hash_equals((string)$a['xml_sha256'],hash('sha256',$a['xml_bytes'])))fail('Huella de NC inconsistente.',409);
    $o=dteOne($db,'SELECT id FROM dte_sale_test_attempts WHERE business_id=? AND sale_id=? AND source_key=? AND document_type=33',[$biz,$sale,'sale:'.$sale]);
    $s=json_decode($a['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    if(!$o||!(int)$a['folio']||(int)$a['document_type']!==61||(int)$a['reference_id']!==(int)$o['id']||($s['source_kind']??null)!=='customer_return'||(int)($s['source_id']??0)!==$return||(int)($s['totals']['total_clp']??0)!==$amount||dteLabOrigin($a)['total']!==$amount)fail('NC no corresponde a la devolución.',409);
    $original=dteSaleTestAttempt($db,$biz,(int)$o['id']);
    if($original['status']!=='provider_confirmed'||!$original['xml_bytes']||!hash_equals((string)$original['xml_sha256'],hash('sha256',$original['xml_bytes']))||(int)($s['reference']['folio']??0)!==(int)$original['folio'])fail('Factura original no conciliada.',409);
    dteLabCheckXml($original,$original['xml_bytes']);dteLabCheckXml($a,$a['xml_bytes']);
    return ['id'=>(int)$a['id'],'folio'=>(int)$a['folio']];
}

/** Refund ledger is shared with caja/bank reporting, with no inferred funds. */
function advanceConfirmedRefundEvidence(PDO $db,int $biz,array $r):void{
    $id=(int)$r['id'];$sale=(int)$r['sale_id'];$amount=(int)$r['amount_clp'];$method=$r['refund_method'];
    $s=dteOne($db,'SELECT payment_method FROM sales WHERE business_id=? AND id=?',[$biz,$sale]);
    if(!$s||$method!==$s['payment_method']||!in_array($method,['efectivo','transferencia'],true)||!$r['refund_cash_session_id']||!$r['refunded_by']||!$r['refunded_at'])fail('Reembolso de QA sin origen conciliado.',409);
    $rows=advanceReversalRows($db,"SELECT cash_session_id,amount_delta_clp,actor_id FROM cash_movements WHERE business_id=? AND movement_type='customer_refund' AND source_customer_return_id=?",[$biz,$id]);
    if($method==='efectivo'){
        if(count($rows)!==1||(int)$rows[0]['cash_session_id']!==(int)$r['refund_cash_session_id']||(int)$rows[0]['actor_id']!==(int)$r['refunded_by']||(int)$rows[0]['amount_delta_clp']!==-$amount)fail('Movimiento de caja no concilia con reembolso.',409);
    }elseif($rows||!$r['refund_reference'])fail('Reembolso por transferencia inconsistente.',409);
    if(!advanceRefundNote($db,$biz,$sale,$id,$amount))fail('Falta NC conciliada del reembolso.',409);
}
function advanceRefundStatus(PDO $db,int $biz,int $sale,int $return):array{
    if(!advanceCommercialReturn($db,$biz,$sale,$return))fail('Reversión QA no encontrada.',404);
    $r=dteOne($db,'SELECT r.*,s.payment_method,s.warehouse_id FROM customer_returns r JOIN sales s ON s.id=r.sale_id AND s.business_id=r.business_id WHERE r.business_id=? AND r.sale_id=? AND r.id=?',[$biz,$sale,$return]);
    if(!$r)fail('Reembolso no encontrado.',404);
    $note=advanceRefundNote($db,$biz,$sale,$return,(int)$r['amount_clp']);
    return ['return_id'=>$return,'amount_clp'=>(int)$r['amount_clp'],'method'=>$r['payment_method'],'refund_status'=>$r['refund_status'],'refund_reference'=>$r['refund_reference'],'note'=>$note,'warehouse_id'=>(int)$r['warehouse_id']];
}
function advanceConfirmRefundQa(PDO $db,array $actor,int $sale,int $return,array $body,\Psr\Http\Message\ServerRequestInterface $request):array{
    if(!advanceCommercialActorAllowed($actor))fail('Reembolso disponible solo para administrador QA.',403);
    if(array_diff(array_keys($body),['method','reference','confirmed_qa_only'])||($body['confirmed_qa_only']??null)!==true||!in_array($body['method']??null,['efectivo','transferencia'],true)||!is_string($body['reference']??''))fail('Confirma el reembolso de prueba.',422);
    $method=$body['method'];$ref=$method==='transferencia'?bankTransferRequiredReference($body['reference']??null):null;
    if($method==='efectivo'&&trim($body['reference']??'')!=='')fail('No ingreses referencia bancaria para efectivo.',422);
    $biz=(int)$actor['business_id'];$uid=(int)$actor['id'];
    $db->beginTransaction();try{
        originLockCompany($db,$biz);
        advanceReversalContext($db,$biz,$sale);
        if(dteOriginalSummary($db,$biz,$sale)||dteCommercialAttempt($db,$biz,$sale))fail('Venta con antecedente tributario comercial; QA bloqueado.',409);
        $status=advanceRefundStatus($db,$biz,$sale,$return);
        if($method!==$status['method']||!$status['note'])fail('Requiere el medio original y NC de prueba conciliada.',409);
        if($status['refund_status']==='confirmed'){
            if($status['refund_reference']!==$ref)fail('Reembolso ya registrado con otra referencia.',409);
            $db->commit();return $status+['already_recorded'=>true];
        }
        if($status['refund_status']!=='pending')fail('Estado de reembolso inválido.',409);
        $s=dteOne($db,'SELECT total_clp,cash_session_id FROM sales WHERE business_id=? AND id=? FOR UPDATE',[$biz,$sale]);
        $amount=$status['amount_clp'];$paid=(int)$s['total_clp'];
        if(!$s['cash_session_id']||$amount<1||$amount>$paid)fail('Venta sin cobro original registrado en turno.',409);
        if(mixedPaymentLines($db,$biz,$sale))fail('Reembolso mixto no habilitado para anticipos.',409);
        if($method==='efectivo'){
            $cash=advanceReversalRows($db,"SELECT amount_delta_clp,cash_session_id FROM cash_movements WHERE business_id=? AND source_sale_id=? AND movement_type='cash_sale' FOR UPDATE",[$biz,$sale]);
            if(count($cash)!==1||(int)$cash[0]['amount_delta_clp']!==$paid||(int)$cash[0]['cash_session_id']!==(int)$s['cash_session_id'])fail('Cobro original de efectivo no conciliado.',409);
        }else{
            if(!bankTransferReady($db)||!dteOne($db,'SELECT sale_id FROM bank_transfer_sale_references WHERE business_id=? AND sale_id=?',[$biz,$sale]))fail('Falta referencia original de transferencia.',409);
            bankTransferAssertNoHistoricalReference($db,$biz,$ref);
            if(dteOne($db,'SELECT id FROM bank_transfer_receipts WHERE business_id=? AND bank_reference=?',[$biz,$ref])||dteOne($db,"SELECT id FROM customer_returns WHERE business_id=? AND refund_status='confirmed' AND UPPER(TRIM(refund_reference))=? AND id<>?",[$biz,$ref,$return]))fail('Referencia de reembolso ya utilizada.',409);
            foreach([
                "SELECT id FROM quote_advance_movements WHERE business_id=? AND kind='refund' AND method='transferencia' AND UPPER(TRIM(reference))=?",
                "SELECT id FROM credit_refunds WHERE business_id=? AND UPPER(TRIM(reference))=?",
                "SELECT id FROM sale_refund_lines WHERE business_id=? AND UPPER(TRIM(reference))=?"
            ] as $sql)if(dteOne($db,$sql,[$biz,$ref]))fail('Referencia de reembolso ya utilizada.',409);
        }
        $sum=dteOne($db,"SELECT COALESCE(SUM(amount_clp),0) AS total FROM customer_returns WHERE business_id=? AND sale_id=? AND refund_status='confirmed'",[$biz,$sale]);
        if((int)$sum['total']+$amount>$paid)fail('El reembolso supera el cobro original.',409);
        $warehouse=titoSaleLocation($db,$actor,$status['warehouse_id'],true,$request);
        $session=titoCashSessionForSale($db,$actor,$warehouse,$request);
        if($session===null)fail('Abre un turno para el reembolso QA.',409);
        $q=$db->prepare("UPDATE customer_returns SET refund_status='confirmed',refund_method=?,refund_reference=?,refunded_by=?,refund_cash_session_id=?,refunded_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND refund_status='pending'");
        $q->execute([$method,$ref,$uid,$session,$biz,$return]);if($q->rowCount()!==1)fail('Estado de reembolso modificado.',409);
        if($method==='efectivo')titoCashRegisterExternal($db,$biz,$uid,$session,'customer_refund',$return,$amount);
        advanceReversalContext($db,$biz,$sale);
        $result=advanceRefundStatus($db,$biz,$sale,$return);$db->commit();return $result+['already_recorded'=>false];
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
