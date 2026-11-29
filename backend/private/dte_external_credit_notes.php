<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteExternalNcReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_external_credit_notes'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteExternalNcDeclared(array $b):array{
    $folio=titoCreditUnsigned($b['folio']??null,'folio NC',1,9999999999);
    $referenceFolio=titoCreditUnsigned($b['reference_folio']??null,'folio original',1,9999999999);
    $type=$b['reference_type']??null;$code=$b['reference_code']??null;
    if(!in_array($type,[33,34,39,41],true)||!in_array($code,[1,3],true))fail('Referencia tributaria inválida.',422);
    $day=titoCreditDate($b['issue_on']??null);$refDay=titoCreditDate($b['reference_on']??null);
    if(!$day||!$refDay||$day<$refDay||$day>quoteToday())fail('Fecha de nota o referencia inválida.',422);
    $issuer=titoCommercialRut($b['issuer_rut']??null);$recipient=titoCommercialRut($b['recipient_rut']??null);
    if(!$issuer||!$recipient)fail('RUT del documento inválido.',422);
    $d=['folio'=>$folio,'issue_on'=>$day,'issuer_rut'=>$issuer,'recipient_rut'=>$recipient,'reference_type'=>$type,'reference_folio'=>$referenceFolio,'reference_on'=>$refDay,'reference_code'=>$code];
    foreach(['net_clp','exempt_clp','vat_clp','total_clp'] as $k)$d[$k]=titoCreditUnsigned($b[$k]??null,$k,$k==='total_clp'?1:0);
    if($d['net_clp']+$d['exempt_clp']+$d['vat_clp']!==$d['total_clp'])fail('Montos de NC no cuadran.',422);
    if(($b['confirmed_real']??false)!==true||($b['confirmed_lines']??false)!==true)fail('Confirma documento real externo y cotejo de líneas.',422);
    $d['evidence_reference']=dteText($b,'evidence_reference',250);return $d;
}
function dteExternalNcMatch(array $d,array $p,array $original):void{
    $ref=$p['reference'];$o=$original['declared'];$t=$p['totals'];
    if(($p['document_type']??null)!==61||($p['emission_enabled']??null)!==false||$d['reference_type']!==(int)$o['document_type']||$d['reference_type']!==(int)$ref['document_type']||$d['reference_folio']!==(int)$o['folio']||$d['reference_folio']!==(int)$ref['folio']||$d['reference_on']!==$o['issue_on']||$d['reference_on']!==$ref['issue_on']||$d['issuer_rut']!==$o['issuer_rut']||$d['issuer_rut']!==$ref['issuer_rut']||$d['recipient_rut']!==$o['recipient_rut']||$d['recipient_rut']!==$ref['recipient_rut']||$d['reference_code']!==$p['reference_code'])fail('Nota externa no coincide con original y propuesta.',409);
    if($d['issue_on']<$d['reference_on']||$d['net_clp']!==$t['net_clp']||$d['vat_clp']!==$t['vat_clp']||$d['exempt_clp']!==$t['exempt_clp']+$t['non_taxable_clp']||$d['total_clp']!==$t['total_clp'])fail('Fecha o importes no coinciden con propuesta reservada.',409);
}
function dteExternalNcRows(PDO $db,int $biz,int $id):array{
    if(!dteExternalNcReady($db))return [];
    $source=function_exists('dteNcReconciliationReady')&&dteNcReconciliationReady($db)?'source':"'external_manual' AS source";
    $s=$db->prepare('SELECT id,draft_id,folio,issue_on,total_clp,net_clp,exempt_clp,vat_clp,evidence_reference,snapshot_sha256,created_at,'.$source.' FROM dte_external_credit_notes WHERE business_id=? AND original_id=? ORDER BY id');$s->execute([$biz,$id]);$r=$s->fetchAll();$s->closeCursor();return $r;
}
function dteExternalNcBalances(int $total,array $drafts,array $external):array{
    $used=[];$registered=0;$reserved=0;
    foreach($external as $e){$id=(int)$e['draft_id'];if(isset($used[$id]))fail('Historial de NC externas duplicado.',409);$used[$id]=(int)$e['total_clp'];}
    foreach($drafts as $d){$id=(int)$d['id'];$amount=(int)$d['total_clp'];if(isset($used[$id])){if($used[$id]!==$amount)fail('NC externa no concilia con propuesta.',409);$registered+=$amount;unset($used[$id]);}else $reserved+=$amount;}
    if($used||$registered+$reserved>$total)fail('Saldo tributario inconsistente.',409);
    return ['original_clp'=>$total,'registered_external_clp'=>$registered,'reserved_pending_clp'=>$reserved,'available_clp'=>$total-$registered-$reserved];
}
function registerDteExternalNcRoutes(RouteCollectorProxy $group):void{
    $group->post('/dte/originals/{id:[0-9]+}/credit-notes/{draft:[0-9]+}/register-external',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$draft=(int)$args['draft'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','draft_sha256','verification_id','folio','issue_on','issuer_rut','recipient_rut','reference_type','reference_folio','reference_on','reference_code','net_clp','exempt_clp','vat_clp','total_clp','evidence_reference','confirmed_real','confirmed_lines']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['draft_sha256']??null;$vid=$b['verification_id']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)||!is_int($vid)||$vid<=0)fail('Consulta propuesta y verificación vigente.',422);
        $d=dteExternalNcDeclared($b);$hash=dteSandboxHash([$uid,$id,$draft,$sha,$vid,$d]);$db=db();
        if(!dteExternalNcReady($db)||!dteVerificationReady($db)||!dteNcReady($db)||!dteNcDiscardReady($db))fail('Instala SQL 053–056.',503);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_external_credit_notes WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'external_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $r=dteNcOriginal($db,$biz,$id);dteNcAttemptGuard($db,$biz,$draft);if(dteNdActive($db,$biz,$id))fail('Existe una propuesta ND activa. Revisión conjunta pendiente.',409);$v=dteVerificationLatest($db,$biz,$id);
            if(!$v||(int)$v['id']!==$vid||!hash_equals($r['original_sha256'],$v['original_sha256'])||$v['local_status']!=='matched'||$v['reported_status']!=='accepted')fail('Requiere cotejo conforme y aceptación informada del original, con respaldo vigente.',409);
            $n=dteOne($db,'SELECT * FROM dte_credit_note_drafts WHERE business_id=? AND original_id=? AND id=? FOR UPDATE',[$biz,$id,$draft]);
            if(!$n||(string)$n['active_slot']!=='1'||!hash_equals($sha,$n['snapshot_sha256'])||!hash_equals($sha,hash('sha256',$n['snapshot_json'])))fail('Propuesta no encontrada o huella inconsistente.',409);
            $p=json_decode($n['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            if((int)$p['original_id']!==$id||!hash_equals($r['original_sha256'],$p['original_sha256']))fail('Propuesta no corresponde al original.',409);
            dteExternalNcMatch($d,$p,$r['original']);
            $history=dteNcHistory($db,$biz,$id);$external=dteExternalNcRows($db,$biz,$id);
            dteExternalNcBalances((int)$r['total_clp'],dteNcActiveHistory($history),$external);
            if(dteOne($db,'SELECT id FROM dte_external_credit_notes WHERE business_id=? AND draft_id=?',[$biz,$draft]))fail('Esta propuesta ya tiene NC externa registrada.',409);
            $snapshot=['version'=>1,'environment'=>'production','document_type'=>61,'source'=>'external_manual','verification_status'=>'pending_verification','declared'=>$d,'original_id'=>$id,'original_sha256'=>$r['original_sha256'],'draft_id'=>$draft,'draft_sha256'=>$sha,'verification_id'=>$vid,'proposal'=>$p];
            $json=dteSandboxJson($snapshot);
            $st=$db->prepare('INSERT INTO dte_external_credit_notes(business_id,original_id,draft_id,verification_id,issuer_rut,folio,issue_on,net_clp,exempt_clp,vat_clp,total_clp,snapshot_json,snapshot_sha256,evidence_reference,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([$biz,$id,$draft,$vid,$d['issuer_rut'],$d['folio'],$d['issue_on'],$d['net_clp'],$d['exempt_clp'],$d['vat_clp'],$d['total_clp'],$json,hash('sha256',$json),$d['evidence_reference'],$uid,$rid,$hash]);$eid=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'external_id'=>$eid,'production_enabled'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Folio, propuesta o solicitud ya registrada.',409);throw $e;}
    });
}
