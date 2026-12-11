<?php
declare(strict_types=1);

/** Proyección bajo bloqueo para salidas; también utilizable en lecturas coherentes.
 * Usar las reservas existentes: sin tabla nueva ni modificación de stock al recibir.
 */
function advanceReservationRows(PDO $db,int $biz,int $pid,int $wid,bool $lock=false):array {
    if($lock&&!$db->inTransaction())throw new RuntimeException('Se requiere transacción de inventario.');
    $s=$db->prepare("SELECT r.id,r.sale_id,r.quote_id,r.expires_on,i.quantity,i.dispatched_quantity FROM serial_reservation_items i JOIN serial_reservations r ON r.id=i.reservation_id AND r.business_id=i.business_id WHERE i.business_id=? AND i.product_id=? AND r.warehouse_id=? AND r.status='pending' AND ((r.sale_id IS NOT NULL AND r.quote_id IS NULL) OR r.expires_on IS NULL OR r.expires_on>=?) ORDER BY r.id".($lock?' FOR UPDATE':''));
    $s->execute([$biz,$pid,$wid,reservationToday()]);$rows=$s->fetchAll();$s->closeCursor();return $rows;
}
function advanceProjectionForStock(PDO $db,int $biz,int $pid,int $wid,mixed $physical,bool $lock=false):array {
    try{return advanceStockProjection(advanceMilli($physical),advanceReservationRows($db,$biz,$pid,$wid,$lock));}
    catch(InvalidArgumentException $e){fail('Reservas o existencias inconsistentes. Revisa inventario antes de continuar.',409);}
}
/** Punto de integración futuro, NO se expone como endpoint de creación.
 * Registrar compromiso para una venta ya creada dentro de la misma transacción,
 * sin salidas ni series inventadas. El flujo comercial debe invocarlo antes
 * de commit, después de validar factura/cliente/operación y guardas tributarias.
 * No usar para convertir ventas históricas que ya descontaron inventario.
 */
function advanceReserveRecordedSale(PDO $db,int $biz,int $saleId,int $uid,string $requestId):int {
    if(!$db->inTransaction())throw new RuntimeException('La venta y su compromiso deben guardarse juntos.');
    originLockCompany($db,$biz);
    $requestId=titoCreditUuid($requestId);
    $s=$db->prepare("SELECT s.id,s.sold_by,s.warehouse_id,s.client_id,s.client_name_snapshot,s.client_rut_snapshot,s.status FROM sales s WHERE s.id=? AND s.business_id=? FOR UPDATE");
    $s->execute([$saleId,$biz]);$sale=$s->fetch();$s->closeCursor();
    if(!$sale||$sale['status']!=='completed'||(int)$sale['sold_by']!==$uid||!$sale['warehouse_id']||!$sale['client_id']||!$sale['client_rut_snapshot']||!$sale['client_name_snapshot'])fail('La venta anticipada requiere cliente identificado, vendedor y bodega.',409);
    $rut=titoCommercialRut($sale['client_rut_snapshot']);if($rut===null||$rut==='66666666-6')fail('La venta anticipada requiere RUT real.',422);
    $s=$db->prepare('SELECT id,product_id,quantity FROM sale_items WHERE sale_id=? ORDER BY product_id,id FOR UPDATE');$s->execute([$saleId]);$lines=$s->fetchAll();$s->closeCursor();
    $items=[];foreach($lines as $line){$pid=(int)$line['product_id'];$q=advanceMilli($line['quantity']);if(!$pid||!$q||isset($items[$pid]))fail('Líneas de venta inconsistentes.',409);$items[$pid]=$line['quantity'];}
    if(!$items)fail('Venta sin productos.',409);
    $hash=hash('sha256',json_encode(['advance-sale-v1',$saleId,$uid,(int)$sale['warehouse_id'],(int)$sale['client_id'],$items],JSON_THROW_ON_ERROR));
    $s=$db->prepare('SELECT id,sale_id,quote_id,request_id,payload_hash,status FROM serial_reservations WHERE business_id=? AND (sale_id=? OR request_id=?) FOR UPDATE');$s->execute([$biz,$saleId,$requestId]);$existing=$s->fetchAll();$s->closeCursor();
    if($existing){$old=$existing[0];if(count($existing)!==1||(int)$old['sale_id']!==$saleId||$old['quote_id']!==null||$old['request_id']!==$requestId||!hash_equals($old['payload_hash'],$hash)||$old['status']!=='pending')fail('La venta ya tiene una reserva distinta.',409);return (int)$old['id'];}
    $s=$db->prepare('SELECT id FROM stock_movements WHERE business_id=? AND sale_id=? LIMIT 1 FOR UPDATE');$s->execute([$biz,$saleId]);$moved=$s->fetchColumn();$s->closeCursor();if($moved)fail('No se puede reservar como anticipada una venta con movimientos físicos.',409);
    $s=$db->prepare('INSERT INTO serial_reservations(business_id,warehouse_id,client_id,client_name,created_by,request_id,payload_hash,status,note,sale_id,expires_on) VALUES(?,?,?,?,?,?,?,\'pending\',?, ?,NULL)');
    $s->execute([$biz,(int)$sale['warehouse_id'],(int)$sale['client_id'],$sale['client_name_snapshot'],$uid,$requestId,$hash,'Venta anticipada: entrega pendiente',$saleId]);$rid=(int)$db->lastInsertId();
    $s=$db->prepare('INSERT INTO serial_reservation_items(reservation_id,business_id,product_id,quantity,dispatched_quantity) VALUES(?,?,?,?,0)');foreach($items as $pid=>$q)$s->execute([$rid,$biz,$pid,$q]);
    return $rid;
}
/** No permitir una restitución ficticia en los flujos antiguos de posventa. */
function advanceGuardLegacySaleMutation(PDO $db,int $biz,int $saleId):void {
    $s=$db->prepare("SELECT id FROM serial_reservations WHERE business_id=? AND sale_id=? AND quote_id IS NULL AND status='pending' LIMIT 1 FOR UPDATE");
    $s->execute([$biz,$saleId]);$found=$s->fetchColumn();$s->closeCursor();
    if($found)fail('Venta con entrega pendiente: requiere regularización de su compromiso antes de anular o devolver.',409);
}
