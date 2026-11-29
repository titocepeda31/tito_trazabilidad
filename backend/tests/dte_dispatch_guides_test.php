<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/dte_credit_notes.php';
require __DIR__.'/../private/dte_dispatch_guides.php';
function guideCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Guía incorrecta');}
function guideReject(callable $f):void{$ok=false;try{$f();}catch(HttpError $e){$ok=true;}guideCheck($ok);}
$l=['sale_item_id'=>1,'product_id'=>2,'product_name'=>'Equipo','sku'=>'A','quantity'=>'1.000','subtotal_clp'=>119000,'serial_control'=>1,'serial_numbers'=>[['unit_id'=>5,'product_id'=>2,'warehouse_id'=>3,'serial_number'=>'TEST-1','reversal_kind'=>null]]];
$p=dteGuideLines([$l],119000,3);guideCheck($p[0]['serial_numbers'][0]['serial_number']==='TEST-1');
guideReject(fn()=>dteGuideLines([$l],119001,3));
guideReject(fn()=>dteGuideLines([$l],119000,4));
guideReject(fn()=>dteGuideLines([array_replace($l,['quantity'=>'2.000'])],119000,3));
guideReject(fn()=>dteGuideLines([$l,$l],238000,3));
echo "OK guía detalle\n";
