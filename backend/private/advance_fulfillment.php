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
