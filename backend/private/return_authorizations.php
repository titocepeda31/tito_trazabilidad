<?php
declare(strict_types=1);
require_once __DIR__.'/return_approval_policy.php';
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
const RETURN_PERMISSIONS=['can_return_without_approval','can_approve_returns','can_approve_cancellations','can_cancel_without_approval'];
function returnAuthReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('return_staff_permissions','return_permission_changes','return_operation_requests')");$n=(int)$s->fetchColumn();$s->closeCursor();return $n===3;
}
function returnActor(Request $r):array{
    $u=$r->getAttribute('currentUser');
    if(!is_array($u)||!in_array($u['role']??'', ['admin','cashier'],true)||!empty($u['custom_role']))fail('Tu rol no permite gestionar devoluciones.',403);
    return $u;
}
function returnCan(PDO $db,array $u,string $p):bool{
    if(!in_array($p,RETURN_PERMISSIONS,true)||!empty($u['custom_role']))return false;
    if(($u['role']??'')==='admin')return true;
    if(($u['role']??'')!=='cashier'||!returnAuthReady($db))return false;
    $s=$db->prepare("SELECT p.$p FROM return_staff_permissions p JOIN users u ON u.id=p.user_id AND u.business_id=p.business_id WHERE p.business_id=? AND p.user_id=? AND u.is_active=1 AND u.role='cashier'");$s->execute([(int)$u['business_id'],(int)$u['id']]);$v=$s->fetchColumn();$s->closeCursor();return (int)$v===1;
}
function returnCanonical(mixed $v):mixed{if(!is_array($v))return $v;if(!array_is_list($v))ksort($v);foreach($v as &$x)$x=returnCanonical($x);unset($x);return $v;}
function returnPayload(array $b):string{unset($b['approval_request_id']);return json_encode(returnCanonical($b),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
function returnRequestApproverValid(PDO $db,array $row):bool{
    $s=dteOne($db,'SELECT id,business_id,role,is_active FROM users WHERE business_id=? AND id=?',[(int)$row['business_id'],(int)$row['decided_by']]);
    if($s&&function_exists('accessIdentity'))$s=accessIdentity($db,$s);
    return $s&&(int)$s['is_active']===1&&returnCan($db,$s,titoReturnApprovalPermission($row['operation_kind']==='void'?'cancel':'return','approve'));
}
// Called INSIDE the existing operation transaction and company lock. Approval is
// bound to immutable payload and consumed in that same commercial commit.
function returnOperationAuthorize(PDO $db,array $u,int $sale,string $kind,array $body):?int{
    $permission=titoReturnApprovalPermission($kind==='void'?'cancel':'return','direct');
    if(!returnAuthReady($db)){if($u['role']==='admin')return null;fail('Instala y verifica SQL109 para autorizaciones de devolución.',503);}
    $json=returnPayload($body);$hash=hash('sha256',$json);$biz=(int)$u['business_id'];$uid=(int)$u['id'];
    $approval=$body['approval_request_id']??null;
    if($approval!==null){
        if(!is_int($approval)||$approval<1)fail('Autorización inválida.',422);
        $row=dteOne($db,'SELECT * FROM return_operation_requests WHERE business_id=? AND id=? FOR UPDATE',[$biz,$approval]);
        if(!$row||(int)$row['sale_id']!==$sale||$row['operation_kind']!==$kind||!hash_equals($row['payload_sha256'],$hash))fail('La autorización no corresponde a esta operación.',409);
        if(!in_array($row['status'],['approved','completed'],true)||!in_array($uid,[(int)$row['requested_by'],(int)$row['decided_by']],true)||!returnRequestApproverValid($db,$row))fail('Autorización no vigente para este usuario.',403);
        if($row['status']!=='completed'&&strtotime($row['decided_at'].' UTC')<time()-86400)fail('Autorización vencida; solicita una nueva revisión.',409);
        return (int)$row['id'];
    }
    if(!returnCan($db,$u,$permission))fail('Esta operación requiere aprobación de otro usuario autorizado.',403);
    $rid=$kind==='return'?titoCreditUuid($body['request_id']??null):titoCreditUuid($body['request_id']??dteSandboxUuid());
    $old=dteOne($db,'SELECT id,payload_sha256,sale_id,requested_by,operation_kind,status FROM return_operation_requests WHERE business_id=? AND request_id=? FOR UPDATE',[$biz,$rid]);
    if($old){if((int)$old['sale_id']!==$sale||(int)$old['requested_by']!==$uid||$old['operation_kind']!==$kind||!in_array($old['status'],['approved','completed'],true)||!hash_equals($old['payload_sha256'],$hash))fail('Identificador reutilizado con otra operación.',409);return (int)$old['id'];}
    $s=$db->prepare("INSERT INTO return_operation_requests(business_id,sale_id,requested_by,request_id,operation_kind,payload_json,payload_sha256,status,decided_by,decided_at) VALUES(?,?,?,?,?,?,?,'approved',?,UTC_TIMESTAMP())");$s->execute([$biz,$sale,$uid,$rid,$kind,$json,$hash,$uid]);return (int)$db->lastInsertId();
}
function returnOperationComplete(PDO $db,array $u,?int $id,?int $returnId):void{
    if($id===null)return;
    $s=$db->prepare("UPDATE return_operation_requests SET status='completed',executed_by=?,result_return_id=?,completed_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='approved'");$s->execute([(int)$u['id'],$returnId,(int)$u['business_id'],$id]);
}
function returnTaxAllowed(PDO $db,array $u,int $sale,?int $returnId=null):bool{
    if(($u['role']??'')==='admin')return true;
    if(($u['role']??'')!=='cashier'||!empty($u['custom_role'])||!returnAuthReady($db))return false;
    $sql="SELECT id FROM return_operation_requests WHERE business_id=? AND sale_id=? AND status='completed' AND operation_kind IN ('return','void') AND executed_by=?";$params=[(int)$u['business_id'],$sale,(int)$u['id']];
    if($returnId!==null){$sql.=' AND result_return_id=?';$params[]=$returnId;}
    return (bool)dteOne($db,$sql.' LIMIT 1',$params);
}
function returnRefundActor(Request $request,int $returnId):array{
    $u=returnActor($request);$db=db();$r=dteOne($db,'SELECT sale_id FROM customer_returns WHERE business_id=? AND id=?',[(int)$u['business_id'],$returnId]);
    if(!$r)fail('Devolución no encontrada.',404);
    if(!returnCan($db,$u,'can_return_without_approval')&&!returnTaxAllowed($db,$u,(int)$r['sale_id'],$returnId))fail('Sin permiso para reembolsar esta devolución.',403);return $u;
}
function registerReturnAuthorizationRoutes(RouteCollectorProxy $group):void{
    $group->post('/staff/return-permissions/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$db=db();if(!returnAuthReady($db))fail('Instala y verifica SQL109.',503);$b=requestBody($request);
        if(count($b)!==4||array_diff(array_keys($b),RETURN_PERMISSIONS))fail('Permisos inválidos.',422);foreach($b as $v)if(!is_bool($v))fail('Permisos booleanos requeridos.',422);
        $biz=(int)$a['business_id'];$id=(int)$args['id'];$db->beginTransaction();try{originLockCompany($db,$biz);
            $user=dteOne($db,"SELECT id,is_active FROM users WHERE business_id=? AND id=? AND role='cashier' FOR UPDATE",[$biz,$id]);if(!$user)fail('Usuario no encontrado.',404);
            if((int)$user['is_active']!==1&&in_array(true,$b,true))fail('Usuario inactivo.',409);
            $old=dteOne($db,'SELECT can_return_without_approval,can_approve_returns,can_approve_cancellations,can_cancel_without_approval FROM return_staff_permissions WHERE business_id=? AND user_id=? FOR UPDATE',[$biz,$id])??array_fill_keys(RETURN_PERMISSIONS,0);
            $s=$db->prepare('INSERT INTO return_staff_permissions(business_id,user_id,can_return_without_approval,can_approve_returns,can_approve_cancellations,can_cancel_without_approval,updated_by) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE can_return_without_approval=VALUES(can_return_without_approval),can_approve_returns=VALUES(can_approve_returns),can_approve_cancellations=VALUES(can_approve_cancellations),can_cancel_without_approval=VALUES(can_cancel_without_approval),updated_by=VALUES(updated_by)');$s->execute([$biz,$id,(int)$b['can_return_without_approval'],(int)$b['can_approve_returns'],(int)$b['can_approve_cancellations'],(int)$b['can_cancel_without_approval'],(int)$a['id']]);
            $s=$db->prepare('INSERT INTO return_permission_changes(business_id,target_user_id,changed_by,before_json,after_json) VALUES(?,?,?,?,?)');$s->execute([$biz,$id,(int)$a['id'],json_encode($old,JSON_THROW_ON_ERROR),json_encode($b,JSON_THROW_ON_ERROR)]);$db->commit();return respond($response,['ok'=>true]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/returns/requests',static function(Request $request,Response $response):Response{
        $u=returnActor($request);$db=db();if(!returnAuthReady($db))return respond($response,['ready'=>false,'requests'=>[]]);
        $all=returnCan($db,$u,'can_approve_returns')||returnCan($db,$u,'can_approve_cancellations');$sql='SELECT id,sale_id,requested_by,operation_kind,payload_json,status,decided_by,decision_reason,created_at,result_return_id FROM return_operation_requests WHERE business_id=?';$p=[(int)$u['business_id']];if(!$all){$sql.=' AND requested_by=?';$p[]=(int)$u['id'];}$s=$db->prepare($sql.' ORDER BY id DESC LIMIT 100');$s->execute($p);$rows=$s->fetchAll();$s->closeCursor();foreach($rows as &$r){$r['payload']=json_decode($r['payload_json'],true,32,JSON_THROW_ON_ERROR);unset($r['payload_json']);$r['can_decide']=$r['status']==='pending'&&titoReturnApprovalAllowed($r['operation_kind']==='void'?'cancel':'return','approve',(int)$u['id'],(int)$r['requested_by'],returnCan($db,$u,titoReturnApprovalPermission($r['operation_kind']==='void'?'cancel':'return','approve')));}unset($r);return respond($response,['ready'=>true,'requests'=>$rows]);
    });
    $group->post('/sales/{id:[0-9]+}/return-requests',static function(Request $request,Response $response,array $args):Response{
        $u=returnActor($request);$db=db();if(!returnAuthReady($db))fail('Instala y verifica SQL109.',503);$b=requestBody($request);$kind=$b['operation_kind']??null;$p=$b['payload']??null;
        if(array_diff(array_keys($b),['operation_kind','payload'])||!in_array($kind,['return','void'],true)||!is_array($p)||isset($p['approval_request_id']))fail('Solicitud inválida.',422);
        $allowed=$kind==='return'?['request_id','return_kind','item_condition','resolution','reason','inspection_confirmed','items','full_mixed_return']:['request_id','reason','serial_inspection_confirmed'];
        if(array_diff(array_keys($p),$allowed)||mb_strlen(requireString($p,'reason',250))<5)fail('Datos de solicitud inválidos.',422);
        $rid=titoCreditUuid($p['request_id']??null);$sale=(int)$args['id'];$biz=(int)$u['business_id'];$json=returnPayload($p);if(strlen($json)>50000)fail('Solicitud demasiado grande.',422);$hash=hash('sha256',$json);
        $db->beginTransaction();try{originLockCompany($db,$biz);if(!dteOne($db,'SELECT id FROM sales WHERE business_id=? AND id=? FOR UPDATE',[$biz,$sale]))fail('Venta no encontrada.',404);
            $old=dteOne($db,'SELECT id,sale_id,requested_by,payload_sha256,operation_kind FROM return_operation_requests WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if((int)$old['sale_id']!==$sale||(int)$old['requested_by']!==(int)$u['id']||$old['operation_kind']!==$kind||!hash_equals($old['payload_sha256'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'request_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $s=$db->prepare('INSERT INTO return_operation_requests(business_id,sale_id,requested_by,request_id,operation_kind,payload_json,payload_sha256) VALUES(?,?,?,?,?,?,?)');$s->execute([$biz,$sale,(int)$u['id'],$rid,$kind,$json,$hash]);$id=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'request_id'=>$id,'status'=>'pending'],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/returns/requests/{id:[0-9]+}/decision',static function(Request $request,Response $response,array $args):Response{
        $u=returnActor($request);$db=db();if(!returnCan($db,$u,'can_approve_returns')&&!returnCan($db,$u,'can_approve_cancellations'))fail('Sin permiso para aprobar.',403);$b=requestBody($request);if(array_diff(array_keys($b),['approved','reason'])||!is_bool($b['approved']??null))fail('Decisión inválida.',422);$reason=requireString($b,'reason',250);if(mb_strlen($reason)<5)fail('Explica la decisión.',422);
        $db->beginTransaction();try{originLockCompany($db,(int)$u['business_id']);$r=dteOne($db,'SELECT * FROM return_operation_requests WHERE business_id=? AND id=? FOR UPDATE',[(int)$u['business_id'],(int)$args['id']]);if(!$r)fail('Solicitud no encontrada.',404);if(!titoReturnApprovalAllowed($r['operation_kind']==='void'?'cancel':'return','approve',(int)$u['id'],(int)$r['requested_by'],returnCan($db,$u,titoReturnApprovalPermission($r['operation_kind']==='void'?'cancel':'return','approve'))))fail('Sin permiso específico o solicitud propia.',403);if($r['status']!=='pending')fail('Solicitud ya resuelta.',409);
            $s=$db->prepare('UPDATE return_operation_requests SET status=?,decided_by=?,decision_reason=?,decided_at=UTC_TIMESTAMP() WHERE business_id=? AND id=?');$s->execute([$b['approved']?'approved':'rejected',(int)$u['id'],$reason,(int)$u['business_id'],(int)$r['id']]);$db->commit();return respond($response,['ok'=>true]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
