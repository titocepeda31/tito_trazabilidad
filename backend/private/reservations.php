<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// Fecha inclusiva de vencimiento, zona comercial de Chile; NULL es una reserva histórica sin fecha.
function reservationToday(): string {
    return (new DateTimeImmutable('now',new DateTimeZone('America/Santiago')))->format('Y-m-d');
}
function reservationDate(mixed $v): string {
    if(!is_string($v)||!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$v))fail('Fecha de vencimiento inválida.',422);
    $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v,new DateTimeZone('America/Santiago'));
    if(!$d||$d->format('Y-m-d')!==$v||substr($v,0,4)<'1000')fail('Fecha de vencimiento inválida.',422);
    return $v;
}
function reservationExpired(?string $date): bool {return $date!==null&&$date<reservationToday();}
function reservationEffective(array $r): array {
    $r['advance_commitment']=$r['status']==='pending'&&!empty($r['sale_id'])&&empty($r['quote_id']);
    $r['effective_status']=$r['status']==='pending'&&!$r['advance_commitment']&&reservationExpired($r['expires_on']??null)?'expired':$r['status'];
    if($r['advance_commitment'])$r['can_cancel']=0;
    return $r;
}
// Todas las mutaciones de reservas y salidas serializadas toman bloqueo de empresa.
// Nombre histórico: ahora suma reservas de cualquier producto.
function serialReservedQuantity(PDO $db,int $biz,int $pid,int $wid,?int $except=null): float {
    $rows=advanceReservationRows($db,$biz,$pid,$wid,$db->inTransaction());$sum=0;
    foreach($rows as $row){
        if($except!==null&&(int)$row['id']===$except)continue;
        $balance=advanceCommitmentBalance(advanceMilli($row['quantity']),advanceMilli($row['dispatched_quantity']),advanceMilli($row['cancelled_quantity']??'0'));
        $sum=advanceQuantity($sum+$balance['pending']);
    }
    return $sum/1000;
}
function reservationRemainingTotal(array $rows): float {
    $n=0.0;
    foreach($rows as $row){
        $raw=$row['quantity']??null;
        if(!is_numeric($raw)||!is_finite((float)$raw)||(float)$raw<0||(float)$raw>1000000000)fail('Saldo de reserva inconsistente. Revisa el inventario antes de continuar.',409);
        $n+=(float)$raw;
        if($n>1000000000)fail('Saldo reservado fuera de rango.',409);
    }
    return round($n,3);
}
function serialRequireFree(PDO $db,int $biz,int $pid,int $wid,float $qty,?int $except=null): void {
    $s=$db->prepare('SELECT qty FROM warehouse_stocks WHERE business_id=? AND product_id=? AND warehouse_id=? FOR UPDATE');$s->execute([$biz,$pid,$wid]);$physical=$s->fetchColumn();$s->closeCursor();
    if($physical===false)fail('Stock de bodega no configurado.',409);
    $projection=advanceProjectionForStock($db,$biz,$pid,$wid,$physical,true);
    if(!advanceOrdinaryWithdrawalAllowed($projection,(int)round($qty*1000),$except))fail('Stock libre insuficiente: existen unidades comprometidas en reservas.',409);
}
function reservationId(mixed $v): int {if(!is_int($v)||$v<1)fail('Reserva inválida.',422);return $v;}
function reservationLockForSale(PDO $db,int $biz,int $rid,int $client,int $wid,array $wanted): void {
    $s=$db->prepare('SELECT client_id,warehouse_id,status,quote_id,expires_on,sale_id FROM serial_reservations WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$rid]);$row=$s->fetch();$s->closeCursor();
    if(!$row||$row['status']!=='pending'||(int)$row['client_id']!==$client||(int)$row['warehouse_id']!==$wid)fail('Reserva no vigente o no corresponde a cliente y bodega.',409);
    if($row['sale_id']!==null)fail('La venta ya está registrada: no generar otra venta al despachar.',409);
    if(reservationExpired($row['expires_on']))fail('Reserva vencida: su saldo ya no está comprometido.',409);
    if($row['quote_id']!==null)fail('Despacha esta reserva desde la cotización #'.$row['quote_id'].' para conservar sus precios.',409);
    $s=$db->prepare('SELECT product_id,quantity FROM serial_reservation_items WHERE business_id=? AND reservation_id=? ORDER BY product_id FOR UPDATE');$s->execute([$biz,$rid]);$lines=$s->fetchAll();$s->closeCursor();
    if(count($lines)!==count($wanted))fail('Despacha exactamente los productos reservados.',422);
    foreach($lines as $l){$p=(int)$l['product_id'];$v=$wanted[$p]??null;if(!$v||!isset($v['serial_numbers'])||count($v['serial_numbers'])!==(int)$l['quantity']||(float)$v['quantity']!==(float)$l['quantity'])fail('Cantidad y series deben coincidir con la reserva.',422);}
}
function reservationComplete(PDO $db,int $biz,int $rid,int $sale,int $uid): void {
    $s=$db->prepare("UPDATE serial_reservations SET status='dispatched',sale_id=?,closed_by=?,closed_at=UTC_TIMESTAMP() WHERE id=? AND business_id=? AND status='pending'");$s->execute([$sale,$uid,$rid,$biz]);if($s->rowCount()!==1)fail('Reserva no disponible.',409);
    $s=$db->prepare('UPDATE serial_reservation_items SET dispatched_quantity=quantity WHERE business_id=? AND reservation_id=?');$s->execute([$biz,$rid]);
}
function registerReservationRoutes(RouteCollectorProxy $group): void {
    $group->get('/sales/reservations',static function(Request $request,Response $response): Response {
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$q=$request->getQueryParams();$wid=filter_var($q['warehouse_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($wid===false)fail('Bodega inválida.',422);$db=db();$wid=titoSaleLocation($db,$u,$wid,true,$request);
        $s=$db->prepare("SELECT r.id,r.quote_id,r.client_id,r.client_name,r.warehouse_id,r.status,r.note,r.sale_id,r.created_at,r.closed_at,r.cancel_reason,r.expires_on,(r.created_by=? OR ?=1) AS can_cancel FROM serial_reservations r WHERE r.business_id=? AND r.warehouse_id=? ORDER BY (r.status='pending' AND (r.expires_on IS NULL OR r.expires_on>=?)) DESC,r.id DESC LIMIT 100");
        $s->execute([(int)$u['id'],($u['role']??'')==='admin'?1:0,$biz,$wid,reservationToday()]);$rows=$s->fetchAll();$s->closeCursor();
        $s=$db->prepare('SELECT i.product_id,i.quantity,i.dispatched_quantity,(i.quantity-i.dispatched_quantity) AS remaining_quantity,p.name,p.sku,p.sale_unit,EXISTS(SELECT 1 FROM serial_product_controls c WHERE c.business_id=i.business_id AND c.product_id=i.product_id) AS serial_control FROM serial_reservation_items i JOIN products p ON p.id=i.product_id AND p.business_id=i.business_id WHERE i.business_id=? AND i.reservation_id=? ORDER BY i.product_id');
        $projections=[];$stock=$db->prepare('SELECT qty FROM warehouse_stocks WHERE business_id=? AND warehouse_id=? AND product_id=?');
        foreach($rows as &$r){$s->execute([$biz,$r['id']]);$r['items']=$s->fetchAll();$s->closeCursor();
            if($r['sale_id']===null||$r['quote_id']!==null||$r['expires_on']!==null)continue;
            foreach($r['items'] as &$item){$pid=(int)$item['product_id'];
                $cancelled=advanceExecutedCancellation($db,$biz,(int)$r['sale_id'],(int)$r['id'],$pid);
                $balance=advanceCommitmentBalance(advanceMilli($item['quantity']),advanceMilli($item['dispatched_quantity']),$cancelled);
                $item['cancelled_quantity']=advanceDispatchDecimal($cancelled);
                $item['remaining_quantity']=advanceDispatchDecimal($balance['pending']);
                if($r['status']!=='pending')continue;
                if(!isset($projections[$pid])){$stock->execute([$biz,$wid,$pid]);$physical=$stock->fetchColumn();$stock->closeCursor();$projections[$pid]=advanceProjectionForStock($db,$biz,$pid,$wid,$physical===false?'0':$physical);}
                $line=$projections[$pid]['lines'][(int)$r['id']]??null;$item['allocated_quantity']=$line===null?($balance['pending']===0?0:null):$line['allocated']/1000;$item['pending_stock_quantity']=$line===null?($balance['pending']===0?0:null):$line['uncovered']/1000;
            }unset($item);
        }unset($r);
        return respond($response,['reservations'=>array_map('reservationEffective',$rows)]);
    });
    $group->post('/sales/reservations',static function(Request $request,Response $response): Response {
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$uid=(int)$u['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','warehouse_id','client_id','note','items','expires_on']))fail('Campos inválidos.',422);
        $rid=$b['request_id']??null;if(!is_string($rid)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',$rid))fail('Identificador inválido.',422);$rid=strtolower($rid);
        $wid=originId($b['warehouse_id']??null,'warehouse_id');$cid=originId($b['client_id']??null,'client_id');if($wid===null||$cid===null)fail('Selecciona bodega y cliente.',422);
        $note=$b['note']??'';if(!is_string($note)||mb_strlen($note)>250)fail('Observación inválida.',422);$note=trim($note);
        $items=$b['items']??null;if(!is_array($items)||!array_is_list($items)||count($items)<1||count($items)>50)fail('Selecciona entre 1 y 50 productos serializados.',422);
        $spec=[];foreach($items as $i){if(!is_array($i)||array_diff(array_keys($i),['product_id','quantity']))fail('Línea inválida.',422);$pid=originId($i['product_id']??null,'product_id');$qty=$i['quantity']??null;if(!$pid||isset($spec[$pid])||!is_int($qty)||$qty<1||$qty>500)fail('Cantidad inválida (1 a 500 unidades por producto).',422);$spec[$pid]=$qty;}ksort($spec,SORT_NUMERIC);
        $expiry=array_key_exists('expires_on',$b)?reservationDate($b['expires_on']):null;
        $canonical=[$uid,$wid,$cid,$note,$spec];if($expiry!==null)$canonical[]=$expiry;
        $hash=hash('sha256',json_encode($canonical,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));$db=db();
        try{
            $db->beginTransaction();originLockCompany($db,$biz);
            $s=$db->prepare('SELECT id,payload_hash FROM serial_reservations WHERE business_id=? AND request_id=? FOR UPDATE');$s->execute([$biz,$rid]);$old=$s->fetch();$s->closeCursor();
            if($old){if(!hash_equals((string)$old['payload_hash'],$hash))fail('Identificador reutilizado con otros datos.',409);$db->commit();return respond($response,['ok'=>true,'reservation_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $expiry??=(new DateTimeImmutable('now',new DateTimeZone('America/Santiago')))->modify('+7 days')->format('Y-m-d');
            if(reservationExpired($expiry))fail('La fecha límite no puede ser anterior a hoy.',422);
            $wid=titoSaleLocation($db,$u,$wid,true,$request);
            $s=$db->prepare('SELECT name FROM habitual_clients WHERE business_id=? AND id=? AND is_active=1 FOR UPDATE');$s->execute([$biz,$cid]);$name=$s->fetchColumn();$s->closeCursor();if($name===false)fail('Cliente no disponible.',422);
            $lock=$db->prepare('SELECT stock_qty,sale_unit FROM products WHERE business_id=? AND id=? AND is_active=1 FOR UPDATE');
            foreach($spec as $pid=>$qty){$lock->execute([$biz,$pid]);$p=$lock->fetch();$lock->closeCursor();if(!$p||$p['sale_unit']!=='unidad'||!serialControlled($db,$biz,$pid))fail('Solo equipos activos con control de serie.',422);serialReconcile($db,$biz,$pid,(float)$p['stock_qty']);serialRequireFree($db,$biz,$pid,$wid,(float)$qty);}
            $s=$db->prepare('INSERT INTO serial_reservations(business_id,warehouse_id,client_id,client_name,created_by,request_id,payload_hash,note,expires_on) VALUES(?,?,?,?,?,?,?,?,?)');$s->execute([$biz,$wid,$cid,$name,$uid,$rid,$hash,$note,$expiry]);$id=(int)$db->lastInsertId();
            $s=$db->prepare('INSERT INTO serial_reservation_items(reservation_id,business_id,product_id,quantity) VALUES(?,?,?,?)');foreach($spec as $pid=>$qty)$s->execute([$id,$biz,$pid,$qty]);
            $db->commit();return respond($response,['ok'=>true,'reservation_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/sales/reservations/{id:[0-9]+}/cancel',static function(Request $request,Response $response,array $args): Response {
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$uid=(int)$u['id'];$id=(int)$args['id'];$b=requestBody($request);$reason=requireString($b,'reason',250);if(mb_strlen($reason)<3)fail('Indica motivo.',422);
        $db=db();try{$db->beginTransaction();originLockCompany($db,$biz);
            $s=$db->prepare('SELECT warehouse_id,created_by,status,quote_id,expires_on,sale_id FROM serial_reservations WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$id]);$r=$s->fetch();$s->closeCursor();
            if(!$r)fail('Reserva no encontrada.',404);titoSaleLocation($db,$u,(int)$r['warehouse_id'],true,$request);
            if($r['status']==='pending'&&$r['sale_id']!==null&&$r['quote_id']===null)fail('No se puede cancelar una reserva de venta facturada desde este flujo.',409);
            if($r['quote_id']!==null)fail('Cancela la reserva desde su cotización #'.$r['quote_id'].'.',409);
            if((int)$r['created_by']!==$uid&&($u['role']??'')!=='admin')fail('Solo autor o administrador puede cancelar.',403);
            if(in_array($r['status'],['cancelled','expired'],true)){$db->commit();return respond($response,['ok'=>true]);}if($r['status']!=='pending')fail('Reserva ya despachada.',409);
            $to=reservationExpired($r['expires_on'])?'expired':'cancelled';
            $s=$db->prepare("UPDATE serial_reservations SET status=?,closed_by=?,closed_at=UTC_TIMESTAMP(),cancel_reason=? WHERE business_id=? AND id=? AND status='pending'");$s->execute([$to,$uid,$reason,$biz,$id]);$db->commit();return respond($response,['ok'=>true]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
