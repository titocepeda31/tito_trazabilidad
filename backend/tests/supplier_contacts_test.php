<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/origin_catalog.php';
function contactCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Contacto inválido');}
function contactReject(array $v):void{try{supplierContactValues($v);}catch(HttpError $e){return;}throw new RuntimeException('Se aceptó contacto inválido');}
$base=['name'=>' Ana ','role_label'=>'Ventas','email'=>'ana@example.invalid','phone'=>'','is_active'=>true];
$v=supplierContactValues($base);
contactCheck($v['name']==='Ana'&&$v['is_active']===1);
contactCheck(supplierContactValues(array_replace($base,['email'=>'','phone'=>'+56 9 1234 5678','is_active'=>false]))['is_active']===0);
contactReject(array_replace($base,['email'=>'mal']));
contactReject(array_replace($base,['email'=>'','phone'=>'']));
contactReject(array_replace($base,['name'=>'']));
contactReject(array_replace($base,['business_id'=>99]));
contactReject(array_replace($base,['is_active'=>1]));
contactCheck(!array_key_exists('payload_hash',supplierContactPublic(['id'=>1,'payload_hash'=>'privado','request_id'=>'privado'])));
echo "OK contactos proveedor\n";
