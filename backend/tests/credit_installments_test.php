<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
function installmentCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
function installmentReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Plan inválido aceptado');}
$rows=[['due_on'=>'2027-01-15','amount_clp'=>200000],['due_on'=>'2027-02-15','amount_clp'=>200000],['due_on'=>'2027-03-15','amount_clp'=>200000]];
$raw=['initial_payment_clp'=>400000,'initial_payment_method'=>'transferencia','initial_payment_reference'=>'ABC','installments'=>$rows];
$plan=creditPlanParse($raw);creditPlanCheck($plan,1000000,'2026-12-15');
installmentReject(fn()=>creditPlanCheck($plan,999999,'2026-12-15'));
installmentReject(fn()=>creditPlanCheck($plan,1000000,'2027-02-01'));
installmentReject(fn()=>creditPlanParse(array_replace($raw,['initial_payment_clp'=>0])));
installmentReject(fn()=>creditPlanParse(array_replace($raw,['initial_payment_reference'=>null])));
installmentReject(fn()=>creditPlanParse(array_replace($raw,['installments'=>array_reverse($rows)])));
$r=creditPlanProject($rows,400000,400000,0,false,'2027-01-16');
installmentCheck($r['balance_clp']===600000&&$r['overdue_clp']===200000&&$r['rows'][0]['status']==='overdue','Pie no se aplica doble');
$r=creditPlanProject($rows,400000,650000,0,false,'2027-02-01');
installmentCheck($r['balance_clp']===350000&&$r['rows'][0]['status']==='paid'&&$r['rows'][1]['status']==='partial'&&$r['next_due_on']==='2027-02-15','Abono parcial FIFO');
$r=creditPlanProject($rows,400000,600000,300000,false,'2027-02-16');
installmentCheck($r['balance_clp']===100000&&$r['overdue_clp']===100000&&$r['rows'][2]['status']==='adjusted','Ajuste últimas cuotas');
$r=creditPlanProject($rows,400000,400000,1000000,true,'2027-03-20');
installmentCheck($r['balance_clp']===0&&$r['next_due_on']===null&&$r['rows'][0]['status']==='voided','Anulación');
// Una entrega puede usar un anticipo anterior sin cobrarlo de nuevo.
$combined=creditPlanParseSchedule($rows);
creditPlanCheck(['initial_payment_clp'=>400000,'installments'=>$combined],1000000,'2026-12-15');
installmentReject(fn()=>creditPlanCheck(['initial_payment_clp'=>0,'installments'=>$combined],600000,'2026-12-15'));
installmentReject(fn()=>creditPlanCheck(['initial_payment_clp'=>200000,'installments'=>$combined],1000000,'2026-12-15'));
$r=creditPlanProject($combined,400000,400000,0,false,'2027-01-01');
installmentCheck($r['balance_clp']===600000&&$r['rows'][0]['paid_clp']===0,'Anticipo y pie no se aplican a cuotas dos veces');
$r=creditPlanProject($combined,400000,600000,0,false,'2027-02-01');
installmentCheck($r['balance_clp']===400000&&$r['rows'][0]['status']==='paid','Abono posterior al anticipo');
echo "OK calendario de crédito\n";
