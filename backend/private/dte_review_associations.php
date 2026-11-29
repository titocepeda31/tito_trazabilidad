<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteReviewAssociationReady(PDO $db):bool{
    if(!dteReviewFolioReady($db))return false;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_review_associations'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteReviewAssociationEnabled(int $biz):bool{
    // Explicit release gate: do not activate before provider correlation and integration tests.
    return false;
}
function dteReviewAssociation(PDO $db,int $biz,string $kind,int $id):?array{
    if(!dteReviewAssociationReady($db))return null;
    return dteOne($db,'SELECT id,check_id,actor_id,attempt_sha256,prior_status,issuer_rut,document_type,folio,xml_sha256,created_at FROM dte_review_associations WHERE business_id=? AND attempt_kind=? AND attempt_id=?',[$biz,$kind,$id]);
}
function dteReviewAssociationContext(PDO $db,int $biz,string $kind,int $id):array{
    dteRequireActiveAttempt($db,$biz,$kind,$id);
    $a=dteReviewAttempt($db,$biz,$kind,$id);
    if($a['provider_token']!==null)fail('Existe token: utiliza recuperación por token.',409);
    $report=dteReviewFolioReport($db,$biz,$kind,$id,$a);
    $check=dteOne($db,'SELECT * FROM dte_review_folio_checks WHERE business_id=? AND attempt_kind=? AND attempt_id=? AND review_id=?',[$biz,$kind,$id,$report['id']]);
    if(!$check||!hash_equals($check['attempt_sha256'],$a['payload_sha256'])||(string)$check['folio']!==(string)$report['reported_folio']||!is_string($check['xml_bytes'])||strlen($check['xml_bytes'])!==(int)$check['byte_size']||!hash_equals($check['xml_sha256'],hash('sha256',$check['xml_bytes'])))fail('Falta cotejo íntegro de la última respuesta del proveedor.',409);
    if(dteOne($db,"SELECT id FROM dte_attempt_reviews WHERE business_id=? AND attempt_kind=? AND attempt_id=? AND decision='provider_no_issue' LIMIT 1",[$biz,$kind,$id]))fail('Hay respaldo contradictorio. Requiere resolución específica.',409);
    $o=dteReviewFolioIdentity($a);$folio=(string)$check['folio'];
    if($check['issuer_rut']!==$o['issuer']||(int)$check['document_type']!==$o['type'])fail('Identidad de cotejo inconsistente.',409);
    dteReviewFolioConflict($db,$biz,$kind,$id,$o,$folio);
    $candidate=array_replace($a,['issuer_rut'=>$o['issuer'],'recipient_rut'=>$o['recipient'],'document_type'=>$o['type'],'folio'=>$folio]);
    dteReconcileXml($check['xml_bytes'],$candidate,$o['payload']);
    if($o['type']===52)dteGuideReconcileTransport($check['xml_bytes'],$o['payload']);
    [$table]=dteReviewKind($db,$kind);
    $request=dteOne($db,"SELECT idempotency_key FROM {$table} WHERE business_id=? AND id=?",[$biz,$id]);
    if(!$request||!preg_match('/^[a-f0-9-]{36}$/D',$request['idempotency_key']))fail('Identificador de solicitud no disponible.',409);
    return ['attempt'=>$a,'report'=>$report,'check'=>$check,'origin'=>$o,'idempotency_key'=>$request['idempotency_key']];
}
function dteReviewAssociationPreview(array $c):array{
    $p=['check_id'=>(int)$c['check']['id'],'report_id'=>(int)$c['report']['id'],'reported_by'=>(int)$c['report']['actor_id'],'checked_by'=>(int)$c['check']['actor_id'],'ticket'=>$c['report']['ticket'],'folio'=>(string)$c['check']['folio'],'xml_sha256'=>$c['check']['xml_sha256'],'attempt_sha256'=>$c['attempt']['payload_sha256'],'idempotency_key'=>$c['idempotency_key'],'status'=>$c['attempt']['status']];
    return $p+['preview_hash'=>dteSandboxHash($p)];
}
// A missing token is never synthesized. Administrative evidence has a separate provenance.
function dteReviewVerifiedAssociation(PDO $db,int $biz,string $kind,array $a,?string $xmlHash=null):?array{
    if(!empty($a['provider_token']))return null;
    $r=dteReviewAssociation($db,$biz,$kind,(int)$a['id']);
    if(!$r||!hash_equals($r['attempt_sha256'],$a['payload_sha256'])||(string)$r['folio']!==(string)$a['folio']||$r['issuer_rut']!==$a['issuer_rut']||($xmlHash!==null&&!hash_equals($r['xml_sha256'],$xmlHash)))fail('Falta evidencia de asociación administrativa válida.',409);
    return $r;
}
function registerDteReviewAssociationRoutes(RouteCollectorProxy $group):void{
    $root='/dte/reviews/{kind:sale|nc|nd|guide}/{id:[0-9]+}/association';
    $group->get($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$kind=$args['kind'];$id=(int)$args['id'];
        if(!dteReviewAssociationReady($db))return respond($response,['ready'=>false,'enabled'=>false]);
        dteReviewAttempt($db,$biz,$kind,$id);
        $old=dteReviewAssociation($db,$biz,$kind,$id);$p=null;$reason=null;
        if(!$old){try{$p=dteReviewAssociationPreview(dteReviewAssociationContext($db,$biz,$kind,$id));}catch(HttpError $e){$reason=$e->getMessage();}}
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>true,'enabled'=>dteReviewAssociationEnabled($biz),'record'=>$old,'preview'=>$p,'reason'=>$reason,'independent_approval'=>$p!==null&&$p['reported_by']!==(int)$u['id']&&$p['checked_by']!==(int)$u['id']]);
    });
    $group->post($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$db=db();$kind=$args['kind'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','preview_hash','provider_request_id','evidence','confirmed_correlation'])||($b['confirmed_correlation']??false)!==true)fail('Confirma respaldo explícito de correlación del proveedor.',422);
        $rid=titoCreditUuid($b['request_id']??null);$correlation=titoCreditUuid($b['provider_request_id']??null);$evidence=dteText($b,'evidence',8000);$sha=$b['preview_hash']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha))fail('Prepara primero la asociación.',422);
        if(!dteReviewAssociationReady($db))fail('Instala SQL 075.',503);
        if(!dteReviewAssociationEnabled($biz))fail('Asociación comercial aún bloqueada hasta validar el procedimiento con el proveedor.',503);
        $hash=dteSandboxHash([$actor,$kind,$id,$sha,$correlation,$evidence]);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,request_sha256 FROM dte_review_associations WHERE business_id=? AND request_id=?',[$biz,$rid]);
            if($old){if(!hash_equals($old['request_sha256'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'association_id'=>(int)$old['id'],'reused'=>true]);}
            dteReviewAttempt($db,$biz,$kind,$id,true);
            $c=dteReviewAssociationContext($db,$biz,$kind,$id);$p=dteReviewAssociationPreview($c);
            if(!hash_equals($p['preview_hash'],$sha)||!hash_equals($c['idempotency_key'],$correlation))fail('Correlación o evidencia cambió.',409);
            if($actor===$p['reported_by']||$actor===$p['checked_by'])fail('Requiere administrador independiente del reporte y cotejo.',409);
            $a=$c['attempt'];$o=$c['origin'];[$table]=dteReviewKind($db,$kind);
            $s=$db->prepare('INSERT INTO dte_review_associations(business_id,attempt_kind,attempt_id,check_id,actor_id,request_id,request_sha256,attempt_sha256,prior_status,issuer_rut,document_type,folio,xml_sha256,evidence) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$kind,$id,$p['check_id'],$actor,$rid,$hash,$a['payload_sha256'],$a['status'],$o['issuer'],$o['type'],$p['folio'],$p['xml_sha256'],$evidence]);$aid=(int)$db->lastInsertId();
            $s=$db->prepare("UPDATE {$table} SET status='provider_confirmed',folio=? WHERE business_id=? AND id=? AND status=? AND provider_token IS NULL");
            $s->execute([$p['folio'],$biz,$id,$a['status']]);if($s->rowCount()!==1)fail('Intento modificado.',409);
            $db->commit();return respond($response,['ok'=>true,'association_id'=>$aid,'source'=>'administrative_correlation','token_verified'=>false,'requires_reconciliation'=>true],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Folio o asociación duplicada.',409);throw $e;}
    });
}
