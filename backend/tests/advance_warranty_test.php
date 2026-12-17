<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/advance_fulfillment.php';
require __DIR__.'/../private/warranties.php';
require __DIR__.'/../private/advance_warranties.php';
function checkAdvWarranty(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}

$sold='2026-12-17';
$legal=advanceWarrantyTerms('legal',null,null,$sold);
$first=advanceWarrantyDates($legal,'2027-01-31');$second=advanceWarrantyDates($legal,'2027-02-15');
checkAdvWarranty($first===['starts_on'=>'2027-01-31','ends_on'=>'2027-07-31'],'Primera entrega tiene su propia fecha base.');
checkAdvWarranty($second===['starts_on'=>'2027-02-15','ends_on'=>'2027-08-15'],'Segunda entrega no hereda la fecha anterior.');
$policy=['id'=>17,'offered'=>1,'duration_value'=>1,'duration_unit'=>'months','start_event'=>'receipt','terms'=>'Condiciones originales','requires_notification'=>0];
$terms=advanceWarrantyTerms('satisfaction',$policy,'Fabricante A',$sold);
$policy['duration_value']=2;$policy['terms']='Nuevas condiciones';
checkAdvWarranty($terms['duration_value']===1&&$terms['terms']==='Condiciones originales'&&$terms['policy_id']===17,'Snapshot inmutable de condiciones.');
checkAdvWarranty(advanceWarrantyDates($terms,'2027-01-31')['ends_on']==='2027-02-28','Término calendario correcto.');
$salePolicy=array_replace($policy,['start_event'=>'sale','requires_notification'=>1,'duration_value'=>12]);
$manufacturer=advanceWarrantyTerms('manufacturer',$salePolicy,'Fabricante A',$sold);
checkAdvWarranty($manufacturer['activation_status']==='pending'&&advanceWarrantyDates($manufacturer,'2027-02-15')['starts_on']===$sold,'Respeta condiciones pactadas de inicio por venta.');
$installation=advanceWarrantyTerms('manufacturer',array_replace($salePolicy,['start_event'=>'installation']),'Fabricante A',$sold);
checkAdvWarranty(advanceWarrantyDates($installation,'2027-02-15')===['starts_on'=>null,'ends_on'=>null],'No inventar instalación.');
$unknown=advanceWarrantyTerms('manufacturer',null,null,$sold);
checkAdvWarranty($unknown['offered']===null&&$unknown['activation_status']==='unknown'&&advanceWarrantyDates($unknown,'2027-02-15')['starts_on']===null,'No inventar garantía de fabricante.');
$notOffered=advanceWarrantyTerms('satisfaction',array_replace($policy,['offered'=>0]),null,$sold);
checkAdvWarranty($notOffered['duration_value']===null&&advanceWarrantyDates($notOffered,'2027-02-15')['starts_on']===null,'No activar garantía no ofrecida.');
checkAdvWarranty(advanceWarrantyChileDate('2026-12-18 01:00:00')==='2026-12-17','Fecha comercial de Chile; no UTC.');
checkAdvWarranty(advanceWarrantyTargets(false,1250,[])===[['unit_id'=>null,'unit_key'=>0,'quantity_milli'=>1250]],'Lote no serializado fraccionario.');
checkAdvWarranty(advanceWarrantyTargets(true,2000,[5,7])===[['unit_id'=>5,'unit_key'=>5,'quantity_milli'=>1000],['unit_id'=>7,'unit_key'=>7,'quantity_milli'=>1000]],'Una cobertura por serie física.');
foreach([[true,2000,[5]],[true,2000,[5,5]],[false,1000,[5]],[true,1250,[5]],[false,0,[]]] as [$controlled,$qty,$units]){
    $blocked=false;try{advanceWarrantyTargets($controlled,$qty,$units);}catch(InvalidArgumentException $e){$blocked=true;}checkAdvWarranty($blocked,'Cantidad o series inconsistentes aceptadas.');
}
$blocked=false;try{advanceWarrantyDates($legal,'2026-12-16');}catch(InvalidArgumentException $e){$blocked=true;}checkAdvWarranty($blocked,'Entrega anterior a venta aceptada.');
checkAdvWarranty(warrantyDeliveryScope([])===['',[]],'Compatibilidad antes de la migración.');
checkAdvWarranty(warrantyDeliveryScope(['advance_dispatch_id'=>null])===[' AND a.advance_dispatch_id <=> ?',[null]],'Coberturas históricas aisladas tras SQL 102.');
checkAdvWarranty(warrantyDeliveryScope(['advance_dispatch_id'=>5])===[' AND a.advance_dispatch_id <=> ?',[5]],'Suspensiones por entrega específica.');
echo "OK condiciones congeladas, fechas por entrega, series, cantidades y ámbitos de suspensión\n";
