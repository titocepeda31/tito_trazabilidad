<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/cash_register.php';
if(titoCashFundReason(['reason'=>'  Aumentar sencillo  '])!=='Aumentar sencillo')throw new RuntimeException('Motivo no normalizado.');
if(titoCashFundPrevious('50000',50000)!==50000||titoCashFundPrevious(null,null)!==null||titoCashFundPrevious('0',0)!==0)throw new RuntimeException('Fondo anterior incorrecto.');
foreach([['reason'=>null],['reason'=>'   '],['reason'=>'abc'],['reason'=>str_repeat('x',251)]] as $b){
 $ok=false;try{titoCashFundReason($b);}catch(HttpError $e){$ok=$e->status===422;}if(!$ok)throw new RuntimeException('Motivo inválido aceptado.');
}
foreach([['50000',40000,409],[null,0,409],['0',null,409],['50000','50000',422]] as [$actual,$expected,$status]){
 $ok=false;try{titoCashFundPrevious($actual,$expected);}catch(HttpError $e){$ok=$e->status===$status;}if(!$ok)throw new RuntimeException('Cambio desactualizado aceptado.');
}
echo "OK motivo obligatorio y control de fondo anterior\n";
