<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/cash_register.php';
$d=['default_opening_clp'=>'50000','opening_fund_set_by'=>2,'opening_fund_set_at'=>'2026-12-09 14:00:00'];
if(titoCashFixedFund($d,50000,true)!==50000)throw new RuntimeException('Fondo fijo incorrecto.');
if(titoCashFixedFund(array_replace($d,['default_opening_clp'=>'0']),0,true)!==0)throw new RuntimeException('Cero autorizado rechazado.');
foreach([[$d,45000,true,409],[$d,55000,true,409],[$d,50000,false,422],[$d,50000,'true',422],[array_replace($d,['default_opening_clp'=>null]),0,true,409],[array_replace($d,['opening_fund_set_by'=>null]),50000,true,409],[array_replace($d,['opening_fund_set_at'=>null]),50000,true,409]] as [$row,$amount,$confirmed,$status]){
 $blocked=false;try{titoCashFixedFund($row,$amount,$confirmed);}catch(HttpError $e){$blocked=$e->status===$status;}
 if(!$blocked)throw new RuntimeException('Apertura inválida no bloqueada.');
}
echo "OK fondo fijo y recepción confirmada\n";
