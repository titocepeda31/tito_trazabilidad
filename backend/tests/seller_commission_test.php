<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/users_sales.php';
foreach([0,1,250,10000] as $n)if(titoCommissionBps($n)!==$n)throw new RuntimeException('Porcentaje incorrecto.');
foreach([-1,10001,2.5,'500',null,true] as $n){
 $ok=false;try{titoCommissionBps($n);}catch(HttpError $e){$ok=$e->status===422;}if(!$ok)throw new RuntimeException('Porcentaje inválido aceptado.');
}
titoCommissionVersion(null,null);titoCommissionVersion(4,4);
foreach([[null,4,409],[4,5,409],[4,null,409],['4',4,422],[0,null,422]] as [$expected,$actual,$status]){
 $ok=false;try{titoCommissionVersion($expected,$actual);}catch(HttpError $e){$ok=$e->status===$status;}if(!$ok)throw new RuntimeException('Versión incorrecta aceptada.');
}
if(titoCommissionReason(['reason'=>'  Acuerdo inicial  '])!=='Acuerdo inicial')throw new RuntimeException('Motivo incorrecto.');
foreach(['','abc',str_repeat('a',251)] as $reason){
 $ok=false;try{titoCommissionReason(['reason'=>$reason]);}catch(HttpError $e){$ok=$e->status===422;}if(!$ok)throw new RuntimeException('Motivo inválido aceptado.');
}
echo "OK porcentajes, motivos y versiones de comisión\n";
