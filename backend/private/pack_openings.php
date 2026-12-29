<?php
declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// Separate SKUs; opening is a stock conversion, never a sale or a receipt.
function packOpeningReady(PDO $db,int $biz): bool {
    if(getenv('TITO_PACK_OPENING_QA_'.$biz)!=='1')return false;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('product_pack_links','pack_openings','receipt_cost_snapshots','receipt_warehouse_snapshots')");
    return (int)$s->fetchColumn()===4;
}
function packOpeningInt(mixed $raw,int $min=1,int $max=1000000000): int {
    if(!is_int($raw)||$raw<$min||$raw>$max)fail('Ingresa cantidades enteras dentro del rango permitido.',422);
    return $raw;
}
function packOpeningWhole(mixed $raw): int {
    // DB quantities have three decimal places; reject inconsistent unit balances.
    if(!is_numeric($raw)||(float)$raw<0||(float)$raw>1000000000||floor((float)$raw)!==(float)$raw)fail('El stock o la recepción no contiene unidades enteras válidas.',409);
    return (int)$raw;
}
function packOpeningRatio(int $n,int $d): array {
    if($n<0||$d<=0)fail('Costo de origen inválido.',409);
    $a=$n;$b=$d;while($b!==0){$r=$a%$b;$a=$b;$b=$r;}
    $g=max(1,$a);return ['numerator'=>intdiv($n,$g),'denominator'=>intdiv($d,$g)];
}
function packOpeningCost(int $cost,int $receiptQty,int $boxes,int $factor): array {
    if($cost<0||$receiptQty<1||$boxes<1||$factor<2||$boxes>$receiptQty||$factor>1000000||$boxes>intdiv(1000000000,$factor))fail('Conversión o costo fuera de rango.',409);
    if($cost>intdiv(PHP_INT_MAX,$boxes)||$receiptQty>intdiv(PHP_INT_MAX,$factor))fail('Costo fuera de rango.',409);
    // Rational CLP, no rounding drift for e.g. 4000/6; zero cost is valid.
    return ['total_clp'=>packOpeningRatio($cost*$boxes,$receiptQty),'unit_clp'=>packOpeningRatio($cost,$receiptQty*$factor)];
}
function packOpeningProducts(PDO $db,int $biz,int $box,int $unit): array {
    if($box===$unit)fail('La caja y la unidad deben ser productos distintos.',422);
    $ids=[$box,$unit];sort($ids,SORT_NUMERIC);$out=[];
    $s=$db->prepare('SELECT id,name,sku,stock_qty,is_active,sale_unit FROM products WHERE business_id=? AND id=? FOR UPDATE');
    foreach($ids as $id){$s->execute([$biz,$id]);$p=$s->fetch();$s->closeCursor();
        if(!$p||(int)$p['is_active']!==1||$p['sale_unit']!=='unidad')fail('Selecciona dos productos activos vendidos por unidad.',409);
        serialRejectLegacy($db,$biz,$id);packOpeningWhole($p['stock_qty']);$out[$id]=$p;
    }
    return $out;
}
function packOpeningBody(array $b,bool $execute): array {
    $allowed=['link_id','warehouse_id','receipt_line_id','boxes'];
    if($execute)$allowed=array_merge($allowed,['request_id','preview_hash','confirm_receipt_origin']);
    if(array_diff(array_keys($b),$allowed))fail('Campos no permitidos.',422);
    $out=[];foreach(['link_id','warehouse_id','receipt_line_id','boxes'] as $k)$out[$k]=packOpeningInt($b[$k]??null);
    if($execute){
        if(!is_string($b['request_id']??null)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',$b['request_id']))fail('Identificador de operación inválido.',422);
        if(!is_string($b['preview_hash']??null)||!preg_match('/^[0-9a-f]{64}$/',$b['preview_hash']))fail('Revisa la apertura antes de confirmarla.',422);
        if(($b['confirm_receipt_origin']??null)!==true)fail('Confirma la procedencia física de las cajas.',422);
        $out+=['request_id'=>strtolower($b['request_id']),'preview_hash'=>$b['preview_hash'],'confirm_receipt_origin'=>true];
    }
    return $out;
}
function packOpeningPlan(PDO $db,int $biz,array $b): array {
    $s=$db->prepare('SELECT * FROM product_pack_links WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$b['link_id']]);$link=$s->fetch();$s->closeCursor();
    if(!$link)fail('Relación de caja inexistente.',404);
    $box=(int)$link['box_product_id'];$unit=(int)$link['unit_product_id'];$factor=(int)$link['units_per_box'];$boxes=$b['boxes'];
    if($factor<2||$factor>1000000||$boxes>intdiv(1000000000,$factor))fail('Conversión fuera de rango.',422);
    $units=$boxes*$factor;$products=packOpeningProducts($db,$biz,$box,$unit);
    $s=$db->prepare('SELECT id,name,code,is_active FROM warehouses WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$b['warehouse_id']]);$warehouse=$s->fetch();$s->closeCursor();
    if(!$warehouse||(int)$warehouse['is_active']!==1)fail('Bodega no disponible.',409);
    $balances=[];$local=null;
    $s=$db->prepare('SELECT ws.warehouse_id,w.code,ws.qty FROM warehouse_stocks ws JOIN warehouses w ON w.id=ws.warehouse_id AND w.business_id=ws.business_id WHERE ws.business_id=? AND ws.product_id=? ORDER BY ws.warehouse_id FOR UPDATE');
    foreach($products as $id=>$p){$s->execute([$biz,$id]);$rows=$s->fetchAll();$s->closeCursor();$by=[];
        foreach($rows as $row){$by[(int)$row['warehouse_id']]=packOpeningWhole($row['qty']);if($row['code']==='local')$local=(int)$row['warehouse_id'];}
        if($local===null||!isset($by[$local],$by[$b['warehouse_id']])||array_sum($by)!==packOpeningWhole($p['stock_qty']))fail('Inventario por bodega sin conciliar.',409);
        $balances[$id]=$by;
    }
    if($balances[$box][$b['warehouse_id']]<$boxes)fail('No hay suficientes cajas cerradas en esta bodega.',409);
    serialRequireFree($db,$biz,$box,$b['warehouse_id'],(float)$boxes);
    if(packOpeningWhole($products[$unit]['stock_qty'])+$units>1000000000)fail('Stock final fuera de rango.',409);
    $s=$db->prepare('SELECT i.id,i.receipt_id,i.quantity,c.lines_json FROM goods_receipt_items i JOIN goods_receipts r ON r.id=i.receipt_id JOIN receipt_warehouse_snapshots w ON w.receipt_id=r.id AND w.business_id=r.business_id JOIN receipt_cost_snapshots c ON c.receipt_id=r.id AND c.business_id=r.business_id WHERE r.business_id=? AND i.product_id=? AND i.id=? AND w.warehouse_id=? FOR UPDATE');
    $s->execute([$biz,$box,$b['receipt_line_id'],$b['warehouse_id']]);$source=$s->fetch();$s->closeCursor();
    if(!$source)fail('Selecciona una recepción de cajas de esta bodega con costo documentado.',409);
    $qty=packOpeningWhole($source['quantity']);$line=json_decode($source['lines_json'],true,512,JSON_THROW_ON_ERROR)[$b['receipt_line_id']]??null;
    if(!is_array($line)||!is_int($line['effective_cost_clp']??null)||packOpeningWhole($line['quantity']??null)!==$qty)fail('La recepción no tiene un costo efectivo verificable.',409);
    $s=$db->prepare('SELECT COALESCE(SUM(boxes),0) FROM pack_openings WHERE business_id=? AND receipt_line_id=?');$s->execute([$biz,$b['receipt_line_id']]);$allocated=(int)$s->fetchColumn();$s->closeCursor();
    if($allocated+$boxes>$qty)fail('Las cajas superan el saldo de esta recepción pendiente de apertura.',409);
    $cost=packOpeningCost($line['effective_cost_clp'],$qty,$boxes,$factor);
    $changes=[];foreach([$box=>-$boxes,$unit=>$units] as $id=>$delta){$p=$products[$id];$before=$balances[$id][$b['warehouse_id']];$total=packOpeningWhole($p['stock_qty']);
        $changes[]=['product_id'=>$id,'name'=>$p['name'],'sku'=>$p['sku'],'delta'=>$delta,'location_before'=>$before,'location_after'=>$before+$delta,'total_before'=>$total,'total_after'=>$total+$delta,'balances'=>$balances[$id]];
    }
    return ['link_id'=>(int)$link['id'],'warehouse_id'=>$b['warehouse_id'],'warehouse_name'=>$warehouse['name'],'local_id'=>$local,'boxes'=>$boxes,'units'=>$units,'units_per_box'=>$factor,'receipt_id'=>(int)$source['receipt_id'],'receipt_line_id'=>$b['receipt_line_id'],'receipt_quantity'=>$qty,'already_opened'=>$allocated,'source_cost_clp'=>$line['effective_cost_clp'],'cost'=>$cost,'changes'=>$changes];
}
function packOpeningApply(PDO $db,array $actor,array $b): array {
    $biz=(int)$actor['business_id'];$hash=hash('sha256',json_encode($b,JSON_THROW_ON_ERROR));
    // Caller owns transaction; company lock serializes openings and existing stock flows.
    originLockCompany($db,$biz);
    $s=$db->prepare('SELECT id,payload_hash,snapshot_json FROM pack_openings WHERE business_id=? AND request_id=? FOR UPDATE');$s->execute([$biz,$b['request_id']]);$old=$s->fetch();$s->closeCursor();
    if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Identificador reutilizado con otra apertura.',409);return ['opening_id'=>(int)$old['id'],'already_recorded'=>true,'opening'=>json_decode($old['snapshot_json'],true,512,JSON_THROW_ON_ERROR)];}
    $plan=packOpeningPlan($db,$biz,$b);
    if(!hash_equals(hash('sha256',json_encode($plan,JSON_THROW_ON_ERROR)),$b['preview_hash']))fail('El inventario o costo cambió. Revisa nuevamente la apertura.',409);
    $snapshot=$plan+['actor_id'=>(int)$actor['id'],'actor_email'=>$actor['email']??'','request_id'=>$b['request_id']];
    $s=$db->prepare('INSERT INTO pack_openings(business_id,request_id,payload_hash,link_id,warehouse_id,receipt_line_id,boxes,units,created_by,snapshot_json) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $s->execute([$biz,$b['request_id'],$hash,$b['link_id'],$b['warehouse_id'],$b['receipt_line_id'],$plan['boxes'],$plan['units'],(int)$actor['id'],json_encode($snapshot,JSON_THROW_ON_ERROR)]);$id=(int)$db->lastInsertId();
    $location=$db->prepare('UPDATE warehouse_stocks SET qty=? WHERE business_id=? AND product_id=? AND warehouse_id=?');
    $product=$db->prepare('UPDATE products SET stock_qty=? WHERE business_id=? AND id=?');
    foreach($plan['changes'] as &$change){$pid=$change['product_id'];$local=$plan['local_id'];$wid=$b['warehouse_id'];$delta=$change['delta'];
        // products trigger always changes local. Stage a non-local debit before it
        // so even a zero local balance never becomes negative inside the trigger.
        if($wid!==$local&&$delta<0){$location->execute([$change['location_after'],$biz,$pid,$wid]);$location->execute([$change['balances'][$local]-$delta,$biz,$pid,$local]);}
        $product->execute([$change['total_after'],$biz,$pid]);
        if($wid!==$local&&$delta>0){$location->execute([$change['balances'][$local],$biz,$pid,$local]);$location->execute([$change['location_after'],$biz,$pid,$wid]);}
        $s=$db->prepare('SELECT warehouse_id,qty FROM warehouse_stocks WHERE business_id=? AND product_id=? ORDER BY warehouse_id');$s->execute([$biz,$pid]);$after=$s->fetchAll();$s->closeCursor();$expected=$change['balances'];$expected[$wid]=$change['location_after'];$actual=[];foreach($after as $row)$actual[(int)$row['warehouse_id']]=packOpeningWhole($row['qty']);
        if($actual!=$expected||array_sum($actual)!==$change['total_after'])throw new RuntimeException('Apertura sin conciliar.');
        move($db,$biz,$pid,null,(int)$actor['id'],'adjustment',(string)$delta,(string)$change['total_after'],'Apertura interna #'.$id.($delta<0?' · caja':' · unidades'));
        $change['stock_movement_id']=(int)$db->lastInsertId();
    }unset($change);
    $snapshot['changes']=$plan['changes'];
    $s=$db->prepare('UPDATE pack_openings SET snapshot_json=? WHERE business_id=? AND id=?');$s->execute([json_encode($snapshot,JSON_THROW_ON_ERROR),$biz,$id]);
    return ['opening_id'=>$id,'already_recorded'=>false,'opening'=>$snapshot];
}
function registerPackOpeningRoutes(RouteCollectorProxy $group): void {
    $guard=static function(Request $r): array {$u=adminOnly($r);$db=db();if(!packOpeningReady($db,(int)$u['business_id']))fail('Apertura de cajas no habilitada.',409);return [$u,$db];};
    $group->get('/pack-openings',static function(Request $r,Response $response)use($guard):Response {
        [$u,$db]=$guard($r);$biz=(int)$u['business_id'];
        $s=$db->prepare('SELECT l.id,l.box_product_id,l.unit_product_id,l.units_per_box,b.name AS box_name,b.sku AS box_sku,p.name AS unit_name,p.sku AS unit_sku FROM product_pack_links l JOIN products b ON b.id=l.box_product_id AND b.business_id=l.business_id JOIN products p ON p.id=l.unit_product_id AND p.business_id=l.business_id WHERE l.business_id=? ORDER BY l.id DESC LIMIT 200');$s->execute([$biz]);$links=$s->fetchAll();$s->closeCursor();
        $s=$db->prepare('SELECT id,request_id,created_at,snapshot_json FROM pack_openings WHERE business_id=? ORDER BY id DESC LIMIT 100');$s->execute([$biz]);$history=[];foreach($s->fetchAll() as $row){$row['opening']=json_decode($row['snapshot_json'],true,512,JSON_THROW_ON_ERROR);unset($row['snapshot_json']);$history[]=$row;}$s->closeCursor();
        return respond($response,['links'=>$links,'history'=>$history]);
    });
    $group->get('/pack-openings/sources',static function(Request $r,Response $response)use($guard):Response {
        [$u,$db]=$guard($r);$biz=(int)$u['business_id'];$q=$r->getQueryParams();$pid=filter_var($q['product_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);$wid=filter_var($q['warehouse_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$pid||!$wid)fail('Selecciona caja y bodega.',422);
        $s=$db->prepare('SELECT i.id,i.receipt_id,i.quantity,r.document_number,r.received_at,c.lines_json,COALESCE((SELECT SUM(o.boxes) FROM pack_openings o WHERE o.business_id=r.business_id AND o.receipt_line_id=i.id),0) AS opened FROM goods_receipt_items i JOIN goods_receipts r ON r.id=i.receipt_id JOIN receipt_cost_snapshots c ON c.receipt_id=r.id AND c.business_id=r.business_id JOIN receipt_warehouse_snapshots w ON w.receipt_id=r.id AND w.business_id=r.business_id JOIN products p ON p.id=i.product_id AND p.business_id=r.business_id JOIN warehouses wh ON wh.id=w.warehouse_id AND wh.business_id=r.business_id WHERE r.business_id=? AND i.product_id=? AND w.warehouse_id=? ORDER BY r.id DESC,i.id DESC LIMIT 200');$s->execute([$biz,$pid,$wid]);$sources=[];
        foreach($s->fetchAll() as $row){$line=json_decode($row['lines_json'],true,512,JSON_THROW_ON_ERROR)[$row['id']]??null;unset($row['lines_json']);if(is_int($line['effective_cost_clp']??null)&&(float)$row['quantity']>(int)$row['opened']&&floor((float)$row['quantity'])===(float)$row['quantity'])$sources[]=$row;}
        return respond($response,['sources'=>$sources]);
    });
    $group->post('/pack-links',static function(Request $r,Response $response)use($guard):Response {
        [$u,$db]=$guard($r);$biz=(int)$u['business_id'];$b=requestBody($r);if(array_diff(array_keys($b),['box_product_id','unit_product_id','units_per_box']))fail('Campos no permitidos.',422);
        $box=packOpeningInt($b['box_product_id']??null);$unit=packOpeningInt($b['unit_product_id']??null);$factor=packOpeningInt($b['units_per_box']??null,2,1000000);
        try{$db->beginTransaction();originLockCompany($db,$biz);packOpeningProducts($db,$biz,$box,$unit);
            $s=$db->prepare('SELECT id,box_product_id,unit_product_id,units_per_box FROM product_pack_links WHERE business_id=? AND (box_product_id IN (?,?) OR unit_product_id=?) FOR UPDATE');$s->execute([$biz,$box,$unit,$box]);$matches=$s->fetchAll();$s->closeCursor();
            foreach($matches as $old){if((int)$old['box_product_id']===$box&&(int)$old['unit_product_id']===$unit&&(int)$old['units_per_box']===$factor){$db->commit();return respond($response,['link_id'=>(int)$old['id'],'already_recorded'=>true]);}fail('La relación ya existe o generaría una cadena de conversiones. No se puede modificar.',409);}
            $s=$db->prepare('INSERT INTO product_pack_links(business_id,box_product_id,unit_product_id,units_per_box,created_by) VALUES(?,?,?,?,?)');$s->execute([$biz,$box,$unit,$factor,(int)$u['id']]);$id=(int)$db->lastInsertId();$db->commit();return respond($response,['link_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/pack-openings/preview',static function(Request $r,Response $response)use($guard):Response {
        [$u,$db]=$guard($r);$b=packOpeningBody(requestBody($r),false);
        try{$db->beginTransaction();originLockCompany($db,(int)$u['business_id']);$plan=packOpeningPlan($db,(int)$u['business_id'],$b);$db->rollBack();return respond($response,['preview'=>$plan,'preview_hash'=>hash('sha256',json_encode($plan,JSON_THROW_ON_ERROR))]);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/pack-openings',static function(Request $r,Response $response)use($guard):Response {
        [$u,$db]=$guard($r);$b=packOpeningBody(requestBody($r),true);
        try{$db->beginTransaction();$result=packOpeningApply($db,$u,$b);$db->commit();return respond($response,$result,$result['already_recorded']?200:201);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
