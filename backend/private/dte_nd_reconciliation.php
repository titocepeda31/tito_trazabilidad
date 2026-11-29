<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteNdReconciliationReady(PDO $db):bool{
    if(!dteNdAttemptReady($db))return false;
    $s=$db->query("SELECT (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_nd_reconciliations')=1");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function registerDteNdReconciliationRoutes(RouteCollectorProxy $group):void{
    $group->post('/dte/nd-attempts/{id:[0-9]+}/reconcile',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$id=(int)$args['id'];$db=db();
        if(requestBody($request)!==[])fail('Conciliación sin parámetros externos.',422);
        if(!dteNdReconciliationReady($db))fail('Instala SQL 068.',503);
        $a=dteOne($db,'SELECT * FROM dte_nd_attempts WHERE business_id=? AND id=?',[$biz,$id]);if(!$a)fail('Intento ND no encontrado.',404);
        $old=dteOne($db,'SELECT id AS reconciliation_id,xml_sha256 FROM dte_nd_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$id]);
        if($old)return respond($response,['ok'=>true,'reused'=>true]+$old);
        if($a['status']!=='provider_confirmed'||!$a['folio'] )fail('Falta folio y token confirmados. No reemitir.',409);
        if(!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json'])))fail('Huella de solicitud ND inconsistente.',409);
        $payload=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$payload['dte']['Encabezado'];
        $recipient=titoCommercialRut($h['Receptor']['RUTRecep']??null);
        if(!$recipient||titoCommercialRut($h['Emisor']['RUTEmisor']??null)!==$a['issuer_rut']||($h['IdDoc']['TipoDTE']??null)!==56||($h['IdDoc']['FchEmis']??null)!==$a['issue_on'])fail('Identidad histórica ND inconsistente.',409);
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');if($rut!==$a['issuer_rut'])fail('Organización no coincide con emisor.',409);
        $xml=dteCommercialFileFetch($rut,56,(string)$a['folio'],'xml',$key);
        dteReconcileXml($xml,$a+['document_type'=>56,'recipient_rut'=>$recipient],$payload);
        $xmlHash=hash('sha256',$xml);
        $association=dteReviewVerifiedAssociation($db,$biz,'nd',$a,$xmlHash);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $current=dteOne($db,'SELECT * FROM dte_nd_attempts WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);
            $old=dteOne($db,'SELECT id AS reconciliation_id,xml_sha256 FROM dte_nd_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$id]);
            if($old){$db->commit();return respond($response,['ok'=>true,'reused'=>true]+$old);}
            if(!$current||$current['status']!=='provider_confirmed'||!hash_equals($a['payload_sha256'],$current['payload_sha256'])||$current['folio']!==$a['folio']||$current['provider_token']!==$a['provider_token'])fail('Intento ND modificado.',409);
            dteRequireActiveAttempt($db,$biz,'nd',$id);
            dteReviewVerifiedAssociation($db,$biz,'nd',$current,$xmlHash);
            $oid=(int)$a['original_id'];$draft=(int)$a['draft_id'];$vid=(int)$a['verification_id'];
            $r=dteNcOriginal($db,$biz,$oid);
            $n=dteOne($db,'SELECT * FROM dte_debit_note_drafts WHERE business_id=? AND original_id=? AND id=? FOR UPDATE',[$biz,$oid,$draft]);
            if(!$n||(string)$n['active_slot']!=='1'||!hash_equals($n['snapshot_sha256'],hash('sha256',$n['snapshot_json'])))fail('Propuesta ND histórica inconsistente.',409);
            $p=json_decode($n['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            if((int)$p['original_id']!==$oid||!hash_equals($r['original_sha256'],$p['original_sha256']))fail('Original no coincide con propuesta.',409);
            $v=dteOne($db,'SELECT original_sha256,local_status,reported_status FROM dte_original_verifications WHERE business_id=? AND original_id=? AND id=?',[$biz,$oid,$vid]);
            if(!$v||!hash_equals($v['original_sha256'],$r['original_sha256'])||$v['local_status']!=='matched'||$v['reported_status']!=='accepted')fail('Respaldo histórico de verificación no coincide.',409);
            if(!hash_equals($a['payload_sha256'],dteSandboxHash(dteNdProviderPayload($r['original'],$p,$a['issue_on']))))fail('No se reconstruyó solicitud histórica ND.',409);
            if((int)$p['totals']['total_clp']!==(int)$n['total_clp'])fail('Importe histórico inconsistente.',409);
            // Preserve actual emitted fiscal evidence even if a subsequent commercial operation needs review.
            $s=$db->prepare('INSERT INTO dte_nd_reconciliations(business_id,attempt_id,actor_id,xml_sha256,xml_bytes,byte_size) VALUES(?,?,?,?,?,?)');
            $s->execute([$biz,$id,$actor,$xmlHash,$xml,strlen($xml)]);$reconciliation=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'reconciliation_id'=>$reconciliation,'xml_sha256'=>$xmlHash,'sii_status'=>'not_checked'],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Folio o propuesta duplicados; no reemitir.',409);throw $e;}
    });
}
