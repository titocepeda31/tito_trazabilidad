<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/** Proyección bajo bloqueo para salidas; también utilizable en lecturas coherentes.
 * Usar las reservas existentes: sin tabla nueva ni modificación de stock al recibir.
 */
function advanceReservationRows(PDO $db,int $biz,int $pid,int $wid,bool $lock=false):array {
    if($lock&&!$db->inTransaction())throw new RuntimeException('Se requiere transacción de inventario.');
    $s=$db->prepare("SELECT r.id,r.sale_id,r.quote_id,r.expires_on,i.quantity,i.dispatched_quantity FROM serial_reservation_items i JOIN serial_reservations r ON r.id=i.reservation_id AND r.business_id=i.business_id WHERE i.business_id=? AND i.product_id=? AND r.warehouse_id=? AND r.status='pending' AND ((r.sale_id IS NOT NULL AND r.quote_id IS NULL) OR r.expires_on IS NULL OR r.expires_on>=?) ORDER BY r.id".($lock?' FOR UPDATE':''));
    $s->execute([$biz,$pid,$wid,reservationToday()]);$rows=$s->fetchAll();$s->closeCursor();
    if(!$rows||!advanceExecutionSchemaReady($db))return $rows;
    foreach($rows as &$row){
        if($row['sale_id']===null||$row['quote_id']!==null)continue;
        $sum=advanceExecutedCancellation($db,$biz,(int)$row['sale_id'],(int)$row['id'],$pid,$lock);
        $row['cancelled_quantity']=advanceDispatchDecimal($sum);
    }
    unset($row);return $rows;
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
    if($found||advanceDispatchHasHistory($db,$biz,$saleId)||advanceExecutionHasHistory($db,$biz,$saleId))fail('Venta anticipada: requiere regularización por entrega antes de anular o devolver.',409);
}

/** Activación explícita, por empresa, exclusivamente para pruebas.
 * No habilita emisión tributaria real ni modifica permisos de venta.
 */
function advanceSalesDevEnabled(int $biz):bool {
    return getenv('TITO_ADVANCE_SALES_DEV_'.$biz)==='1'&&dteSaleTestEnabled($biz)&&!dteCommercialEmissionEnabled($biz);
}
function advanceSaleRequest(array $b,bool $hasSerial,?int $reservation,?int $client):bool {
    $value=array_key_exists('deferred_delivery',$b)?$b['deferred_delivery']:false;
    if(!is_bool($value))fail('Modalidad de entrega inválida.',422);
    if(!$value)return false;
    if($hasSerial||$reservation!==null||$client===null||($b['customer_mode']??null)!=='registered'||!in_array($b['payment_method']??null,['efectivo','transferencia'],true)||isset($b['discount_approval_token'])||isset($b['discount_request_id']))fail('Venta anticipada de prueba: cliente registrado, contado, sin series ni otra reserva o autorización de descuento.',422);
    return true;
}
function advanceSaleCommitment(PDO $db,int $biz,int $sale):?array{
    $s=$db->prepare("SELECT id,status FROM serial_reservations WHERE business_id=? AND sale_id=? AND quote_id IS NULL AND expires_on IS NULL AND status IN ('pending','dispatched','cancelled') LIMIT 1");$s->execute([$biz,$sale]);$r=$s->fetch();$s->closeCursor();return $r&&($r['status']==='pending'||advanceDispatchHasHistory($db,$biz,$sale)||advanceExecutionHasHistory($db,$biz,$sale))?$r:null;
}
function advanceRequireInvoiceType(PDO $db,int $biz,int $sale,int $type):void{
    if($type!==33&&(advanceSaleCommitment($db,$biz,$sale)||advanceDispatchHasHistory($db,$biz,$sale)||advanceExecutionHasHistory($db,$biz,$sale)))fail('Venta anticipada: requiere factura 33; no emitir otro documento original.',409);
}
/** Optional series selection in a preview; null means quantities-only. */
function advancePreviewSerials(bool $controlled,int $qty,?array $numbers):bool {
    if(!$controlled){if($numbers!==null)fail('Este producto no controla números de serie.',422);return true;}
    if($qty%1000!==0)fail('Este producto requiere unidades enteras.',422);
    if($numbers===null)return false;
    if(count($numbers)!==intdiv($qty,1000))fail('Selecciona exactamente una serie por unidad de entrega.',422);
    return true;
}
function registerAdvanceSaleRoutes(RouteCollectorProxy $group):void {
    // Simulation only. No stock, series, payment, DTE, warranty or delivery is written.
    $group->post('/sales/reservations/{id:[0-9]+}/advance-dispatch-preview',static function(Request $request,Response $response,array $args):Response{
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$rid=(int)$args['id'];$b=requestBody($request);$db=db();
        if(array_diff(array_keys($b),['warehouse_id','items']))fail('Campos inválidos.',422);
        $wid=originId($b['warehouse_id']??null,'warehouse_id');if($wid===null)fail('Selecciona bodega.',422);
        $raw=$b['items']??null;if(!is_array($raw)||!array_is_list($raw)||count($raw)<1||count($raw)>100)fail('Selecciona entre 1 y 100 productos.',422);
        $items=[];$serials=[];
        foreach($raw as $item){
            if(!is_array($item)||array_diff(array_keys($item),['product_id','quantity','serial_numbers'])||!isset($item['product_id'],$item['quantity']))fail('Línea de entrega inválida.',422);
            $pid=originId($item['product_id'],'product_id');
            try{$qty=advanceMilli($item['quantity']);}catch(InvalidArgumentException $e){fail($e->getMessage(),422);}
            if(!$pid||!$qty||isset($items[$pid]))fail('Cantidad inválida o producto repetido.',422);
            $items[$pid]=$qty;
            if(array_key_exists('serial_numbers',$item))$serials[$pid]=serialNormalizeList($item['serial_numbers']);
        }ksort($items,SORT_NUMERIC);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$wid=titoSaleLocation($db,$u,$wid,true,$request);
            $s=$db->prepare("SELECT r.id,r.sale_id,r.client_name,r.warehouse_id,s.status AS sale_status FROM serial_reservations r JOIN sales s ON s.id=r.sale_id AND s.business_id=r.business_id WHERE r.business_id=? AND r.id=? AND r.warehouse_id=? AND r.status='pending' AND r.quote_id IS NULL AND r.expires_on IS NULL FOR UPDATE");
            $s->execute([$biz,$rid,$wid]);$reservation=$s->fetch();$s->closeCursor();
            if(!$reservation||$reservation['sale_status']!=='completed')fail('Compromiso anticipado vigente no encontrado en esta bodega.',404);
            $s=$db->prepare('SELECT i.product_id,i.quantity,i.dispatched_quantity,p.name,p.sale_unit,EXISTS(SELECT 1 FROM serial_product_controls c WHERE c.business_id=i.business_id AND c.product_id=i.product_id) AS serial_control FROM serial_reservation_items i JOIN products p ON p.id=i.product_id AND p.business_id=i.business_id WHERE i.business_id=? AND i.reservation_id=? ORDER BY i.product_id FOR UPDATE');
            $s->execute([$biz,$rid]);$byProduct=[];foreach($s->fetchAll() as $line)$byProduct[(int)$line['product_id']]=$line;$s->closeCursor();
            $stock=$db->prepare('SELECT qty FROM warehouse_stocks WHERE business_id=? AND product_id=? AND warehouse_id=? FOR UPDATE');$out=[];$allSeriesValidated=true;$seenUnits=[];
            $unit=$db->prepare("SELECT id,serial_number FROM serial_units WHERE business_id=? AND product_id=? AND warehouse_id=? AND serial_number=? AND status='in_stock' FOR UPDATE");
            foreach($items as $pid=>$qty){
                $line=$byProduct[$pid]??null;if(!$line)fail('Producto ajeno al compromiso.',422);
                if(((int)$line['serial_control']===1||$line['sale_unit']==='unidad')&&$qty%1000!==0)fail('Este producto requiere unidades enteras.',422);
                $stock->execute([$biz,$pid,$wid]);$physical=$stock->fetchColumn();$stock->closeCursor();
                if($physical===false)fail('Stock de bodega no configurado.',409);
                $projection=advanceProjectionForStock($db,$biz,$pid,$wid,$physical,true);$coverage=$projection['lines'][$rid]??null;
                if(!$coverage)fail('No existe cobertura para la línea.',409);
                try{$next=advanceApplyDispatch($projection['physical'],$coverage['sold'],$coverage['dispatched'],$coverage['allocated'],$qty);}catch(InvalidArgumentException $e){fail($line['name'].': '.$e->getMessage(),409);}
                $controlled=(int)$line['serial_control']===1;$numbers=$serials[$pid]??null;
                $validated=advancePreviewSerials($controlled,$qty,$numbers);
                $selected=[];
                foreach($numbers??[] as $number){
                    $unit->execute([$biz,$pid,$wid,$number]);$match=$unit->fetch();$unit->closeCursor();
                    if(!$match||isset($seenUnits[(int)$match['id']]))fail('Serie no disponible o repetida en los productos de esta bodega: '.$number,409);
                    $seenUnits[(int)$match['id']]=true;$selected[]=$match['serial_number'];
                }
                $allSeriesValidated=$allSeriesValidated&&$validated;
                $out[]=['series_validated'=>$validated,'validated_serial_numbers'=>$selected,'product_id' =>$pid,'name'=>$line['name'],'sale_unit'=>$line['sale_unit'],'serial_selection_required'=>(int)$line['serial_control']===1,'quantity_milli'=>$qty,'physical_before_milli'=>$projection['physical'],'physical_after_milli'=>$next['physical'],'allocated_before_milli'=>$coverage['allocated'],'allocated_after_milli'=>$next['allocated'],'pending_before_milli'=>$coverage['pending'],'pending_after_milli'=>$coverage['pending']-$qty];
            }
            $db->rollBack();return respond($response,['preview_only'=>true,'dispatch_enabled'=>advanceDispatchEnabled($biz)&&($u['role']??null)==='admin','all_series_validated'=>$allSeriesValidated,'reservation_id'=>$rid,'sale_id'=>(int)$reservation['sale_id'],'items'=>$out]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/sales/advance-settings',static function(Request $request,Response $response):Response{
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];return respond($response->withHeader('Cache-Control','no-store'),['enabled'=>advanceSalesDevEnabled($biz)&&dteSaleTestReady(db())&&advanceDispatchSchemaReady(db())&&advanceWarrantySchemaReady(db()),'environment'=>'development','deferred_entire_cart'=>true]);
    });
}

/** Shared read model for warehouse and dashboard. Bind company, local day.
 * Only executed cancellations release pending stock. Returned goods were
 * already dispatched and must not reduce the commitment twice.
 */
function reservationPendingLinesSql(PDO $db):string {
    $cancelled='0';
    if(advanceExecutionSchemaReady($db)){
        $cancelled="CASE WHEN r.sale_id IS NOT NULL AND r.quote_id IS NULL THEN
            COALESCE((SELECT SUM(x.cancelled_quantity)
              FROM advance_reversal_execution_items x
              JOIN advance_reversal_executions e ON e.business_id=x.business_id
                AND e.id=x.execution_id AND e.sale_id=x.sale_id
              JOIN advance_reversal_plans a ON a.business_id=e.business_id
                AND a.id=e.plan_id AND a.sale_id=e.sale_id
              WHERE x.business_id=i.business_id AND x.sale_id=r.sale_id
                AND x.product_id=i.product_id AND a.reservation_id=r.id
                AND x.cancelled_quantity>0),0) ELSE 0 END";
    }
    return "SELECT i.business_id,i.product_id,r.warehouse_id,r.id AS reservation_id,
        CASE WHEN r.sale_id IS NOT NULL AND r.quote_id IS NULL THEN 0 ELSE 1 END AS ordinary,
        GREATEST(0,i.quantity-i.dispatched_quantity-($cancelled)) AS pending
        FROM serial_reservation_items i JOIN serial_reservations r
          ON r.id=i.reservation_id AND r.business_id=i.business_id
        WHERE i.business_id=? AND r.status='pending'
          AND ((r.sale_id IS NOT NULL AND r.quote_id IS NULL) OR r.expires_on IS NULL OR r.expires_on>=?)";
}

function reservationLocationTotalsSql(string $lines):string {
    return "SELECT product_id,warehouse_id,SUM(pending) AS reserved,
        SUM(ordinary*pending) AS ordinary_reserved
        FROM ($lines) pending_lines GROUP BY product_id,warehouse_id";
}
