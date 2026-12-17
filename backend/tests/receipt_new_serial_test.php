<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/serials.php';
require __DIR__.'/../private/receipts.php';
function must(bool $condition):void{if(!$condition)throw new RuntimeException('Prueba alta serializada fallida');}
function rejects(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Se aceptó un alta serializada inválida');}
$p=['serial_control'=>true];$numbers=['serial_numbers'=>[' hor-002 ','hor-001']];
must(receiptNewSerialNumbers($p,$numbers,'2.000','unidad',1,true)===['HOR-001','HOR-002']);
must(receiptNewSerialNumbers([],[],'2.000','unidad',1,true)===null);
rejects(fn()=>receiptNewSerialNumbers($p,[],'2.000','unidad',1,true));
rejects(fn()=>receiptNewSerialNumbers($p,$numbers,'1.000','unidad',1,true));
rejects(fn()=>receiptNewSerialNumbers($p,['serial_numbers'=>['A','a']],'2.000','unidad',1,true));
rejects(fn()=>receiptNewSerialNumbers($p,$numbers,'2.000','kg',1,true));
rejects(fn()=>receiptNewSerialNumbers($p,$numbers,'2.000','unidad',null,true));
must(receiptNewSerialNumbers($p,$numbers,'2.000','unidad',1,false)===receiptNewSerialNumbers($p,$numbers,'2.000','unidad',1,true));
rejects(fn()=>receiptNewSerialNumbers([],$numbers,'2.000','unidad',1,true));
rejects(fn()=>receiptNewSerialNumbers(['serial_control'=>'true'],$numbers,'2.000','unidad',1,true));
rejects(fn()=>receiptNewSerialNumbers($p,['serial_numbers'=>[str_repeat('A',121)]],'1.000','unidad',1,true));
echo "OK alta serializada manual y XML\n";
