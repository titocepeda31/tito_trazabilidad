<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/habitual_credit.php';
require_once __DIR__.'/../private/mixed_refunds.php';
function refundCheck(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
function refundReject(callable $fn):void{try{$fn();}catch(HttpError $e){return;}throw new RuntimeException('Reembolso inválido aceptado');}
$p=[['id'=>1,'method'=>'efectivo','available_clp'=>100000],['id'=>2,'method'=>'debito','available_clp'=>150000],['id'=>3,'method'=>'tarjeta_credito','available_clp'=>250000]];
$lines=[['payment_line_id'=>2,'amount_clp'=>50000,'reference'=>'REV-2'],['payment_line_id'=>1,'amount_clp'=>100000]];
$r=mixedRefundPlan($lines,$p,150000);
refundCheck($r['cash_clp']===100000&&$r['lines'][0]['payment_line_id']===1,'Solo efectivo de pago original sale de gaveta, orden canónico');
refundCheck(mixedRefundPlan([['payment_line_id'=>3,'amount_clp'=>150000,'reference'=>'REV-3']],$p,150000)['cash_clp']===0,'Tarjeta no sale de gaveta');
refundReject(fn()=>mixedRefundPlan($lines,$p,150001));
refundReject(fn()=>mixedRefundPlan([['payment_line_id'=>1,'amount_clp'=>100001]],$p,100001));
refundReject(fn()=>mixedRefundPlan([['payment_line_id'=>999,'amount_clp'=>100000]],$p,100000));
refundReject(fn()=>mixedRefundPlan([['payment_line_id'=>1,'amount_clp'=>50000],['payment_line_id'=>1,'amount_clp'=>50000]],$p,100000));
refundReject(fn()=>mixedRefundPlan([['payment_line_id'=>2,'amount_clp'=>50000]],$p,50000));
$p[0]['available_clp']=20000;
refundReject(fn()=>mixedRefundPlan($lines,$p,150000));
echo "OK reembolsos por componente\n";
