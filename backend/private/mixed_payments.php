<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// RT-011: validación, persistencia transaccional y lectura de componentes.
function mixedPaymentPlan(mixed $raw,mixed $totalRaw,mixed $financedRaw=0,bool $previewOnly=false):array{
    $total=titoCreditUnsigned($totalRaw,'total',1);
    $financed=titoCreditUnsigned($financedRaw,'saldo financiado');
    if($financed>=$total)fail('El saldo financiado debe ser menor al total; usa crédito directo para financiar todo.',422);
    if(!is_array($raw)||!array_is_list($raw)||count($raw)<1||count($raw)>12)fail('Registra entre 1 y 12 componentes de pago.',422);
    $lines=[];$sum=0;$cash=0;$byMethod=[];$transferRefs=[];
    foreach($raw as $line){
        if(!is_array($line)||array_diff(array_keys($line),['method','amount_clp','reference']))fail('Componente de pago inválido.',422);
        $method=$line['method']??null;
        if(!in_array($method,['efectivo','transferencia','debito','tarjeta_credito','otro'],true))fail('Medio de pago inválido. El crédito directo es saldo financiado, no tarjeta.',422);
        $amount=titoCreditUnsigned($line['amount_clp']??null,'componente de pago',1);
        $reference=$line['reference']??null;
        if($reference!==null&&(!is_string($reference)||mb_strlen(trim($reference))>120))fail('Referencia de pago inválida.',422);
        $reference=$reference===null||trim($reference)===''?null:trim($reference);
        if(!$previewOnly&&$method!=='efectivo'&&$reference===null)fail('Indica la referencia de cada pago no efectivo.',422);
        if($method==='transferencia'&&$reference!==null){
            $key=strtoupper($reference);
            if(!preg_match('/^[A-Z0-9._:-]{1,120}$/D',$key))fail('Referencia bancaria inválida.',422);
            if(isset($transferRefs[$key]))fail('No repitas una transferencia en dos componentes: reúne su monto en una línea.',422);
            $transferRefs[$key]=true;$reference=$key;
        }
        if($sum>$total-$amount)fail('La suma de los pagos supera el total.',422);
        $sum+=$amount;if($method==='efectivo')$cash+=$amount;
        $byMethod[$method]=($byMethod[$method]??0)+$amount;
        $lines[]=['method'=>$method,'amount_clp'=>$amount,'reference'=>$reference];
    }
    if($sum+$financed!==$total)fail('Los pagos más el saldo financiado deben coincidir exactamente con el total.',422);
    if(count($lines)<2&&$financed===0)fail('Para un solo medio usa el flujo habitual de venta.',422);
    return ['total_clp'=>$total,'received_clp'=>$sum,'financed_clp'=>$financed,'cash_clp'=>$cash,'noncash_clp'=>$sum-$cash,'lines'=>$lines,'by_method'=>$byMethod];
}
// Fase 2: la ruta está cableada, pero no se habilita hasta que conciliación,
// reversas, DTE y las pruebas integradas estén completos. No usar un flag del cliente.
function mixedPaymentOperationalEnabled():bool{return false;} // otras combinaciones y pie mixto permanecen cerrados
// Únicamente piloto interno de contado CLP, por empresa y cerrado por defecto.
function mixedCashTransferPilotEnabled(int $biz):bool{return $biz>0&&getenv('TITO_MIXED_CASH_TRANSFER_QA_'.$biz)==='1';}
function mixedCashTransferPilotPlan(array $plan,bool $previewOnly=false):bool{
    if(($plan['financed_clp']??null)!==0)return false;
    $methods=[];foreach($plan['lines']??[] as $line){
        $method=$line['method']??null;
        if(!in_array($method,['efectivo','transferencia'],true)||(!$previewOnly&&$method==='transferencia'&&empty($line['reference'])))return false;
        $methods[$method]=true;
    }
    return isset($methods['efectivo'],$methods['transferencia']);
}
// Independent opt-in: an existing transfer pilot never enables cards automatically.
function mixedCashCardPilotEnabled(int $biz):bool{return $biz>0&&getenv('TITO_MIXED_CASH_CARD_QA_'.$biz)==='1';}
function mixedCashCardPilotPlan(array $plan,bool $previewOnly=false):bool{
    if(($plan['financed_clp']??null)!==0)return false;
    $methods=[];foreach($plan['lines']??[] as $line){
        $method=$line['method']??null;
        if(!in_array($method,['efectivo','debito','tarjeta_credito'],true)||(!$previewOnly&&$method!=='efectivo'&&empty($line['reference'])))return false;
        $methods[$method]=true;
    }
    return count($methods)===2&&isset($methods['efectivo'])&&(isset($methods['debito'])||isset($methods['tarjeta_credito']));
}
function mixedPaymentPilotAllowed(int $biz,array $plan,bool $previewOnly=false):bool{
    return (mixedCashTransferPilotEnabled($biz)&&mixedCashTransferPilotPlan($plan,$previewOnly))||(mixedCashCardPilotEnabled($biz)&&mixedCashCardPilotPlan($plan,$previewOnly));
}
function mixedPaymentReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_payment_lines' AND COLUMN_NAME IN ('id','business_id','sale_id','line_number','method','amount_clp','reference','created_by','created_at')");
    $ok=(int)$s->fetchColumn()===9;$s->closeCursor();return $ok;
}
function mixedPaymentConfirmPlan(array $plan,int $serverTotal):array{
    // Revalidar contra el total calculado con precios/stock bloqueados en la venta.
    if($plan['total_clp']!==$serverTotal)fail('Cambió el total de la venta. Revisa los componentes de pago.',409);
    return mixedPaymentPlan($plan['lines'],$serverTotal,0);
}
function mixedPaymentStore(PDO $db,int $biz,int $uid,int $saleId,?int $cashSessionId,string $requestId,int $serverTotal,array $plan):void{
    if(!$db->inTransaction())throw new RuntimeException('Pago mixto fuera de transacción.');
    if($cashSessionId===null||$cashSessionId<=0)fail('Abre un turno de caja antes de confirmar pagos mixtos.',409);
    $plan=mixedPaymentConfirmPlan($plan,$serverTotal);
    if($plan['cash_clp']>100000000000)fail('Efectivo fuera de rango de caja.',422);
    $s=$db->prepare('SELECT id FROM sales WHERE business_id=? AND id=? AND sold_by=? AND cash_session_id=? AND total_clp=? AND status=\'completed\' AND payment_method=\'otro\' FOR UPDATE');
    $s->execute([$biz,$saleId,$uid,$cashSessionId,$serverTotal]);$found=$s->fetchColumn();$s->closeCursor();
    if(!$found)throw new RuntimeException('Venta mixta no coincide con su turno o importe.');
    bankTransferAssertLegacyBatchAvailable($db,$biz,$plan['lines']);
    $s=$db->prepare('INSERT INTO sale_payment_lines(business_id,sale_id,line_number,method,amount_clp,reference,created_by) VALUES(?,?,?,?,?,?,?)');
    foreach($plan['lines'] as $i=>$line)$s->execute([$biz,$saleId,$i+1,$line['method'],$line['amount_clp'],$line['reference'],$uid]);
    $s->closeCursor();
    // Un único movimiento por venta, incluso si se ingresaron varias líneas de efectivo.
    if($plan['cash_clp']>0)titoCashRegisterSale($db,$biz,$uid,$cashSessionId,$saleId,$requestId,$plan['cash_clp'],'efectivo');
}
function mixedPaymentLines(PDO $db,int $biz,int $saleId):array{
    if(!mixedPaymentReady($db))return [];
    $s=$db->prepare('SELECT id,line_number,method,amount_clp,reference,created_at FROM sale_payment_lines WHERE business_id=? AND sale_id=? ORDER BY line_number');
    $s->execute([$biz,$saleId]);$rows=$s->fetchAll();$s->closeCursor();
    foreach($rows as &$r){$r['id']=(int)$r['id'];$r['line_number']=(int)$r['line_number'];$r['amount_clp']=(int)$r['amount_clp'];}unset($r);
    return $rows;
}
function mixedPaymentCashMethodTotals(PDO $db,int $biz,int $sessionId):array{
    if(!mixedPaymentReady($db)){
        $sql='SELECT s.payment_method,COUNT(*) AS n,COALESCE(SUM(s.total_clp),0) AS total FROM sales s WHERE s.business_id=? AND s.cash_session_id=? GROUP BY s.payment_method';$params=[$biz,$sessionId];
    }else{
        // El marcador legacy "otro" no se suma junto con los componentes.
        // Una venta con varios medios aparece una vez por cada medio; n no es aditivo.
        $sql="SELECT x.payment_method,COUNT(DISTINCT x.sale_id) AS n,COALESCE(SUM(x.amount),0) AS total FROM (
            SELECT s.id AS sale_id,s.payment_method,s.total_clp AS amount FROM sales s WHERE s.business_id=? AND s.cash_session_id=? AND NOT EXISTS(SELECT 1 FROM sale_payment_lines p WHERE p.business_id=s.business_id AND p.sale_id=s.id)
            UNION ALL
            SELECT s.id,p.method,p.amount_clp FROM sale_payment_lines p JOIN sales s ON s.id=p.sale_id AND s.business_id=p.business_id WHERE s.business_id=? AND s.cash_session_id=?
        ) x GROUP BY x.payment_method";
        $params=[$biz,$sessionId,$biz,$sessionId];
    }
    $s=$db->prepare($sql);$s->execute($params);$rows=$s->fetchAll();$s->closeCursor();return $rows;
}
// Solo la vista previa usa referencias opcionales. El plan ya validado permite
// reutilizar las comprobaciones de cuotas sin relajar el parser de crédito real.
function mixedPaymentPreviewCalendar(array $plan,mixed $rows,string $today):array{
    $multiple=count($plan['lines'])>1;
    $method=$multiple?'mixto':$plan['lines'][0]['method'];
    if(in_array($method,['debito','tarjeta_credito'],true))$method='tarjeta';
    $calendar=['initial_payment_clp'=>$plan['received_clp'],'initial_payment_method'=>$method,
        'initial_payment_reference'=>$multiple?null:$plan['lines'][0]['reference'],
        'installments'=>creditPlanParseSchedule($rows)];
    if($multiple)$calendar['initial_payments']=$plan['lines'];
    creditPlanCheck($calendar,$plan['total_clp'],$today);
    return $calendar;
}
function registerMixedPaymentPreviewRoutes(RouteCollectorProxy $group):void{
    $group->post('/sales/mixed-payment-preview',static function(Request $request,Response $response):Response{
        $actor=$request->getAttribute('currentUser');
        if(!is_array($actor)||!in_array($actor['role']??null,['admin','cashier'],true))fail('Sin permisos.',403);
        $b=requestBody($request);
        if(array_diff(array_keys($b),['total_clp','payments','financed_clp','installments']))fail('Campos de distribución no permitidos.',422);
        $plan=mixedPaymentPlan($b['payments']??null,$b['total_clp']??null,$b['financed_clp']??0,true);
        $calendar=null;
        if(array_key_exists('installments',$b)){
            if($plan['financed_clp']<=0)fail('Solo el saldo financiado lleva cuotas.',422);
            titoStaffRequire($request,'can_sell_credit');
            $calendar=mixedPaymentPreviewCalendar($plan,$b['installments'],quoteToday());
        }
        $ready=mixedPaymentReady(db());$biz=(int)$actor['business_id'];
        $pilot=$ready&&mixedPaymentPilotAllowed($biz,$plan);
        // A draft authorizes no sale. Final routes still use strict checks.
        $draftAllowed=$ready&&mixedPaymentPilotAllowed($biz,$plan,true);
        return respond($response->withHeader('Cache-Control','no-store'),['preview_only'=>true,'sale_enabled'=>false,'cash_transfer_review_enabled'=>$pilot&&mixedCashTransferPilotPlan($plan),'mixed_review_enabled'=>$pilot,'mixed_draft_allowed'=>$draftAllowed,'plan'=>$plan,'calendar'=>$calendar]);
    });
}
