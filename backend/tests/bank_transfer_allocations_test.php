<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bank_transfer_allocations.php';
function transferReject(callable $fn):void{
    try{$fn();}catch(InvalidArgumentException $e){return;}
    throw new RuntimeException('Aplicación inválida aceptada.');
}
$p=bankTransferAllocationPlan(1000000,0,[['account_id'=>2,'amount_clp'=>350000],['account_id'=>1,'amount_clp'=>450000]],[1=>450000,2=>500000]);
if($p['applied_clp']!==800000||$p['remaining_clp']!==200000||$p['allocations'][0]['account_id']!==1)throw new RuntimeException('Distribución incorrecta.');
$p=bankTransferAllocationPlan(1000000,800000,[['account_id'=>3,'amount_clp'=>200000]],[3=>250000]);
if($p['remaining_clp']!==0)throw new RuntimeException('Saldo incorrecto.');
transferReject(fn()=>bankTransferAllocationPlan(100,90,[['account_id'=>1,'amount_clp'=>11]],[1=>20]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>1,'amount_clp'=>11]],[1=>10]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>1,'amount_clp'=>10],['account_id'=>1,'amount_clp'=>10]],[1=>100]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>2,'amount_clp'=>10]],[1=>100]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>1,'amount_clp'=>0]],[1=>100]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>1,'amount_clp'=>'10']],[1=>100]));
echo "OK RT-014: límites y distribución\n";
