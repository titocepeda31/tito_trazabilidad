<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/habitual_credit.php';
require_once __DIR__.'/../private/mixed_payments.php';
function mixedCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function mixedReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Plan inválido aceptado');}
$rows=[['method'=>'efectivo','amount_clp'=>100000],['method'=>'debito','amount_clp'=>150000,'reference'=>'DB-1'],['method'=>'tarjeta_credito','amount_clp'=>250000,'reference'=>'TC-1']];
$p=mixedPaymentPlan($rows,500000);
mixedCheck($p['cash_clp']===100000&&$p['noncash_clp']===400000&&$p['financed_clp']===0,'Solo efectivo corresponde a gaveta');
mixedCheck($p['by_method']['debito']===150000&&$p['by_method']['tarjeta_credito']===250000,'Distinguir débito y crédito tarjeta');
$p=mixedPaymentPlan(array_slice($rows,0,2),500000,250000);
mixedCheck($p['received_clp']===250000&&$p['financed_clp']===250000,'Crédito directo no cuenta como cobro');
mixedReject(fn()=>mixedPaymentPlan($rows,499999));
mixedReject(fn()=>mixedPaymentPlan($rows,500001));
mixedReject(fn()=>mixedPaymentPlan($rows,500000,1));
mixedReject(fn()=>mixedPaymentPlan([['method'=>'debito','amount_clp'=>100000]],500000,400000));
mixedReject(fn()=>mixedPaymentPlan([['method'=>'credito','amount_clp'=>100000]],500000,400000));
mixedReject(fn()=>mixedPaymentPlan([['method'=>'efectivo','amount_clp'=>0]],500000,500000));
mixedReject(fn()=>mixedPaymentPlan([['method'=>'efectivo','amount_clp'=>500000]],500000));
mixedReject(fn()=>mixedPaymentPlan([['method'=>'efectivo','amount_clp'=>1.5]],10,8));
mixedCheck(mixedPaymentPlan([['method'=>'transferencia','amount_clp'=>1,'reference'=>'0']],2,1)['lines'][0]['reference']==='0','Referencia 0 válida');
echo "OK pagos mixtos\n";

mixedReject(fn()=>mixedPaymentPlan([['method'=>'transferencia','amount_clp'=>30,'reference'=>'abc-001'],['method'=>'transferencia','amount_clp'=>70,'reference'=>'ABC-001']],100));
mixedReject(fn()=>mixedPaymentPlan([['method'=>'transferencia','amount_clp'=>30,'reference'=>'ABC 001'],['method'=>'efectivo','amount_clp'=>70]],100));
mixedCheck(mixedPaymentPlan([['method'=>'transferencia','amount_clp'=>30,'reference'=>'abc-001'],['method'=>'transferencia','amount_clp'=>70,'reference'=>'abc-002']],100)['lines'][0]['reference']==='ABC-001','Normalización sin bloquear importes iguales por sí solos');
