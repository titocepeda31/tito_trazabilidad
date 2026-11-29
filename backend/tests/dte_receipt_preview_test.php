<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/dte_tax.php';
require __DIR__.'/../private/dte_provider_preview.php';
function receiptCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Boleta incorrecta');}
function receiptReject(callable $fn):void{$ok=false;try{$fn();}catch(HttpError $e){$ok=true;}receiptCheck($ok);}
$day='2026-11-28';$rate=['rate_on'=>$day,'clp_per_uf'=>'40000.00'];
$lines=[['commercial_clp'=>119000,'treatment'=>'vat19','quantity'=>'1.000','product_name'=>'Equipo de prueba']];
$calc=dteTaxCalculate($lines,'gross',39,119000);$d=dteTaxDetail($lines,$calc);
$review=['document_type'=>39,'sale_on'=>$day,'calculation'=>$calc,'line_calculation'=>$d,'lines'=>$d['lines']];
$s=['issuer'=>['rut'=>'76430498-5','legal_name'=>'Emisor prueba','business_activity'=>'Comercio','address'=>'Calle prueba 1','commune'=>'Talca'],'recipient'=>null,'payment'=>['commercial_method'=>'efectivo','credit_account_id'=>null]];
$p=dteProviderPayload($s,$review,$day,$rate)['dte'];
receiptCheck($p['Encabezado']['IdDoc']['MedioPago']===1&&$p['Encabezado']['IdDoc']['IndServicio']===3);
receiptCheck($p['Encabezado']['Receptor']['RUTRecep']==='66666666-6'&&$p['Detalle'][0]['MontoItem']===119000&&$p['Encabezado']['Totales']['IVA']===19000);
receiptCheck(dteReceiptRecipient([],5400000,$rate,$day)['RUTRecep']==='66666666-6');
receiptReject(fn()=>dteReceiptRecipient([],5400001,$rate,$day));
receiptReject(fn()=>dteReceiptRecipient([],119000,null,$day));
$s['payment']['commercial_method']='tarjeta';receiptReject(fn()=>dteProviderPayload($s,$review,$day,$rate));
$s['card_evidence']=['document_route'=>'voucher','document_type'=>39,'amount_clp'=>119000];receiptReject(fn()=>dteProviderPayload($s,$review,$day,$rate));
$s['card_evidence']['document_route']='tito';receiptCheck(dteProviderPayload($s,$review,$day,$rate)['dte']['Encabezado']['IdDoc']['MedioPago']===2);
$lines=[['commercial_clp'=>100000,'treatment'=>'exempt','quantity'=>'1','product_name'=>'Exento prueba']];$c=dteTaxCalculate($lines,'gross',41,100000);$d=dteTaxDetail($lines,$c);
$s['payment']['commercial_method']='transferencia';
$p=dteProviderPayload($s,['document_type'=>41,'sale_on'=>$day,'calculation'=>$c,'line_calculation'=>$d,'lines'=>$d['lines']],$day,$rate)['dte'];
receiptCheck($p['Encabezado']['Totales']['MntExe']===100000&&!isset($p['Encabezado']['Totales']['IVA'])&&$p['Detalle'][0]['IndExe']===1);
echo "OK: vista previa boletas\n";
