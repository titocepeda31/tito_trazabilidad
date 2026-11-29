<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/dte_card_policy.php';
$p=['invoices_enabled'=>1,'receipts_enabled'=>1,'sii_receipt_model'=>'voucher','card_receipt_issuer'=>'voucher'];
function checkCard(bool $ok):void{if(!$ok)throw new RuntimeException('Ruta tributaria incorrecta.');}
checkCard(dteCardRoute($p,33,'tarjeta')==='tito');
checkCard(dteCardRoute($p,39,'tarjeta')==='voucher');
checkCard(dteCardRoute($p,39,'efectivo')==='tito');
checkCard(dteCardRoute($p,41,'transferencia')==='tito');
$p['sii_receipt_model']='always_receipt';$p['card_receipt_issuer']='external';
checkCard(dteCardRoute($p,39,'tarjeta')==='external');
$p['card_receipt_issuer']='tito';checkCard(dteCardRoute($p,39,'tarjeta')==='tito');
$p['receipts_enabled']=0;$rejected=false;try{dteCardRoute($p,39,'tarjeta');}catch(HttpError $e){$rejected=true;}checkCard($rejected);
echo "OK: rutas tributarias tarjeta\n";
