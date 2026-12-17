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

$normal=['id'=>1,'sale_id'=>null,'quote_id'=>5,'expires_on'=>'2027-01-01','quantity'=>'2.000','dispatched_quantity'=>'0.000'];
$first=['id'=>2,'sale_id'=>101,'quote_id'=>null,'expires_on'=>null,'quantity'=>'3.000','dispatched_quantity'=>'0.000'];
$second=['id'=>3,'sale_id'=>102,'quote_id'=>null,'expires_on'=>null,'quantity'=>'2.000','dispatched_quantity'=>'0.000'];
$r=advanceStockProjection(5000,[$second,$normal,$first]);
assertAdvance($r['free']===0&&$r['lines'][2]['allocated']===3000&&$r['lines'][3]['allocated']===0&&$r['uncovered']===2000,'FIFO y reserva ordinaria');
assertAdvance(advanceOrdinaryWithdrawalAllowed($r,2000,1)&&!advanceOrdinaryWithdrawalAllowed($r,2001,1)&&!advanceOrdinaryWithdrawalAllowed($r,1000,null)&&!advanceOrdinaryWithdrawalAllowed($r,1000,2),'Guardas de salidas');
$r=advanceStockProjection(10000,[$first,$second,$normal]);
assertAdvance($r['free']===3000&&$r['reserved_physical']===7000&&$r['uncovered']===0,'Recepción cubre compromiso antes de liberar');
assertAdvance(advanceOrdinaryWithdrawalAllowed($r,3000,null)&&!advanceOrdinaryWithdrawalAllowed($r,3001,null),'Protege stock comprometido');
$r=advanceStockProjection(0,[$first]);assertAdvance($r['free']===0&&$r['uncovered']===3000,'Sin inventario negativo');
assertAdvance(advanceMilli('1.125')===1125,'Decimal exacto');
$bad=$first;$bad['expires_on']='2026-12-01';$blocked=false;try{advanceStockProjection(5000,[$bad]);}catch(InvalidArgumentException $e){$blocked=true;}assertAdvance($blocked,'No vence compromiso facturado');
echo "OK cobertura FIFO, reservas ordinarias y guardas de salida\n";

$r=advanceReversalPlan(4000,0,0,0,4000,0);
assertAdvance($r['pending_after']===0&&$r['commitment_release']===4000&&$r['physical_return_required']===0&&!$r['execution_enabled'],'Anular sin entrega no devuelve stock');
$r=advanceReversalPlan(4000,2000,0,0,1000,1000);
assertAdvance($r['pending_after']===1000&&$r['physical_return_required']===1000&&$r['warranty_review_required'],'Reversión mixta separa compromiso y devolución');
$r=advanceReversalPlan(4000,4000,0,1000,0,3000);
assertAdvance($r['returned_after']===4000&&$r['pending_after']===0,'Devolución total acumulada no reabre compromiso');
foreach([[4000,2000,1000,0,2000,0],[4000,2000,0,1000,0,2000],[4000,0,0,0,0,1000],[4000,0,0,0,0,0]] as $args){
    $blocked=false;try{advanceReversalPlan(...$args);}catch(InvalidArgumentException $e){$blocked=true;}
    assertAdvance($blocked,'Reversión inválida aceptada');
}
echo "OK saldos de anulación y devolución anticipada\n";
