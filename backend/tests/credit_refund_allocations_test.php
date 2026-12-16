<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/habitual_credit.php';
require_once __DIR__.'/../private/credit_refund_allocations.php';
function refundLinkReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Reembolso inválido aceptado');}
$p=['payment_id'=>8,'instrument'=>'debito','available_clp'=>30000];
$d=['mixed'=>true,'ready'=>true,'payments'=>[$p,['payment_id'=>9,'instrument'=>'efectivo','available_clp'=>10000]]];
if(creditRefundSelect($d,8,20000,40000,'tarjeta','REV-1')!==$p)throw new RuntimeException('Abono incorrecto');
refundLinkReject(fn()=>creditRefundSelect($d,8,30001,40000,'tarjeta','REV-1'));
refundLinkReject(fn()=>creditRefundSelect($d,8,20000,19999,'tarjeta','REV-1'));
refundLinkReject(fn()=>creditRefundSelect($d,8,20000,40000,'efectivo','REV-1'));
refundLinkReject(fn()=>creditRefundSelect($d,8,20000,40000,'tarjeta',null));
refundLinkReject(fn()=>creditRefundSelect($d,10,1,40000,'efectivo',null));
refundLinkReject(fn()=>creditRefundSelect($d,null,1,40000,'efectivo',null));
refundLinkReject(fn()=>creditRefundSelect(array_replace($d,['ready'=>false]),8,1,40000,'tarjeta','REV'));
if(creditRefundSelect($d,9,10000,40000,'efectivo',null)['payment_id']!==9)throw new RuntimeException('Efectivo inválido');
if(creditRefundSelect(['mixed'=>false,'ready'=>true,'payments'=>[]],null,1,1,'efectivo',null)!==null)throw new RuntimeException('Cambió flujo histórico');
echo "OK reembolso crédito vinculado\n";
