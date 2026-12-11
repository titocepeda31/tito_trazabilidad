<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/incoming_purchases.php';
if(incomingAvailability('10','0','4')!==6000)throw new RuntimeException('Compra 10, comprometidas 4');
if(incomingAvailability('10','2','2')!==6000)throw new RuntimeException('Recepción parcial 2');
if(incomingAvailability('10','10','0')!==0)throw new RuntimeException('Recepción completa');
if(incomingDispatchAllowed('4','0','4','1'))throw new RuntimeException('Despacho antes de recepción');
if(!incomingDispatchAllowed('4','0','2','2')||incomingDispatchAllowed('4','1','2','2'))throw new RuntimeException('Despacho parcial');
if(!incomingDispatchAllowed('4','2','0','2'))throw new RuntimeException('Saldo recibido');
if(incomingAvailability('1.555','0.100','0.455')!==1000)throw new RuntimeException('Cantidades decimales');
foreach([['10','9','2'],['5','6','0']] as $v){$ok=false;try{incomingAvailability(...$v);}catch(HttpError $e){$ok=$e->status===409;}if(!$ok)throw new RuntimeException('Saldo inválido aceptado');}
echo "OK saldos tránsito y despacho; integración MySQL pendiente\n";
