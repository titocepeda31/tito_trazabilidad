<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/habitual_credit.php';
require_once __DIR__.'/../private/credit_approvals.php';
function pieCheck(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
function pieReject(callable $fn):void{try{$fn();}catch(HttpError $e){return;}throw new RuntimeException('Pie inválido aceptado');}
$raw=['initial_payment_clp'=>400000,'initial_payment_method'=>'mixto','initial_payment_reference'=>null,'initial_payments'=>[['method'=>'efectivo','amount_clp'=>100000],['method'=>'debito','amount_clp'=>300000,'reference'=>'DB1']],'installments'=>[['due_on'=>'2027-01-15','amount_clp'=>300000],['due_on'=>'2027-02-15','amount_clp'=>300000]]];
$p=creditPlanParse($raw);creditPlanCheck($p,1000000,'2026-12-15');
pieCheck(count($p['initial_payments'])===2,'Pie conserva instrumentos originales');
$view=creditPlanProject($p['installments'],400000,400000,0,false,'2026-12-15');
pieCheck($view['balance_clp']===600000&&$view['rows'][0]['paid_clp']===0,'Pie no vuelve a pagar cuotas');
pieCheck(creditPlanProject($p['installments'],400000,700000,0,false,'2027-01-16')['balance_clp']===300000,'Abono posterior reduce saldo');
pieCheck(creditMixedPieAmount([['payment_id'=>7,'amount_clp'=>100000],['payment_id'=>8,'amount_clp'=>300000]],7,100000)===400000,'Vincular pagos reales al calendario');
$rid='12345678-1234-4234-8234-123456789012';$id=creditMixedPieUuid($rid,1);
pieCheck(creditMixedPieUuid($rid,0)===$rid&&$id!==$rid&&$id===creditMixedPieUuid($rid,1)&&$id!==creditMixedPieUuid($rid,2)&&titoCreditUuid($id)===$id,'UUID determinista y único por componente');
$changed=$raw;$changed['initial_payments'][1]['reference']='DB2';
pieCheck(creditApprovalSnapshotHash(['plan'=>$p])!==creditApprovalSnapshotHash(['plan'=>creditPlanParse($changed)]),'Cambio de referencia requiere otra aprobación');
$bad=$raw;$bad['initial_payments'][0]['amount_clp']=99999;pieReject(fn()=>creditPlanParse($bad));
$bad=$raw;$bad['initial_payment_method']='efectivo';pieReject(fn()=>creditPlanParse($bad));
pieReject(fn()=>creditPlanCheck($p,1000001,'2026-12-15'));
pieCheck(mixedPaymentOperationalEnabled()===false,'No activar cobro antes de integración');

// Regression: retain both the quote advance logic merged in #29 and the
// mixed direct credit logic from #32.
$anchor=['initial_payment_id'=>7,'initial_payment_clp'=>200000,'payment_amount'=>200000,'anchor_advance_quote_id'=>null,'other_advance_clp'=>0];
$quote=array_replace($anchor,['other_advance_clp'=>200000]);
$expected=['initial_payment_clp'=>400000,'advance_applied_clp'=>200000,'new_initial_payment_clp'=>200000];
pieCheck(creditPlanInitialAmounts($quote,[])===$expected,'Anticipo previo más nuevo abono');
$onlyAdvance=array_replace($anchor,['initial_payment_clp'=>400000,'payment_amount'=>400000,'anchor_advance_quote_id'=>55]);
pieCheck(creditPlanInitialAmounts($onlyAdvance,[])===['initial_payment_clp'=>400000,'advance_applied_clp'=>400000,'new_initial_payment_clp'=>0],'Anticipo sin nuevo abono');
$mix=array_replace($anchor,['initial_payment_clp'=>400000,'payment_amount'=>100000]);
$parts=[['payment_id'=>7,'amount_clp'=>100000],['payment_id'=>8,'amount_clp'=>300000]];
pieCheck(creditPlanInitialAmounts($mix,$parts)===['initial_payment_clp'=>400000,'advance_applied_clp'=>0,'new_initial_payment_clp'=>400000],'Pie mixto directo');
pieCheck(creditPlanInitialAmounts($anchor,[])===['initial_payment_clp'=>200000,'advance_applied_clp'=>0,'new_initial_payment_clp'=>200000],'Plan previo a 096 sin cambios');
$rejected=false;try{creditPlanInitialAmounts(array_replace($mix,['other_advance_clp'=>200000]),$parts);}catch(RuntimeException $e){$rejected=true;}pieCheck($rejected,'No permite mezclar anticipos y pie mixto no implementado');
$rejected=false;try{creditPlanInitialAmounts($mix,[]);}catch(RuntimeException $e){$rejected=true;}pieCheck($rejected,'No permite pie sin componentes registrados');
echo "OK pie mixto y autorización\n";
