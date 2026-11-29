<?php
declare(strict_types=1);
require __DIR__.'/../private/dte_commercial_emission.php';
function mutationCheck(bool $actual,bool $expected):void{if($actual!==$expected)throw new RuntimeException('Decisión de mutación DTE incorrecta.');}
$o=['id'=>1];$ok=['status'=>'provider_confirmed'];$guide=$ok+['reconciliation'=>['id'=>1]];
mutationCheck(dteMutationAllowedByEvidence(null,null,false,null),true);
mutationCheck(dteMutationAllowedByEvidence(null,$o,false,null),true);
foreach(['reserved','uncertain','rejected_review'] as $status)mutationCheck(dteMutationAllowedByEvidence(['status'=>$status],$o,true,null),false);
mutationCheck(dteMutationAllowedByEvidence($ok,$o,false,null),false);
mutationCheck(dteMutationAllowedByEvidence($ok,null,true,null),false);
mutationCheck(dteMutationAllowedByEvidence($ok,$o,true,null),true);
mutationCheck(dteMutationAllowedByEvidence(null,null,false,$guide),false);
mutationCheck(dteMutationAllowedByEvidence(null,$o,false,$ok),false);
mutationCheck(dteMutationAllowedByEvidence($ok,$o,true,$guide),true);
echo "OK guardas de mutación comercial DTE\n";
