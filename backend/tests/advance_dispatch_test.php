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
