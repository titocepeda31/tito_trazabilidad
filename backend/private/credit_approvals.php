<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function creditApprovalReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='credit_sale_approvals'");$ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function creditApprovalStatus(array $r,string $now):string{
    return in_array($r['status'],['pending','approved'],true)&&$r['expires_at']<=$now?'expired':$r['status'];
}
function creditApprovalView(array $r,string $now):array{
    return ['id'=>(int)$r['id'],'request_id'=>$r['request_id'],'status'=>creditApprovalStatus($r,$now),'snapshot'=>json_decode($r['snapshot_json'],true,512,JSON_THROW_ON_ERROR),'cashier_email'=>$r['cashier_email']??null,'requested_at'=>$r['requested_at'],'expires_at'=>$r['expires_at'],'decision_reason'=>$r['decision_reason'],'decided_by_email'=>$r['decided_by_email']??null,'decided_at'=>$r['decided_at'],'sale_id'=>$r['used_sale_id']===null?null:(int)$r['used_sale_id']];
}
function creditApprovalFind(PDO $db,int $biz,string $rid,bool $lock=false):?array{
    $s=$db->prepare('SELECT * FROM credit_sale_approvals WHERE business_id=? AND request_id=?'.($lock?' FOR UPDATE':''));$s->execute([$biz,$rid]);$r=$s->fetch();$s->closeCursor();return $r?:null;
}
function creditApprovalAssert(array $r,int $uid,int $client,int $warehouse,int $session,string $hash):void{
    if((int)$r['cashier_id']!==$uid||(int)$r['client_id']!==$client||(int)$r['warehouse_id']!==$warehouse||(int)$r['cash_session_id']!==$session||!hash_equals($r['payload_hash'],$hash))fail('La autorización no corresponde a esta venta, cliente o turno.',409);
}
function creditApprovalSnapshot(array $client,int $total,int $warehouse,?array $plan,?string $due,?string $notes,array $validated,array $serialItems=[],?array $commercial=null):array{
    return ['client_id'=>(int)$client['id'],'client_name'=>$client['name'],'client_rut'=>$client['rut'],'warehouse_id'=>$warehouse,'total_clp'=>$total,'initial_payment_clp'=>$plan['initial_payment_clp']??0,'financed_clp'=>$total-($plan['initial_payment_clp']??0),'plan'=>$plan,'due_on'=>$due,'notes'=>$notes,'commercial_unit'=>$commercial['operation_unit']??'CLP','items'=>array_map(static fn($v)=>['product_id'=>$v['pid'],'name'=>$v['p']['name'],'quantity'=>$v['quantity'],'unit_price_clp'=>$v['price'],'list_price_clp'=>$v['list'],'subtotal_clp'=>$v['subtotal'],'discount_reason'=>$v['reason'],'serial_numbers'=>$serialItems[$v['pid']]??[]],$validated)];
}
function creditApprovalSnapshotHash(array $v):string{return hash('sha256',json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));}
function creditApprovalCheck(PDO $db,array $r,array $snapshot):void{
    if(creditApprovalStatus($r,gmdate('Y-m-d H:i:s'))!=='approved')fail('La venta requiere aprobación vigente del administrador.',403);
    $original=json_decode($r['snapshot_json'],true,512,JSON_THROW_ON_ERROR);
    if(!hash_equals(creditApprovalSnapshotHash($original),creditApprovalSnapshotHash($snapshot)))fail('Cambió el cliente o el precio. Solicita una nueva autorización.',409);
    $s=$db->prepare("SELECT id FROM users WHERE business_id=? AND id=? AND role='admin' AND is_active=1");$s->execute([(int)$r['business_id'],(int)$r['decided_by']]);$ok=$s->fetchColumn();$s->closeCursor();if(!$ok)fail('El administrador autorizador ya no está habilitado.',403);
}
function registerCreditApprovalRoutes(RouteCollectorProxy $group):void{
    $group->get('/credit/approvals',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$db=db();if(!creditApprovalReady($db))return respond($response,['available'=>false,'approvals'=>[]]);
        $s=$db->prepare("SELECT a.*,c.email AS cashier_email,d.email AS decided_by_email FROM credit_sale_approvals a JOIN users c ON c.id=a.cashier_id AND c.business_id=a.business_id LEFT JOIN users d ON d.id=a.decided_by AND d.business_id=a.business_id WHERE a.business_id=? ORDER BY CASE WHEN a.status='pending' AND a.expires_at>UTC_TIMESTAMP() THEN 0 WHEN a.status='approved' AND a.expires_at>UTC_TIMESTAMP() THEN 1 ELSE 2 END,a.id DESC LIMIT 100");
        $s->execute([(int)$u['business_id']]);$rows=$s->fetchAll();$s->closeCursor();$now=gmdate('Y-m-d H:i:s');
        return respond($response,['available'=>true,'approvals'=>array_map(static fn($r)=>creditApprovalView($r,$now),$rows)]);
    });
    $group->get('/credit/approvals/mine/{rid}',static function(Request $request,Response $response,array $args):Response{
        $u=titoStaffRequire($request,'can_sell_credit');$db=db();if(!creditApprovalReady($db))fail('Autorizaciones de crédito no instaladas.',503);$r=creditApprovalFind($db,(int)$u['business_id'],titoCreditUuid($args['rid']));
        if(!$r||(int)$r['cashier_id']!==(int)$u['id'])fail('Solicitud no encontrada.',404);
        return respond($response,['approval'=>creditApprovalView($r,gmdate('Y-m-d H:i:s'))]);
    });
    $group->post('/credit/approvals/{id:[0-9]+}/decision',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$db=db();$biz=(int)$u['business_id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['decision','reason'])||!in_array($b['decision']??null,['approved','rejected'],true))fail('Decisión inválida.',422);
        $reason=titoCreditString($b,'reason',250,$b['decision']==='rejected');if(!creditApprovalReady($db))fail('Autorizaciones de crédito no instaladas.',503);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$s=$db->prepare('SELECT * FROM credit_sale_approvals WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$id]);$r=$s->fetch();$s->closeCursor();if(!$r)fail('Solicitud no encontrada.',404);
            if(creditApprovalStatus($r,gmdate('Y-m-d H:i:s'))!=='pending')fail('La solicitud ya fue resuelta o venció.',409);
            if($b['decision']==='approved'){
                $s=$db->prepare("SELECT id FROM users WHERE business_id=? AND id=? AND is_active=1 AND role='cashier'");$s->execute([$biz,(int)$r['cashier_id']]);$ok=$s->fetchColumn();$s->closeCursor();if(!$ok)fail('El vendedor no está habilitado.',409);
                $snap=json_decode($r['snapshot_json'],true,512,JSON_THROW_ON_ERROR);titoCommercialCreditLimit($db,$biz,(int)$r['client_id'],(int)$snap['financed_clp']);
            }
            $s=$db->prepare('UPDATE credit_sale_approvals SET status=?,decided_by=?,decided_at=UTC_TIMESTAMP(),decision_reason=?,expires_at=IF(?=\'approved\',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 15 MINUTE),expires_at) WHERE business_id=? AND id=?');
            $s->execute([$b['decision'],(int)$u['id'],$reason,$b['decision'],$biz,$id]);$db->commit();return respond($response,['ok'=>true]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/credit/approvals/mine/{rid}/cancel',static function(Request $request,Response $response,array $args):Response{
        $u=titoStaffRequire($request,'can_sell_credit');$db=db();$biz=(int)$u['business_id'];if(!creditApprovalReady($db))fail('Autorizaciones de crédito no instaladas.',503);
        $db->beginTransaction();try{originLockCompany($db,$biz);$r=creditApprovalFind($db,$biz,titoCreditUuid($args['rid']),true);if(!$r||(int)$r['cashier_id']!==(int)$u['id'])fail('Solicitud no encontrada.',404);
        $status=creditApprovalStatus($r,gmdate('Y-m-d H:i:s'));if($status==='completed')fail('La venta ya se registró.',409);
        if(in_array($status,['pending','approved'],true)){$s=$db->prepare("UPDATE credit_sale_approvals SET status='cancelled' WHERE business_id=? AND id=?");$s->execute([$biz,(int)$r['id']]);}
        $db->commit();return respond($response,['ok'=>true]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
