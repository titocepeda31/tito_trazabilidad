<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteNcReconciliationReady(PDO $db):bool{
    if(!dteNcAttemptReady($db)||!dteExternalNcReady($db))return false;
    $s=$db->query("SELECT (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_nc_reconciliations')=1 AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_external_credit_notes' AND COLUMN_NAME='source')=1");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function registerDteNcReconciliationRoutes(RouteCollectorProxy $group):void{
    $group->post('/dte/nc-attempts/{id:[0-9]+}/reconcile',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$id=(int)$args['id'];$db=db();
        if(requestBody($request)!==[])fail('Conciliación sin parámetros externos.',422);
        if(!dteNcReconciliationReady($db))fail('Instala SQL 065.',503);
        $a=dteOne($db,'SELECT * FROM dte_nc_attempts WHERE business_id=? AND id=?',[$biz,$id]);if(!$a)fail('Intento NC no encontrado.',404);
        $old=dteOne($db,'SELECT external_id,xml_sha256 FROM dte_nc_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$id]);
        if($old)return respond($response,['ok'=>true,'reused'=>true]+$old);
        if($a['status']!=='provider_confirmed'||!$a['folio'] )fail('Falta folio y token confirmados. No reemitir.',409);
        if(!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json'])))fail('Huella de solicitud NC inconsistente.',409);
        $payload=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$payload['dte']['Encabezado'];
        $recipient=titoCommercialRut($h['Receptor']['RUTRecep']??null);
        if(!$recipient||titoCommercialRut($h['Emisor']['RUTEmisor']??null)!==$a['issuer_rut']||($h['IdDoc']['TipoDTE']??null)!==61||($h['IdDoc']['FchEmis']??null)!==$a['issue_on'])fail('Identidad histórica NC inconsistente.',409);
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');if($rut!==$a['issuer_rut'])fail('Organización no coincide con emisor.',409);
        $xml=dteCommercialFileFetch($rut,61,(string)$a['folio'],'xml',$key);
        dteReconcileXml($xml,$a+['document_type'=>61,'recipient_rut'=>$recipient],$payload);
        $xmlHash=hash('sha256',$xml);
        $association=dteReviewVerifiedAssociation($db,$biz,'nc',$a,$xmlHash);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $current=dteOne($db,'SELECT * FROM dte_nc_attempts WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);
            $old=dteOne($db,'SELECT external_id,xml_sha256 FROM dte_nc_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$id]);
            if($old){$db->commit();return respond($response,['ok'=>true,'reused'=>true]+$old);}
            if(!$current||$current['status']!=='provider_confirmed'||!hash_equals($a['payload_sha256'],$current['payload_sha256'])||$current['folio']!==$a['folio']||$current['provider_token']!==$a['provider_token'])fail('Intento NC modificado.',409);
            dteRequireActiveAttempt($db,$biz,'nc',$id);
            dteReviewVerifiedAssociation($db,$biz,'nc',$current,$xmlHash);
            $oid=(int)$a['original_id'];$draft=(int)$a['draft_id'];$vid=(int)$a['verification_id'];
            $r=dteNcOriginal($db,$biz,$oid);
            $n=dteOne($db,'SELECT * FROM dte_credit_note_drafts WHERE business_id=? AND original_id=? AND id=? FOR UPDATE',[$biz,$oid,$draft]);
            if(!$n||(string)$n['active_slot']!=='1'||!hash_equals($n['snapshot_sha256'],hash('sha256',$n['snapshot_json'])))fail('Propuesta NC histórica inconsistente.',409);
            $p=json_decode($n['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            if((int)$p['original_id']!==$oid||!hash_equals($r['original_sha256'],$p['original_sha256']))fail('Original no coincide con propuesta.',409);
            $v=dteOne($db,'SELECT original_sha256,local_status,reported_status FROM dte_original_verifications WHERE business_id=? AND original_id=? AND id=?',[$biz,$oid,$vid]);
            if(!$v||!hash_equals($v['original_sha256'],$r['original_sha256'])||$v['local_status']!=='matched'||$v['reported_status']!=='accepted')fail('Respaldo histórico de verificación no coincide.',409);
            if(!hash_equals($a['payload_sha256'],dteSandboxHash(dteNcProviderPayload($r['original'],$p,$a['issue_on']))))fail('No se reconstruyó solicitud histórica NC.',409);
            $history=dteNcActiveHistory(dteNcHistory($db,$biz,$oid));$external=dteExternalNcRows($db,$biz,$oid);
            dteExternalNcBalances((int)$r['total_clp'],$history,$external);
            if(dteOne($db,'SELECT id FROM dte_external_credit_notes WHERE business_id=? AND draft_id=?',[$biz,$draft]))fail('Propuesta ya tiene NC registrada; revisar conflicto.',409);
            $ref=$p['reference'];$t=$p['totals'];
            $d=['folio'=>(int)$a['folio'],'issue_on'=>$a['issue_on'],'issuer_rut'=>$rut,'recipient_rut'=>$recipient,'reference_type'=>(int)$ref['document_type'],'reference_folio'=>(int)$ref['folio'],'reference_on'=>$ref['issue_on'],'reference_code'=>(int)$p['reference_code'],'net_clp'=>(int)$t['net_clp'],'exempt_clp'=>(int)$t['exempt_clp']+(int)$t['non_taxable_clp'],'vat_clp'=>(int)$t['vat_clp'],'total_clp'=>(int)$t['total_clp'],'evidence_reference'=>'OpenFactura NC #'.$id.' / XML SHA-256 '.$xmlHash];
            dteExternalNcMatch($d,$p,$r['original']);
            $snapshot=['version'=>1,'environment'=>'production','document_type'=>61,'source'=>'openfactura','verification_status'=>'pending_verification','declared'=>$d,'original_id'=>$oid,'original_sha256'=>$r['original_sha256'],'draft_id'=>$draft,'draft_sha256'=>$n['snapshot_sha256'],'verification_id'=>$vid,'proposal'=>$p,'provider_evidence'=>['attempt_id'=>$id,'payload_sha256'=>$a['payload_sha256'],'xml_sha256'=>$xmlHash,'signature_verified'=>false]];
            if($association!==null)$snapshot['administrative_association_id']=(int)$association['id'];$json=dteSandboxJson($snapshot);
            $s=$db->prepare("INSERT INTO dte_external_credit_notes(business_id,original_id,draft_id,verification_id,source,issuer_rut,folio,issue_on,net_clp,exempt_clp,vat_clp,total_clp,snapshot_json,snapshot_sha256,evidence_reference,actor_id,request_id,payload_hash) VALUES(?,?,?,?,'openfactura',?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $s->execute([$biz,$oid,$draft,$vid,$rut,$d['folio'],$d['issue_on'],$d['net_clp'],$d['exempt_clp'],$d['vat_clp'],$d['total_clp'],$json,hash('sha256',$json),$d['evidence_reference'],$actor,dteSandboxUuid(),dteSandboxHash([$id,$xmlHash])]);$eid=(int)$db->lastInsertId();
            $s=$db->prepare('INSERT INTO dte_nc_reconciliations(business_id,attempt_id,external_id,actor_id,xml_sha256,xml_bytes,byte_size) VALUES(?,?,?,?,?,?,?)');
            $s->execute([$biz,$id,$eid,$actor,$xmlHash,$xml,strlen($xml)]);$db->commit();
            return respond($response,['ok'=>true,'external_id'=>$eid,'xml_sha256'=>$xmlHash,'sii_status'=>'not_checked'],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Folio o propuesta duplicados; no reemitir.',409);throw $e;}
    });
}
