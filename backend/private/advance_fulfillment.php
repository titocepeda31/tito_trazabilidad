<?php
declare(strict_types=1);

/**
 * RT-003: reglas puras de cumplimiento de ventas anticipadas.
 * Todas las cantidades son enteros en milésimas de unidad, no flotantes.
 * No escribe BD, emite DTE, registra pagos ni altera reservas existentes.
 * El adaptador futuro debe leer/bloquear el estado en una sola transacción.
 */
function advanceQuantity(int $n):int {
    if($n<0||$n>1000000000000)throw new InvalidArgumentException('Cantidad fuera de rango.');
    return $n;
}
function advanceLineBalance(int $sold,int $dispatched,int $allocated):array {
    advanceQuantity($sold);advanceQuantity($dispatched);advanceQuantity($allocated);
    if($sold===0||$dispatched>$sold||$allocated>$sold-$dispatched)throw new InvalidArgumentException('Saldo de entrega inconsistente.');
    return ['sold'=>$sold,'dispatched'=>$dispatched,'allocated'=>$allocated,'pending'=>$sold-$dispatched,'uncovered'=>$sold-$dispatched-$allocated];
}
/** Historical sold/delivered quantities remain immutable on cancellation. */
function advanceCommitmentBalance(int $sold,int $delivered,int $cancelled):array {
    advanceQuantity($sold);advanceQuantity($delivered);advanceQuantity($cancelled);
    if($sold===0||$delivered+$cancelled>$sold)throw new InvalidArgumentException('Saldo de compromiso inconsistente.');
    return ['sold_original'=>$sold,'effective_sold'=>$sold-$cancelled,'delivered'=>$delivered,'cancelled'=>$cancelled,'pending'=>$sold-$delivered-$cancelled];
}
/** State is derived from all lines, not only the lines selected for a dispatch. */
function advanceCommitmentState(array $lines):string {
    if(!$lines)throw new InvalidArgumentException('Compromiso sin líneas.');
    $hasPending=false;$hasDelivery=false;
    foreach($lines as $line){
        $b=advanceCommitmentBalance($line['sold'],$line['delivered'],$line['cancelled']);
        $hasPending=$hasPending||$b['pending']>0;$hasDelivery=$hasDelivery||$b['delivered']>0;
    }
    return $hasPending?'pending':($hasDelivery?'dispatched':'cancelled');
}
/** Distribuye stock libre sin tocar las reservas físicas previas.
 * El llamador debe ordenar las líneas en una política explícita y estable
 * (propuesta FIFO por compromiso, identificador como desempate).
 * Una asignación nunca es una salida física ni una nueva venta.
 */
function advanceAllocate(int $physical,int $ordinaryReserved,array $lines):array {
    advanceQuantity($physical);advanceQuantity($ordinaryReserved);
    if($ordinaryReserved>$physical)throw new InvalidArgumentException('Reservas físicas exceden stock.');
    $free=$physical-$ordinaryReserved;$out=[];
    foreach($lines as $row){
        $id=$row['id']??null;if(!is_int($id)||$id<1||isset($out[$id]))throw new InvalidArgumentException('Línea inválida o repetida.');
        $b=advanceLineBalance($row['sold'],$row['dispatched'],$row['allocated']);
        if($b['allocated']>$free)throw new InvalidArgumentException('Asignaciones exceden stock físico.');
        $free-=$b['allocated'];$out[$id]=$b;
    }
    $added=0;
    foreach($out as $id=>$b){
        $n=min($free,$b['uncovered']);
        $out[$id]=advanceLineBalance($b['sold'],$b['dispatched'],$b['allocated']+$n)+['new_allocation'=>$n];
        $free-=$n;$added+=$n;
    }
    return ['physical'=>$physical,'ordinary_reserved'=>$ordinaryReserved,'free'=>$free,'new_allocation'=>$added,'lines'=>$out];
}
/** Validación de una entrega parcial: consume únicamente su propia asignación.
 * La futura persistencia debe descontar stock y registrar la entrega una sola vez,
 * con series reales y DTE de traslado coordinado; no repetir venta o comisión.
 */
function advanceApplyDispatch(int $physical,int $sold,int $dispatched,int $allocated,int $quantity):array {
    advanceQuantity($physical);advanceQuantity($quantity);
    $b=advanceLineBalance($sold,$dispatched,$allocated);
    if($quantity===0||$quantity>$b['allocated']||$allocated>$physical)throw new InvalidArgumentException('Entrega supera unidades asignadas.');
    return ['physical'=>$physical-$quantity]+advanceLineBalance($sold,$dispatched+$quantity,$allocated-$quantity);
}

/** SQL DECIMAL(14,3), conversion exacta. */
function advanceMilli(mixed $value):int {
    if(is_int($value))$value=(string)$value;
    if(!is_string($value)||!preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,3}))?$/D',$value,$m))throw new InvalidArgumentException('Cantidad decimal inválida.');
    return advanceQuantity((int)$m[1]*1000+(int)str_pad($m[2]??'',3,'0'));
}
/** A una reserva con venta vinculada, sin cotización, y aún pendiente,
 * se le da el tratamiento de compromiso anticipado. Las reservas ordinarias
 * previamente constituidas conservan sus unidades; FIFO entre anticipadas.
 * No persiste asignaciones duplicadas: la cobertura se deriva del stock
 * actual y de la demanda bajo el mismo bloqueo de empresa.
 */
function advanceStockProjection(int $physical,array $rows):array {
    $ordinary=0;$regular=[];$future=[];$seen=[];
    foreach($rows as $row){
        $id=(int)$row['id'];if($id<1||isset($seen[$id]))throw new InvalidArgumentException('Reserva duplicada o inválida.');$seen[$id]=true;
        $n=advanceMilli($row['quantity']);$done=advanceMilli($row['dispatched_quantity']);
        $cancel=advanceMilli($row['cancelled_quantity']??'0');
        $commitment=advanceCommitmentBalance($n,$done,$cancel);
        if($row['sale_id']!==null&&$row['quote_id']===null){
            if($row['expires_on']!==null)throw new InvalidArgumentException('Compromiso de venta no puede vencer.');
            if($commitment['pending']===0)continue;
            $future[$id]=['id'=>$id,'sold'=>$commitment['effective_sold'],'dispatched'=>$done,'allocated'=>0];
        }else{if($cancel!==0)throw new InvalidArgumentException('Anulación ajena a venta anticipada.');$ordinary+=$commitment['pending'];advanceQuantity($ordinary);$regular[$id]=$commitment['pending'];}
    }
    // IDs son la secuencia estable de creación, dentro de la empresa.
    ksort($future,SORT_NUMERIC);
    $out=advanceAllocate($physical,$ordinary,array_values($future));
    $out['regular']=$regular;$out['committed']=$ordinary;$out['uncovered']=0;
    foreach($out['lines'] as $b){$out['committed']+=$b['pending'];$out['uncovered']+=$b['uncovered'];advanceQuantity($out['committed']);}
    $out['reserved_physical']=$physical-$out['free'];
    return $out;
}
/** Las salidas normales sólo consumen stock libre. El despacho antiguo de
 * una reserva física puede utilizar su propio saldo, nunca el de otra.
 * Las facturadas requieren su ruta de entrega específica (aún no habilitada).
 */
function advanceOrdinaryWithdrawalAllowed(array $projection,int $quantity,?int $reservationId):bool {
    advanceQuantity($quantity);
    if($quantity===0)return false;
    return $reservationId===null?$quantity<=$projection['free']:
        isset($projection['regular'][$reservationId])&&$quantity<=$projection['regular'][$reservationId];
}

/** Read-only reversal plan. Cancellation releases undelivered demand; returns
 * require actual delivery evidence. No fiscal, cash or inventory writes here. */
function advanceReversalPlan(int $sold,int $delivered,int $cancelled,int $returned,int $cancelNow,int $returnNow):array{
    foreach([$sold,$delivered,$cancelled,$returned,$cancelNow,$returnNow] as $n)advanceQuantity($n);
    if($sold===0||$delivered+$cancelled>$sold||$returned>$delivered||$cancelNow+$returnNow===0||$cancelNow>$sold-$delivered-$cancelled||$returnNow>$delivered-$returned)throw new InvalidArgumentException('Reversión excede saldo disponible.');
    return ['pending_before'=>$sold-$delivered-$cancelled,'pending_after'=>$sold-$delivered-$cancelled-$cancelNow,'cancelled_after'=>$cancelled+$cancelNow,'returned_after'=>$returned+$returnNow,'physical_return_required'=>$returnNow,'commitment_release'=>$cancelNow,'warranty_review_required'=>$returnNow>0,'fiscal_review_required'=>true,'execution_enabled'=>false];
}

/** Normalize a proposed reversal before any database transaction. */
function advanceReversalInput(array $body):array{
    if(array_diff(array_keys($body),['request_id','reason','lines']))throw new InvalidArgumentException('Campos de reversión no admitidos.');
    $rid=$body['request_id']??null;$reason=$body['reason']??null;$lines=$body['lines']??null;
    if(!is_string($rid)||!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/Di',$rid)||!is_string($reason)||trim($reason)===''||strlen($reason)>250||!is_array($lines)||!array_is_list($lines)||count($lines)<1||count($lines)>100)throw new InvalidArgumentException('Solicitud de reversión inválida.');
    $out=[];$seenUnits=[];
    foreach($lines as $l){
        if(!is_array($l)||array_diff(array_keys($l),['sale_item_id','cancel_quantity','return_quantity','dispatch_id','unit_ids']))throw new InvalidArgumentException('Detalle inválido.');
        $id=$l['sale_item_id']??null;$dispatch=$l['dispatch_id']??null;
        $cancel=advanceMilli($l['cancel_quantity']??'0');$return=advanceMilli($l['return_quantity']??'0');
        if(!is_int($id)||$id<1||($cancel===0&&$return===0)||($cancel>0&&$return>0)||($return>0&&(!is_int($dispatch)||$dispatch<1))||($cancel>0&&$dispatch!==null))throw new InvalidArgumentException('Separa cancelación y devolución por entrega.');
        $units=$l['unit_ids']??[];
        if(!is_array($units)||!array_is_list($units)||count($units)>500||($cancel>0&&$units))throw new InvalidArgumentException('Series inválidas.');
        foreach($units as $unit){
            if(!is_int($unit)||$unit<1||isset($seenUnits[$unit]))throw new InvalidArgumentException('Unidad inválida o repetida.');
            $seenUnits[$unit]=true;
        }
        if(count($seenUnits)>500)throw new InvalidArgumentException('Máximo 500 series por propuesta.');
        sort($units,SORT_NUMERIC);
        $key=$id.':'.($dispatch??0);
        if(isset($out[$key]))throw new InvalidArgumentException('Línea repetida.');
        $out[$key]=['sale_item_id'=>$id,'dispatch_id'=>$dispatch,'cancel_milli'=>$cancel,'return_milli'=>$return,'unit_ids'=>$units];
    }
    ksort($out,SORT_STRING);
    return ['request_id'=>strtolower($rid),'reason'=>trim($reason),'lines'=>array_values($out)];
}

/** Evaluate normalized requests against trusted, locked ledger balances.
 * Serialized returns require exact immutable delivery-unit evidence. */
function advanceReversalEvaluate(array $request,array $balances):array{
    $plans=[];
    foreach($request['lines'] as $line){
        $id=$line['sale_item_id'];$d=$line['dispatch_id'];
        if(!isset($balances[$id]))throw new InvalidArgumentException('Detalle ajeno a la venta.');
        $b=&$balances[$id];
        if(($b['sale_unit']??null)==='unidad'&&($line['cancel_milli']%1000!==0||$line['return_milli']%1000!==0))throw new InvalidArgumentException('Producto requiere unidades enteras.');
        if($line['return_milli']>0){
            if(!isset($b['dispatches'][$d]))throw new InvalidArgumentException('Entrega ajena al detalle.');
            $delivery=&$b['dispatches'][$d];
            if($delivery['serial_control']){
                if($line['return_milli']%1000!==0||count($line['unit_ids'])!==intdiv($line['return_milli'],1000))throw new InvalidArgumentException('Selecciona una serie entregada por unidad.');
                foreach($line['unit_ids'] as $unit){
                    if(!isset($delivery['units'][$unit])||!empty($delivery['returned_units'][$unit]))throw new InvalidArgumentException('Unidad ajena a la entrega o ya devuelta.');
                    $delivery['returned_units'][$unit]=true;
                }
            }elseif($line['unit_ids'])throw new InvalidArgumentException('Producto sin control de serie.');
            advanceQuantity($delivery['quantity']);advanceQuantity($delivery['returned']);
            if($delivery['returned']>$delivery['quantity']||$line['return_milli']>$delivery['quantity']-$delivery['returned'])throw new InvalidArgumentException('Devolución excede entrega.');
        }
        $p=advanceReversalPlan($b['sold'],$b['delivered'],$b['cancelled'],$b['returned'],$line['cancel_milli'],$line['return_milli']);
        $b['cancelled']=$p['cancelled_after'];$b['returned']=$p['returned_after'];
        if($line['return_milli']>0){$delivery['returned']+=$line['return_milli'];unset($delivery);}
        $plans[]=$line+$p;unset($b);
    }
    return ['lines'=>$plans,'execution_enabled'=>false];
}

/** Project an executed reversal without rewriting original sold/delivered quantities.
 * The caller must persist the ledger and inventory atomically; proposals are not executions.
 */
function advanceReversalInventoryProjection(int $physical,int $sold,int $delivered,int $cancelled,int $returned,int $cancelNow,int $returnNow):array{
    advanceQuantity($physical);
    $plan=advanceReversalPlan($sold,$delivered,$cancelled,$returned,$cancelNow,$returnNow);
    $after=advanceQuantity($physical+$returnNow);
    return $plan+['physical_before'=>$physical,'physical_after'=>$after,'sold_original'=>$sold,'delivered_original'=>$delivered,'net_delivered'=>$delivered-$plan['returned_after'],'commitment_closed'=>$plan['pending_after']===0];
}

/** Replay confirmed ledger lines in order. A caller must independently verify
 * the execution header, plan scope and movement evidence before supplying rows. */
function advanceReplayExecutionLines(array $balances,array $rows):array{
    $seen=[];
    foreach($rows as $row){
        $key=(int)$row['id'];$id=(int)$row['sale_item_id'];
        $d=$row['dispatch_id']===null?null:(int)$row['dispatch_id'];
        if($key<=0||isset($seen[$key])||!isset($balances[$id])||$balances[$id]['product_id']!==(int)$row['product_id'])throw new InvalidArgumentException('Historial de reversión inconsistente.');
        $seen[$key]=true;
        $cancel=advanceMilli($row['cancelled_quantity']);$return=advanceMilli($row['returned_quantity']);$units=$row['unit_ids'];
        if(($cancel>0&&($return!==0||$d!==null||$units))||($return>0&&($d===null||$d<1))||($cancel===0&&$return===0)||!array_is_list($units)||count(array_unique($units))!==count($units))throw new InvalidArgumentException('Detalle de ejecución inconsistente.');
        $line=['sale_item_id'=>$id,'dispatch_id'=>$d,'cancel_milli'=>$cancel,'return_milli'=>$return,'unit_ids'=>$units];
        $plan=advanceReversalEvaluate(['lines'=>[$line]],$balances)['lines'][0];
        $b=&$balances[$id];$b['cancelled']=$plan['cancelled_after'];$b['returned']=$plan['returned_after'];
        if($return>0){
            $b['dispatches'][$d]['returned']+=$return;
            foreach($units as $unit)$b['dispatches'][$d]['returned_units'][$unit]=true;
        }
        unset($b);
    }
    return $balances;
}
