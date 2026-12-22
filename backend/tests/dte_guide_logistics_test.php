<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/dte_tax.php';
require __DIR__.'/../private/origin_catalog.php';
require __DIR__.'/../private/dte_provider_preview.php';
require __DIR__.'/../private/dte_guide_emission.php';
function logisticsCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function logisticsReject(callable $fn):void{try{$fn();}catch(HttpError $e){return;}throw new RuntimeException('Logística inválida aceptada.');}
$day='2026-12-22';
$source=['source'=>['lines'=>[['sale_item_id'=>1,'serial_numbers'=>[['serial_number'=>'QA-SERIAL']]]]],'transport'=>['departure_on'=>$day,'origin_address'=>'Origen QA','origin_commune'=>'Talca','vehicle_plate'=>'ABCD12','carrier_rut'=>'76430498-5','driver_rut'=>'76430498-5','driver_name'=>'Conductor QA','destination_address'=>'Destino QA','destination_commune'=>'Curico']];
$body=['confirmed_single_trip'=>true,'confirmed_no_external_guide'=>true,'confirmed_not_departed'=>true,'arrival_on'=>$day,'departure_time'=>'09:05','trailer_plate'=>'','confirmed_no_trailer'=>true,'lines'=>[['sale_item_id'=>1,'unit'=>'UN','description'=>'Equipo QA']]];
$log=dteGuideLogistics($body,$source,$day);
foreach(['confirmed_single_trip','confirmed_no_external_guide','confirmed_not_departed','confirmed_no_trailer'] as $flag)logisticsReject(fn()=>dteGuideLogistics(array_replace($body,[$flag=>false]),$source,$day));
foreach([['arrival_on'=>'2026-12-23'],['departure_time'=>'24:00'],['trailer_plate'=>'A'],['lines'=>[]],['lines'=>[['sale_item_id'=>2,'unit'=>'UN','description'=>'Ajeno']]],['unexpected'=>'value']] as $bad)logisticsReject(fn()=>dteGuideLogistics(array_replace($body,$bad),$source,$day));
$lines=[['commercial_clp'=>119000,'treatment'=>'vat19','quantity'=>'1.000','product_name'=>'Equipo QA']];
$calc=dteTaxCalculate($lines,'gross',33,119000);$detail=dteTaxDetail($lines,$calc);
$snapshot=['issuer'=>['rut'=>'76430498-5','legal_name'=>'Emisor QA','business_activity'=>'Comercio','activity_code'=>'475201','address'=>'Direccion fiscal QA','commune'=>'Santiago'],'recipient'=>['rut'=>'76430498-5','name'=>'Receptor QA','business_activity'=>'Comercio','billing_email'=>'qa@example.invalid','address'=>'Direccion fiscal receptor','commune'=>'Santiago'],'payment'=>['commercial_method'=>'efectivo']];
$review=['document_type'=>33,'sale_on'=>$day,'calculation'=>$calc,'line_calculation'=>$detail,'lines'=>$detail['lines']];
$payload=dteGuideProviderPayload($snapshot,$review,$source,$log,$day)['dte'];
logisticsCheck($payload['Encabezado']['IdDoc']['TipoDTE']===52&&$payload['Encabezado']['IdDoc']['Folio']===0,'Guía debe permanecer sin folio oficial.');
logisticsCheck($payload['Encabezado']['Emisor']['DirOrigen']==='Origen QA'&&$payload['Encabezado']['Transporte']['DirDest']==='Destino QA','No confundir direcciones fiscales con traslado.');
logisticsCheck(str_contains($payload['Detalle'][0]['DscItem'],'QA-SERIAL')&&$payload['Encabezado']['Totales']['MntTotal']===119000,'Guía conserva serie y valoración.');
logisticsCheck(!dteGuideEmissionEnabled(1)&&!dteGuideEmissionEnabled(2),'Emisión de guía permanece bloqueada.');
echo "OK: guía 52 logística, serie, valoración y bloqueo sin transmisión\n";
