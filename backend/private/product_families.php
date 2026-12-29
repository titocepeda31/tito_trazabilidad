<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function familyReady(PDO $db):bool {
    return dashboardCount($db,"SELECT COUNT(*) n FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND CONSTRAINT_NAME='fk_product_category_scope'
        AND REFERENCED_TABLE_NAME='product_categories' AND ((COLUMN_NAME='business_id' AND REFERENCED_COLUMN_NAME='business_id')
        OR (COLUMN_NAME='category_id' AND REFERENCED_COLUMN_NAME='id'))",[])===2;
}

function familyRanking(PDO $db,string $where,array $args):array {
    return dashboardRows($db,"SELECT c.id,c.name, SUM(i.subtotal_clp) gross_clp, COUNT(DISTINCT s.id) sales_count,
        SUM(CASE WHEN p.sale_unit='unidad' THEN i.quantity ELSE 0 END) units,
        SUM(CASE WHEN p.sale_unit='kg' THEN i.quantity ELSE 0 END) kg,
        SUM(CASE WHEN p.sale_unit='litro' THEN i.quantity ELSE 0 END) liters,
        SUM(CASE WHEN p.sale_unit='metro' THEN i.quantity ELSE 0 END) meters
        FROM sales s JOIN sale_items i ON i.sale_id=s.id
        LEFT JOIN products p ON p.id=i.product_id AND p.business_id=s.business_id
        LEFT JOIN product_categories c ON c.business_id=s.business_id AND c.id=p.category_id
        WHERE $where GROUP BY c.id,c.name ORDER BY gross_clp DESC,c.name,c.id",$args);
}

function registerFamilyRoutes(RouteCollectorProxy $group):void {
    $group->get('/reports/product-families',static function(Request $request,Response $response):Response {
        $biz=(int)adminOnly($request)['business_id'];
        $db=db();
        $params=$request->getQueryParams();
        $term=$params['q']??'';
        if(!is_string($term)||strlen($term)>480)fail('Búsqueda inválida.',422);
        $offset=max(0,(int)($params['offset']??0));
        $families=dashboardRows($db,'SELECT id,name FROM product_categories WHERE business_id=? AND is_active=1 ORDER BY name',[$biz]);
        $products=dashboardRows($db,"SELECT p.id,p.name,p.sku,p.category_id,c.name AS family
            FROM products p LEFT JOIN product_categories c ON c.business_id=p.business_id AND c.id=p.category_id
            WHERE p.business_id=? AND (LOCATE(?,p.name)>0 OR LOCATE(?,p.sku)>0)
            ORDER BY p.category_id IS NULL DESC,p.name,p.id LIMIT 26 OFFSET $offset",[$biz,$term,$term]);
        return respond($response,['families'=>$families,'products'=>array_slice($products,0,25),'more'=>count($products)>25]);
    });
    $group->post('/reports/product-families',static function(Request $request,Response $response):Response {
        $a=adminOnly($request);
        $biz=(int)$a['business_id'];
        $b=requestBody($request);
        $db=db();
        try {
            $db->beginTransaction();
            originLockCompany($db,$biz);
            applyFamilyChange($db,$biz,(int)$a['id'],$b);
            $db->commit();
            return respond($response,['ok'=>true]);
        }catch(Throwable $e){
            if($db->inTransaction())$db->rollBack();
            if($e instanceof PDOException && ($e->errorInfo[1]??0)===1062)fail('La familia ya existe.',409);
            throw $e;
        }
    });
}

function applyFamilyChange(PDO $db,int $biz,int $userId,array $b):void {
    if(!$db->inTransaction())throw new LogicException('Se requiere transacción.');
    if(($b['action']??null)==='create'){
        $name=is_string($b['name']??null)?trim($b['name']):'';
        if(!preg_match('/^[^\p{C}]{1,120}$/uD',$name)||!preg_match('/\S/u',$name))fail('Revisa el nombre de la familia.',422);
        $db->prepare('INSERT INTO product_categories(business_id,name) VALUES(?,?)')->execute([$biz,$name]);
    }elseif(($b['action']??null)==='assign'){
        $id=$b['product_id']??0;
        $cat=$b['category_id']??null;
        if(!is_int($id)||$id<1||!array_key_exists('category_id',$b)||($cat!==null&&(!is_int($cat)||$cat<1)))fail('Asignación inválida.',422);
        $old=dashboardOne($db,'SELECT category_id FROM products WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);
        if(!$old)fail('Producto no encontrado.',404);
        if($cat!==null&&!dashboardOne($db,'SELECT id FROM product_categories WHERE business_id=? AND id=? AND is_active=1 FOR UPDATE',[$biz,$cat]))fail('Familia no disponible.',422);
        if((string)$old['category_id']!==(string)$cat){
            $db->prepare('UPDATE products SET category_id=? WHERE business_id=? AND id=?')->execute([$cat,$biz,$id]);
            $db->prepare('INSERT INTO product_changes(business_id,product_id,changed_by,old_values_json,new_values_json) VALUES(?,?,?,?,?)')
                ->execute([$biz,$id,$userId,json_encode($old),json_encode(['category_id'=>$cat])]);
        }
    }else fail('Acción inválida.',422);
}
