<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteNcDiscardReady(PDO $db):bool{
    $s=$db->query("SELECT (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_credit_note_discards')=1 AND (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_credit_note_drafts' AND COLUMN_NAME='active_slot')=1 AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_credit_note_drafts' AND INDEX_NAME='uq_nc_active_source' AND NON_UNIQUE=0)=4 AND (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_credit_note_drafts' AND INDEX_NAME='uq_nc_source')=0");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteNcActiveHistory(array $history):array{
    $active=[];$sources=[];
    foreach($history as $h){
        if(!array_key_exists('active_slot',$h))fail('Estado de propuesta no disponible.',409);
        $slot=$h['active_slot'];$discard=$h['discard']??null;
        if($slot===null){
            if(!$discard||!hash_equals($h['snapshot_sha256'],$discard['draft_sha256']))fail('Descarte sin respaldo consistente.',409);
            continue;
        }
        if((string)$slot!=='1'||$discard!==null)fail('Estado de propuesta inconsistente.',409);
        $key=$h['source_kind'].':'.$h['source_id'];if(isset($sources[$key]))fail('Origen con propuestas activas duplicadas.',409);$sources[$key]=true;$active[]=$h;
    }
    return $active;
}
function registerDteNcDiscardRoutes(RouteCollectorProxy $group):void{
    $group->post('/dte/originals/{id:[0-9]+}/credit-notes/{draft:[0-9]+}/discard',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$draft=(int)$args['draft'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','draft_sha256','reason','evidence_reference','confirmed_not_issued']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['draft_sha256']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)||($b['confirmed_not_issued']??false)!==true)fail('Confirma que la propuesta nunca se emitió, ni dentro ni fuera de Tito.',422);
        $reason=dteText($b,'reason',500);$evidence=dteText($b,'evidence_reference',250);
        $hash=dteSandboxHash([$uid,$id,$draft,$sha,$reason,$evidence]);$db=db();
        if(!dteNcDiscardReady($db)||!dteNcReady($db)||!dteExternalNcReady($db))fail('Instala SQL 053–056 completos.',503);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT draft_id,payload_hash FROM dte_credit_note_discards WHERE business_id=? AND request_id=?',[$biz,$rid]);
            if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'draft_id'=>(int)$old['draft_id'],'already_recorded'=>true]);}
            $r=dteNcOriginal($db,$biz,$id);
            dteNcAttemptGuard($db,$biz,$draft);
            $n=dteOne($db,'SELECT id,active_slot,snapshot_json,snapshot_sha256 FROM dte_credit_note_drafts WHERE business_id=? AND original_id=? AND id=? FOR UPDATE',[$biz,$id,$draft]);
            if(!$n||!hash_equals($sha,$n['snapshot_sha256'])||!hash_equals($sha,hash('sha256',$n['snapshot_json'])))fail('Propuesta o huella inconsistente.',409);
            if((string)$n['active_slot']!=='1')fail('Propuesta previamente descartada.',409);
            if(dteOne($db,'SELECT id FROM dte_external_credit_notes WHERE business_id=? AND draft_id=?',[$biz,$draft]))fail('Una NC registrada como emitida no puede descartarse.',409);
            dteExternalNcBalances((int)$r['total_clp'],dteNcActiveHistory(dteNcHistory($db,$biz,$id)),dteExternalNcRows($db,$biz,$id));
            $st=$db->prepare('INSERT INTO dte_credit_note_discards(draft_id,business_id,original_id,draft_sha256,reason,evidence_reference,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?)');$st->execute([$draft,$biz,$id,$sha,$reason,$evidence,$uid,$rid,$hash]);
            $st=$db->prepare('UPDATE dte_credit_note_drafts SET active_slot=NULL WHERE business_id=? AND original_id=? AND id=? AND active_slot=1');$st->execute([$biz,$id,$draft]);if($st->rowCount()!==1)fail('Estado modificado.',409);
            $db->commit();return respond($response,['ok'=>true,'draft_id'=>$draft,'emission_enabled'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
