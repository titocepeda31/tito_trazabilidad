<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/origin_catalog.php';
require __DIR__.'/../private/serials.php';
require __DIR__.'/../private/advance_fulfillment.php';
require __DIR__.'/../private/advance_reservations.php';
require __DIR__.'/../private/advance_dispatches.php';
require __DIR__.'/../private/dte_sale_test.php';
require __DIR__.'/../private/dte_commercial_emission.php';
require __DIR__.'/../private/dte_tax.php';
require __DIR__.'/../private/dte_provider_preview.php';
require __DIR__.'/../private/advance_reversal_finance.php';

function expectDispatch(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
$req='01234567-89ab-4def-8123-456789abcdef';
$body=['request_id'=>$req,'warehouse_id'=>7,'items'=>[
    ['product_id'=>2,'quantity'=>'1.250','expected_pending_milli'=>2500],
    ['product_id'=>1,'quantity'=>2,'serial_numbers'=>[' serie-b ','serie-a'],'expected_pending_milli'=>3000]
]];
$input=advanceDispatchInput($body);
$equivalent=advanceDispatchInput(['request_id'=>strtoupper($req),'warehouse_id'=>7,'items'=>[
    ['product_id'=>1,'quantity'=>'2.000','serial_numbers'=>['SERIE-A','SERIE-B'],'expected_pending_milli'=>3000],
    ['product_id'=>2,'quantity'=>'1.25','expected_pending_milli'=>2500]
]]);
expectDispatch($input===$equivalent,'La solicitud debe normalizar orden, decimales y series.');
$hash=advanceDispatchHash(10,20,$input);
expectDispatch($hash===advanceDispatchHash(10,20,$equivalent),'Idempotencia de contenido.');
expectDispatch($hash!==advanceDispatchHash(11,20,$input),'Actor distinto.');
expectDispatch($hash!==advanceDispatchHash(10,21,$input),'Compromiso distinto.');
$changed=$input;$changed['warehouse_id']=8;expectDispatch($hash!==advanceDispatchHash(10,20,$changed),'Bodega distinta.');
$changed=$input;$changed['items'][2]['quantity_milli']=1500;expectDispatch($hash!==advanceDispatchHash(10,20,$changed),'Cantidad distinta.');
$changed=$input;$changed['items'][1]['serial_numbers']=['SERIE-A','SERIE-C'];expectDispatch($hash!==advanceDispatchHash(10,20,$changed),'Serie distinta.');
foreach([
    array_replace($body,['request_id'=>'inválido']),
    array_replace($body,['warehouse_id'=>'7']),
    array_replace($body,['items'=>[]]),
    array_replace($body,['items'=>[['product_id'=>1,'quantity'=>'0.000']]]),
    array_replace($body,['items'=>[['product_id'=>1,'quantity'=>'0.0001']]]),
    array_replace($body,['items'=>[['product_id'=>1,'quantity'=>1],['product_id'=>1,'quantity'=>2]]]),
    array_replace($body,['items'=>[['product_id'=>1,'quantity'=>2,'serial_numbers'=>['a',' A ']]]]),
    array_replace($body,['items'=>[['product_id'=>1,'quantity'=>1,'serial_numbers'=>null]]]),
    array_replace($body,['items'=>[['product_id'=>1,'quantity'=>1,'expected_pending_milli'=>'2000']]]),
    array_replace($body,['items'=>[['product_id'=>1,'quantity'=>2,'expected_pending_milli'=>1000]]]),
    array_replace($body,['items'=>[['product_id'=>1,'quantity'=>1,'expected_pending_milli'=>1000000000001]]]),
    array_replace($body,['items'=>[['product_id'=>1,'quantity'=>2,'serial_numbers'=>['a',' A '],'expected_pending_milli'=>2000]]]),
    $body+['sale_id'=>8]
] as $invalid){
    $blocked=false;try{advanceDispatchInput($invalid);}catch(HttpError $e){$blocked=$e->status===422;}expectDispatch($blocked,'Entrada inválida aceptada.');
}
expectDispatch(advanceDispatchDecimal(0)==='0.000'&&advanceDispatchDecimal(1001)==='1.001'&&advanceDispatchDecimal(1000000000000)==='1000000000.000','Decimal exacto.');
$biz=987654321;
$flags=['TITO_ADVANCE_DISPATCH_QA_','TITO_ADVANCE_SALES_DEV_','TITO_OPENFACTURA_DEV_EMIT_','TITO_OPENFACTURA_DEV_SALES_'];
foreach($flags as $flag)putenv($flag.$biz);
expectDispatch(!advanceDispatchEnabled($biz)&&!advanceDispatchEnabled(),'Desactivado por defecto.');
foreach($flags as $flag){putenv($flag.$biz.'=1');if($flag!==end($flags))expectDispatch(!advanceDispatchEnabled($biz),'Se requieren todas las banderas.');}
expectDispatch(advanceDispatchEnabled($biz)&&!advanceDispatchEnabled($biz+1),'Activación aislada por empresa.');
expectDispatch(advanceDispatchActorAllowed(['business_id'=>$biz,'role'=>'admin']),'Admin QA.');
expectDispatch(!advanceDispatchActorAllowed(['business_id'=>$biz,'role'=>'cashier'])&&!advanceDispatchActorAllowed(['business_id'=>$biz,'role'=>'admin','custom_role'=>1]),'Restricción de roles.');
foreach($flags as $flag)putenv($flag.$biz);
advanceDispatchCheckPending($input['items'][1],3000);
$blocked=false;try{advanceDispatchCheckPending($input['items'][1],2500);}catch(HttpError $e){$blocked=$e->status===409;}
expectDispatch($blocked,'Rechazar vista previa desactualizada aunque alcance el saldo.');
$changed=$input;$changed['items'][1]['expected_pending_milli']=2500;
expectDispatch($hash!==advanceDispatchHash(10,20,$changed),'El saldo esperado forma parte de la identidad.');
echo "OK solicitudes normalizadas, idempotencia, cantidades exactas y bloqueo del despacho\n";


$delivery=['dispatch'=>['id'=>7,'sale_id'=>8,'warehouse_id'=>9,'test_invoice_folio'=>123],'items'=>[
 ['sale_item_id'=>10,'product_id'=>1,'quantity'=>'1.000','serial_control'=>1,'units'=>[['serial_number'=>'SERIE-A']]],
 ['sale_item_id'=>11,'product_id'=>2,'quantity'=>'0.250','serial_control'=>0,'units'=>[]]
]];
$guide=advanceGuideDraft($delivery,['vehicle_plate'=>'ABCD12']);
expectDispatch($guide['reference']===['document_type'=>33,'test_folio'=>123],'Referencia factura original.');
expectDispatch($guide['dispatch_id']===7&&$guide['sale_id']===8,'Identidad entrega.');
expectDispatch($guide['lines'][0]['serial_numbers']===['SERIE-A']&&$guide['lines'][1]['quantity']==='0.250','Detalle parcial exacto.');
expectDispatch(!$guide['emission_enabled']&&!$guide['transport_authorized']&&$guide['official_folio']===null,'Borrador no fiscal.');
$delivery['items'][0]['quantity']='2.000';
$blocked=false;try{advanceGuideDraft($delivery,[]);}catch(InvalidArgumentException $e){$blocked=true;}
expectDispatch($blocked,'Rechazar cantidad serializada inconsistente.');
echo "OK guía interna por entrega y referencia de prueba\n";

$guideJson=json_encode($guide,JSON_THROW_ON_ERROR);
$guideSha=hash('sha256',$guideJson);
$file=advanceGuideRecovery($guideJson,$guideSha,7);
expectDispatch(base64_decode($file['base64'],true)===$guideJson&&$file['sha256']===$guideSha&&$file['production_enabled']===false,'Recuperación exacta no fiscal.');
foreach([[$guideJson,str_repeat('0',64),7],[$guideJson,$guideSha,8]] as [$raw,$hash,$id]){
    $blocked=false;try{advanceGuideRecovery($raw,$hash,$id);}catch(InvalidArgumentException $e){$blocked=true;}
    expectDispatch($blocked,'Rechazar huella o entrega incorrecta.');
}
$invalid=$guide;$invalid['official_folio']=123;
$raw=json_encode($invalid,JSON_THROW_ON_ERROR);
$blocked=false;try{advanceGuideRecovery($raw,hash('sha256',$raw),7);}catch(InvalidArgumentException $e){$blocked=true;}
expectDispatch($blocked,'No recuperar folio fiscal como borrador interno.');
echo "OK recuperación de guía interna\n";

$refDraft=$guide;
$refDraft['reference']['issue_on']='2026-12-17';
$refDraft['reference']['xml_sha256']=str_repeat('a',64);
expectDispatch(advanceGuideFiscalReference($refDraft)===['NroLinRef'=>1,'TpoDocRef'=>33,'FolioRef'=>'123','FchRef'=>'2026-12-17'],'Referencia de factura original.');
unset($refDraft['reference']['xml_sha256']);
$blocked=false;try{advanceGuideFiscalReference($refDraft);}catch(InvalidArgumentException $e){$blocked=true;}
expectDispatch($blocked,'Bloquear referencia sin huella XML.');

$draft=$guide;
$draft['reference']=['document_type'=>33,'test_folio'=>123,'issue_on'=>'2026-12-17','xml_sha256'=>str_repeat('a',64)];
$draft['transport']=['departure_on'=>'2026-12-18','origin_address'=>'ORIGEN QA','origin_commune'=>'Talca','destination_address'=>'DESTINO QA','destination_commune'=>'Talca','vehicle_plate'=>'QAAB12','driver_rut'=>'22222222-2','carrier_rut'=>'22222222-2','driver_name'=>'CONDUCTOR QA'];
$invoice=['fixture_issuer'=>['RUTEmisor'=>'22222222-2','CiudadOrigen'=>'Talca'],'fixture_recipient'=>['RUTRecep'=>'33333333-3'],'lines'=>[
 ['sale_item_id'=>10,'product_id'=>1,'product_name'=>'EQUIPO QA','sale_unit'=>'unidad','quantity'=>'2.000','commercial_clp'=>2380,'treatment'=>'vat19'],
 ['sale_item_id'=>11,'product_id'=>2,'product_name'=>'INSUMO QA','sale_unit'=>'kg','quantity'=>'1.000','commercial_clp'=>4760,'treatment'=>'vat19']
]];
$doc=advanceGuideDocument($draft,$invoice,[10=>1000,11=>250]);
expectDispatch($doc['Encabezado']['IdDoc']['TipoDTE']===52&&$doc['Encabezado']['IdDoc']['Folio']===0,'Guía sin folio.');
expectDispatch(!isset($doc['Encabezado']['IdDoc']['FchSalida'])&&$doc['Encabezado']['Transporte']['FchSalida']==='2026-12-18','Fecha de salida en Transporte.');
expectDispatch($doc['Encabezado']['Totales']['MntTotal']===2380&&$doc['Encabezado']['Totales']['MntNeto']===2000&&$doc['Encabezado']['Totales']['IVA']===380,'Totales de fracciones.');
expectDispatch($doc['Referencia'][0]['FolioRef']==='123'&&$doc['Detalle'][0]['DscItem']==='Series: SERIE-A','Referencia y serie histórica.');
foreach([[10=>2000], [11=>1000]] as $previous){$blocked=false;try{advanceGuideDocument($draft,$invoice,$previous);}catch(HttpError $e){$blocked=$e->status===409;}expectDispatch($blocked,'Rechazar sobreentrega.');}
echo "OK vista previa DTE52 sin emisión, referencia, cantidades y transporte\n";
