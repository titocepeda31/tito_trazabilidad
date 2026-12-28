<?php
declare(strict_types=1);
require_once __DIR__.'/mixed_payments.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

/** Todas las rutas aquí se registran DENTRO del grupo que exige Bearer. */
function adminOnly(Request $request): array {
    $user = $request->getAttribute('currentUser');
    if (!is_array($user) || ($user['role']??'') !== 'admin') fail('Se requiere autorización de administrador.',403);
    return $user;
}

function newPasswordHash(mixed $password): string {
    if (!is_string($password) || strlen($password)<12 || strlen($password)>72) {
        fail('La contraseña debe tener entre 12 y 72 bytes.',422);
    }
    return password_hash($password,PASSWORD_DEFAULT);
}


/** RT-002.1: un punto básico equivale a 0,01%. Null = sin configurar. */
function titoCommissionBps(mixed $value): int {
    if(!is_int($value)||$value<0||$value>10000)fail('La comisión debe estar entre 0% y 100%, con hasta dos decimales.',422);
    return $value;
}
function titoCommissionVersion(mixed $expected, ?int $actual): void {
    if($expected!==null&&(!is_int($expected)||$expected<1))fail('Versión inválida.',422);
    if($expected!==$actual)fail('La comisión cambió. Actualiza antes de guardar.',409);
}
function titoCommissionReason(array $body): string {
    $reason=requireString($body,'reason',250);
    if(mb_strlen($reason)<5)fail('Indica un motivo de al menos 5 caracteres.',422);
    return $reason;
}
function titoCommissionAvailable(PDO $db): void {
    $st=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='seller_commission_history'");
    $available=(int)$st->fetchColumn()===1;$st->closeCursor();
    if(!$available)fail('Comisiones: falta instalar la migración SQL 086.',503);
}
function registerSellerCommissionRoutes(RouteCollectorProxy $group): void {
    $group->get('/users/commissions',static function(Request $request,Response $response): Response {
        $admin=adminOnly($request);$db=db();titoCommissionAvailable($db);
        $st=$db->prepare('SELECT u.id AS user_id,h.id AS version_id,h.new_bps AS commission_bps,h.changed_at FROM users u LEFT JOIN seller_commission_history h ON h.id=(SELECT MAX(x.id) FROM seller_commission_history x WHERE x.business_id=u.business_id AND x.seller_id=u.id) WHERE u.business_id=? ORDER BY u.id DESC LIMIT 200');
        $st->execute([(int)$admin['business_id']]);
        return respond($response,['commissions'=>$st->fetchAll()]);
    });
    $group->get('/users/{id:[0-9]+}/commission-history',static function(Request $request,Response $response,array $args): Response {
        $admin=adminOnly($request);$biz=(int)$admin['business_id'];$id=(int)$args['id'];$db=db();titoCommissionAvailable($db);
        $st=$db->prepare('SELECT id FROM users WHERE business_id=? AND id=?');$st->execute([$biz,$id]);$exists=$st->fetchColumn();$st->closeCursor();
        if(!$exists)fail('Usuario no encontrado.',404);
        $before=$request->getQueryParams()['before']??null;
        if($before!==null&&(!is_string($before)||!ctype_digit($before)||(int)$before<1))fail('Paginación inválida.',422);
        $st=$db->prepare('SELECT id,previous_bps,new_bps,actor_email,reason,changed_at FROM seller_commission_history WHERE business_id=? AND seller_id=?'.($before!==null?' AND id<?':'').' ORDER BY id DESC LIMIT 51');
        $params=[$biz,$id];if($before!==null)$params[]=(int)$before;$st->execute($params);$rows=$st->fetchAll();$more=count($rows)>50;if($more)array_pop($rows);
        return respond($response,['history'=>$rows,'next_before'=>$more?(int)$rows[count($rows)-1]['id']:null]);
    });
    $group->post('/users/{id:[0-9]+}/commission',static function(Request $request,Response $response,array $args): Response {
        $admin=adminOnly($request);$biz=(int)$admin['business_id'];$id=(int)$args['id'];$db=db();titoCommissionAvailable($db);
        $body=requestBody($request);$bps=titoCommissionBps($body['commission_bps']??null);$reason=titoCommissionReason($body);
        if(!array_key_exists('expected_version_id',$body))fail('Falta la versión de comisión.',422);
        try {
            $db->beginTransaction();
            $st=$db->prepare('SELECT id,is_active FROM users WHERE business_id=? AND id=? FOR UPDATE');$st->execute([$biz,$id]);$target=$st->fetch();$st->closeCursor();
            if(!$target)fail('Usuario no encontrado.',404);
            if(!(int)$target['is_active'])fail('El usuario está desactivado.',409);
            $st=$db->prepare('SELECT id,new_bps FROM seller_commission_history WHERE business_id=? AND seller_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE');$st->execute([$biz,$id]);$previous=$st->fetch();$st->closeCursor();
            titoCommissionVersion($body['expected_version_id'],$previous?(int)$previous['id']:null);
            if($previous&&(int)$previous['new_bps']===$bps){$db->commit();return respond($response,['ok'=>true,'changed'=>false,'version_id'=>(int)$previous['id']]);}
            $st=$db->prepare('SELECT email FROM users WHERE id=? AND business_id=?');$st->execute([(int)$admin['id'],$biz]);$email=$st->fetchColumn();$st->closeCursor();
            if(!is_string($email))fail('Administrador no encontrado.',403);
            $st=$db->prepare('INSERT INTO seller_commission_history(business_id,seller_id,previous_bps,new_bps,changed_by,actor_email,reason) VALUES(?,?,?,?,?,?,?)');
            $st->execute([$biz,$id,$previous?(int)$previous['new_bps']:null,$bps,(int)$admin['id'],$email,$reason]);$version=(int)$db->lastInsertId();
            $db->commit();return respond($response,['ok'=>true,'changed'=>true,'version_id'=>$version],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}


// RT-002.2: captura transaccional al vender. No modificar sold_by (operador de caja).
function titoSaleCommissionAmount(int $total,int $bps): int {
    if($total<0||$total>1000000000000)fail('Total fuera del rango de comisión.',422);
    titoCommissionBps($bps);
    return intdiv($total*$bps+5000,10000);
}
function titoRecordSaleCommission(PDO $db,int $biz,int $saleId,int $operator,int $total,?int $quoteId=null): void {
    if(!$db->inTransaction())throw new LogicException('La comisión requiere la transacción de venta.');
    titoCommissionAvailable($db);
    $st=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_commission_snapshots'");
    $available=(int)$st->fetchColumn()===1;$st->closeCursor();
    if(!$available)fail('Falta instalar la migración SQL 087 antes de registrar ventas.',503);
    $seller=$operator;
    if($quoteId!==null){
        $st=$db->prepare('SELECT created_by FROM quotes WHERE business_id=? AND id=? FOR UPDATE');
        $st->execute([$biz,$quoteId]);$owner=$st->fetchColumn();$st->closeCursor();
        if(!$owner)fail('No se pudo identificar al autor de la cotización.',409);
        $seller=(int)$owner;
    }
    // Mismo bloqueo que la configuración: una venta obtiene una única versión vigente.
    // Un vendedor desactivado conserva el derecho histórico a su cotización.
    $st=$db->prepare('SELECT email FROM users WHERE business_id=? AND id=? FOR UPDATE');
    $st->execute([$biz,$seller]);$email=$st->fetchColumn();$st->closeCursor();
    if(!is_string($email))fail('Vendedor de comisión no encontrado en la empresa.',409);
    $st=$db->prepare('SELECT id,new_bps FROM seller_commission_history WHERE business_id=? AND seller_id=? ORDER BY id DESC LIMIT 1 FOR UPDATE');
    $st->execute([$biz,$seller]);$version=$st->fetch();$st->closeCursor();
    $bps=$version?(int)$version['new_bps']:null;
    // Null significa sin configuración: jamás inferir 0% ni aplicar una tasa futura.
    $amount=$bps===null?null:titoSaleCommissionAmount($total,$bps);
    $st=$db->prepare('INSERT INTO sale_commission_snapshots(business_id,sale_id,seller_id,seller_email,quote_id,rate_version_id,rate_bps,base_total_clp,commission_clp) VALUES(?,?,?,?,?,?,?,?,?)');
    $st->execute([$biz,$saleId,$seller,$email,$quoteId,$version?(int)$version['id']:null,$bps,$total,$amount]);
}

function registerUserAndSaleDetailRoutes(RouteCollectorProxy $group): void {
    registerSellerCommissionRoutes($group);
    $group->get('/users',static function(Request $request,Response $response): Response {
        $admin=adminOnly($request);
        $db=db();
        $st=$db->prepare('SELECT id,email,'.userFullNameSql($db).' AS full_name,role,is_active,sales_warehouse_id,created_at FROM users WHERE business_id=? ORDER BY id DESC LIMIT 200');
        $st->execute([(int)$admin['business_id']]);
        return respond($response,['users'=>$st->fetchAll(),'full_name_ready'=>userFullNameReady($db)]);
    });

    $group->post('/users',static function(Request $request,Response $response): Response {
        $admin=adminOnly($request);
        $b=requestBody($request);
        $email=strtolower(requireString($b,'email',190));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) fail('Correo electrónico inválido.',422);
        $role=$b['role']??null;
        if (!in_array($role,['admin','cashier'],true)) fail('Rol inválido.',422);
        $hash=newPasswordHash($b['password']??null);
        // Explicit opt-in from the new-user form; legacy API clients retain their permissions.
        foreach(['can_sell_credit','can_return_without_approval'] as $key){
            if(array_key_exists($key,$b)&&!is_bool($b[$key]))fail('Permisos booleanos requeridos.',422);
        }
        $credit=$role==='cashier'&&($b['can_sell_credit']??false);
        $returns=$role==='cashier'&&($b['can_return_without_approval']??false);
        $db=db();$biz=(int)$admin['business_id'];$actor=(int)$admin['id'];
        $hasName=array_key_exists('full_name',$b);
        $fullName=$hasName?userFullNameValue($b['full_name']):null;
        if($hasName&&!userFullNameReady($db))fail('Nombre pendiente de instalación autorizada de SQL110.',503);
        if($returns&&!returnAuthReady($db))fail('Instala y verifica SQL109.',503);
        try {
            $db->beginTransaction();
            $st=$db->prepare('INSERT INTO users(business_id,email,password_hash,role,is_active'.($hasName?',full_name':'').') VALUES(?,?,?,?,1'.($hasName?',?':'').')');
            $params=[$biz,$email,$hash,$role];if($hasName)$params[]=$fullName;
            $st->execute($params);
            $id=(int)$db->lastInsertId();
            if($credit){
                $db->prepare('INSERT INTO pos_staff_permissions(business_id,user_id,can_approve_discounts,can_sell_credit,updated_by) VALUES(?,?,0,1,?)')->execute([$biz,$id,$actor]);
                $db->prepare('INSERT INTO pos_staff_permission_changes(business_id,target_user_id,changed_by,old_discounts,new_discounts,old_credit,new_credit,changed_at) VALUES(?,?,?,0,0,0,1,UTC_TIMESTAMP())')->execute([$biz,$id,$actor]);
            }
            if($returns){
                $db->prepare('INSERT INTO return_staff_permissions(business_id,user_id,can_return_without_approval,can_approve_returns,can_approve_cancellations,can_cancel_without_approval,updated_by) VALUES(?,?,1,0,0,0,?)')->execute([$biz,$id,$actor]);
                $before=array_fill_keys(RETURN_PERMISSIONS,0);$after=$before;$after['can_return_without_approval']=1;
                $db->prepare('INSERT INTO return_permission_changes(business_id,target_user_id,changed_by,before_json,after_json) VALUES(?,?,?,?,?)')->execute([$biz,$id,$actor,json_encode($before,JSON_THROW_ON_ERROR),json_encode($after,JSON_THROW_ON_ERROR)]);
            }
            $db->commit();
        } catch(Throwable $e) {
            if($db->inTransaction())$db->rollBack();
            if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('El correo ya está registrado.',409);
            throw $e;
        }
        return respond($response,['ok'=>true,'user_id'=>$id],201);
    });

    // Operación POST para no requerir nuevos métodos CORS en el hosting compartido.
    $group->post('/users/{id:[0-9]+}/update',static function(Request $request,Response $response,array $args): Response {
        $admin=adminOnly($request);
        $biz=(int)$admin['business_id'];
        $id=(int)$args['id'];
        $b=requestBody($request);
        if (!array_key_exists('is_active',$b) && !array_key_exists('role',$b) && !array_key_exists('password',$b) && !array_key_exists('full_name',$b)) fail('No hay cambios.',422);
        if (array_key_exists('role',$b) && !in_array($b['role'],['admin','cashier'],true))fail('Rol inválido.',422);
        if (array_key_exists('is_active',$b) && !is_bool($b['is_active']))fail('Estado inválido.',422);
        $hash=array_key_exists('password',$b)?newPasswordHash($b['password']):null;
        $db=db();
        $hasName=array_key_exists('full_name',$b);
        $fullName=$hasName?userFullNameValue($b['full_name']):null;
        if($hasName&&!userFullNameReady($db))fail('Nombre pendiente de instalación autorizada de SQL110.',503);
        try {
            $db->beginTransaction();
            $st=$db->prepare('SELECT id,role,is_active FROM users WHERE id=? AND business_id=? FOR UPDATE');
            $st->execute([$id,$biz]);$target=$st->fetch();
            if (!$target)fail('Usuario no encontrado.',404);
            $newRole=$b['role']??$target['role'];
            if($newRole==='admin'&&$target['role']!=='admin'){
                $st=$db->prepare('SELECT role_id FROM access_user_roles WHERE user_id=?');$st->execute([$id]);
                if($st->fetchColumn())fail('Retira el rol personalizado antes de promover el usuario a administrador.',409);
                $st->closeCursor();
                $st=$db->prepare('SELECT business_id FROM access_user_branch_scopes WHERE user_id=? FOR UPDATE');$st->execute([$id]);$scope=$st->fetchColumn();$st->closeCursor();
                if($scope!==false)fail('Retira explícitamente el alcance de sucursales antes de promover el usuario.',409);
            }
            $newActive=array_key_exists('is_active',$b)?(int)$b['is_active']:(int)$target['is_active'];
            if ($id===(int)$admin['id'] && ($newRole!=='admin'||!$newActive))fail('No puedes quitarte tus propios permisos.',409);
            if ($target['role']==='admin' && (int)$target['is_active']===1 && ($newRole!=='admin'||!$newActive)) {
                // Bloquea administradores actuales para evitar retirar el último por concurrencia.
                $st=$db->prepare("SELECT id FROM users WHERE business_id=? AND role='admin' AND is_active=1 FOR UPDATE");
                $st->execute([$biz]);
                if(count($st->fetchAll())<=1)fail('No se puede desactivar el último administrador.',409);
            }
            $st=$db->prepare('UPDATE users SET role=?,is_active=?'.($hash!==null?',password_hash=?':'').($hasName?',full_name=?':'').' WHERE id=? AND business_id=?');
            $params=[$newRole,$newActive];if($hash!==null)$params[]=$hash;if($hasName)$params[]=$fullName;
            array_push($params,$id,$biz);$st->execute($params);
            if (!$newActive || $hash!==null || $newRole!==$target['role']) {
                $st=$db->prepare('DELETE FROM sessions WHERE user_id=?');$st->execute([$id]);
            }
            $db->commit();
            return respond($response,['ok'=>true,'user_id'=>$id]);
        } catch(Throwable $e) { if($db->inTransaction())$db->rollBack();throw $e; }
    });

    $group->get('/sales/{id:[0-9]+}',static function(Request $request,Response $response,array $args): Response {
        $user=$request->getAttribute('currentUser');
        $biz=(int)$user['business_id'];$id=(int)$args['id'];
        $admin=($user['role']??'')==='admin';
        $sql='SELECT s.id,s.status,s.voided_at,s.void_reason,s.total_clp,s.payment_method,s.created_at,s.sold_by,s.warehouse_id,s.cash_session_id,w.name AS warehouse_name,u.email AS seller_email,vu.email AS voided_by_email,sp.point_name AS sales_point_name,sp.branch_name AS commercial_branch_name,ss.client_name AS serial_client_name,s.client_id,COALESCE(s.client_name_snapshot,ss.client_name) AS client_name,s.client_rut_snapshot AS client_rut,s.customer_mode FROM sales s JOIN users u ON u.id=s.sold_by AND u.business_id=s.business_id LEFT JOIN users vu ON vu.id=s.voided_by AND vu.business_id=s.business_id LEFT JOIN warehouses w ON w.id=s.warehouse_id AND w.business_id=s.business_id LEFT JOIN sale_point_snapshots sp ON sp.sale_id=s.id AND sp.business_id=s.business_id LEFT JOIN serial_sale_snapshots ss ON ss.sale_id=s.id AND ss.business_id=s.business_id WHERE s.id=? AND s.business_id=?';
        $params=[$id,$biz];
        if(!$admin){if(($user['role']??'')!=='cashier'||($user['custom_role']??null)!==null||saleLastCurrentId(db(),$user)!==$id)fail('Venta no encontrada.',404);$sql.=' AND s.sold_by=?';$params[]=(int)$user['id'];}
        $st=db()->prepare($sql.' LIMIT 1');$st->execute($params);$sale=$st->fetch();
        if(!$sale)fail('Venta no encontrada.',404);
        $st=db()->prepare('SELECT si.id,si.product_id,COALESCE(si.product_name_snapshot,p.name) AS product_name,p.sku,si.quantity,si.unit_price_clp,COALESCE(si.list_price_clp,si.unit_price_clp) AS list_price_clp,si.discount_reason,si.subtotal_clp FROM sale_items si JOIN products p ON p.id=si.product_id AND p.business_id=? WHERE si.sale_id=? ORDER BY si.id');
        $st->execute([$biz,$id]);$items=$st->fetchAll();
        $s=db()->prepare('SELECT su.sale_item_id,x.serial_number FROM serial_sale_units su JOIN serial_units x ON x.id=su.unit_id AND x.business_id=su.business_id WHERE su.business_id=? AND su.sale_id=? ORDER BY x.serial_number');$s->execute([$biz,$id]);$map=[];foreach($s->fetchAll() as $r)$map[$r['sale_item_id']][]=$r['serial_number'];foreach($items as &$item)$item['serial_numbers']=$map[$item['id']]??[];unset($item);
        if(quoteSaleCommercialTable(db())){
            $v=dteOne(db(),'SELECT quote_id,snapshot_json FROM sale_commercial_snapshots WHERE business_id=? AND sale_id=?',[$biz,$id]);
            $sale['commercial']=$v?json_decode($v['snapshot_json'],true,64,JSON_THROW_ON_ERROR)+['quote_id'=>$v['quote_id']===null?null:(int)$v['quote_id']]:null;
        }
        $sale['payment_lines']=mixedPaymentLines(db(),$biz,$id);
        if($sale['payment_lines'])$sale['payment_method']='mixto';
        if($admin)$sale+=saleHistoryCreditDetail(db(),$biz,$id);
        return respond($response,['sale'=>$sale,'items'=>$items]);
    });
}
