<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/habitual_credit.php';
require_once __DIR__.'/../private/credit_cheques.php';
function chequeReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Operación inválida aceptada.');}
$b=['account_id'=>1,'bank_name'=>'  banco  ejemplo ','cheque_number'=>'000123','amount_clp'=>40000,'cheque_on'=>'2026-12-16','expected_collection_on'=>'2027-01-15'];
$p=creditChequeParse($b,'2026-12-16');if($p['cheque_number']!=='000123'||$p['bank_name']!=='BANCO EJEMPLO')throw new RuntimeException('Identidad de cheque incorrecta');
chequeReject(fn()=>creditChequeParse(array_replace($b,['amount_clp'=>0]),'2026-12-16'));
chequeReject(fn()=>creditChequeParse(array_replace($b,['expected_collection_on'=>'2026-12-15']),'2026-12-16'));
chequeReject(fn()=>creditChequeParse(array_replace($b,['cheque_on'=>'2026-02-30']),'2026-12-16'));
creditChequeCoverage(100000,60000,40000);
chequeReject(fn()=>creditChequeCoverage(100000,60000,40001));
chequeReject(fn()=>creditChequeCoverage(10000,20000,1));
creditChequeTransition('received','deposited','DEP-01',null);
creditChequeTransition('deposited','rejected',null,'Rechazo informado por banco');
creditChequeTransition('received','cancelled',null,'Documento sustituido');
chequeReject(fn()=>creditChequeTransition('received','deposited',null,null));
creditChequeTransition('deposited','collected','COBRO',null);
chequeReject(fn()=>creditChequeTransition('received','collected','COBRO',null));
creditChequeCollectionCheck('deposited',40000,40000,'COBRO',true);
chequeReject(fn()=>creditChequeCollectionCheck('deposited',40000,39999,'COBRO',true));
chequeReject(fn()=>creditChequeCollectionCheck('deposited',40000,40000,'COBRO',false));
chequeReject(fn()=>creditChequeCollectionCheck('deposited',40000,40000,null,true));
chequeReject(fn()=>creditChequeCollectionCheck('collected',40000,40000,'COBRO',true));
chequeReject(fn()=>creditChequeTransition('rejected','deposited','DEP-02',null));
chequeReject(fn()=>creditChequeTransition('received','cancelled',null,''));
echo "OK cheques: registro sin cobro, estados y cobertura\n";
