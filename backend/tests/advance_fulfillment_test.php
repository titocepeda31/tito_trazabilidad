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

require __DIR__.'/../private/advance_reversals.php';
$requestId='abcd1234-0000-0000-0000-0123456789ab';
$input=fn(array $lines)=>advanceReversalInput(['request_id'=>$requestId,'reason'=>' Prueba de devolución ','lines'=>$lines]);
$balances=[10=>['sale_item_id'=>10,'product_id'=>99,'name'=>'Equipo','sale_unit'=>'unidad','sold'=>5000,'delivered'=>3000,'cancelled'=>0,'returned'=>0,'dispatches'=>[
    20=>['quantity'=>2000,'returned'=>0,'serial_control'=>true,'units'=>[101=>['unit_id'=>101,'serial_number'=>'S101'],102=>['unit_id'=>102,'serial_number'=>'S102']],'returned_units'=>[]],
    21=>['quantity'=>1000,'returned'=>0,'serial_control'=>true,'units'=>[103=>['unit_id'=>103,'serial_number'=>'S103']],'returned_units'=>[]],
]]];
$cancel=['sale_item_id'=>10,'cancel_quantity'=>'1'];
$return=['sale_item_id'=>10,'dispatch_id'=>20,'return_quantity'=>'2','unit_ids'=>[102,101]];
$req=$input([$return,$cancel]);
$r=advanceReversalEvaluate($req,$balances);
assertAdvance(count($r['lines'])===2&&!$r['execution_enabled']&&$r['lines'][0]['pending_after']===1000&&$r['lines'][1]['returned_after']===2000,'Reversión mixta serializada');
assertAdvance($req===$input([$cancel,array_replace($return,['unit_ids'=>[101,102]])]),'Solicitud canónica');
$ctx=['sale_id'=>1,'reservation_id'=>2,'balances'=>$balances];
$snapshot=advanceReversalSnapshot($ctx,$req);
assertAdvance($snapshot['lines'][1]['units'][0]['serial_number']==='S101'&&!$snapshot['execution_enabled'],'Evidencia de serie y bloqueo');
assertAdvance(advanceReversalDigest($snapshot)===advanceReversalDigest(advanceReversalSnapshot($ctx,$req)),'Huella reproducible');
$changed=$ctx;$changed['balances'][10]['returned']=1000;$changed['balances'][10]['dispatches'][21]['returned']=1000;
assertAdvance(advanceReversalDigest($snapshot)!==advanceReversalDigest(advanceReversalSnapshot($changed,$req)),'Huella cambia con saldo');
foreach([
    [$return,array_replace($return,['dispatch_id'=>21])],
    [array_replace($return,['unit_ids'=>[101,103]])],
    [array_replace($return,['unit_ids'=>[]])],
    [array_replace($return,['return_quantity'=>'1.5'])],
    [array_replace($return,['sale_item_id'=>11])],
    [array_replace($cancel,['cancel_quantity'=>'3'])],
    [array_replace($cancel,['cancel_quantity'=>'0.5'])],
    [array_replace($cancel,['unit_ids'=>[101]])],
    [$cancel,$cancel],
] as $lines){
    $blocked=false;try{advanceReversalEvaluate($input($lines),$balances);}catch(InvalidArgumentException $e){$blocked=true;}
    assertAdvance($blocked,'Reversión inválida aceptada');
}
$nonSerial=$balances;$nonSerial[10]['dispatches'][20]['serial_control']=false;
$blocked=false;try{advanceReversalEvaluate($input([$return]),$nonSerial);}catch(InvalidArgumentException $e){$blocked=true;}assertAdvance($blocked,'Serie no admitida en no serializado');
$already=$balances;$already[10]['returned']=1000;$already[10]['dispatches'][20]['returned']=1000;$already[10]['dispatches'][20]['returned_units'][101]=true;
$blocked=false;try{advanceReversalEvaluate($input([array_replace($return,['return_quantity'=>'1','unit_ids'=>[101]])]),$already);}catch(InvalidArgumentException $e){$blocked=true;}assertAdvance($blocked,'Serie ya devuelta');
echo "OK propuestas por entrega, series e integridad\n";

$r=advanceReversalInventoryProjection(3000,5000,2000,0,0,3000,0);
assertAdvance($r['physical_after']===3000&&$r['commitment_closed']&&$r['sold_original']===5000,'Cancelación sin entrada física');
$r=advanceReversalInventoryProjection(3000,5000,2000,1000,1000,1000,1000);
assertAdvance($r['physical_after']===4000&&$r['net_delivered']===0&&$r['pending_after']===1000,'Retorno físico sin reabrir compromiso');
$blocked=false;try{advanceReversalInventoryProjection(1000000000000,1000,1000,0,0,0,1000);}catch(InvalidArgumentException $e){$blocked=true;}
assertAdvance($blocked,'Stock fuera de rango');

$partial=array_replace($first,['quantity'=>'5.000','dispatched_quantity'=>'2.000','cancelled_quantity'=>'2.000']);
$r=advanceStockProjection(5000,[$partial,$second,$normal]);
assertAdvance($r['physical']===5000&&$r['lines'][2]['pending']===1000&&$r['lines'][3]['allocated']===2000&&$r['free']===0,'Anulación parcial libera cobertura FIFO');
$closed=array_replace($partial,['cancelled_quantity'=>'3.000']);
$r=advanceStockProjection(5000,[$closed,$second,$normal]);
assertAdvance(!isset($r['lines'][2])&&$r['free']===1000,'Compromiso cerrado no retiene stock');
foreach([array_replace($partial,['cancelled_quantity'=>'4.000']),array_replace($normal,['cancelled_quantity'=>'1.000'])] as $bad){
 $blocked=false;try{advanceStockProjection(5000,[$bad]);}catch(InvalidArgumentException $e){$blocked=true;}
 assertAdvance($blocked,'Anulación inconsistente aceptada');
}
echo "OK liberación FIFO por anulaciones ejecutadas\n";

// SQL 104 reconstructed state: proposal rows are never supplied to this replay.
$execCancel=['id'=>1,'sale_item_id'=>10,'product_id'=>99,'dispatch_id'=>null,'cancelled_quantity'=>'1.000','returned_quantity'=>'0.000','unit_ids'=>[]];
$execReturn=['id'=>2,'sale_item_id'=>10,'product_id'=>99,'dispatch_id'=>20,'cancelled_quantity'=>'0.000','returned_quantity'=>'1.000','unit_ids'=>[101]];
$replayed=advanceReplayExecutionLines($balances,[$execCancel,$execReturn]);
assertAdvance($replayed[10]['sold']===5000&&$replayed[10]['delivered']===3000&&$replayed[10]['cancelled']===1000&&$replayed[10]['returned']===1000,'Ledger preserves originals');
assertAdvance($replayed[10]['dispatches'][20]['returned_units'][101]&&advanceCommitmentState($replayed)==='pending','Ledger marks only returned units');
assertAdvance(advanceReplayExecutionLines($balances,[])===$balances,'No execution no changes');
assertAdvance(advanceCommitmentState([['sold'=>5000,'delivered'=>2000,'cancelled'=>3000]])==='dispatched','Partial delivery plus cancellations closes commitment');
assertAdvance(advanceCommitmentState([['sold'=>5000,'delivered'=>0,'cancelled'=>5000]])==='cancelled','No physical delivery cancellation closure');
assertAdvance(advanceCommitmentState([['sold'=>5000,'delivered'=>2000,'cancelled'=>3000],['sold'=>1000,'delivered'=>0,'cancelled'=>0]])==='pending','All lines determine closure');
assertAdvance(advanceCommitmentBalance(5000,2000,1000)['pending']===2000,'Dispatch considers cancellation');
foreach([
    [$execCancel,$execCancel],
    [$execReturn,array_replace($execReturn,['id'=>3])],
    [array_replace($execCancel,['product_id'=>100])],
    [array_replace($execCancel,['cancelled_quantity'=>'3.000'])],
    [array_replace($execCancel,['dispatch_id'=>20])],
    [array_replace($execReturn,['unit_ids'=>[103]])],
    [array_replace($execReturn,['returned_quantity'=>'2.000','unit_ids'=>[101,101]])],
    [array_replace($execReturn,['cancelled_quantity'=>'1.000'])],
] as $bad){
    $blocked=false;try{advanceReplayExecutionLines($balances,$bad);}catch(InvalidArgumentException $e){$blocked=true;}
    assertAdvance($blocked,'Invalid execution history accepted');
}
$blocked=false;try{advanceStockProjection(5000,[$closed,$closed]);}catch(InvalidArgumentException $e){$blocked=true;}
assertAdvance($blocked,'Duplicate closed reservation accepted');
echo "OK SQL 104 replay, exact balances and closure across lines\n";
