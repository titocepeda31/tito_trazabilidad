<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/habitual_credit.php';
require_once __DIR__.'/../private/credit_bank_transfers.php';
function transferReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Transferencia inválida aceptada.');}
$b=['client_id'=>1,'bank_reference'=>' 00ab-12 ','amount_clp'=>100000,'transferred_on'=>'2026-12-16'];
if(creditTransferParse($b)['bank_reference']!=='00AB-12')throw new RuntimeException('Identidad inválida.');
transferReject(fn()=>creditTransferParse(array_replace($b,['amount_clp'=>0])));
transferReject(fn()=>creditTransferParse(array_replace($b,['transferred_on'=>'2026-02-30'])));
transferReject(fn()=>creditTransferParse(array_replace($b,['bank_reference'=>'A B'])));
$rows=[['account_id'=>2,'amount_clp'=>30000],['account_id'=>1,'amount_clp'=>40000]];
$p=creditTransferAllocation($rows,100000);
if($p['allocated_clp']!==70000||$p['remaining_clp']!==30000||array_keys($p['amounts'])!==[1,2])throw new RuntimeException('Distribución incorrecta.');
transferReject(fn()=>creditTransferAllocation($rows,69999));
transferReject(fn()=>creditTransferAllocation([$rows[0],$rows[0]],100000));
transferReject(fn()=>creditTransferAllocation([['account_id'=>1,'amount_clp'=>0]],100000));
transferReject(fn()=>creditTransferAllocation([],100000));
echo "OK transferencias: referencia, distribución y límites\n";
