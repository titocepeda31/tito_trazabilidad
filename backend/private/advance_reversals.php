<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
require_once __DIR__.'/advance_reversal_finance.php';
require_once __DIR__.'/advance_commercial_execution.php';

/** SQL 103 is a proposal journal, never a source of executed quantities. */
function advanceReversalSchemaReady(PDO $db):bool{
    $q=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='advance_reversal_plans' AND ENGINE='InnoDB'");
    $ok=(int)$q->fetchColumn()===1;$q->closeCursor();return $ok;
}
function advanceReversalRows(PDO $db,string $sql,array $args):array{
    $q=$db->prepare($sql);$q->execute($args);$rows=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();return $rows;
}
function advanceReversalJson(array $data):string{
    return json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
function advanceReversalDigest(array $data):string{return hash('sha256',advanceReversalJson($data));}
function advanceReversalRecord(array $row):array{
    $json=(string)$row['snapshot_json'];
    if(!hash_equals((string)$row['snapshot_sha256'],hash('sha256',$json)))fail('Huella de propuesta inconsistente.',409);
    $snapshot=json_decode($json,true,64,JSON_THROW_ON_ERROR);
    if(!is_array($snapshot)||($snapshot['kind']??null)!=='advance_reversal_proposal_v1'||($snapshot['execution_enabled']??null)!==false)fail('Propuesta desconocida.',409);
    return ['id'=>(int)$row['id'],'proposal_sha256'=>(string)$row['snapshot_sha256'],'snapshot'=>$snapshot,'created_at'=>$row['created_at'],'execution_enabled'=>false];
}
/** Trusted state, exclusively under the same company/transaction lock used by
 * dispatch. Replay SQL 104, but continue to reject unintegrated legacy
 * reversal records rather than treating them as zero. Proposals do not reserve
 * quantities and cannot affect stock, refunds, DTE, commissions or warranties. */
function advanceReversalContext(PDO $db,int $biz,int $sale):array{
    if(!$db->inTransaction())throw new RuntimeException('Requiere transacción.');
    if(!advanceExecutionSchemaReady($db))fail('Falta migración SQL 104.',503);
    $headers=advanceReversalRows($db,"SELECT r.id,r.status,r.warehouse_id,s.client_name_snapshot FROM serial_reservations r JOIN sales s ON s.id=r.sale_id AND s.business_id=r.business_id AND s.warehouse_id=r.warehouse_id WHERE r.business_id=? AND r.sale_id=? AND r.quote_id IS NULL AND r.expires_on IS NULL AND r.status IN ('pending','dispatched','cancelled') AND s.status='completed' FOR UPDATE",[$biz,$sale]);
    if(count($headers)!==1)fail('Venta anticipada no encontrada o compromiso inconsistente.',404);
    $h=$headers[0];$rid=(int)$h['id'];
    if($h['status']==='dispatched'&&!advanceDispatchHasHistory($db,$biz,$sale))fail('No existe historial de entrega anticipada.',409);
    advanceCheckReturnOrigins($db,$biz,$sale);
    $rows=advanceReversalRows($db,'SELECT si.id,si.product_id,si.product_name_snapshot,si.quantity AS sold_quantity,p.sale_unit,i.quantity,i.dispatched_quantity FROM sale_items si JOIN products p ON p.id=si.product_id AND p.business_id=? JOIN serial_reservation_items i ON i.product_id=si.product_id AND i.business_id=p.business_id AND i.reservation_id=? WHERE si.sale_id=? ORDER BY si.id FOR UPDATE',[$biz,$rid,$sale]);
    $countSale=count(advanceReversalRows($db,'SELECT id FROM sale_items WHERE sale_id=? FOR UPDATE',[$sale]));
    $countReservation=count(advanceReversalRows($db,'SELECT product_id FROM serial_reservation_items WHERE business_id=? AND reservation_id=? FOR UPDATE',[$biz,$rid]));
    if(!$rows||count($rows)!==$countSale||count($rows)!==$countReservation)fail('Venta y compromiso no coinciden.',409);
    $balances=[];$products=[];$expected=[];
    foreach($rows as $row){
        $id=(int)$row['id'];$pid=(int)$row['product_id'];$sold=advanceMilli($row['sold_quantity']);$delivered=advanceMilli($row['dispatched_quantity']);
        if(!$sold||$sold!==advanceMilli($row['quantity'])||$delivered>$sold||isset($products[$pid]))fail('Línea de compromiso inconsistente.',409);
        $products[$pid]=$id;$expected[$id]=$delivered;
        $balances[$id]=['sale_item_id'=>$id,'product_id'=>$pid,'name'=>$row['product_name_snapshot'],'sale_unit'=>$row['sale_unit'],'sold'=>$sold,'delivered'=>0,'cancelled'=>0,'returned'=>0,'dispatches'=>[]];
    }
    $headers=advanceReversalRows($db,'SELECT id,reservation_id,warehouse_id FROM advance_dispatches WHERE business_id=? AND sale_id=? ORDER BY id FOR UPDATE',[$biz,$sale]);
    $known=[];
    foreach($headers as $d){
        if((int)$d['reservation_id']!==$rid||(int)$d['warehouse_id']!==(int)$h['warehouse_id'])fail('Entrega ajena al compromiso.',409);
        $known[(int)$d['id']]=0;
    }
    foreach(advanceReversalRows($db,'SELECT i.dispatch_id,i.sale_item_id,i.product_id,i.quantity,i.serial_control FROM advance_dispatch_items i JOIN advance_dispatches d ON d.id=i.dispatch_id AND d.business_id=i.business_id WHERE d.business_id=? AND d.sale_id=? ORDER BY i.dispatch_id,i.sale_item_id FOR UPDATE',[$biz,$sale]) as $row){
        $id=(int)$row['sale_item_id'];$d=(int)$row['dispatch_id'];$pid=(int)$row['product_id'];$qty=advanceMilli($row['quantity']);$serial=(int)$row['serial_control'];
        if(!isset($known[$d])||($products[$pid]??null)!==$id||!$qty||!in_array($serial,[0,1],true)||isset($balances[$id]['dispatches'][$d]))fail('Detalle de entrega inconsistente.',409);
        $known[$d]++;$balances[$id]['delivered']+=$qty;
        $balances[$id]['dispatches'][$d]=['dispatch_id'=>$d,'quantity'=>$qty,'returned'=>0,'serial_control'=>$serial===1,'units'=>[],'returned_units'=>[]];
    }
    $seen=[];
    foreach(advanceReversalRows($db,'SELECT u.dispatch_id,u.product_id,u.unit_id,u.serial_number FROM advance_dispatch_units u JOIN advance_dispatches d ON d.id=u.dispatch_id AND d.business_id=u.business_id WHERE d.business_id=? AND d.sale_id=? ORDER BY u.dispatch_id,u.product_id,u.unit_id FOR UPDATE',[$biz,$sale]) as $u){
        $id=$products[(int)$u['product_id']]??null;$d=(int)$u['dispatch_id'];$unit=(int)$u['unit_id'];
        if(!$id||!isset($balances[$id]['dispatches'][$d])||!$balances[$id]['dispatches'][$d]['serial_control']||isset($seen[$unit]))fail('Serie de entrega inconsistente.',409);
        $seen[$unit]=true;$balances[$id]['dispatches'][$d]['units'][$unit]=['unit_id'=>$unit,'serial_number'=>$u['serial_number']];
    }
    if(in_array(0,$known,true))fail('Entrega sin detalle.',409);
    foreach($balances as $id=>$b){
        if($b['delivered']!==$expected[$id])fail('Historial físico no coincide con compromiso.',409);
        foreach($b['dispatches'] as $d){
            if($d['serial_control']&&($d['quantity']%1000!==0||count($d['units'])!==intdiv($d['quantity'],1000)))fail('Series de entrega incompletas.',409);
        }
    }
    $balances=advanceExecutionBalances($db,$biz,$sale,$rid,$balances);
    if(advanceCommitmentState($balances)!==$h['status'])fail('Estado del compromiso no coincide con las entregas y anulaciones.',409);
    return ['sale_id'=>$sale,'reservation_id'=>$rid,'warehouse_id'=>(int)$h['warehouse_id'],'client_name'=>$h['client_name_snapshot'],'balances'=>$balances];
}
/** Read executed quantities only; never count proposal rows as inventory changes.
 * Caller holds the company lock and transaction. Missing ledger is a hard stop.
 */
/** Absent SQL 104 is supported for ordinary sales; partial/wrong-engine schema is not. */
function advanceExecutionSchemaReady(PDO $db):bool{
    $q=$db->query("SELECT COUNT(*) AS total,COALESCE(SUM(ENGINE='InnoDB'),0) AS innodb FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('advance_reversal_executions','advance_reversal_execution_items','advance_reversal_execution_units')");
    $state=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();
    if((int)$state['total']===0)return false;
    if((int)$state['total']!==3||(int)$state['innodb']!==3)fail('Migración SQL 104 incompleta; revisa la estructura.',503);
    return true;
}
function advanceExecutionHasHistory(PDO $db,int $biz,int $sale):bool{
    return advanceExecutionSchemaReady($db)&&!!advanceReversalRows($db,'SELECT id FROM advance_reversal_executions WHERE business_id=? AND sale_id=? LIMIT 1',[$biz,$sale]);
}
/** Read exact committed cancellations by original sale, reservation and product.
 * A plan for a different commitment is a data conflict, never silently ignored. */
function advanceExecutedCancellation(PDO $db,int $biz,int $sale,int $rid,int $pid,bool $lock=false):int{
    if($lock&&!$db->inTransaction())throw new RuntimeException('Requiere transacción.');
    if(!advanceExecutionSchemaReady($db))return 0;
    $rows=advanceReversalRows($db,'SELECT i.cancelled_quantity,p.reservation_id FROM advance_reversal_execution_items i JOIN advance_reversal_executions e ON e.business_id=i.business_id AND e.id=i.execution_id AND e.sale_id=i.sale_id JOIN advance_reversal_plans p ON p.business_id=e.business_id AND p.id=e.plan_id AND p.sale_id=e.sale_id WHERE i.business_id=? AND i.sale_id=? AND i.product_id=? AND i.cancelled_quantity>0 ORDER BY i.id'.($lock?' FOR UPDATE':''),[$biz,$sale,$pid]);
    $sum=0;foreach($rows as $row){
        if((int)$row['reservation_id']!==$rid)fail('Anulación pertenece a otro compromiso.',409);
        $sum=advanceQuantity($sum+advanceMilli($row['cancelled_quantity']));
    }
    return $sum;
}
function advanceExecutionBalances(PDO $db,int $biz,int $sale,int $rid,array $balances):array{
    if(!$db->inTransaction()||!advanceExecutionSchemaReady($db))throw new RuntimeException('Requiere transacción y SQL 104.');
    $headers=advanceReversalRows($db,'SELECT e.id,e.snapshot_json,e.snapshot_sha256,p.reservation_id FROM advance_reversal_executions e JOIN advance_reversal_plans p ON p.business_id=e.business_id AND p.id=e.plan_id AND p.sale_id=e.sale_id WHERE e.business_id=? AND e.sale_id=? ORDER BY e.id FOR UPDATE',[$biz,$sale]);
    $known=[];foreach($headers as $header){
        if((int)$header['reservation_id']!==$rid||!hash_equals((string)$header['snapshot_sha256'],hash('sha256',(string)$header['snapshot_json'])))fail('Cabecera de reversión inconsistente.',409);
        $known[(int)$header['id']]=0;
    }
    $rows=advanceReversalRows($db,'SELECT i.id,i.execution_id,i.sale_item_id,i.product_id,i.dispatch_id,i.cancelled_quantity,i.returned_quantity FROM advance_reversal_execution_items i JOIN advance_reversal_executions e ON e.id=i.execution_id AND e.business_id=i.business_id AND e.sale_id=i.sale_id WHERE e.business_id=? AND e.sale_id=? ORDER BY i.id FOR UPDATE',[$biz,$sale]);
    foreach($rows as &$row){
        $key=(int)$row['execution_id'];if(!isset($known[$key]))fail('Ejecución ajena al compromiso.',409);
        $known[$key]++;
        $units=advanceReversalRows($db,'SELECT unit_id FROM advance_reversal_execution_units WHERE business_id=? AND execution_item_id=? ORDER BY unit_id FOR UPDATE',[$biz,(int)$row['id']]);
        $row['unit_ids']=array_map(static fn($u)=>(int)$u['unit_id'],$units);
    }unset($row);
    if(in_array(0,$known,true))fail('Ejecución sin detalle.',409);
    return advanceReplayExecutionLines($balances,$rows);
}
/** Validate physical return evidence under the company transaction before any write.
 * No restoration is performed here: financial origin and warranty disposition
 * must be resolved before calling the existing serial restoration service.
 */
function advanceReturnPhysicalEvidence(PDO $db,int $biz,int $sale,int $warehouse,array $line):array{
    if(!$db->inTransaction())throw new RuntimeException('Requiere transacción de devolución.');
    if(!advanceExecutionSchemaReady($db))fail('Falta migración SQL 104.',503);
    $qty=$line['return_milli'];$pid=$line['product_id'];$item=$line['sale_item_id'];$dispatch=$line['dispatch_id'];
    if($qty<=0||!$dispatch)throw new InvalidArgumentException('Devolución física inválida.');
    $rows=advanceReversalRows($db,'SELECT p.stock_qty,w.qty FROM products p JOIN warehouse_stocks w ON w.business_id=p.business_id AND w.product_id=p.id JOIN warehouses h ON h.id=w.warehouse_id AND h.business_id=w.business_id WHERE p.business_id=? AND p.id=? AND w.warehouse_id=? AND h.is_active=1 AND p.is_active=1 FOR UPDATE',[$biz,$pid,$warehouse]);
    if(count($rows)!==1)fail('Bodega de devolución no disponible.',409);
    $global=advanceMilli($rows[0]['stock_qty']);$local=advanceMilli($rows[0]['qty']);
    $delivery=advanceReversalRows($db,'SELECT i.serial_control,i.quantity FROM advance_dispatch_items i JOIN advance_dispatches d ON d.id=i.dispatch_id AND d.business_id=i.business_id WHERE i.business_id=? AND d.sale_id=? AND d.warehouse_id=? AND i.dispatch_id=? AND i.sale_item_id=? AND i.product_id=? FOR UPDATE',[$biz,$sale,$warehouse,$dispatch,$item,$pid]);
    if(count($delivery)!==1)fail('Entrega física no encontrada.',409);
    // Do not rely only on the proposal's balance: internal callers must also
    // reject returns already recorded in the executed ledger for this delivery.
    $delivered=advanceMilli($delivery[0]['quantity']);$returned=0;
    $prior=advanceReversalRows($db,'SELECT i.returned_quantity FROM advance_reversal_execution_items i JOIN advance_reversal_executions e ON e.business_id=i.business_id AND e.id=i.execution_id AND e.sale_id=i.sale_id WHERE i.business_id=? AND i.sale_id=? AND i.sale_item_id=? AND i.product_id=? AND i.dispatch_id=? ORDER BY i.id FOR UPDATE',[$biz,$sale,$item,$pid,$dispatch]);
    foreach($prior as $row)$returned=advanceQuantity($returned+advanceMilli($row['returned_quantity']));
    if($returned>$delivered||$qty>$delivered-$returned)fail('Devolución excede el saldo entregado.',409);
    $numbers=[];$controlled=(int)$delivery[0]['serial_control']===1;
    if($controlled!==serialControlled($db,$biz,$pid))fail('El control de series actual no coincide con la entrega histórica.',409);
    if($controlled){
        if($qty%1000!==0||count($line['unit_ids'])!==intdiv($qty,1000)||count(array_unique($line['unit_ids']))!==count($line['unit_ids']))fail('Series de devolución inconsistentes.',409);
        serialReconcile($db,$biz,$pid,(float)$rows[0]['stock_qty']);
        foreach($line['unit_ids'] as $unit){
            if(advanceReversalRows($db,'SELECT unit_id FROM advance_reversal_execution_units WHERE business_id=? AND dispatch_id=? AND product_id=? AND unit_id=? FOR UPDATE',[$biz,$dispatch,$pid,$unit]))fail('Serie ya devuelta en el registro de ejecución.',409);
            $matches=advanceReversalRows($db,"SELECT x.serial_number FROM advance_dispatch_units u JOIN serial_units x ON x.id=u.unit_id AND x.business_id=u.business_id JOIN serial_sale_units s ON s.unit_id=x.id AND s.business_id=x.business_id WHERE u.business_id=? AND u.dispatch_id=? AND u.product_id=? AND u.unit_id=? AND x.product_id=? AND x.status='sold' AND x.warehouse_id=? AND s.sale_id=? AND s.sale_item_id=? AND s.warehouse_id=? AND NOT EXISTS(SELECT 1 FROM serial_sale_reversals rr WHERE rr.business_id=s.business_id AND rr.unit_id=s.unit_id AND rr.sale_id=s.sale_id) AND NOT EXISTS(SELECT 1 FROM serial_sale_units later WHERE later.business_id=s.business_id AND later.unit_id=s.unit_id AND later.sale_id>s.sale_id) FOR UPDATE",[$biz,$dispatch,$pid,$unit,$pid,$warehouse,$sale,$item,$warehouse]);
            if(count($matches)!==1)fail('Serie no disponible para devolución.',409);
            $numbers[]=$matches[0]['serial_number'];
        }
    }elseif($line['unit_ids'])fail('Producto sin control de series.',409);
    return ['serial_numbers'=>$numbers,'global_before'=>$global,'warehouse_before'=>$local,'global_after_if_restock'=>advanceQuantity($global+$qty),'warehouse_after_if_restock'=>advanceQuantity($local+$qty)];
}
function advanceReversalSnapshot(array $context,array $input):array{
    $evaluated=advanceReversalEvaluate($input,$context['balances']);
    $lines=[];
    foreach($evaluated['lines'] as $line){
        $b=$context['balances'][$line['sale_item_id']];
        $units=[];
        foreach($line['unit_ids'] as $unit)$units[]=$b['dispatches'][$line['dispatch_id']]['units'][$unit];
        $lines[]=$line+['product_id'=>$b['product_id'],'name'=>$b['name'],'units'=>$units];
    }
    return ['kind'=>'advance_reversal_proposal_v1','environment'=>'development','sale_id'=>$context['sale_id'],'reservation_id'=>$context['reservation_id'],'reason'=>$input['reason'],'request_id'=>$input['request_id'],'context_sha256'=>advanceReversalDigest($context),'lines'=>$lines,'execution_enabled'=>false,'requires_cash_review'=>true,'requires_fiscal_review'=>true];
}
/** Build a locked execution candidate from a saved proposal. No writes or fiscal calls.
 * A changed balance invalidates the proposal, even if its quantities still fit.
 */
function advanceExecutionCandidate(PDO $db,int $biz,int $sale,int $planId):array{
    if(!$db->inTransaction())throw new RuntimeException('Requiere transacción.');
    $rows=advanceReversalRows($db,'SELECT id,reservation_id,snapshot_json,snapshot_sha256,created_at FROM advance_reversal_plans WHERE business_id=? AND sale_id=? AND id=? FOR UPDATE',[$biz,$sale,$planId]);
    if(count($rows)!==1)fail('Propuesta no encontrada.',404);
    $record=advanceReversalRecord($rows[0]);$snapshot=$record['snapshot'];
    if(advanceReversalRows($db,'SELECT id FROM advance_reversal_executions WHERE business_id=? AND sale_id=? AND plan_id=? FOR UPDATE',[$biz,$sale,$planId]))fail('Propuesta ya ejecutada.',409);
    $context=advanceReversalContext($db,$biz,$sale);
    if((int)$rows[0]['reservation_id']!==$context['reservation_id']||($snapshot['sale_id']??null)!==$sale||($snapshot['reservation_id']??null)!==$context['reservation_id']||!hash_equals(advanceReversalDigest($context),(string)($snapshot['context_sha256']??'')))fail('Propuesta desactualizada; genera una nueva.',409);
    $lines=[];
    foreach($snapshot['lines'] as $line){
        $lines[]=['sale_item_id'=>$line['sale_item_id'],'dispatch_id'=>$line['dispatch_id'],'cancel_quantity'=>advanceExecutionDecimal($line['cancel_milli']),'return_quantity'=>advanceExecutionDecimal($line['return_milli']),'unit_ids'=>$line['unit_ids']];
    }
    $input=advanceReversalInput(['request_id'=>$snapshot['request_id'],'reason'=>$snapshot['reason'],'lines'=>$lines]);
    $fresh=advanceReversalSnapshot($context,$input);
    if(!hash_equals(advanceReversalDigest($fresh),advanceReversalDigest($snapshot)))fail('Detalle de propuesta inconsistente.',409);
    $evidence=[];
    foreach($fresh['lines'] as $line){
        if($line['return_milli']>0)$evidence[]= ['sale_item_id'=>$line['sale_item_id'],'dispatch_id'=>$line['dispatch_id']]+advanceReturnPhysicalEvidence($db,$biz,$sale,$context['warehouse_id'],$line);
    }
    return ['plan_id'=>$planId,'context'=>$context,'snapshot'=>$fresh,'physical_evidence'=>$evidence,'execution_enabled'=>false];
}
function advanceExecutionDecimal(int $milli):string{
    advanceQuantity($milli);
    return intdiv($milli,1000).'.'.str_pad((string)($milli%1000),3,'0',STR_PAD_LEFT);
}

/** Internal cancellation-only persistence prototype. Deliberately not routed:
 * cash, commission and fiscal integration must be completed before activation.
 * Caller owns the company lock and transaction; any exception requires rollback.
 */
function advancePersistCancellationPrototype(PDO $db,int $biz,int $sale,int $planId,int $actor,string $requestId):array{
    if(!$db->inTransaction())throw new RuntimeException('Requiere transacción.');
    if(!preg_match('/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/D',$requestId))throw new InvalidArgumentException('Identificador de ejecución inválido.');
    originLockCompany($db,$biz);
    $candidate=advanceExecutionCandidate($db,$biz,$sale,$planId);
    $context=$candidate['context'];$balances=$context['balances'];
    foreach($candidate['snapshot']['lines'] as $line){
        if($line['cancel_milli']<=0||$line['return_milli']!==0||$line['dispatch_id']!==null||$line['unit_ids'])fail('Prototipo admite únicamente anulaciones pendientes.',409);
        $balances[$line['sale_item_id']]['cancelled']=$line['cancelled_after'];
    }
    $state=advanceCommitmentState($balances);
    $snapshot=['kind'=>'advance_cancellation_prototype_v1','environment'=>'development','plan_id'=>$planId,'sale_id'=>$sale,'reservation_id'=>$context['reservation_id'],'proposal_sha256'=>advanceReversalDigest($candidate['snapshot']),'lines'=>$candidate['snapshot']['lines'],'commitment_state'=>$state,'financial_integrated'=>false,'fiscal_integrated'=>false];
    $q=$db->prepare('INSERT INTO advance_reversal_executions(business_id,sale_id,plan_id,executed_by,request_id,snapshot_json,snapshot_sha256) VALUES(?,?,?,?,?,?,?)');
    $q->execute([$biz,$sale,$planId,$actor,$requestId,advanceReversalJson($snapshot),advanceReversalDigest($snapshot)]);
    $id=(int)$db->lastInsertId();
    $q=$db->prepare('INSERT INTO advance_reversal_execution_items(business_id,execution_id,sale_id,sale_item_id,product_id,cancelled_quantity,returned_quantity) VALUES(?,?,?,?,?,?,0)');
    foreach($snapshot['lines'] as $line)$q->execute([$biz,$id,$sale,$line['sale_item_id'],$line['product_id'],advanceExecutionDecimal($line['cancel_milli'])]);
    $q=$db->prepare("UPDATE serial_reservations SET status=? WHERE business_id=? AND id=? AND sale_id=? AND status='pending'");
    $q->execute([$state,$biz,$context['reservation_id'],$sale]);
    $after=advanceReversalContext($db,$biz,$sale);
    if($after['balances']!==$balances)throw new RuntimeException('Conciliación de anulación fallida.');
    return ['id'=>$id,'proposal_sha256'=>$digest,'snapshot'=>$snapshot,'execution_enabled'=>false];
}

/** Bulk-only physical restoration primitive for the future reversal transaction.
 * Not routed; caller must journal the movement, settle warranties and finance,
 * and roll back on any failure. Serialized products use a separate path.
 */
function advanceRestoreBulkPrototype(PDO $db,int $biz,int $sale,int $warehouse,array $line):array{
    if(!$db->inTransaction())throw new RuntimeException('Requiere transacción.');
    originLockCompany($db,$biz);
    $pid=$line['product_id'];
    if(serialControlled($db,$biz,$pid))fail('La devolución requiere restauración de series.',409);
    $evidence=advanceReturnPhysicalEvidence($db,$biz,$sale,$warehouse,$line);
    $global=advanceExecutionDecimal($evidence['global_after_if_restock']);
    $local=advanceExecutionDecimal($evidence['warehouse_after_if_restock']);
    $q=$db->prepare('UPDATE products SET stock_qty=? WHERE business_id=? AND id=? AND stock_qty=?');
    $q->execute([$global,$biz,$pid,advanceExecutionDecimal($evidence['global_before'])]);
    if($q->rowCount()!==1)throw new RuntimeException('Stock global cambió durante devolución.');
    $q=$db->prepare('UPDATE warehouse_stocks SET qty=? WHERE business_id=? AND product_id=? AND warehouse_id=? AND qty=?');
    $q->execute([$local,$biz,$pid,$warehouse,advanceExecutionDecimal($evidence['warehouse_before'])]);
    if($q->rowCount()!==1)throw new RuntimeException('Stock de bodega cambió durante devolución.');
    return $evidence+['global_balance'=>$global,'warehouse_balance'=>$local];
}

/** Serialized return readiness: preserve existing warranty exchange chains.
 * No writes: the legacy restoration service needs a reconciled financial origin
 * and the reversal context must recognize its journal before activation.
 */
function advanceSerialReturnReadiness(PDO $db,int $biz,int $sale,int $warehouse,array $line):array{
    if(!$db->inTransaction())throw new RuntimeException('Requiere transacción.');
    originLockCompany($db,$biz);
    if(!serialControlled($db,$biz,$line['product_id']))fail('Producto sin control de series.',409);
    $evidence=advanceReturnPhysicalEvidence($db,$biz,$sale,$warehouse,$line);
    foreach($line['unit_ids'] as $unit){
        $exchanges=advanceReversalRows($db,'SELECT e.root_unit_id FROM warranty_free_exchanges e WHERE e.business_id=? AND e.sale_id=? AND e.root_unit_id=? FOR UPDATE',[$biz,$sale,$unit]);
        if($exchanges)fail('Serie con cambio gratuito; requiere conciliación de garantía.',409);
        if(advanceReversalRows($db,"SELECT id FROM service_cases WHERE business_id=? AND COALESCE(physical_unit_id,unit_id)=? AND status<>'closed' FOR UPDATE",[$biz,$unit]))fail('Serie con caso técnico abierto; resuelve su custodia antes de devolver.',409);
    }
    return $evidence+['requires_financial_origin'=>true,'requires_warranty_disposition'=>true,'execution_enabled'=>false];
}

function registerAdvanceReversalRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/advance-reversals/settings',static function(Request $request,Response $response):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$db=db();
        $enabled=advanceSalesDevEnabled($biz)&&advanceDispatchSchemaReady($db);
        $ledgerReady=$enabled&&advanceExecutionSchemaReady($db);
        return respond($response,['enabled'=>$ledgerReady,'journal_ready'=>$ledgerReady&&advanceReversalSchemaReady($db),'ledger_ready'=>$ledgerReady,'execution_enabled'=>false,'qa_execution_enabled'=>$ledgerReady&&advanceCommercialActorAllowed($actor)]);
    });
    $group->get('/dte/advance-reversals/{sale:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$sale=(int)$args['sale'];$db=db();
        if(!advanceSalesDevEnabled($biz)||!advanceDispatchSchemaReady($db))fail('Reversión disponible solo en desarrollo.',403);
        $db->beginTransaction();
        try{
            originLockCompany($db,$biz);$context=advanceReversalContext($db,$biz,$sale);
            $history=advanceReversalSchemaReady($db)?advanceReversalRows($db,'SELECT id,reason,created_at FROM advance_reversal_plans WHERE business_id=? AND sale_id=? ORDER BY id DESC LIMIT 50',[$biz,$sale]):[];
            $db->rollBack();return respond($response,['context'=>$context,'history'=>$history,'execution_enabled'=>false]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/dte/advance-reversals/{sale:[0-9]+}/plans/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$db=db();
        if(!advanceSalesDevEnabled($biz)||!advanceReversalSchemaReady($db))fail('Consulta de propuestas no disponible.',403);
        $rows=advanceReversalRows($db,'SELECT id,snapshot_json,snapshot_sha256,created_at FROM advance_reversal_plans WHERE business_id=? AND sale_id=? AND id=?',[$biz,(int)$args['sale'],(int)$args['id']]);
        if(!$rows)fail('Propuesta no encontrada.',404);
        $record=advanceReversalRecord($rows[0]);
        $e=advanceExecutionSchemaReady($db)?advanceReversalRows($db,'SELECT id,snapshot_json,snapshot_sha256 FROM advance_reversal_executions WHERE business_id=? AND sale_id=? AND plan_id=?',[$biz,(int)$args['sale'],(int)$args['id']]):[];
        if($e){if(!hash_equals($e[0]['snapshot_sha256'],hash('sha256',$e[0]['snapshot_json'])))fail('Huella de reversión inconsistente.',409);
            $snapshot=json_decode($e[0]['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            if(($snapshot['kind']??null)==='advance_commercial_v1')$record['execution']=['id'=>(int)$e[0]['id'],'result'=>$snapshot,'already_recorded'=>true];}
        return respond($response,$record);
    });
    $group->post('/dte/advance-reversals/{sale:[0-9]+}/plans/{id:[0-9]+}/execute-qa',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$body=requestBody($request);
        $hash=$body['proposal_sha256']??null;$warehouse=$body['warehouse_id']??null;
        if(array_diff(array_keys($body),['proposal_sha256','warehouse_id','confirmed_qa_only'])||!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash)||!is_int($warehouse)||$warehouse<1||($body['confirmed_qa_only']??null)!==true)fail('Confirma la ejecución exclusiva de QA.',422);
        return respond($response,advanceCommercialExecution(db(),$actor,(int)$args['sale'],(int)$args['id'],$warehouse,$hash,$request));
    });
    $group->get('/dte/advance-reversals/{sale:[0-9]+}/returns/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$sale=(int)$args['sale'];$db=db();
        if(!advanceCommercialActorAllowed($actor))fail('Reembolso disponible solo para administrador QA.',403);
        $db->beginTransaction();try{originLockCompany($db,$biz);advanceReversalContext($db,$biz,$sale);$r=advanceRefundStatus($db,$biz,$sale,(int)$args['id']);$db->rollBack();return respond($response,$r);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/dte/advance-reversals/{sale:[0-9]+}/returns/{id:[0-9]+}/refund-qa',static function(Request $request,Response $response,array $args):Response{
        return respond($response,advanceConfirmRefundQa(db(),adminOnly($request),(int)$args['sale'],(int)$args['id'],requestBody($request),$request));
    });
    foreach(['preview','plans'] as $action)$group->post('/dte/advance-reversals/{sale:[0-9]+}/'.$action,static function(Request $request,Response $response,array $args)use($action):Response{
        $actor=adminOnly($request);$biz=(int)$actor['business_id'];$uid=(int)$actor['id'];$sale=(int)$args['sale'];$db=db();
        if(!advanceSalesDevEnabled($biz)||!advanceDispatchSchemaReady($db))fail('Reversión disponible solo en desarrollo.',403);
        $body=requestBody($request);$save=$action==='plans';
        $sha=null;
        if($save){
            if(!advanceReversalSchemaReady($db))fail('Falta migración SQL 103.',503);
            $sha=$body['preview_hash']??null;
            if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)||($body['confirmed']??null)!==true)fail('Confirma la propuesta.',422);
            unset($body['preview_hash'],$body['confirmed']);
        }
        try{$input=advanceReversalInput($body);}catch(InvalidArgumentException $e){fail($e->getMessage(),422);}
        $payload=advanceReversalDigest([$uid,$sale,$input,$sha]);$db->beginTransaction();
        try{
            originLockCompany($db,$biz);
            if($save){
                $old=advanceReversalRows($db,'SELECT id,sale_id,payload_sha256,snapshot_json,snapshot_sha256,created_at FROM advance_reversal_plans WHERE business_id=? AND request_id=? FOR UPDATE',[$biz,$input['request_id']]);
                if($old){
                    if((int)$old[0]['sale_id']!==$sale||!hash_equals($old[0]['payload_sha256'],$payload))fail('Solicitud reutilizada con otros datos.',409);
                    $record=advanceReversalRecord($old[0]);$db->commit();return respond($response,$record+['already_recorded'=>true]);
                }
            }
            try{$context=advanceReversalContext($db,$biz,$sale);$snapshot=advanceReversalSnapshot($context,$input);}catch(InvalidArgumentException $e){fail($e->getMessage(),409);}
            $digest=advanceReversalDigest($snapshot);
            if(!$save){$finance=advanceFinancePreview($db,$biz,$sale,$context,$snapshot);$db->rollBack();return respond($response,['snapshot'=>$snapshot,'preview_hash'=>$digest,'financial_estimate'=>$finance,'execution_enabled'=>false]);}
            if(!hash_equals($sha,$digest))fail('El saldo cambió. Calcula una nueva vista previa.',409);
            $q=$db->prepare('INSERT INTO advance_reversal_plans(business_id,sale_id,reservation_id,created_by,request_id,payload_sha256,snapshot_json,snapshot_sha256,reason) VALUES(?,?,?,?,?,?,?,?,?)');
            $q->execute([$biz,$sale,$context['reservation_id'],$uid,$input['request_id'],$payload,advanceReversalJson($snapshot),$digest,$input['reason']]);$id=(int)$db->lastInsertId();
            $db->commit();return respond($response,['id'=>$id,'proposal_sha256'=>$digest,'snapshot'=>$snapshot,'already_recorded'=>false,'execution_enabled'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
