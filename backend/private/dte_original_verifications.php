<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteVerificationReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_original_verifications'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok&&dteOriginalReady($db);
}
function dteVerificationLatest(PDO $db,int $biz,int $id):?array{
    if(!dteVerificationReady($db))return null;
    return dteOne($db,'SELECT id,original_sha256,previous_id,local_status,reported_status,reported_source,checked_on,evidence_reference,notes,actor_id,created_at FROM dte_original_verifications WHERE business_id=? AND original_id=? ORDER BY id DESC LIMIT 1',[$biz,$id]);
}
function dteVerificationBlocked(?array $v):bool{
    return $v!==null&&($v['local_status']==='observed'||in_array($v['reported_status'],['rejected','accepted_with_observations','other'],true));
}
function dteVerificationData(array $b,string $issue,string $today,?array $previous):array{
    $local=$b['local_status']??null;$reported=$b['reported_status']??null;$source=$b['reported_source']??null;
    if(!in_array($local,['pending','matched','observed'],true)||!in_array($reported,['not_checked','accepted','accepted_with_observations','rejected','other'],true)||($reported==='not_checked'?$source!=='none':!in_array($source,['sii','provider'],true)))fail('Estado o fuente de verificación inválido.',422);
    $day=titoCreditDate($b['checked_on']??null);
    if(!$day||$day<$issue||$day>$today||($previous&&$day<$previous['checked_on']))fail('Fecha de consulta inválida o anterior a la revisión anterior.',422);
    if($local==='matched'&&($b['confirmed_identity_lines']??false)!==true)fail('Confirma cotejo del documento original, identidad, montos y detalle.',422);
    if(($b['confirmed_manual']??false)!==true)fail('Confirma que es un registro manual respaldado, no una respuesta automática.',422);
    // No ocultar una alerta previa con "sin consultar" ni pasar de observado a pendiente.
    if($previous&&dteVerificationBlocked($previous)&&!dteVerificationBlocked(['local_status'=>$local,'reported_status'=>$reported])){
        if($local!=='matched'||$reported!=='accepted')fail('Para levantar una observación registra cotejo conforme y aceptación informada con respaldo actualizado.',409);
    }
    return ['local_status'=>$local,'reported_status'=>$reported,'reported_source'=>$source,'checked_on'=>$day,'evidence_reference'=>dteText($b,'evidence_reference',250),'notes'=>dteText($b,'notes',500)];
}
function dteVerificationHistory(PDO $db,int $biz,int $id,int $page):array{
    $st=$db->prepare('SELECT id,original_sha256,previous_id,local_status,reported_status,reported_source,checked_on,evidence_reference,notes,actor_id,created_at FROM dte_original_verifications WHERE business_id=? AND original_id=? ORDER BY id DESC LIMIT 26 OFFSET '.(($page-1)*25));$st->execute([$biz,$id]);$rows=$st->fetchAll();$st->closeCursor();return ['rows'=>array_slice($rows,0,25),'more'=>count($rows)>25];
}
function registerDteVerificationRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/originals/{id:[0-9]+}/verifications',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();
        if(!dteVerificationReady($db))return respond($response,['enabled'=>false,'rows'=>[],'more'=>false]);
        $r=dteOne($db,'SELECT id,issue_on,original_sha256 FROM dte_original_documents WHERE business_id=? AND id=?',[$biz,$id]);if(!$r)fail('Original no encontrado.',404);
        $page=filter_var($request->getQueryParams()['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);if($page===false)fail('Página inválida.',422);
        return respond($response,['enabled'=>true,'today'=>quoteToday(),'issue_on'=>$r['issue_on'],'original_sha256'=>$r['original_sha256'],'latest'=>dteVerificationLatest($db,$biz,$id),'production_enabled'=>false]+dteVerificationHistory($db,$biz,$id,$page));
    });
    $group->post('/dte/originals/{id:[0-9]+}/verifications',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','expected_id','original_sha256','local_status','reported_status','reported_source','checked_on','evidence_reference','notes','confirmed_identity_lines','confirmed_manual']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$expected=$b['expected_id']??null;$sha=$b['original_sha256']??null;
        if(($expected!==null&&(!is_int($expected)||$expected<=0))||!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha))fail('Consulta primero el original y su última revisión.',422);
        $db=db();if(!dteVerificationReady($db))fail('Instala SQL 054.',503);
        $hash=dteSandboxHash([$uid,$id,$expected,$sha,$b['local_status']??null,$b['reported_status']??null,$b['reported_source']??null,$b['checked_on']??null,$b['evidence_reference']??null,$b['notes']??null,$b['confirmed_identity_lines']??false,$b['confirmed_manual']??false]);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_original_verifications WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'verification_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $r=dteOne($db,'SELECT id,environment,issue_on,original_json,original_sha256 FROM dte_original_documents WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);if(!$r)fail('Original no encontrado.',404);
            if($r['environment']!=='production'||!hash_equals($sha,$r['original_sha256'])||!hash_equals($sha,hash('sha256',$r['original_json'])))fail('Original o huella inconsistente.',409);
            $prev=dteVerificationLatest($db,$biz,$id);
            if(($prev?(int)$prev['id']:null)!==$expected||($prev&&!hash_equals($sha,$prev['original_sha256'])))fail('Revisión modificada por otro usuario. Actualiza.',409);
            $v=dteVerificationData($b,$r['issue_on'],quoteToday(),$prev);
            $st=$db->prepare('INSERT INTO dte_original_verifications(business_id,original_id,original_sha256,previous_id,local_status,reported_status,reported_source,checked_on,evidence_reference,notes,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([$biz,$id,$sha,$expected,$v['local_status'],$v['reported_status'],$v['reported_source'],$v['checked_on'],$v['evidence_reference'],$v['notes'],$uid,$rid,$hash]);$vid=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'verification_id'=>$vid,'production_enabled'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
