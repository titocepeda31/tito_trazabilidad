<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/dte_provider_preview.php';
function creditDteCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Forma de pago DTE incorrecta.');}
function creditDteReject(callable $fn):void{$ok=false;try{$fn();}catch(HttpError $e){$ok=true;}creditDteCheck($ok);}
$day='2026-11-28';$total=1190000;
foreach(['efectivo','transferencia','tarjeta'] as $method)creditDteCheck(dteInvoicePayment(['commercial_method'=>$method],$total,$day)===['FmaPago'=>1]);
$p=['commercial_method'=>'otro','credit_account_id'=>5,'due_date'=>'2026-12-28','credit_reference'=>['account_id'=>5,'mode'=>'CLP_FIXED','original_total_clp'=>$total,'due_date'=>'2026-12-28','unpaid_at_preview'=>true]];
creditDteCheck(dteInvoicePayment($p,$total,$day)===['FmaPago'=>2,'FchVenc'=>'2026-12-28']);
creditDteReject(fn()=>dteInvoicePayment($p,100000,$day));
creditDteReject(fn()=>dteInvoicePayment(array_replace($p,['credit_reference'=>null]),$total,$day));
creditDteReject(fn()=>dteInvoicePayment(array_replace($p,['due_date'=>'2026-11-28']),$total,$day));
creditDteReject(fn()=>dteInvoicePayment(array_replace($p,['credit_reference'=>array_replace($p['credit_reference'],['mode'=>'UF_INDEXED'])]),$total,$day));
creditDteReject(fn()=>dteInvoicePayment(array_replace($p,['credit_reference'=>array_replace($p['credit_reference'],['unpaid_at_preview'=>false])]),$total,$day));
echo "OK: forma de pago factura\n";
