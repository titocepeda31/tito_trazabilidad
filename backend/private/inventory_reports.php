<?php
declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
require_once __DIR__.'/receipt_costs.php';

/** Vistas de auditoría y exportación de catálogo, aisladas por negocio. */
function registerInventoryReportRoutes(RouteCollectorProxy $group): void {
    $group->get('/inventory/movements', static function(Request $request, Response $response): Response {
        $admin=adminOnly($request);
        $biz=(int)$admin['business_id'];
        $q=$request->getQueryParams();
        $limit=min(200,max(1,(int)($q['limit']??100)));
        $before=isset($q['before_id'])?(int)$q['before_id']:0;
        $product=isset($q['product_id'])?(int)$q['product_id']:0;
        if($before<0||$product<0)fail('Filtro inválido.',422);
        $sql='SELECT m.id,m.product_id,p.name AS product_name,p.sku,p.sale_unit,m.movement_type,m.delta_qty,m.balance_after,m.reason,m.created_at,m.sale_id,u.email AS actor_email FROM stock_movements m JOIN products p ON p.id=m.product_id AND p.business_id=m.business_id JOIN users u ON u.id=m.changed_by WHERE m.business_id=?';
        $params=[$biz];
        if($before>0){$sql.=' AND m.id<?';$params[]=$before;}
        if($product>0){$sql.=' AND m.product_id=?';$params[]=$product;}
        $sql.=' ORDER BY m.id DESC LIMIT '.($limit+1);
        $st=db()->prepare($sql);$st->execute($params);$rows=$st->fetchAll();
        $hasMore=count($rows)>$limit;
        if($hasMore)array_pop($rows);
        return respond($response,['movements'=>$rows,'next_before_id'=>$hasMore?(int)end($rows)['id']:null]);
    });

    $group->get('/inventory/changes', static function(Request $request, Response $response): Response {
        $admin=adminOnly($request);$biz=(int)$admin['business_id'];
        $q=$request->getQueryParams();
        $limit=min(200,max(1,(int)($q['limit']??100)));
        $before=isset($q['before_id'])?(int)$q['before_id']:0;
        if($before<0)fail('Filtro inválido.',422);
        $pid=isset($q['product_id'])?filter_var($q['product_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):null;
        if($pid===false)fail('Producto inválido.',422);
        $sql='SELECT c.id,c.product_id,p.name AS product_name,c.old_values_json,c.new_values_json,c.created_at,u.email AS actor_email FROM product_changes c JOIN products p ON p.id=c.product_id AND p.business_id=c.business_id JOIN users u ON u.id=c.changed_by WHERE c.business_id=?';
        $params=[$biz];if($pid!==null){$sql.=' AND c.product_id=?';$params[]=$pid;}if($before>0){$sql.=' AND c.id<?';$params[]=$before;}
        $st=db()->prepare($sql.' ORDER BY c.id DESC LIMIT '.($limit+1));
        $st->execute($params);$rows=$st->fetchAll();
        $hasMore=count($rows)>$limit;
        if($hasMore)array_pop($rows);
        foreach($rows as &$r){
            $r['before']=json_decode((string)$r['old_values_json'],true)??[];
            $r['after']=json_decode((string)$r['new_values_json'],true)??[];
            unset($r['old_values_json'],$r['new_values_json']);
        }
        unset($r);
        return respond($response,['changes'=>$rows,'next_before_id'=>$hasMore?(int)end($rows)['id']:null]+($pid!==null?['product_id'=>$pid]:[]));
    });

    // Hoja de vida: consultas de solo lectura; los movimientos y documentos
    // originales permanecen como fuentes de verdad, sin duplicar existencias.
    $group->get('/inventory/products/{id:[0-9]+}/life',static function(Request $request,Response $response,array $args):Response {
        $a=adminOnly($request);$biz=(int)$a['business_id'];$pid=(int)$args['id'];$db=db();
        $q=$request->getQueryParams();$tab=$q['tab']??'movements';
        if(!in_array($tab,['movements','receipts','sales','documents','test_documents'],true)||array_diff(array_keys($q),['tab','before_id','page']))fail('Filtro inválido.',422);
        $before=filter_var($q['before_id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
        $page=filter_var($q['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]]);
        if($before===false||$page===false)fail('Cursor inválido.',422);
        $one=static function(string $sql,array $params)use($db):?array{$s=$db->prepare($sql);$s->execute($params);$r=$s->fetch();$s->closeCursor();return $r?:null;};
        $product=$one('SELECT id,name,sku,barcode,sale_unit,stock_qty,is_active,created_at FROM products WHERE business_id=? AND id=?',[$biz,$pid]);
        if(!$product)fail('Producto no encontrado.',404);
        $creation=$one('SELECT c.origin,c.stock_initial_qty,c.created_at,u.email AS actor_email FROM product_creation_audit c LEFT JOIN users u ON u.id=c.created_by AND u.business_id=c.business_id WHERE c.business_id=? AND c.product_id=? ORDER BY c.id LIMIT 1',[$biz,$pid]);
        $firstReceipt=$one('SELECT r.id,r.received_at,r.created_at FROM goods_receipt_items i JOIN goods_receipts r ON r.id=i.receipt_id WHERE r.business_id=? AND i.product_id=? ORDER BY r.received_at,r.id LIMIT 1',[$biz,$pid]);
        $lastZero=$one('SELECT id,created_at,movement_type,sale_id FROM stock_movements WHERE business_id=? AND product_id=? AND balance_after=0 AND delta_qty<0 ORDER BY id DESC LIMIT 1',[$biz,$pid]);
        $lastSale=$one('SELECT s.id,s.created_at,s.status FROM sale_items i JOIN sales s ON s.id=i.sale_id WHERE s.business_id=? AND i.product_id=? ORDER BY s.id DESC LIMIT 1',[$biz,$pid]);
        $summary=['product'=>$product,'creation'=>$creation,'first_receipt'=>$firstReceipt,'last_zero'=>$lastZero,'last_sale'=>$lastSale];
        if($tab==='documents'){
            $f=dteRegistryFilters(['page'=>(string)$page]);
            $docs=dteRegistryRead($db,$biz,$f,$pid);
            return respond($response->withHeader('Cache-Control','no-store'),$summary+['rows'=>$docs['rows'],'next_page'=>$docs['more']?$page+1:null,'next_before_id'=>null,'missing'=>$docs['missing']]);
        }
        if($tab==='test_documents'){
            if(!dteSaleTestReady($db))return respond($response,$summary+['rows'=>[],'next_page'=>null,'next_before_id'=>null]);
            // Test NCs are linked at sale level; a partial simulation may concern other items.
            $sql="SELECT a.id,a.sale_id,a.document_type,a.folio,a.issue_on,a.status,a.xml_sha256 FROM dte_sale_test_attempts a WHERE a.business_id=? AND EXISTS (SELECT 1 FROM sale_items i JOIN sales s ON s.id=i.sale_id AND s.business_id=a.business_id WHERE i.sale_id=a.sale_id AND i.product_id=?)";
            $params=[$biz,$pid];if($before>0){$sql.=' AND a.id<?';$params[]=$before;}
            $st=$db->prepare($sql.' ORDER BY a.id DESC LIMIT 51');$st->execute($params);$rows=$st->fetchAll();$st->closeCursor();
            $more=count($rows)>50;if($more)array_pop($rows);
            return respond($response->withHeader('Cache-Control','no-store'),$summary+['rows'=>$rows,'next_before_id'=>$more?(int)end($rows)['id']:null,'next_page'=>null]);
        }
        $params=[$biz,$pid];
        if($tab==='movements'){
            $sql='SELECT m.id,m.movement_type,m.delta_qty,m.balance_after,m.reason,m.created_at,m.sale_id,u.email AS actor_email FROM stock_movements m LEFT JOIN users u ON u.id=m.changed_by AND u.business_id=m.business_id WHERE m.business_id=? AND m.product_id=?';$cursor='m.id';
        }elseif($tab==='receipts'){
            $hasXml=receiptXmlReady($db);
            $sql='SELECT i.id,r.id AS receipt_id,r.received_at,r.created_at,r.document_type,r.document_number,r.supplier_name,h.tax_id AS supplier_rut,w.warehouse_name,i.quantity,i.unit_cost_clp,i.line_total_clp'.($hasXml?',x.document_type AS xml_dte_type,x.folio AS xml_folio,x.issue_on AS xml_issue_on,x.xml_sha256':',NULL AS xml_dte_type,NULL AS xml_folio,NULL AS xml_issue_on,NULL AS xml_sha256').' FROM goods_receipt_items i JOIN goods_receipts r ON r.id=i.receipt_id LEFT JOIN receipt_supplier_snapshots h ON h.receipt_id=r.id AND h.business_id=r.business_id LEFT JOIN receipt_warehouse_snapshots w ON w.receipt_id=r.id AND w.business_id=r.business_id'.($hasXml?' LEFT JOIN receipt_xml_sources x ON x.receipt_id=r.id AND x.business_id=r.business_id':'').' WHERE r.business_id=? AND i.product_id=?';$cursor='i.id';
        }else{
            $sql='SELECT i.id,s.id AS sale_id,s.created_at,s.status,s.client_name_snapshot,i.quantity,i.unit_price_clp,i.subtotal_clp FROM sale_items i JOIN sales s ON s.id=i.sale_id WHERE s.business_id=? AND i.product_id=?';$cursor='i.id';
        }
        if($before>0){$sql.=' AND '.$cursor.'<?';$params[]=$before;}
        $st=$db->prepare($sql.' ORDER BY '.$cursor.' DESC LIMIT 51');$st->execute($params);$rows=$st->fetchAll();$st->closeCursor();
        $more=count($rows)>50;if($more)array_pop($rows);
        if($tab==='receipts')$rows=receiptCostEnrichLines($db,$biz,$rows,'id');
        return respond($response->withHeader('Cache-Control','no-store'),$summary+['rows'=>$rows,'next_before_id'=>$more?(int)end($rows)['id']:null,'next_page'=>null]);
    });

    // Exportación paginada, para no truncar silenciosamente el inventario.
    $group->get('/inventory/export', static function(Request $request, Response $response): Response {
        $admin=adminOnly($request);$biz=(int)$admin['business_id'];
        $q=$request->getQueryParams();
        $after=isset($q['after_id'])?(int)$q['after_id']:0;
        if($after<0)fail('Cursor inválido.',422);
        $st=db()->prepare('SELECT id,name,sku,barcode,price_clp,sale_unit,stock_qty,is_active,created_at,updated_at FROM products WHERE business_id=? AND id>? ORDER BY id LIMIT 501');
        $st->execute([$biz,$after]);$rows=$st->fetchAll();
        $hasMore=count($rows)>500;
        if($hasMore)array_pop($rows);
        return respond($response,['products'=>$rows,'next_after_id'=>$hasMore?(int)end($rows)['id']:null]);
    });
}

