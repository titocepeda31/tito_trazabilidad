<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/origin_catalog.php';
require __DIR__.'/../private/serials.php';
require __DIR__.'/../private/advance_fulfillment.php';
require __DIR__.'/../private/advance_reservations.php';
require __DIR__.'/../private/advance_dispatches.php';

function expectDispatch(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
$req='01234567-89ab-4def-8123-456789abcdef';
$body=['request_id'=>$req,'warehouse_id'=>7,'items'=>[
    ['product_id'=>2,'quantity'=>'1.250'],
    ['product_id'=>1,'quantity'=>2,'serial_numbers'=>[' serie-b ','serie-a']]
]];
$input=advanceDispatchInput($body);
$equivalent=advanceDispatchInput(['request_id'=>strtoupper($req),'warehouse_id'=>7,'items'=>[
    ['product_id'=>1,'quantity'=>'2.000','serial_numbers'=>['SERIE-A','SERIE-B']],
    ['product_id'=>2,'quantity'=>'1.25']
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
    $body+['sale_id'=>8]
] as $invalid){
    $blocked=false;try{advanceDispatchInput($invalid);}catch(HttpError $e){$blocked=$e->status===422;}expectDispatch($blocked,'Entrada inválida aceptada.');
}
expectDispatch(advanceDispatchDecimal(0)==='0.000'&&advanceDispatchDecimal(1001)==='1.001'&&advanceDispatchDecimal(1000000000000)==='1000000000.000','Decimal exacto.');
expectDispatch(!advanceDispatchEnabled(),'La salida efectiva no debe estar disponible antes de QA y garantías.');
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
