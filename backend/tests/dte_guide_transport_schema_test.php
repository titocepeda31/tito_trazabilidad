<?php
declare(strict_types=1);
require __DIR__.'/../../scripts/openfactura/sandbox.php';
require __DIR__.'/../private/dte_guide_emission.php';
function transportCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Contrato Transporte SII incorrecto.');}
function transportReject(callable $f):void{$blocked=false;try{$f();}catch(HttpError $e){$blocked=true;}transportCheck($blocked);}
$day='2026-12-22';
$fixture=['test_only'=>true,'issuer'=>['rut'=>'76795561-8','name'=>'EMISOR DEMO','activity'=>'COMERCIO','activity_code'=>479100,'address'=>'ORIGEN DEMO','commune'=>'Curicó','branch_code'=>'81303347'],'recipient'=>['rut'=>'76430498-5','name'=>'RECEPTOR DEMO','activity'=>'INFORMATICA','address'=>'DESTINO DEMO','commune'=>'Curicó','contact'=>'CONTACTO DEMO'],'transport'=>['test_only'=>true,'carrier_rut'=>'76430498-5','driver_rut'=>'76430498-5','driver_name'=>'CONDUCTOR DEMO','vehicle_plate'=>'BBBB12']];
$lab=ofActionsPayload(ofActionsDatabase(),$fixture,'guide',$day,'11111111-1111-4111-8111-111111111111');
transportCheck($lab['dte']['Encabezado']['Transporte']['FchSalida']===$day&&$lab['dte']['Encabezado']['Transporte']['FchLlegada']===$day);
foreach(['FchSalida','HraSalida','FchLlegada'] as $k)transportCheck(!isset($lab['dte']['Encabezado']['IdDoc'][$k]));
$snapshot=['issuer'=>['rut'=>'76795561-8','legal_name'=>'EMISOR DEMO','business_activity'=>'COMERCIO','activity_code'=>479100,'address'=>'ORIGEN DEMO','commune'=>'Curicó'],'recipient'=>['rut'=>'76430498-5','name'=>'RECEPTOR DEMO','business_activity'=>'INFORMATICA','billing_email'=>'qa@example.test','address'=>'DESTINO DEMO','commune'=>'Curicó'],'payment'=>['commercial_method'=>'efectivo','credit_account_id'=>null]];
$review=['sale_on'=>$day,'document_type'=>33,'calculation'=>['status'=>'reconciled','issues'=>[],'net_clp'=>1000,'vat_clp'=>190,'exempt_clp'=>0,'commercial_total_clp'=>1190],'line_calculation'=>['complete'=>true,'issues'=>[]],'lines'=>[['treatment'=>'vat19','product_name'=>'CARGA DEMO','quantity'=>'1','tax_detail'=>['net_clp'=>1000]]]];
$proposal=['source'=>['lines'=>[['serial_numbers'=>[]]]],'transport'=>['origin_address'=>'ORIGEN DEMO','origin_commune'=>'Curicó','vehicle_plate'=>'BBBB12','carrier_rut'=>'76430498-5','driver_rut'=>'76430498-5','driver_name'=>'CONDUCTOR DEMO','destination_address'=>'DESTINO DEMO','destination_commune'=>'Curicó']];
$log=['arrival_on'=>$day,'departure_time'=>'09:30','trailer_plate'=>'CCCC22','lines'=>[['unit'=>'UN','description'=>'CARGA DEMO']]];
$p=dteGuideProviderPayload($snapshot,$review,$proposal,$log,$day);$h=$p['dte']['Encabezado'];
transportCheck($h['Transporte']['FchSalida']===$day&&$h['Transporte']['FchLlegada']===$day&&$h['Transporte']['HraSalida']==='09:30:00'&&$h['Transporte']['PatenteCarro']==='CCCC22');
foreach(['FchSalida','HraSalida','FchLlegada'] as $k)transportCheck(!isset($h['IdDoc'][$k]));
$xml=<<<'XML'
<DTE xmlns="http://www.sii.cl/SiiDte"><Documento><Encabezado><IdDoc><IndTraslado>1</IndTraslado></IdDoc><Emisor><DirOrigen>ORIGEN DEMO</DirOrigen><CmnaOrigen>Curicó</CmnaOrigen></Emisor><Transporte><Patente>BBBB12</Patente><PatenteCarro>CCCC22</PatenteCarro><RUTTrans>76430498-5</RUTTrans><Chofer><RUTChofer>76430498-5</RUTChofer><NombreChofer>CONDUCTOR DEMO</NombreChofer></Chofer><DirDest>DESTINO DEMO</DirDest><CmnaDest>Curicó</CmnaDest><FchSalida>2026-12-22</FchSalida><HraSalida>09:30:00</HraSalida><FchLlegada>2026-12-22</FchLlegada></Transporte></Encabezado><Detalle><UnmdItem>UN</UnmdItem><DscItem>CARGA DEMO</DscItem></Detalle></Documento></DTE>
XML;
dteGuideReconcileTransport($xml,$p);
transportReject(fn()=>dteGuideReconcileTransport(str_replace('<FchLlegada>2026-12-22</FchLlegada>','<FchLlegada>2026-12-23</FchLlegada>',$xml),$p));
transportReject(fn()=>dteGuideReconcileTransport(str_replace('</IdDoc>','<FchSalida>2026-12-22</FchSalida></IdDoc>',$xml),$p));
transportReject(fn()=>dteGuideReconcileTransport(str_replace('<FchSalida>2026-12-22</FchSalida>','',$xml),$p));
transportReject(fn()=>dteGuideReconcileTransport(str_replace('</Transporte>','<FchSalida>2026-12-22</FchSalida></Transporte>',$xml),$p));
$log['departure_time']='';$log['trailer_plate']='';$optional=dteGuideProviderPayload($snapshot,$review,$proposal,$log,$day);
transportCheck(!isset($optional['dte']['Encabezado']['Transporte']['HraSalida'])&&!isset($optional['dte']['Encabezado']['Transporte']['PatenteCarro']));
dteGuideReconcileTransport(str_replace(['<HraSalida>09:30:00</HraSalida>','<PatenteCarro>CCCC22</PatenteCarro>'],'',$xml),$optional);
transportCheck(dteGuideEmissionEnabled(1)===false);
echo "OK guía: fechas SII en Transporte, conciliación y bloqueo de emisión\n";
