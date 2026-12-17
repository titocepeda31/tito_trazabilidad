<?php
declare(strict_types=1);

/** Both migrations are required for the controlled advance-sale flow.
 * Normal sales continue using the unchanged legacy insert columns.
 */
function advanceWarrantySchemaReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='advance_warranty_terms' AND ENGINE='InnoDB'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();if(!$ok)return false;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_warranty_coverages' AND COLUMN_NAME IN ('advance_dispatch_id','advance_dispatch_key','covered_quantity','delivered_on')");
    $ok=(int)$s->fetchColumn()===4;$s->closeCursor();if(!$ok)return false;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_warranty_coverages' AND INDEX_NAME='uq_warranty_delivery_scope' AND NON_UNIQUE=0 AND COLUMN_NAME='advance_dispatch_key'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function advanceWarrantyChileDate(string $utc):string{
    return (new DateTimeImmutable($utc,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Santiago'))->format('Y-m-d');
}
/** Capture the policy terms at the sale, not the policy in force at delivery. */
function advanceWarrantyTerms(string $kind,?array $p,?string $manufacturer,string $soldOn):array{
    if(!in_array($kind,['legal','satisfaction','manufacturer'],true))throw new InvalidArgumentException('Tipo de cobertura inválido.');
    $offered=$kind==='legal'?null:($p?(int)$p['offered']:null);
    $duration=$kind==='legal'?6:($p&&$offered?(int)$p['duration_value']:null);
    $unit=$kind==='legal'?'months':($p&&$offered?$p['duration_unit']:null);
    $startEvent=$kind==='legal'?'receipt':($p?$p['start_event']:($kind==='manufacturer'?'sale':'receipt'));
    $terms=$kind==='legal'?'Chile: referencia general de seis meses desde recepción. Revisar aplicabilidad, plazo mayor, suspensión y derechos antes de decidir.':($p?$p['terms']:'Sin condiciones documentadas; revisar.');
    $activation=$kind==='manufacturer'?($p&&$offered?((int)$p['requires_notification']?'pending':'not_required'):'unknown'):'not_required';
    return ['kind'=>$kind,'policy_id'=>$kind==='legal'?null:($p['id']??null),'offered'=>$offered,'duration_value'=>$duration,
        'duration_unit'=>$unit,'start_event'=>$startEvent,'terms'=>$terms,'manufacturer_name'=>$manufacturer,
        'activation_status'=>$activation,'sold_on'=>$soldOn];
}
/** Determine the base dates using the captured policy and actual physical receipt. */
function advanceWarrantyDates(array $terms,string $deliveredOn):array{
    $soldOn=$terms['sold_on'];if($deliveredOn<$soldOn)throw new InvalidArgumentException('Entrega anterior a la venta.');
    $start=null;
    if($terms['kind']==='legal'||(int)$terms['offered']===1){
        if($terms['start_event']==='receipt')$start=$deliveredOn;
        elseif($terms['start_event']==='sale')$start=$soldOn;
    }
    return ['starts_on'=>$start,'ends_on'=>warrantyEnd($start,$terms['duration_value']===null?null:(int)$terms['duration_value'],$terms['duration_unit'])];
}
/** A serialized delivery has one target per actual unit. A nonserialized
 * delivery has one target for the exact delivered quantity, not the full sale.
 */
function advanceWarrantyTargets(bool $controlled,int $quantity,array $unitIds):array{
    advanceQuantity($quantity);if(!$quantity)throw new InvalidArgumentException('Entrega sin cantidad.');
    if(!$controlled){
        if($unitIds)throw new InvalidArgumentException('Producto sin control de serie con unidades.');
        return [['unit_id'=>null,'unit_key'=>0,'quantity_milli'=>$quantity]];
    }
    if($quantity%1000!==0||count($unitIds)!==intdiv($quantity,1000))throw new InvalidArgumentException('Cantidad y series de entrega inconsistentes.');
    $out=[];$seen=[];
    foreach($unitIds as $id){
        if(!is_int($id)||$id<1||isset($seen[$id]))throw new InvalidArgumentException('Serie duplicada o no válida.');
        $seen[$id]=true;$out[]=['unit_id'=>$id,'unit_key'=>$id,'quantity_milli'=>1000];
    }return $out;
}
/** Save the contractual snapshot atomically with advance sale and commitment.
 * These are terms only: no warranty coverage for undelivered stock.
 */
function advanceWarrantyRecordTerms(PDO $db,int $biz,int $sale):void{
    if(!$db->inTransaction())throw new RuntimeException('Condiciones fuera de transacción.');
    if(!advanceWarrantySchemaReady($db))fail('Esquema de garantías por entrega no disponible.',503);
    $s=$db->prepare('SELECT si.id,si.product_id,s.created_at,m.name AS manufacturer_name FROM sales s JOIN sale_items si ON si.sale_id=s.id LEFT JOIN product_origins po ON po.business_id=s.business_id AND po.product_id=si.product_id LEFT JOIN manufacturers m ON m.business_id=s.business_id AND m.id=po.manufacturer_id WHERE s.business_id=? AND s.id=? ORDER BY si.id FOR UPDATE');
    $s->execute([$biz,$sale]);$lines=$s->fetchAll();$s->closeCursor();if(!$lines)fail('Venta sin líneas para congelar condiciones.',409);
    $ins=$db->prepare('INSERT INTO advance_warranty_terms(business_id,sale_id,sale_item_id,kind,policy_id,offered,duration_value,duration_unit,start_event,terms,manufacturer_name,activation_status,sold_on) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach($lines as $line){
        $pid=(int)$line['product_id'];$soldOn=advanceWarrantyChileDate($line['created_at']);
        foreach(['legal','satisfaction','manufacturer'] as $kind){
            $t=advanceWarrantyTerms($kind,$kind==='legal'?null:warrantyPolicy($db,$biz,$pid,$kind),$line['manufacturer_name'],$soldOn);
            $ins->execute([$biz,$sale,(int)$line['id'],$kind,$t['policy_id'],$t['offered'],$t['duration_value'],$t['duration_unit'],$t['start_event'],$t['terms'],$t['manufacturer_name'],$t['activation_status'],$soldOn]);
        }
    }
}
/** Publish only the coverages of this immutable delivery under the same transaction
 * as inventory, quantities and serial mappings. A rollback removes them together.
 * No update to earlier terms or coverages; retries return the persisted delivery.
 */
function advanceWarrantyRecordDelivery(PDO $db,int $biz,int $dispatch):void{
    if(!$db->inTransaction())throw new RuntimeException('Garantías fuera de transacción.');
    if(!advanceWarrantySchemaReady($db))fail('Esquema de garantías por entrega no disponible.',503);
    $s=$db->prepare('SELECT d.sale_id,d.created_at,s.client_id FROM advance_dispatches d JOIN sales s ON s.id=d.sale_id AND s.business_id=d.business_id WHERE d.business_id=? AND d.id=? FOR UPDATE');
    $s->execute([$biz,$dispatch]);$h=$s->fetch();$s->closeCursor();if(!$h||!$h['client_id'])fail('Entrega sin cliente o venta.',409);
    $sale=(int)$h['sale_id'];$day=advanceWarrantyChileDate($h['created_at']);
    $s=$db->prepare('SELECT i.sale_item_id,i.product_id,i.quantity,i.serial_control FROM advance_dispatch_items i JOIN sale_items si ON si.id=i.sale_item_id AND si.sale_id=? AND si.product_id=i.product_id WHERE i.business_id=? AND i.dispatch_id=? ORDER BY i.product_id FOR UPDATE');
    $s->execute([$sale,$biz,$dispatch]);$lines=$s->fetchAll();$s->closeCursor();if(!$lines)fail('Entrega sin líneas válidas.',409);
    $s=$db->prepare('SELECT COUNT(*) FROM advance_dispatch_items WHERE business_id=? AND dispatch_id=?');$s->execute([$biz,$dispatch]);$count=(int)$s->fetchColumn();$s->closeCursor();if($count!==count($lines))fail('Líneas de entrega inconsistentes con la venta.',409);
    $terms=$db->prepare('SELECT * FROM advance_warranty_terms WHERE business_id=? AND sale_id=? AND sale_item_id=? ORDER BY kind FOR UPDATE');
    $pick=$db->prepare('SELECT u.unit_id FROM advance_dispatch_units u JOIN serial_sale_units su ON su.business_id=u.business_id AND su.unit_id=u.unit_id AND su.sale_id=? AND su.sale_item_id=? WHERE u.business_id=? AND u.dispatch_id=? AND u.product_id=? ORDER BY u.unit_id FOR UPDATE');
    $countUnits=$db->prepare('SELECT COUNT(*) FROM advance_dispatch_units WHERE business_id=? AND dispatch_id=? AND product_id=?');
    $ins=$db->prepare('INSERT INTO sale_warranty_coverages(business_id,sale_id,sale_item_id,unit_id,unit_key,client_id,kind,policy_id,offered,duration_value,duration_unit,start_event,starts_on,ends_on,terms,manufacturer_name,activation_status,legacy_warranty_id,advance_dispatch_id,covered_quantity,delivered_on) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NULL,?,?,?)');
    foreach($lines as $l){
        $line=(int)$l['sale_item_id'];$pid=(int)$l['product_id'];$terms->execute([$biz,$sale,$line]);$policies=[];
        foreach($terms->fetchAll() as $t)$policies[$t['kind']]=$t;$terms->closeCursor();
        if(count($policies)!==3||!isset($policies['legal'],$policies['satisfaction'],$policies['manufacturer']))fail('Condiciones originales de garantía incompletas. No se inferirán políticas nuevas.',409);
        $pick->execute([$sale,$line,$biz,$dispatch,$pid]);$units=array_map('intval',$pick->fetchAll(PDO::FETCH_COLUMN));$pick->closeCursor();
        $countUnits->execute([$biz,$dispatch,$pid]);$count=(int)$countUnits->fetchColumn();$countUnits->closeCursor();
        if($count!==count($units))fail('Series entregadas no vinculadas a la venta original.',409);
        try{$targets=advanceWarrantyTargets((int)$l['serial_control']===1,advanceMilli($l['quantity']),$units);}
        catch(InvalidArgumentException $e){fail($e->getMessage(),409);}
        foreach($targets as $target){
            foreach($policies as $t){
                $dates=advanceWarrantyDates($t,$day);
                $ins->execute([$biz,$sale,$line,$target['unit_id'],$target['unit_key'],(int)$h['client_id'],$t['kind'],$t['policy_id'],$t['offered'],$t['duration_value'],$t['duration_unit'],$t['start_event'],$dates['starts_on'],$dates['ends_on'],$t['terms'],$t['manufacturer_name'],$t['activation_status'],$dispatch,advanceDispatchDecimal($target['quantity_milli']),$day]);
            }
        }
    }
}

/** Read immutable coverage evidence for a return. Do not erase contractual
 * terms or infer that a commercial return extinguishes statutory rights.
 * Final disposition requires a separate reconciled return record.
 */
function advanceWarrantyReturnEvidence(PDO $db,int $biz,int $sale,array $line):array{
    if(!$db->inTransaction())throw new RuntimeException('Garantías fuera de transacción.');
    if(!advanceWarrantySchemaReady($db))fail('Esquema de garantías por entrega no disponible.',503);
    $qty=$line['return_milli'];$dispatch=$line['dispatch_id'];$item=$line['sale_item_id'];
    if($qty<=0||!$dispatch)throw new InvalidArgumentException('Devolución sin entrega.');
    $delivery=advanceReversalRows($db,'SELECT i.quantity,i.serial_control FROM advance_dispatch_items i JOIN advance_dispatches d ON d.business_id=i.business_id AND d.id=i.dispatch_id WHERE i.business_id=? AND d.sale_id=? AND i.dispatch_id=? AND i.sale_item_id=? AND i.product_id=? FOR UPDATE',[$biz,$sale,$dispatch,$item,$line['product_id']]);
    if(count($delivery)!==1)fail('Entrega de garantía no encontrada.',409);
    $controlled=(int)$delivery[0]['serial_control']===1;
    $delivered=advanceMilli($delivery[0]['quantity']);
    if($qty>$delivered)fail('Cantidad supera entrega.',409);
    $targets=advanceWarrantyTargets($controlled,$qty,$line['unit_ids']);
    $out=[];
    foreach($targets as $target){
        $rows=advanceReversalRows($db,'SELECT kind,unit_id,covered_quantity,delivered_on,starts_on,ends_on FROM sale_warranty_coverages WHERE business_id=? AND sale_id=? AND sale_item_id=? AND advance_dispatch_id=? AND unit_key=? ORDER BY kind FOR UPDATE',[$biz,$sale,$item,$dispatch,$target['unit_key']]);
        $kinds=[];
        foreach($rows as $row){
            if(isset($kinds[$row['kind']])||!in_array($row['kind'],['legal','satisfaction','manufacturer'],true)||($row['unit_id']===null?null:(int)$row['unit_id'])!==$target['unit_id']||advanceMilli($row['covered_quantity'])!==($controlled?1000:$delivered)||!$row['delivered_on'])fail('Cobertura histórica inconsistente.',409);
            $kinds[$row['kind']]=true;
        }
        if(count($kinds)!==3)fail('Coberturas originales incompletas.',409);
        $out[]=['unit_id'=>$target['unit_id'],'return_milli'=>$target['quantity_milli'],'coverages'=>$rows];
    }
    return ['dispatch_id'=>$dispatch,'sale_item_id'=>$item,'targets'=>$out,'requires_disposition'=>true,'coverage_modified'=>false];
}
