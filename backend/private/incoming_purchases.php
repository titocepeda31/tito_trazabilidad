<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// Cantidades exactas en milésimas; operaciones de mutación bajo bloqueo de empresa.
function incomingMillis(mixed $q): int {
    if(!is_numeric($q)||!is_finite((float)$q)||(float)$q<0||(float)$q>1000000000||abs((float)$q*1000-round((float)$q*1000))>0.0001)fail('Cantidad de compra o reserva inválida.',422);
    return (int)round((float)$q*1000);
}
function incomingDecimal(int $n): string {return number_format($n/1000,3,'.','');}
function incomingAvailability(mixed $ordered,mixed $received,mixed $committed): int {
    $o=incomingMillis($ordered);$r=incomingMillis($received);$c=incomingMillis($committed);
    if($r>$o||$c>$o-$r)fail('Revisa los saldos de la compra pendiente.',409);
    return $o-$r-$c;
}
function incomingPendingColumn(PDO $db): bool {
    static $ready=null;if($ready!==null)return $ready;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='serial_reservation_items' AND COLUMN_NAME='incoming_pending_quantity'");
    $ready=(int)$s->fetchColumn()===1;$s->closeCursor();return $ready;
}
function incomingReady(PDO $db): bool {
    static $ready=null;if($ready!==null)return $ready;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('incoming_purchases','incoming_purchase_items','incoming_reservation_links','incoming_purchase_receipts')");
    $tables=(int)$s->fetchColumn();$s->closeCursor();return $ready=$tables===4&&incomingPendingColumn($db);
}
function incomingRequire(PDO $db): void {if(!incomingReady($db))fail('La gestión de mercadería en tránsito aún no está disponible.',503);}
function incomingPhysicalExpression(PDO $db,string $alias='i'): string {
    // Alias fijo de las consultas internas; jamás procede del usuario.
    return $alias.'.quantity-'.$alias.'.dispatched_quantity'.(incomingPendingColumn($db)?'-'.$alias.'.incoming_pending_quantity':'');
}
function incomingHeader(PDO $db,int $biz,int $id):array{
    incomingRequire($db);$s=$db->prepare('SELECT * FROM incoming_purchases WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$id]);$p=$s->fetch();$s->closeCursor();if(!$p)fail('Compra pendiente no encontrada.',404);return $p;
}
function incomingCommitted(PDO $db,int $biz,int $id,int $pid): int {
    $s=$db->prepare("SELECT i.incoming_pending_quantity FROM incoming_reservation_links l JOIN serial_reservation_items i ON i.reservation_id=l.reservation_id AND i.product_id=l.product_id AND i.business_id=l.business_id JOIN serial_reservations r ON r.id=i.reservation_id AND r.business_id=i.business_id WHERE l.business_id=? AND l.purchase_id=? AND l.product_id=? AND r.status='pending' AND (r.expires_on IS NULL OR r.expires_on>=?) ORDER BY r.id FOR UPDATE");
    $s->execute([$biz,$id,$pid,reservationToday()]);$n=0;foreach($s->fetchAll(PDO::FETCH_COLUMN) as $q)$n+=incomingMillis($q);$s->closeCursor();return $n;
}
function incomingRequireFree(PDO $db,int $biz,int $id,int $pid,float $qty): void {
    $s=$db->prepare('SELECT ordered_quantity,received_quantity FROM incoming_purchase_items WHERE business_id=? AND purchase_id=? AND product_id=? FOR UPDATE');$s->execute([$biz,$id,$pid]);$item=$s->fetch();$s->closeCursor();
    if(!$item)fail('La compra seleccionada no contiene todos los productos de la cotización.',409);
    $free=incomingAvailability($item['ordered_quantity'],$item['received_quantity'],incomingDecimal(incomingCommitted($db,$biz,$id,$pid)));
    if(incomingMillis($qty)>$free)fail('No hay suficiente mercadería por recibir libre de compromisos en esta compra.',409);
}
function incomingLinkReservation(PDO $db,int $biz,int $purchase,int $res,int $pid,mixed $qty):void{
    $quantity=incomingDecimal(incomingMillis($qty));
    $s=$db->prepare('INSERT INTO incoming_reservation_links(business_id,purchase_id,reservation_id,product_id,original_quantity) VALUES(?,?,?,?,?)');$s->execute([$biz,$purchase,$res,$pid,$quantity]);
    $s=$db->prepare('UPDATE serial_reservation_items SET incoming_pending_quantity=? WHERE business_id=? AND reservation_id=? AND product_id=?');$s->execute([$quantity,$biz,$res,$pid]);if($s->rowCount()!==1)throw new RuntimeException('No se vinculó la reserva a la compra.');
}
function incomingDispatchAllowed(mixed $quantity,mixed $dispatched,mixed $pending,mixed $wanted):bool{
    $total=incomingMillis($quantity);$done=incomingMillis($dispatched);$wait=incomingMillis($pending);
    if($done+$wait>$total)fail('Saldo de reserva inconsistente.',409);
    return incomingMillis($wanted)<=$total-$done-$wait;
}
// Se ejecuta una vez dentro de la recepción existente; reintento de recepción sale antes de este punto.
function incomingApplyReceipt(PDO $db,int $biz,int $purchase,int $receipt,?int $supplier,int $warehouse,array $specs,array $newSpecs):void{
    if(!$db->inTransaction())throw new LogicException('Se requiere la transacción de recepción.');
    $p=incomingHeader($db,$biz,$purchase);
    if($supplier!==(int)$p['supplier_id']||$warehouse!==(int)$p['warehouse_id'])fail('Proveedor o bodega no coinciden con la compra pendiente.',409);
    if($newSpecs||!$specs)fail('Vincula únicamente productos registrados en la compra pendiente.',422);
    $s=$db->prepare('SELECT ordered_quantity,received_quantity FROM incoming_purchase_items WHERE business_id=? AND purchase_id=? AND product_id=? FOR UPDATE');
    $up=$db->prepare('UPDATE incoming_purchase_items SET received_quantity=received_quantity+? WHERE business_id=? AND purchase_id=? AND product_id=? AND received_quantity+?<=ordered_quantity');
    foreach($specs as $pid=>$spec){
        $pid=(int)$pid;$qty=incomingMillis($spec['quantity']);if($qty<=0)fail('Cantidad recibida inválida.',422);
        $s->execute([$biz,$purchase,$pid]);$line=$s->fetch();$s->closeCursor();
        if(!$line||$qty>incomingMillis($line['ordered_quantity'])-incomingMillis($line['received_quantity']))fail('Recepción superior o ajena a la compra pendiente.',409);
        $committed=incomingCommitted($db,$biz,$purchase,$pid);
        incomingAvailability($line['ordered_quantity'],$line['received_quantity'],incomingDecimal($committed));
        $v=incomingDecimal($qty);$up->execute([$v,$biz,$purchase,$pid,$v]);if($up->rowCount()!==1)fail('Cambió el saldo por recibir.',409);
        // Primero asigna la mercadería recibida a compromisos vigentes de la misma compra, en orden.
        $r=$db->prepare("SELECT i.reservation_id,i.incoming_pending_quantity FROM incoming_reservation_links l JOIN serial_reservation_items i ON i.reservation_id=l.reservation_id AND i.product_id=l.product_id AND i.business_id=l.business_id JOIN serial_reservations h ON h.id=i.reservation_id AND h.business_id=i.business_id WHERE l.business_id=? AND l.purchase_id=? AND l.product_id=? AND i.incoming_pending_quantity>0 AND h.status='pending' AND (h.expires_on IS NULL OR h.expires_on>=?) ORDER BY h.id FOR UPDATE");
        $r->execute([$biz,$purchase,$pid,reservationToday()]);$rows=$r->fetchAll();$r->closeCursor();
        $u=$db->prepare('UPDATE serial_reservation_items SET incoming_pending_quantity=incoming_pending_quantity-? WHERE business_id=? AND reservation_id=? AND product_id=? AND incoming_pending_quantity>=?');
        foreach($rows as $row){if($qty===0)break;$allocated=min($qty,incomingMillis($row['incoming_pending_quantity']));if(!$allocated)continue;$v=incomingDecimal($allocated);$u->execute([$v,$biz,(int)$row['reservation_id'],$pid,$v]);if($u->rowCount()!==1)fail('Cambió el compromiso de recepción.',409);$qty-=$allocated;}
    }
    $s=$db->prepare('INSERT INTO incoming_purchase_receipts(receipt_id,business_id,purchase_id) VALUES(?,?,?)');$s->execute([$receipt,$biz,$purchase]);
}
function registerIncomingPurchaseRoutes(RouteCollectorProxy $group):void {
    $group->get('/incoming-purchases',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();if(!incomingReady($db))return respond($response,['available'=>false,'purchases'=>[]]);
        $s=$db->prepare('SELECT h.id,h.supplier_id,h.warehouse_id,h.purchase_reference,h.expected_on,h.created_at,p.name supplier_name,w.name warehouse_name FROM incoming_purchases h JOIN suppliers p ON p.id=h.supplier_id AND p.business_id=h.business_id JOIN warehouses w ON w.id=h.warehouse_id AND w.business_id=h.business_id WHERE h.business_id=? ORDER BY EXISTS(SELECT 1 FROM incoming_purchase_items i WHERE i.business_id=h.business_id AND i.purchase_id=h.id AND i.received_quantity<i.ordered_quantity) DESC,h.id DESC LIMIT 200');$s->execute([$biz]);$headers=$s->fetchAll();$s->closeCursor();
        $items=$db->prepare("SELECT i.product_id,p.name,p.sku,p.sale_unit,i.ordered_quantity,i.received_quantity,COALESCE((SELECT SUM(ri.incoming_pending_quantity) FROM incoming_reservation_links l JOIN serial_reservation_items ri ON ri.reservation_id=l.reservation_id AND ri.product_id=l.product_id AND ri.business_id=l.business_id JOIN serial_reservations r ON r.id=ri.reservation_id AND r.business_id=ri.business_id WHERE l.business_id=i.business_id AND l.purchase_id=i.purchase_id AND l.product_id=i.product_id AND r.status='pending' AND (r.expires_on IS NULL OR r.expires_on>=?)),0) committed_quantity FROM incoming_purchase_items i JOIN products p ON p.id=i.product_id AND p.business_id=i.business_id WHERE i.business_id=? AND i.purchase_id=? ORDER BY p.name");
        foreach($headers as &$h){$items->execute([reservationToday(),$biz,$h['id']]);$lines=$items->fetchAll();$items->closeCursor();foreach($lines as &$l)$l['available_quantity']=incomingDecimal(incomingAvailability($l['ordered_quantity'],$l['received_quantity'],$l['committed_quantity']));unset($l);$h['items']=$lines;}unset($h);
        return respond($response,['available'=>true,'purchases'=>$headers]);
    });
    $group->post('/incoming-purchases',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$db=db();incomingRequire($db);$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','supplier_id','warehouse_id','purchase_reference','expected_on','items']))fail('Datos de compra inválidos.',422);
        $rid=$b['request_id']??null;if(!is_string($rid)||!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/iD',$rid))fail('Identificador de compra inválido.',422);$rid=strtolower($rid);
        $supplier=originId($b['supplier_id']??null,'supplier_id');$warehouse=originId($b['warehouse_id']??null,'warehouse_id');if(!$supplier||!$warehouse)fail('Selecciona proveedor y bodega.',422);
        $reference=requireString($b,'purchase_reference',80);$eta=($b['expected_on']??null)===null?null:reservationDate($b['expected_on']);
        $items=$b['items']??null;if(!is_array($items)||!array_is_list($items)||!count($items)||count($items)>80)fail('Agrega entre 1 y 80 productos.',422);
        $spec=[];foreach($items as $i){if(!is_array($i)||array_diff(array_keys($i),['product_id','quantity']))fail('Producto inválido.',422);$pid=originId($i['product_id']??null,'product_id');$raw=$i['quantity']??null;if(!$pid||isset($spec[$pid])||!is_int($raw)&&!is_float($raw)||incomingMillis($raw)<=0)fail('Cantidad o producto inválido.',422);$spec[$pid]=incomingDecimal(incomingMillis($raw));}ksort($spec,SORT_NUMERIC);
        $hash=hash('sha256',json_encode([$supplier,$warehouse,$reference,$eta,$spec],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        try{$db->beginTransaction();originLockCompany($db,$biz);
            $s=$db->prepare('SELECT id,payload_hash FROM incoming_purchases WHERE business_id=? AND request_id=? FOR UPDATE');$s->execute([$biz,$rid]);$old=$s->fetch();$s->closeCursor();
            if($old){if(!hash_equals($old['payload_hash'],$hash))fail('La compra ya se registró con otros datos.',409);$db->commit();return respond($response,['ok'=>true,'purchase_id'=>(int)$old['id'],'already_recorded'=>true]);}
            originRow($db,'suppliers',$biz,$supplier,'supplier_id');$s=$db->prepare('SELECT id FROM warehouses WHERE business_id=? AND id=? AND is_active=1 FOR UPDATE');$s->execute([$biz,$warehouse]);$exists=$s->fetchColumn()!==false;$s->closeCursor();if(!$exists)fail('Selecciona una bodega activa.',422);
            $s=$db->prepare('SELECT sale_unit FROM products WHERE business_id=? AND id=? AND is_active=1 FOR UPDATE');
            foreach($spec as $pid=>$q){$s->execute([$biz,$pid]);$unit=$s->fetchColumn();$s->closeCursor();if($unit===false||($unit==='unidad'&&incomingMillis($q)%1000!==0))fail('Producto o cantidad incompatible con la unidad de venta.',422);}
            $s=$db->prepare('INSERT INTO incoming_purchases(business_id,supplier_id,warehouse_id,purchase_reference,expected_on,created_by,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?)');$s->execute([$biz,$supplier,$warehouse,$reference,$eta,$uid,$rid,$hash]);$id=(int)$db->lastInsertId();
            $s=$db->prepare('INSERT INTO incoming_purchase_items(purchase_id,business_id,product_id,ordered_quantity) VALUES(?,?,?,?)');foreach($spec as $pid=>$q)$s->execute([$id,$biz,$pid,$q]);
            $db->commit();return respond($response,['ok'=>true,'purchase_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Ya existe una compra con esa referencia para este proveedor.',409);throw $e;}
    });
}
