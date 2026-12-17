<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/advance_reservations.php';
function checkAdvanceSale(bool $value):void{if(!$value)throw new RuntimeException('Validación de venta anticipada incorrecta.');}
$b=['deferred_delivery'=>true,'customer_mode'=>'registered','payment_method'=>'efectivo'];
checkAdvanceSale(advanceSaleRequest($b,false,null,5));
checkAdvanceSale(!advanceSaleRequest([],true,null,null));
foreach([[array_replace($b,['deferred_delivery'=>null]),false,null,5],[array_replace($b,['deferred_delivery'=>'true']),false,null,5],[$b,true,null,5],[$b,false,3,5],[$b,false,null,null],[array_replace($b,['customer_mode'=>'consumer_final']),false,null,5],[array_replace($b,['payment_method'=>'tarjeta']),false,null,5],[$b+['discount_request_id'=>1],false,null,5]] as [$body,$serial,$res,$client]){
    $blocked=false;try{advanceSaleRequest($body,$serial,$res,$client);}catch(HttpError $e){$blocked=true;}checkAdvanceSale($blocked);
}
echo "OK modalidad de entrega posterior, límites de acceso y datos\n";

checkAdvanceSale(advancePreviewSerials(false,1250,null));
checkAdvanceSale(!advancePreviewSerials(true,2000,null));
checkAdvanceSale(advancePreviewSerials(true,2000,['A','B']));
foreach([[false,1000,['A']],[true,1500,null],[true,2000,['A']],[true,1000,[]]] as [$controlled,$qty,$numbers]){
    $blocked=false;try{advancePreviewSerials($controlled,$qty,$numbers);}catch(HttpError $e){$blocked=true;}checkAdvanceSale($blocked);
}
echo "OK cantidades y selección de series en vista previa\n";
