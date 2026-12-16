<?php
declare(strict_types=1);
// RT-014: pure validation, not a writer. Actual allocation must lock receipt and accounts.
function bankTransferAllocationPlan(int $receiptTotal,int $alreadyApplied,array $items,array $balances):array{
    if($receiptTotal<=0||$alreadyApplied<0||$alreadyApplied>$receiptTotal||count($items)<1||count($items)>100)throw new InvalidArgumentException('Transferencia o aplicaciones inválidas.');
    $available=$receiptTotal-$alreadyApplied;$seen=[];$plan=[];
    foreach($items as $item){
        if(!is_array($item)||count($item)!==2||!isset($item['account_id'],$item['amount_clp']))throw new InvalidArgumentException('Aplicación inválida.');
        $id=$item['account_id'];$amount=$item['amount_clp'];
        if(!is_int($id)||$id<=0||!is_int($amount)||$amount<=0||isset($seen[$id]))throw new InvalidArgumentException('Cuenta repetida o monto inválido.');
        if(!isset($balances[$id])||!is_int($balances[$id])||$balances[$id]<$amount||$available<$amount)throw new InvalidArgumentException('Monto supera saldo de cuenta o transferencia.');
        $seen[$id]=true;$available-=$amount;$plan[]=['account_id'=>$id,'amount_clp'=>$amount];
    }
    usort($plan,static fn(array $a,array $b):int=>$a['account_id']<=>$b['account_id']);
    return ['allocations'=>$plan,'applied_clp'=>$receiptTotal-$alreadyApplied-$available,'remaining_clp'=>$available];
}
