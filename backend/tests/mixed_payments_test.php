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

$sample=[['method'=>'efectivo','amount_clp'=>180000],['method'=>'debito','amount_clp'=>200000]];
$preview=mixedPaymentPlan($sample,380000,0,true);
mixedCheck($preview['cash_clp']===180000&&$preview['noncash_clp']===200000&&$preview['lines'][1]['reference']===null,'Vista previa sin referencia');
mixedReject(fn()=>mixedPaymentPlan($sample,380000));
foreach(['transferencia','tarjeta_credito','otro'] as $method){
    $alternative=[$sample[0],['method'=>$method,'amount_clp'=>200000,'reference'=>'  ']];
    mixedCheck(mixedPaymentPlan($alternative,380000,0,true)['lines'][1]['reference']===null,'Referencia opcional en vista previa');
}
mixedReject(fn()=>mixedPaymentPlan([['method'=>'transferencia','amount_clp'=>30,'reference'=>'abc-001'],['method'=>'transferencia','amount_clp'=>70,'reference'=>'ABC-001']],100,0,true));
mixedReject(fn()=>mixedPaymentPlan([['method'=>'transferencia','amount_clp'=>30,'reference'=>'ABC 001'],['method'=>'efectivo','amount_clp'=>70]],100,0,true));
mixedReject(fn()=>mixedPaymentPlan($sample,380001,0,true));
mixedReject(fn()=>mixedPaymentPlan($sample,379999,0,true));
$preview=mixedPaymentPlan($sample,400000,20000,true);
$schedule=[['due_on'=>'2027-01-15','amount_clp'=>20000]];
$calendar=mixedPaymentPreviewCalendar($preview,$schedule,'2026-12-19');
mixedCheck($calendar['initial_payments'][1]['reference']===null&&$calendar['installments']===$schedule,'Calendario de vista previa sin referencia');
mixedReject(fn()=>mixedPaymentPreviewCalendar($preview,[['due_on'=>'2027-01-15','amount_clp'=>19999]],'2026-12-19'));
mixedReject(fn()=>mixedPaymentPreviewCalendar($preview,[['due_on'=>'2026-12-18','amount_clp'=>20000]],'2026-12-19'));
mixedCheck(mixedPaymentOperationalEnabled()===false,'No habilitar ventas reales desde la vista previa');

// Piloto: no habilitar por defecto, ni mezclar empresas ni financiar.
putenv('TITO_MIXED_CASH_TRANSFER_QA_901');putenv('TITO_MIXED_CASH_TRANSFER_QA_902');
mixedCheck(!mixedCashTransferPilotEnabled(901),'Cerrado por defecto');
putenv('TITO_MIXED_CASH_TRANSFER_QA_901=1');
mixedCheck(mixedCashTransferPilotEnabled(901)&&!mixedCashTransferPilotEnabled(902),'Aislamiento por empresa');
$cashBank=mixedPaymentPlan([['method'=>'efectivo','amount_clp'=>30],['method'=>'transferencia','amount_clp'=>70,'reference'=>'QA-1']],100);
mixedCheck(mixedCashTransferPilotPlan($cashBank),'Contado efectivo/transferencia');
mixedCheck(!mixedCashTransferPilotPlan($preview),'Excluir financiación o tarjeta');
mixedCheck(!mixedCashTransferPilotPlan(mixedPaymentPlan([['method'=>'efectivo','amount_clp'=>30],['method'=>'transferencia','amount_clp'=>70]],100,0,true)),'Referencia requerida');
putenv('TITO_MIXED_CASH_TRANSFER_QA_901=0');mixedCheck(!mixedCashTransferPilotEnabled(901),'Desactivación');putenv('TITO_MIXED_CASH_TRANSFER_QA_901');


// An eligible combination may be reviewed before collection, but must not be confirmed.
putenv('TITO_MIXED_CASH_TRANSFER_QA_901=1');putenv('TITO_MIXED_CASH_CARD_QA_901=1');
foreach(['transferencia','debito','tarjeta_credito'] as $method){
    $rows=[['method'=>'efectivo','amount_clp'=>30],['method'=>$method,'amount_clp'=>70]];
    $draft=mixedPaymentPlan($rows,100,0,true);
    mixedCheck(mixedPaymentPilotAllowed(901,$draft,true),'Borrador sin referencia: '.$method);
    mixedCheck(!mixedPaymentPilotAllowed(901,$draft),'Confirmación requiere referencia: '.$method);
    mixedCheck(!mixedPaymentPilotAllowed(902,$draft,true),'Empresa no habilitada');
    mixedReject(fn()=>mixedPaymentConfirmPlan($draft,100));
    $rows[1]['reference']='QA-123';
    mixedCheck(mixedPaymentPilotAllowed(901,mixedPaymentPlan($rows,100)),'Cobro con referencia');
}
mixedCheck(!mixedPaymentPilotAllowed(901,mixedPaymentPlan([['method'=>'efectivo','amount_clp'=>30],['method'=>'debito','amount_clp'=>70]],120,20,true),true),'Financiación no habilitada');
putenv('TITO_MIXED_CASH_TRANSFER_QA_901');putenv('TITO_MIXED_CASH_CARD_QA_901');
