<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/credit_approvals.php';
function approvalCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function approvalReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Aprobación inválida aceptada');}
$row=['status'=>'approved','expires_at'=>'2026-12-15 18:15:00','cashier_id'=>2,'client_id'=>3,'warehouse_id'=>4,'cash_session_id'=>5,'payload_hash'=>str_repeat('a',64)];
approvalCheck(creditApprovalStatus($row,'2026-12-15 18:14:59')==='approved','Aprobación vigente');
approvalCheck(creditApprovalStatus($row,'2026-12-15 18:15:00')==='expired','Vencimiento exacto');
approvalCheck(creditApprovalStatus(array_replace($row,['status'=>'completed']),'2026-12-16 00:00:00')==='completed','Conservar operación completada');
approvalCheck(creditApprovalStatus(array_replace($row,['status'=>'pending']),'2026-12-16 00:00:00')==='expired','Solicitud vencida');
creditApprovalAssert($row,2,3,4,5,str_repeat('a',64));
approvalReject(fn()=>creditApprovalAssert($row,9,3,4,5,str_repeat('a',64)));
approvalReject(fn()=>creditApprovalAssert($row,2,9,4,5,str_repeat('a',64)));
approvalReject(fn()=>creditApprovalAssert($row,2,3,9,5,str_repeat('a',64)));
approvalReject(fn()=>creditApprovalAssert($row,2,3,4,9,str_repeat('a',64)));
approvalReject(fn()=>creditApprovalAssert($row,2,3,4,5,str_repeat('b',64)));
$client=['id'=>3,'name'=>'Cliente prueba','rut'=>''];
$items=[['pid'=>1,'p'=>['name'=>'Equipo'],'quantity'=>'1.000','price'=>1000000,'list'=>1000000,'subtotal'=>1000000,'reason'=>null]];
$plan=['initial_payment_clp'=>400000,'installments'=>[['due_on'=>'2027-01-15','amount_clp'=>600000]]];
$s=creditApprovalSnapshot($client,1000000,4,$plan,'2027-01-15',null,$items,[1=>['S1']]);
approvalCheck($s['financed_clp']===600000,'Saldo financiado');
approvalCheck(creditApprovalSnapshotHash($s)===creditApprovalSnapshotHash(json_decode(json_encode($s),true)),'Snapshot estable');
$t=$s;$t['plan']['installments'][0]['due_on']='2027-01-16';
approvalCheck(creditApprovalSnapshotHash($s)!==creditApprovalSnapshotHash($t),'Cambio de condiciones');
$t=$s;$t['items'][0]['serial_numbers']=['S2'];
approvalCheck(creditApprovalSnapshotHash($s)!==creditApprovalSnapshotHash($t),'Cambio de serie');
$simple=creditApprovalSnapshot($client,1000000,4,null,null,null,$items,[1=>['S1']]);
approvalCheck($simple['plan']===null&&$simple['initial_payment_clp']===0&&$simple['financed_clp']===1000000&&$simple['due_on']===null,'Crédito simple: sin pie ni calendario');
approvalCheck(creditApprovalSnapshotHash($simple)!==creditApprovalSnapshotHash($s),'No intercambiar crédito simple y cuotas');
$changed=$simple;$changed['due_on']='2027-01-15';
approvalCheck(creditApprovalSnapshotHash($simple)!==creditApprovalSnapshotHash($changed),'Cambio de compromiso requiere nueva aprobación');
echo "OK autorizaciones de crédito\n";
