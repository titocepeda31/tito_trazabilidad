<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// RT-011 fase 1: validación de distribución declarada, sin confirmar venta.
function mixedPaymentPlan(mixed $raw,mixed $totalRaw,mixed $financedRaw=0):array{
    $total=titoCreditUnsigned($totalRaw,'total',1);
    $financed=titoCreditUnsigned($financedRaw,'saldo financiado');
    if($financed>=$total)fail('El saldo financiado debe ser menor al total; usa crédito directo para financiar todo.',422);
    if(!is_array($raw)||!array_is_list($raw)||count($raw)<1||count($raw)>12)fail('Registra entre 1 y 12 componentes de pago.',422);
    $lines=[];$sum=0;$cash=0;$byMethod=[];
    foreach($raw as $line){
        if(!is_array($line)||array_diff(array_keys($line),['method','amount_clp','reference']))fail('Componente de pago inválido.',422);
        $method=$line['method']??null;
        if(!in_array($method,['efectivo','transferencia','debito','tarjeta_credito','otro'],true))fail('Medio de pago inválido. El crédito directo es saldo financiado, no tarjeta.',422);
        $amount=titoCreditUnsigned($line['amount_clp']??null,'componente de pago',1);
        $reference=$line['reference']??null;
        if($reference!==null&&(!is_string($reference)||mb_strlen(trim($reference))>120))fail('Referencia de pago inválida.',422);
        $reference=$reference===null||trim($reference)===''?null:trim($reference);
        if($method!=='efectivo'&&$reference===null)fail('Indica la referencia de cada pago no efectivo.',422);
        if($sum>$total-$amount)fail('La suma de los pagos supera el total.',422);
        $sum+=$amount;if($method==='efectivo')$cash+=$amount;
        $byMethod[$method]=($byMethod[$method]??0)+$amount;
        $lines[]=['method'=>$method,'amount_clp'=>$amount,'reference'=>$reference];
    }
    if($sum+$financed!==$total)fail('Los pagos más el saldo financiado deben coincidir exactamente con el total.',422);
    if(count($lines)<2&&$financed===0)fail('Para un solo medio usa el flujo habitual de venta.',422);
    return ['total_clp'=>$total,'received_clp'=>$sum,'financed_clp'=>$financed,'cash_clp'=>$cash,'noncash_clp'=>$sum-$cash,'lines'=>$lines,'by_method'=>$byMethod];
}
function registerMixedPaymentPreviewRoutes(RouteCollectorProxy $group):void{
    $group->post('/sales/mixed-payment-preview',static function(Request $request,Response $response):Response{
        $actor=$request->getAttribute('currentUser');
        if(!is_array($actor)||!in_array($actor['role']??null,['admin','cashier'],true))fail('Sin permisos.',403);
        $b=requestBody($request);
        if(array_diff(array_keys($b),['total_clp','payments','financed_clp']))fail('Campos de distribución no permitidos.',422);
        $plan=mixedPaymentPlan($b['payments']??null,$b['total_clp']??null,$b['financed_clp']??0);
        return respond($response->withHeader('Cache-Control','no-store'),['preview_only'=>true,'sale_enabled'=>false,'plan'=>$plan]);
    });
}
