<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
require_once __DIR__.'/advance_guide_document.php';

// Explicit opt-in only on isolated test companies. No commercial DTE.
function advanceDispatchEnabled(int $biz=0):bool{
    return $biz>0 && getenv('TITO_ADVANCE_DISPATCH_QA_'.$biz)==='1' && advanceSalesDevEnabled($biz);
}

function advanceDispatchSchemaReady(PDO $db):bool{
    $q=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB' AND TABLE_NAME IN ('advance_dispatches','advance_dispatch_items','advance_dispatch_units')");
    $ok=(int)$q->fetchColumn()===3;$q->closeCursor();return $ok;
}
function advanceDispatchHasHistory(PDO $db,int $biz,int $sale):bool{
    $q=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='advance_dispatches'");
    $exists=(int)$q->fetchColumn()===1;$q->closeCursor();if(!$exists)return false;
    $s=$db->prepare('SELECT id FROM advance_dispatches WHERE business_id=? AND sale_id=? LIMIT 1');$s->execute([$biz,$sale]);$found=$s->fetchColumn();$s->closeCursor();return $found!==false;
}
function advanceDispatchDecimal(int $qty):string{
    advanceQuantity($qty);return intdiv($qty,1000).'.'.str_pad((string)($qty%1000),3,'0',STR_PAD_LEFT);
}
function advanceDispatchInput(array $b):array{
    if(array_diff(array_keys($b),['request_id','warehouse_id','items']))fail('Campos de entrega inválidos.',422);
    $req=$b['request_id']??null;
    if(!is_string($req)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',$req))fail('Identificador de entrega inválido.',422);
    $wid=originId($b['warehouse_id']??null,'warehouse_id');if($wid===null)fail('Selecciona bodega.',422);
    $raw=$b['items']??null;if(!is_array($raw)||!array_is_list($raw)||count($raw)<1||count($raw)>100)fail('Selecciona entre 1 y 100 productos.',422);
    $items=[];
    foreach($raw as $i){
        if(!is_array($i)||array_diff(array_keys($i),['product_id','quantity','serial_numbers','expected_pending_milli'])||!isset($i['product_id'],$i['quantity']))fail('Línea de entrega inválida.',422);
        $pid=originId($i['product_id'],'product_id');
        try{$qty=advanceMilli($i['quantity']);}catch(InvalidArgumentException $e){fail($e->getMessage(),422);}
        if(!$pid||!$qty||isset($items[$pid]))fail('Producto repetido o cantidad inválida.',422);
        $numbers=array_key_exists('serial_numbers',$i)?serialNormalizeList($i['serial_numbers']):null;
        $items[$pid]=['quantity_milli'=>$qty,'serial_numbers'=>$numbers];
        if(array_key_exists('expected_pending_milli',$i)){
            $expected=$i['expected_pending_milli'];
            if(!is_int($expected)||$expected<$qty)fail('Saldo de vista previa inválido.',422);
            $items[$pid]['expected_pending_milli']=$expected;
        }
    }
    ksort($items,SORT_NUMERIC);
    return ['request_id'=>strtolower($req),'warehouse_id'=>$wid,'items'=>$items];
}
function advanceDispatchHash(int $uid,int $reservation,array $input):string{
    return hash('sha256',json_encode(['advance-dispatch-v1',$uid,$reservation,$input['warehouse_id'],$input['items']],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
}

/** Results are immutable snapshots, including completion at the time of THIS delivery. */
function advanceDispatchResult(PDO $db,int $biz,int $id,bool $replay):array{
    $s=$db->prepare('SELECT id,reservation_id,sale_id,warehouse_id,created_by,test_invoice_folio,completes_commitment,created_at FROM advance_dispatches WHERE business_id=? AND id=?');
    $s->execute([$biz,$id]);$h=$s->fetch();$s->closeCursor();if(!$h)throw new RuntimeException('Entrega no encontrada.');
    $s=$db->prepare('SELECT product_id,sale_item_id,stock_movement_id,quantity,pending_after,serial_control,known_net_cost_clp FROM advance_dispatch_items WHERE business_id=? AND dispatch_id=? ORDER BY product_id');
    $s->execute([$biz,$id]);$lines=$s->fetchAll();$s->closeCursor();
    $s=$db->prepare('SELECT product_id,unit_id,serial_number,net_cost_clp FROM advance_dispatch_units WHERE business_id=? AND dispatch_id=? ORDER BY product_id,unit_id');
    $s->execute([$biz,$id]);$byProduct=[];foreach($s->fetchAll() as $unit)$byProduct[(int)$unit['product_id']][]=$unit;$s->closeCursor();
    foreach($lines as &$line)$line['units']=$byProduct[(int)$line['product_id']]??[];unset($line);
    $s=$db->prepare('SELECT COUNT(*) FROM sale_warranty_coverages WHERE business_id=? AND advance_dispatch_id=?');$s->execute([$biz,$id]);$warrantyCount=(int)$s->fetchColumn();$s->closeCursor();
    $expectedCoverages=0;foreach($lines as $line)$expectedCoverages+=3*((int)$line['serial_control']===1?intdiv(advanceMilli($line['quantity']),1000):1);
    if(!$expectedCoverages||$warrantyCount!==$expectedCoverages)throw new RuntimeException('Coberturas de entrega incompletas.');
    return ['ok'=>true,'environment'=>'development','already_recorded'=>$replay,'dispatch'=>$h,'items'=>$lines,'guide_status'=>'not_issued','warranty_status'=>'recorded_for_delivery','warranty_coverage_count'=>$warrantyCount];
}

/** Transactional implementation for future controlled QA.
 * Caller must enforce the hard feature gate, authorized warehouse, and development-only DTE.
 * This function never creates another sale, payment or commission.
 */
function advancePersistDispatch(PDO $db,array $actor,int $rid,array $input,Request $request):array{
    if($db->inTransaction())throw new RuntimeException('Se requiere una transacción independiente.');
    $biz=(int)$actor['business_id'];$uid=(int)$actor['id'];$hash=advanceDispatchHash($uid,$rid,$input);
    $db->beginTransaction();
    try{
        originLockCompany($db,$biz);
        $wid=titoSaleLocation($db,$actor,$input['warehouse_id'],true,$request);
        // A completed delivery is replayable even after closing the commitment.
        $s=$db->prepare('SELECT id,reservation_id,warehouse_id,payload_hash FROM advance_dispatches WHERE business_id=? AND request_id=? FOR UPDATE');
        $s->execute([$biz,$input['request_id']]);$old=$s->fetch();$s->closeCursor();
        if($old){
            if((int)$old['reservation_id']!==$rid||(int)$old['warehouse_id']!==$wid||!hash_equals((string)$old['payload_hash'],$hash))fail('Identificador de entrega reutilizado con otros datos.',409);
            $result=advanceDispatchResult($db,$biz,(int)$old['id'],true);$db->commit();return $result;
        }
        $s=$db->prepare("SELECT r.sale_id,s.client_id,s.client_name_snapshot,s.direct_payload_hash,s.status AS sale_status FROM serial_reservations r JOIN sales s ON s.id=r.sale_id AND s.business_id=r.business_id AND s.warehouse_id=r.warehouse_id WHERE r.business_id=? AND r.id=? AND r.warehouse_id=? AND r.status='pending' AND r.quote_id IS NULL AND r.expires_on IS NULL FOR UPDATE");
        $s->execute([$biz,$rid,$wid]);$res=$s->fetch();$s->closeCursor();
        if(!$res||$res['sale_status']!=='completed'||!$res['client_id'])fail('Compromiso pendiente no encontrado en esta bodega.',404);
        $sale=(int)$res['sale_id'];
        // Never treat a sandbox document as a real fiscal document; proof is only for dev QA.
        $s=$db->prepare("SELECT id,folio,xml_bytes,xml_sha256 FROM dte_sale_test_attempts WHERE business_id=? AND sale_id=? AND source_key=? AND document_type=33 AND status='provider_confirmed' FOR UPDATE");
        $s->execute([$biz,$sale,'sale:'.$sale]);$invoice=$s->fetch();$duplicate=$s->fetch();$s->closeCursor();
        if($duplicate)fail('Hay más de una factura confirmada para la venta.',409);
        if(!$invoice||!(int)$invoice['folio']||!$invoice['xml_bytes']||!hash_equals((string)$invoice['xml_sha256'],hash('sha256',$invoice['xml_bytes'])))fail('Requiere factura de prueba confirmada y XML recuperado.',409);

        $s=$db->prepare('SELECT i.product_id,i.quantity,i.dispatched_quantity,p.sale_unit,p.stock_qty,si.id AS sale_item_id,si.quantity AS sold_quantity,si.unit_price_clp FROM serial_reservation_items i JOIN products p ON p.business_id=i.business_id AND p.id=i.product_id JOIN sale_items si ON si.sale_id=? AND si.product_id=i.product_id WHERE i.business_id=? AND i.reservation_id=? ORDER BY i.product_id,si.id FOR UPDATE');
        $s->execute([$sale,$biz,$rid]);$lines=[];
        foreach($s->fetchAll() as $l){$pid=(int)$l['product_id'];if(isset($lines[$pid])||advanceMilli($l['quantity'])!==advanceMilli($l['sold_quantity']))fail('Las líneas vendidas no coinciden con el compromiso.',409);$lines[$pid]=$l;}$s->closeCursor();
        $s=$db->prepare('SELECT COUNT(*) FROM serial_reservation_items WHERE business_id=? AND reservation_id=?');$s->execute([$biz,$rid]);$expected=(int)$s->fetchColumn();$s->closeCursor();
        if(!$expected||$expected!==count($lines))fail('Compromiso sin líneas completas.',409);
        $s=$db->prepare('SELECT COUNT(*) FROM sale_items WHERE sale_id=?');$s->execute([$sale]);$soldCount=(int)$s->fetchColumn();$s->closeCursor();
        if($soldCount!==count($lines))fail('Venta y compromiso inconsistentes.',409);
        // Lock the ledger before stock writes. Never overwrite the sold or cancelled quantities.
        if(!advanceExecutionSchemaReady($db))fail('Falta migración SQL 104.',503);
        $states=[];foreach($lines as $pid=>$l){
            $cancelled=advanceExecutedCancellation($db,$biz,$sale,$rid,$pid,true);
            $states[$pid]=['sold'=>advanceMilli($l['quantity']),'delivered'=>advanceMilli($l['dispatched_quantity']),'cancelled'=>$cancelled];
        }
        if(advanceCommitmentState($states)!=='pending')fail('Compromiso sin saldo pendiente.',409);
        // Before writes, validate all selected rows and exact cardinality.
        $selected=[];$seen=[];
        $pick=$db->prepare("SELECT id,serial_number,unit_cost_clp,receipt_id FROM serial_units WHERE business_id=? AND product_id=? AND warehouse_id=? AND serial_number=? AND status='in_stock' FOR UPDATE");
        $netCostReady=receiptXmlReady($db);
        $netSource=$netCostReady?$db->prepare('SELECT 1 FROM receipt_xml_sources WHERE business_id=? AND receipt_id=? LIMIT 1'):null;
        foreach($input['items'] as $pid=>$spec){
            $l=$lines[$pid]??null;if(!$l)fail('Producto ajeno al compromiso.',422);
            $qty=$spec['quantity_milli'];
            $pending=advanceCommitmentBalance($states[$pid]['sold'],$states[$pid]['delivered'],$states[$pid]['cancelled'])['pending'];
            if(($spec['expected_pending_milli']??null)!==$pending)fail('Cambió el saldo. Vuelve a validar la entrega.',409);
            if($qty>$pending)fail('Entrega supera saldo pendiente.',409);
            $controlled=serialControlled($db,$biz,$pid);$numbers=$spec['serial_numbers'];
            if($l['sale_unit']==='unidad'&&$qty%1000!==0)fail('Producto requiere unidades enteras.',422);
            if($controlled&&$l['sale_unit']!=='unidad')fail('Control de serie inconsistente.',409);
            if(!advancePreviewSerials($controlled,$qty,$numbers))fail('Selecciona todas las series requeridas.',422);
            $units=[];$cost=0;$known=$controlled;
            if($controlled)serialReconcile($db,$biz,$pid,(float)$l['stock_qty']);
            foreach($numbers??[] as $n){
                $pick->execute([$biz,$pid,$wid,$n]);$u=$pick->fetch();$pick->closeCursor();
                if(!$u||isset($seen[(int)$u['id']]))fail('Serie no disponible o duplicada: '.$n,409);
                $seen[(int)$u['id']]=true;$net=null;
                if($netSource&&$u['receipt_id']&&(int)$u['unit_cost_clp']>0){
                    $netSource->execute([$biz,$u['receipt_id']]);$xml=$netSource->fetchColumn();$netSource->closeCursor();
                    if($xml)$net=(int)$u['unit_cost_clp'];
                }
                if($net===null)$known=false;else $cost+=$net;
                $units[]=['id'=>(int)$u['id'],'serial_number'=>$u['serial_number'],'net_cost_clp'=>$net];
            }
            $selected[$pid]=['controlled'=>$controlled,'units'=>$units,'cost'=>$known?$cost:null];
        }
        // A delayed serial sale acquires its original client identity only on the first serialized delivery.
        // The immutable direct hash is also used to recognize future replays of the original sale.
        if(array_filter($selected,static fn($v)=>$v['controlled'])){
            if(!$res['client_name_snapshot']||!is_string($res['direct_payload_hash'])||!preg_match('/^[a-f0-9]{64}$/D',$res['direct_payload_hash']))fail('Identidad histórica de cliente incompleta.',409);
            $s=$db->prepare('SELECT client_id,client_name,payload_hash FROM serial_sale_snapshots WHERE business_id=? AND sale_id=? FOR UPDATE');
            $s->execute([$biz,$sale]);$snapshot=$s->fetch();$s->closeCursor();
            if($snapshot){
                if((int)$snapshot['client_id']!==(int)$res['client_id']||$snapshot['client_name']!==$res['client_name_snapshot']||!hash_equals($snapshot['payload_hash'],$res['direct_payload_hash']))fail('Identidad histórica de cliente inconsistente.',409);
            }else{
                $s=$db->prepare('INSERT INTO serial_sale_snapshots(sale_id,business_id,client_id,client_name,payload_hash) VALUES(?,?,?,?,?)');
                $s->execute([$sale,$biz,(int)$res['client_id'],$res['client_name_snapshot'],$res['direct_payload_hash']]);
            }
        }
        $s=$db->prepare('INSERT INTO advance_dispatches(business_id,reservation_id,sale_id,warehouse_id,created_by,test_invoice_attempt_id,test_invoice_folio,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?)');
        $s->execute([$biz,$rid,$sale,$wid,$uid,(int)$invoice['id'],(int)$invoice['folio'],$input['request_id'],$hash]);$id=(int)$db->lastInsertId();
        $ins=$db->prepare('INSERT INTO advance_dispatch_items(dispatch_id,business_id,sale_item_id,product_id,stock_movement_id,quantity,pending_after,serial_control,known_net_cost_clp) VALUES(?,?,?,?,?,?,?,?,?)');
        $serialIns=$db->prepare('INSERT INTO advance_dispatch_units(dispatch_id,business_id,product_id,unit_id,serial_number,net_cost_clp) VALUES(?,?,?,?,?,?)');
        $upd=$db->prepare('UPDATE serial_reservation_items SET dispatched_quantity=? WHERE business_id=? AND reservation_id=? AND product_id=? AND dispatched_quantity=?');
        foreach($input['items'] as $pid=>$spec){
            $l=$lines[$pid];$qty=$spec['quantity_milli'];$controlled=$selected[$pid]['controlled'];
            $state=$states[$pid];$before=$state['delivered'];$after=$before+$qty;
            $remaining=advanceCommitmentBalance($state['sold'],$after,$state['cancelled'])['pending'];
            // The central stock path revalidates FIFO and global/warehouse balances under locks.
            $balance=titoAdvanceDispatchLocationStock($db,$biz,$pid,$wid,$qty,$rid,$controlled);
            $line=(int)$l['sale_item_id'];
            if($controlled){
                serialSaleRecord($db,$actor,$pid,$wid,$sale,$line,(int)$l['unit_price_clp'],$spec['serial_numbers']);
                serialReconcile($db,$biz,$pid,(float)$balance);
            }
            move($db,$biz,$pid,$sale,$uid,'sale','-'.advanceDispatchDecimal($qty),$balance,'Entrega anticipada #'.$id);
            $movement=(int)$db->lastInsertId();if(!$movement)throw new RuntimeException('No se pudo vincular el movimiento.');
            $ins->execute([$id,$biz,$line,$pid,$movement,advanceDispatchDecimal($qty),advanceDispatchDecimal($remaining),$controlled?1:0,$selected[$pid]['cost']]);
            foreach($selected[$pid]['units'] as $unit)$serialIns->execute([$id,$biz,$pid,$unit['id'],$unit['serial_number'],$unit['net_cost_clp']]);
            $upd->execute([advanceDispatchDecimal($after),$biz,$rid,$pid,advanceDispatchDecimal($before)]);
            if($upd->rowCount()!==1)fail('El saldo de la reserva cambió.',409);
            $states[$pid]['delivered']=$after;
        }
        $complete=advanceCommitmentState($states)==='dispatched';
        if($complete){
            $s=$db->prepare("UPDATE serial_reservations SET status='dispatched',closed_by=?,closed_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='pending' AND sale_id=?");
            $s->execute([$uid,$biz,$rid,$sale]);if($s->rowCount()!==1)fail('Compromiso cambió.',409);
            $s=$db->prepare('UPDATE advance_dispatches SET completes_commitment=1 WHERE business_id=? AND id=?');$s->execute([$biz,$id]);
        }
        advanceWarrantyRecordDelivery($db,$biz,$id);
        $result=advanceDispatchResult($db,$biz,$id,false);$db->commit();return $result;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
/** Internal preview only: never a fiscal document or authorization to transport. */
function advanceGuideDraft(array $delivery,array $transport):array{
    $h=$delivery['dispatch'];
    if((int)$h['test_invoice_folio']<=0||!$delivery['items'])throw new InvalidArgumentException('Entrega sin factura de prueba o detalle.');
    $lines=[];
    foreach($delivery['items'] as $l){
        $qty=advanceMilli($l['quantity']);
        if(!$qty||((int)$l['serial_control']===1?count($l['units'])*1000!==$qty:count($l['units'])!==0))throw new InvalidArgumentException('Detalle de entrega inconsistente.');
        $lines[]=['sale_item_id'=>(int)$l['sale_item_id'],'product_id'=>(int)$l['product_id'],'quantity'=>advanceDispatchDecimal($qty),'serial_numbers'=>array_column($l['units'],'serial_number')];
    }
    return ['purpose'=>'internal_advance_guide_preview','environment'=>'development','document_type'=>52,'official_folio'=>null,'emission_enabled'=>false,'transport_authorized'=>false,'dispatch_id'=>(int)$h['id'],'sale_id'=>(int)$h['sale_id'],'warehouse_id'=>(int)$h['warehouse_id'],'reference'=>['document_type'=>33,'test_folio'=>(int)$h['test_invoice_folio']],'lines'=>$lines,'transport'=>$transport,'tax_status'=>'requires_validation'];
}

/** Recover the exact saved internal document, never an SII XML or fiscal folio. */
function advanceGuideRecovery(string $json,string $sha,int $id):array{
    if(!hash_equals($sha,hash('sha256',$json)))throw new InvalidArgumentException('Huella de borrador inconsistente.');
    $doc=json_decode($json,true,64,JSON_THROW_ON_ERROR);
    if(!is_array($doc)||($doc['purpose']??null)!=='internal_advance_guide_preview'||($doc['environment']??null)!=='development'||($doc['dispatch_id']??null)!==$id||($doc['emission_enabled']??null)!==false||($doc['transport_authorized']??null)!==false||!array_key_exists('official_folio',$doc)||$doc['official_folio']!==null)throw new InvalidArgumentException('Documento interno inconsistente.');
    return ['environment'=>'development','kind'=>'internal_guide_json','filename'=>'guia-interna-entrega-'.$id.'.json','sha256'=>$sha,'byte_size'=>strlen($json),'base64'=>base64_encode($json),'production_enabled'=>false];
}

/** Validate the actual original test invoice, not merely its recorded folio. */
function advanceGuideOriginal(PDO $db,int $biz,int $id):array{
    $d=dteOne($db,'SELECT sale_id,test_invoice_attempt_id,test_invoice_folio FROM advance_dispatches WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);
    if(!$d)fail('Entrega no encontrada.',404);
    $a=dteSaleTestAttempt($db,$biz,(int)$d['test_invoice_attempt_id']);
    if((int)$a['sale_id']!==(int)$d['sale_id']||$a['source_key']!=='sale:'.$d['sale_id']||(int)$a['document_type']!==33||$a['status']!=='provider_confirmed'||(int)$a['folio']!==(int)$d['test_invoice_folio']||!$a['xml_bytes']||!hash_equals((string)$a['xml_sha256'],hash('sha256',$a['xml_bytes'])))fail('Factura original de prueba no conciliada.',409);
    dteLabCheckXml($a,$a['xml_bytes']);
    return ['attempt_id'=>(int)$a['id'],'document_type'=>33,'test_folio'=>(int)$a['folio'],'issue_on'=>$a['issue_on'],'xml_sha256'=>$a['xml_sha256']];
}

/** Local reference preview: not a complete provider payload or authorization. */
function advanceGuideFiscalReference(array $draft):array{
    $r=$draft['reference']??[];
    if(($draft['environment']??null)!=='development'||($draft['document_type']??null)!==52||($r['document_type']??null)!==33||!is_int($r['test_folio']??null)||$r['test_folio']<1||!is_string($r['issue_on']??null)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$r['issue_on'])||!is_string($r['xml_sha256']??null)||!preg_match('/^[a-f0-9]{64}$/D',$r['xml_sha256']))throw new InvalidArgumentException('Referencia original incompleta.');
    return ['NroLinRef'=>1,'TpoDocRef'=>33,'FolioRef'=>(string)$r['test_folio'],'FchRef'=>$r['issue_on']];
}

function advanceGuideSchemaReady(PDO $db):bool{
    if(!advanceDispatchSchemaReady($db))return false;
    $q=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='advance_dispatches' AND COLUMN_NAME IN ('guide_snapshot_json','guide_snapshot_sha256','guide_request_id','guide_payload_hash','guide_created_by','guide_created_at')");
    $ok=(int)$q->fetchColumn()===6;$q->closeCursor();return $ok;
}

function registerAdvanceDispatchRoutes(RouteCollectorProxy $group):void{
    $group->post('/dte/advance-dispatches/{id:[0-9]+}/lab-export',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$id=(int)$args['id'];$db=db();
        if(!advanceSalesDevEnabled($biz)||!advanceGuideSchemaReady($db)||!advanceExecutionSchemaReady($db))fail('Exportación de prueba no disponible.',403);
        $db->beginTransaction();
        try{
            originLockCompany($db,$biz);
            $row=dteOne($db,"SELECT d.guide_request_id,d.guide_snapshot_json,d.guide_snapshot_sha256 FROM advance_dispatches d
                JOIN sales s ON s.business_id=d.business_id AND s.id=d.sale_id WHERE d.business_id=? AND d.id=? AND s.status='completed' FOR UPDATE",[$biz,$id]);
            if(!$row||!$row['guide_snapshot_json'])fail('Guarda la guía antes de exportarla.',409);
            $saved=json_decode($row['guide_snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            $draft=advanceGuideDraft(advanceDispatchResult($db,$biz,$id,false),$saved['transport']);
            $draft['reference']=advanceGuideOriginal($db,$biz,$id);
            $draft['fiscal_reference_preview']=advanceGuideFiscalReference($draft);
            $draft=advanceGuideAttachDocument($db,$biz,$draft);
            if(!hash_equals($row['guide_snapshot_sha256'],hash('sha256',$row['guide_snapshot_json']))||!hash_equals(dteSandboxHash($draft),dteSandboxHash($saved)))fail('El borrador ya no coincide con la entrega.',409);
            $payload=advanceLabGuide($draft,$row['guide_request_id'],requestBody($request));
            $db->rollBack();
            return respond($response->withHeader('Cache-Control','no-store'),['environment'=>'development','payload'=>$payload]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });

    $group->get('/dte/advance-dispatches/{id:[0-9]+}/guide-file',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$id=(int)$args['id'];$db=db();
        if(!advanceSalesDevEnabled($biz)||!advanceGuideSchemaReady($db))fail('Recuperación de prueba no disponible.',403);
        $r=dteOne($db,'SELECT guide_snapshot_json,guide_snapshot_sha256 FROM advance_dispatches WHERE business_id=? AND id=?',[$biz,$id]);
        if(!$r||$r['guide_snapshot_json']===null)fail('Borrador no encontrado.',404);
        try{$file=advanceGuideRecovery($r['guide_snapshot_json'],(string)$r['guide_snapshot_sha256'],$id);}
        catch(InvalidArgumentException|JsonException $e){fail('Documento interno inconsistente.',409);}
        return respond($response,$file);
    });

    $group->get('/dte/advance-dispatches',static function(Request $request,Response $response):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$db=db();
        if(!advanceSalesDevEnabled($biz)||!advanceGuideSchemaReady($db))return respond($response,['enabled'=>false,'rows'=>[],'more'=>false]);
        $p=filter_var($request->getQueryParams()['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        if($p===false)fail('Página inválida.',422);
        $q=$db->prepare('SELECT id,sale_id,warehouse_id,test_invoice_folio,created_at,guide_created_at FROM advance_dispatches WHERE business_id=? ORDER BY id DESC LIMIT 26 OFFSET '.(($p-1)*25));
        $q->execute([$biz]);$rows=$q->fetchAll();$q->closeCursor();
        return respond($response,['enabled'=>true,'rows'=>array_slice($rows,0,25),'more'=>count($rows)>25]);
    });
    $group->get('/dte/advance-dispatches/{id:[0-9]+}/guide-draft',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$db=db();
        if(!advanceSalesDevEnabled($biz)||!advanceGuideSchemaReady($db))fail('Consulta de prueba no disponible.',403);
        $r=dteOne($db,'SELECT id,guide_snapshot_json,guide_snapshot_sha256,guide_created_at,guide_created_by FROM advance_dispatches WHERE business_id=? AND id=?',[$biz,(int)$args['id']]);
        if(!$r)fail('Entrega no encontrada.',404);
        if($r['guide_snapshot_json']===null)return respond($response,['snapshot'=>null]);
        if(!hash_equals((string)$r['guide_snapshot_sha256'],hash('sha256',$r['guide_snapshot_json'])))fail('Huella de borrador inconsistente.',409);
        return respond($response,['snapshot'=>json_decode($r['guide_snapshot_json'],true,64,JSON_THROW_ON_ERROR),'created_at'=>$r['guide_created_at'],'created_by'=>$r['guide_created_by']]);
    });

    $group->post('/dte/advance-dispatches/{id:[0-9]+}/guide-preview',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$id=(int)$args['id'];
        if(!advanceSalesDevEnabled($biz))fail('Vista previa disponible solo en desarrollo.',403);
        $b=requestBody($request);
        if(array_diff(array_keys($b),['departure_on','origin_address','origin_commune','destination_address','destination_commune','carrier_rut','driver_rut','driver_name','vehicle_plate','evidence_reference','confirmed_not_departed','confirmed_no_external_guide']))fail('Campos no permitidos.',422);
        $transport=dteGuideInputs($b,quoteToday());$db=db();
        if(!advanceGuideSchemaReady($db)||!advanceWarrantySchemaReady($db)||!dteSaleTestReady($db))fail('Esquema de prueba no disponible.',503);
        $db->beginTransaction();
        try{
            originLockCompany($db,$biz);
            $h=dteOne($db,"SELECT d.id FROM advance_dispatches d JOIN sales s ON s.id=d.sale_id AND s.business_id=d.business_id JOIN dte_sale_test_attempts a ON a.id=d.test_invoice_attempt_id AND a.business_id=d.business_id AND a.sale_id=d.sale_id AND a.folio=d.test_invoice_folio WHERE d.business_id=? AND d.id=? AND s.status='completed' AND a.document_type=33 AND a.status='provider_confirmed' FOR UPDATE",[$biz,$id]);
            if(!$h)fail('Entrega de prueba no encontrada.',404);
            $draft=advanceGuideDraft(advanceDispatchResult($db,$biz,$id,false),$transport);
            $draft['reference']=advanceGuideOriginal($db,$biz,$id);
            $draft['fiscal_reference_preview']=advanceGuideFiscalReference($draft);
            $draft=advanceGuideAttachDocument($db,$biz,$draft);
            $db->rollBack();return respond($response,['snapshot'=>$draft,'preview_hash'=>dteSandboxHash($draft)]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });

    $group->post('/dte/advance-dispatches/{id:[0-9]+}/guide-draft',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$id=(int)$args['id'];
        if(!advanceSalesDevEnabled($biz))fail('Vista previa disponible solo en desarrollo.',403);
        $b=requestBody($request);
        if(array_diff(array_keys($b),['departure_on','origin_address','origin_commune','destination_address','destination_commune','carrier_rut','driver_rut','driver_name','vehicle_plate','evidence_reference','confirmed_not_departed','confirmed_no_external_guide','request_id','preview_hash','confirmed']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['preview_hash']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)||($b['confirmed']??false)!==true)fail('Confirma la vista previa.',422);
        $uid=(int)$actor['id'];$hash=dteSandboxHash([$uid,$id,$b]);$db=db();
        if(!advanceGuideSchemaReady($db)||!advanceWarrantySchemaReady($db)||!dteSaleTestReady($db))fail('Esquema de prueba no disponible.',503);
        $db->beginTransaction();
        try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,guide_payload_hash,guide_snapshot_json,guide_snapshot_sha256 FROM advance_dispatches WHERE business_id=? AND guide_request_id=? FOR UPDATE',[$biz,$rid]);
            if($old){
                if((int)$old['id']!==$id||!hash_equals((string)$old['guide_payload_hash'],$hash)||!hash_equals((string)$old['guide_snapshot_sha256'],hash('sha256',(string)$old['guide_snapshot_json'])))fail('Solicitud reutilizada o borrador inconsistente.',409);
                $db->commit();return respond($response,['ok'=>true,'dispatch_id'=>$id,'already_recorded'=>true]);
            }
            $transport=dteGuideInputs($b,quoteToday());
            $h=dteOne($db,"SELECT d.id FROM advance_dispatches d JOIN sales s ON s.id=d.sale_id AND s.business_id=d.business_id JOIN dte_sale_test_attempts a ON a.id=d.test_invoice_attempt_id AND a.business_id=d.business_id AND a.sale_id=d.sale_id AND a.folio=d.test_invoice_folio WHERE d.business_id=? AND d.id=? AND s.status='completed' AND a.document_type=33 AND a.status='provider_confirmed' FOR UPDATE",[$biz,$id]);
            if(!$h)fail('Entrega de prueba no encontrada.',404);
            $draft=advanceGuideDraft(advanceDispatchResult($db,$biz,$id,false),$transport);
            $draft['reference']=advanceGuideOriginal($db,$biz,$id);
            $draft['fiscal_reference_preview']=advanceGuideFiscalReference($draft);
            $draft=advanceGuideAttachDocument($db,$biz,$draft);
            if(!hash_equals($sha,dteSandboxHash($draft)))fail('Vista previa cambió. Recalcula.',409);
            $json=dteSandboxJson($draft);
            $q=$db->prepare('UPDATE advance_dispatches SET guide_snapshot_json=?,guide_snapshot_sha256=?,guide_request_id=?,guide_payload_hash=?,guide_created_by=?,guide_created_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND guide_request_id IS NULL AND guide_snapshot_json IS NULL');
            $q->execute([$json,hash('sha256',$json),$rid,$hash,$uid,$biz,$id]);
            if($q->rowCount()!==1)fail('Ya existe un borrador para esta entrega.',409);
            $db->commit();return respond($response,['ok'=>true,'dispatch_id'=>$id,'already_recorded'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });

    $group->post('/sales/reservations/{id:[0-9]+}/advance-dispatch',static function(Request $request,Response $response,array $args):Response{
        $actor=$request->getAttribute('currentUser');$biz=(int)$actor['business_id'];
        adminOnly($request);
        if(!advanceDispatchEnabled($biz))fail('Despacho disponible solo en pruebas autorizadas.',403);
        $db=db();if(!advanceGuideSchemaReady($db)||!advanceWarrantySchemaReady($db)||!dteSaleTestReady($db))fail('Esquema de despacho de prueba no disponible.',503);
        $input=advanceDispatchInput(requestBody($request));
        $result=advancePersistDispatch($db,$actor,(int)$args['id'],$input,$request);
        return respond($response,$result,$result['already_recorded']?200:201);
    });
}
