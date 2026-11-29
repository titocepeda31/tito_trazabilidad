<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteRetryReady(PDO $db):bool{
    if(!dteReviewAssociationReady($db))return false;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('dte_retry_requests','dte_retry_decisions')");
    $ok=(int)$s->fetchColumn()===2;$s->closeCursor();return $ok;
}
function dteRetryContext(PDO $db,int $biz,string $kind,int $id):array{
    if(!in_array($kind,['sale','nc','nd','guide'],true))fail('Solo expedientes comerciales.',422);
    dteRequireActiveAttempt($db,$biz,$kind,$id);
    $a=dteReviewAttempt($db,$biz,$kind,$id);
    if(!in_array($a['status'],['uncertain','rejected_review'],true)||$a['finished_at']===null||$a['provider_token']!==null||$a['folio']!==null)fail('Requiere intento terminado sin folio ni token.',409);
    $r=dteOne($db,'SELECT id,actor_id,decision,ticket,attempt_sha256 FROM dte_attempt_reviews WHERE business_id=? AND attempt_kind=? AND attempt_id=? ORDER BY id DESC LIMIT 1',[$biz,$kind,$id]);
    if(!$r||$r['decision']!=='provider_no_issue'||!hash_equals($r['attempt_sha256'],$a['payload_sha256']))fail('Registra primero respaldo explícito de no emisión del proveedor.',409);
    if(dteOne($db,"SELECT id FROM dte_attempt_reviews WHERE business_id=? AND attempt_kind=? AND attempt_id=? AND decision='provider_issued' LIMIT 1",[$biz,$kind,$id])||dteOne($db,'SELECT id FROM dte_review_folio_checks WHERE business_id=? AND attempt_kind=? AND attempt_id=? LIMIT 1',[$biz,$kind,$id])||dteReviewAssociation($db,$biz,$kind,$id))fail('Existe evidencia de emisión o asociación. No preparar otro intento.',409);
    [$table]=dteReviewKind($db,$kind);
    $key=dteOne($db,"SELECT idempotency_key FROM {$table} WHERE business_id=? AND id=?",[$biz,$id]);
    if(!$key||!preg_match('/^[a-f0-9-]{36}$/D',$key['idempotency_key']))fail('Identificador de solicitud no disponible.',409);
    $p=['review_id'=>(int)$r['id'],'reported_by'=>(int)$r['actor_id'],'ticket'=>$r['ticket'],'attempt_sha256'=>$a['payload_sha256'],'prior_status'=>$a['status'],'provider_request_id'=>$key['idempotency_key']];
    return $p+['preview_hash'=>dteSandboxHash($p)];
}
function dteRetryHistory(PDO $db,int $biz,string $kind,int $id):array{
    $s=$db->prepare('SELECT r.id,r.review_id,r.actor_id,r.ticket,r.evidence,r.attempt_sha256,r.created_at,d.decision,d.actor_id AS decided_by,d.evidence AS decision_evidence,d.created_at AS decided_at FROM dte_retry_requests r LEFT JOIN dte_retry_decisions d ON d.business_id=r.business_id AND d.retry_id=r.id WHERE r.business_id=? AND r.attempt_kind=? AND r.attempt_id=? ORDER BY r.id DESC LIMIT 50');
    $s->execute([$biz,$kind,$id]);$rows=$s->fetchAll();$s->closeCursor();return $rows;
}
function registerDteRetryRoutes(RouteCollectorProxy $group):void{
    $root='/dte/reviews/{kind:sale|nc|nd|guide}/{id:[0-9]+}/retry';
    $group->get($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$kind=$args['kind'];$id=(int)$args['id'];
        if(!dteRetryReady($db))return respond($response,['ready'=>false,'transmission_enabled'=>false]);
        dteReviewAttempt($db,$biz,$kind,$id);$p=null;$reason=null;
        try{$p=dteRetryContext($db,$biz,$kind,$id);}catch(HttpError $e){$reason=$e->getMessage();}
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>true,'preview'=>$p,'reason'=>$reason,'rows'=>dteRetryHistory($db,$biz,$kind,$id),'actor_id'=>(int)$u['id'],'transmission_enabled'=>false]);
    });
    $group->post($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$db=db();$kind=$args['kind'];$id=(int)$args['id'];$b=requestBody($request);
        if(!dteRetryReady($db))fail('Instala SQL 076.',503);
        if(array_diff(array_keys($b),['request_id','preview_hash','provider_request_id','evidence','confirmed_no_issue'])||($b['confirmed_no_issue']??false)!==true)fail('Confirma respaldo de no emisión.',422);
        $rid=titoCreditUuid($b['request_id']??null);$correlation=titoCreditUuid($b['provider_request_id']??null);$ev=dteText($b,'evidence',8000);$sha=$b['preview_hash']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha))fail('Prepara solicitud primero.',422);
        $hash=dteSandboxHash([$actor,$kind,$id,$sha,$correlation,$ev]);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,request_sha256 FROM dte_retry_requests WHERE business_id=? AND request_id=?',[$biz,$rid]);
            if($old){if(!hash_equals($old['request_sha256'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'retry_id'=>(int)$old['id'],'reused'=>true,'transmission_enabled'=>false]);}
            dteReviewAttempt($db,$biz,$kind,$id,true);$p=dteRetryContext($db,$biz,$kind,$id);
            if(!hash_equals($p['preview_hash'],$sha)||!hash_equals($p['provider_request_id'],$correlation))fail('Respaldo o solicitud cambió.',409);
            if(dteOne($db,'SELECT id FROM dte_retry_requests WHERE business_id=? AND review_id=?',[$biz,$p['review_id']]))fail('Ya existe solicitud para este respaldo.',409);
            $s=$db->prepare('INSERT INTO dte_retry_requests(business_id,attempt_kind,attempt_id,review_id,actor_id,request_id,request_sha256,attempt_sha256,prior_status,ticket,evidence) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$kind,$id,$p['review_id'],$actor,$rid,$hash,$p['attempt_sha256'],$p['prior_status'],$p['ticket'],$ev]);$retry=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'retry_id'=>$retry,'transmission_enabled'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post($root.'/{retry:[0-9]+}/decision',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$db=db();$kind=$args['kind'];$id=(int)$args['id'];$retry=(int)$args['retry'];$b=requestBody($request);
        if(!dteRetryReady($db))fail('Instala SQL 076.',503);
        if(array_diff(array_keys($b),['request_id','decision','evidence','confirmed'])||($b['confirmed']??false)!==true||!in_array($b['decision']??null,['approved_for_preparation','denied'],true))fail('Decisión inválida.',422);
        $rid=titoCreditUuid($b['request_id']??null);$ev=dteText($b,'evidence',8000);$decision=$b['decision'];$hash=dteSandboxHash([$actor,$kind,$id,$retry,$decision,$ev]);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,request_sha256 FROM dte_retry_decisions WHERE business_id=? AND request_id=?',[$biz,$rid]);
            if($old){if(!hash_equals($old['request_sha256'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'decision_id'=>(int)$old['id'],'reused'=>true,'transmission_enabled'=>false]);}
            $r=dteOne($db,'SELECT * FROM dte_retry_requests WHERE business_id=? AND attempt_kind=? AND attempt_id=? AND id=? FOR UPDATE',[$biz,$kind,$id,$retry]);
            if(!$r||$actor===(int)$r['actor_id'])fail('Requiere administrador independiente.',409);
            if(dteOne($db,'SELECT id FROM dte_retry_decisions WHERE business_id=? AND retry_id=?',[$biz,$retry]))fail('Solicitud ya resuelta.',409);
            if($decision==='approved_for_preparation'){
                dteReviewAttempt($db,$biz,$kind,$id,true);$p=dteRetryContext($db,$biz,$kind,$id);
                if($actor===$p['reported_by']||(int)$r['review_id']!==$p['review_id']||!hash_equals($r['attempt_sha256'],$p['attempt_sha256'])||$r['prior_status']!==$p['prior_status'])fail('Respaldo cambió o aprobación no independiente.',409);
            }
            $s=$db->prepare('INSERT INTO dte_retry_decisions(business_id,retry_id,actor_id,request_id,request_sha256,decision,evidence) VALUES(?,?,?,?,?,?,?)');
            $s->execute([$biz,$retry,$actor,$rid,$hash,$decision,$ev]);$did=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'decision_id'=>$did,'transmission_enabled'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
