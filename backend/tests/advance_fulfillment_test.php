<?php
declare(strict_types=1);
require __DIR__.'/../private/advance_fulfillment.php';
function assertAdvance(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$line=['id'=>1,'sold'=>4000,'dispatched'=>0,'allocated'=>0];
$r=advanceAllocate(0,0,[$line]);assertAdvance($r['free']===0&&$r['lines'][1]['uncovered']===4000,'Venta sin stock');
$r=advanceAllocate(10000,0,[$line]);assertAdvance($r['free']===6000&&$r['lines'][1]['allocated']===4000,'Recepción de diez');
$d=advanceApplyDispatch(10000,4000,0,4000,2000);assertAdvance($d['physical']===8000&&$d['pending']===2000&&$d['allocated']===2000,'Despacho parcial');
$d=advanceApplyDispatch(8000,4000,2000,2000,2000);assertAdvance($d['physical']===6000&&$d['pending']===0,'Despacho final');
$r=advanceAllocate(3500,1000,[$line,['id'=>2,'sold'=>3000,'dispatched'=>0,'allocated'=>0]]);
assertAdvance($r['free']===0&&$r['lines'][1]['allocated']===2500&&$r['lines'][2]['allocated']===0,'Prioridad y reservas previas');
$r=advanceAllocate(5000,1000,[['id'=>1,'sold'=>4000,'dispatched'=>0,'allocated'=>2500],['id'=>2,'sold'=>3000,'dispatched'=>0,'allocated'=>0]]);
assertAdvance($r['lines'][1]['allocated']===4000&&$r['lines'][2]['allocated']===0,'No duplica asignación');
$r=advanceAllocate(1500,0,[['id'=>3,'sold'=>1250,'dispatched'=>500,'allocated'=>250]]);
assertAdvance($r['lines'][3]['allocated']===750&&$r['free']===750,'Fracciones exactas');
foreach([fn()=>advanceApplyDispatch(1000,4000,0,1000,2000),fn()=>advanceAllocate(0,1000,[]),fn()=>advanceLineBalance(1000,2000,0),fn()=>advanceAllocate(1000,0,[['id'=>1,'sold'=>1000,'dispatched'=>0,'allocated'=>1000],['id'=>1,'sold'=>1000,'dispatched'=>0,'allocated'=>0]])] as $f){$blocked=false;try{$f();}catch(InvalidArgumentException $e){$blocked=true;}assertAdvance($blocked,'Estado inconsistente aceptado');}
echo "OK reglas de cumplimiento anticipado\n";
