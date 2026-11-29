<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteNdAttemptReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_nd_attempts'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteNdAttempt(PDO $db,int $biz,int $draft):?array{
    if(!dteNdAttemptReady($db))return null;
    $a=dteOne($db,'SELECT id,original_id,draft_id,issue_on,status,folio,http_status,provider_code,created_at,finished_at FROM dte_nd_attempts WHERE business_id=? AND draft_id=?'.dteAttemptActiveSql($db,'nd'),[$biz,$draft]);
    if($a){$a['reconciliation']=function_exists('dteNdReconciliationReady')&&dteNdReconciliationReady($db)?dteOne($db,'SELECT id,xml_sha256,created_at FROM dte_nd_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$a['id']]):null;}return $a;
}
function dteNdAttemptGuard(PDO $db,int $biz,int $draft):void{
    if(dteNdAttempt($db,$biz,$draft))fail('Existe un intento de emisión de esta nota. Consulta su resultado; no descartar ni registrar otro folio.',409);
}
function dteNdEmissionEnabled(int $biz):bool{
    // Separate release gate: ND reconciliation/recovery and contract tests are pending.
    return false;
}
function dteNdProviderPayload(array $original,array $p,string $day):array{
    if(($p['document_type']??null)!==56||($p['reference_code']??null)!==3||!in_array((int)$p['reference']['document_type'],[33,34],true)||($p['commercial_effect']??null)!==false)fail('Propuesta ND no admitida.',409);
    // One adjustment line per original line: the amount is a difference, not a new sale quantity.
    $adapter=$p;$adapter['document_type']=61;
    foreach($adapter['lines'] as &$l)$l['quantity']='1';unset($l);
    $payload=dteNcProviderPayload($original,$adapter,$day);
    $payload['dte']['Encabezado']['IdDoc']['TipoDTE']=56;
    $payload['dte']['Referencia'][0]['RazonRef']='Correccion de montos por aumento';
    return $payload;
}
function dteNdEmissionContext(PDO $db,int $biz,int $id,int $draft):array{
    if(!dteNdReady($db)||!dteNcReady($db)||!dteNcDiscardReady($db)||!dteExternalNcReady($db)||!dteVerificationReady($db))fail('Instala SQL 052–057 completos.',503);
    $r=dteNcOriginal($db,$biz,$id);$v=dteVerificationLatest($db,$biz,$id);
    if(!$v||$v['local_status']!=='matched'||$v['reported_status']!=='accepted'||!hash_equals($r['original_sha256'],$v['original_sha256']))fail('Requiere original cotejado y aceptación informada.',409);
    $n=dteOne($db,'SELECT * FROM dte_debit_note_drafts WHERE business_id=? AND original_id=? AND id=? FOR UPDATE',[$biz,$id,$draft]);
    if(!$n||(string)$n['active_slot']!=='1'||!hash_equals($n['snapshot_sha256'],hash('sha256',$n['snapshot_json'])))fail('Propuesta no disponible o huella inconsistente.',409);
    dteNdAttemptGuard($db,$biz,$draft);
    $p=json_decode($n['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    if((int)$p['original_id']!==$id||!hash_equals($p['original_sha256'],$r['original_sha256']))fail('Original no coincide con propuesta.',409);
    $nc=dteNcActiveHistory(dteNcHistory($db,$biz,$id));$external=dteExternalNcRows($db,$biz,$id);
    dteExternalNcBalances((int)$r['total_clp'],$nc,$external);
    if($nc||$external)fail('Original con NC: requiere revisión conjunta.',409);
    $sale=(int)$r['sale_id'];
    if(!dteOne($db,"SELECT id FROM sales WHERE business_id=? AND id=? AND status='completed' FOR UPDATE",[$biz,$sale]))fail('Venta no vigente.',409);
    if(dteOne($db,'SELECT id FROM customer_returns WHERE business_id=? AND sale_id=? LIMIT 1',[$biz,$sale])||dteOne($db,'SELECT a.id FROM credit_adjustments a JOIN credit_accounts c ON c.id=a.account_id AND c.business_id=a.business_id WHERE c.business_id=? AND c.sale_id=? LIMIT 1',[$biz,$sale]))fail('Venta con devoluciones o ajustes: revisión conjunta pendiente.',409);
    $inputs=['reason'=>$p['reason'],'evidence_reference'=>$p['evidence_reference'],'lines'=>array_map(static fn($l)=>['sale_item_id'=>$l['sale_item_id'],'increase_clp'=>$l['increase_before_tax_clp']],$p['lines'])];
    $rebuilt=dteNdBuild($r['original'],$inputs);
    foreach($rebuilt as $k=>$value)if(($p[$k]??null)!==$value)fail('Propuesta ND histórica no concilia.',409);
    $payload=dteNdProviderPayload($r['original'],$p,quoteToday());
    return ['payload'=>$payload,'payload_sha256'=>dteSandboxHash($payload),'draft_sha256'=>$n['snapshot_sha256'],'verification_id'=>(int)$v['id']];
}
function registerDteNdEmissionRoutes(RouteCollectorProxy $group):void{
    $root='/dte/originals/{id:[0-9]+}/debit-notes/{draft:[0-9]+}';
    $group->get($root.'/emission',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$draft=(int)$args['draft'];
        if(!dteOne($db,'SELECT id FROM dte_debit_note_drafts WHERE business_id=? AND original_id=? AND id=?',[$biz,(int)$args['id'],$draft]))fail('Propuesta no encontrada.',404);
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>dteNdAttemptReady($db),'enabled'=>dteNdEmissionEnabled($biz),'attempt'=>dteNdAttempt($db,$biz,$draft)]);
    });
    $group->post($root.'/provider-preview',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];if(requestBody($request)!==[])fail('Sin parámetros externos.',422);$db=db();
        $db->beginTransaction();try{originLockCompany($db,$biz);$ctx=dteNdEmissionContext($db,$biz,(int)$args['id'],(int)$args['draft']);$db->rollBack();return respond($response->withHeader('Cache-Control','no-store'),$ctx+['environment'=>'local_preview','transmission_enabled'=>false]);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post($root.'/emit',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$id=(int)$args['id'];$draft=(int)$args['draft'];$b=requestBody($request);$db=db();
        if(array_diff(array_keys($b),['request_id','payload_sha256','confirmed'])||($b['confirmed']??false)!==true)fail('Confirma emisión oficial.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['payload_sha256']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha))fail('Prepara primero la solicitud.',422);
        if(!dteNdAttemptReady($db))fail('Instala SQL 067.',503);
        if(!dteOne($db,'SELECT id FROM dte_debit_note_drafts WHERE business_id=? AND original_id=? AND id=?',[$biz,$id,$draft]))fail('Propuesta no encontrada.',404);
        if($old=dteNdAttempt($db,$biz,$draft))return respond($response,['ok'=>true,'reused'=>true,'attempt'=>$old]);
        if(!dteNdEmissionEnabled($biz)||!dteCommercialEmissionEnabled($biz))fail('Emisión de ND deshabilitada. No se realizó envío.',503);
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            if($old=dteNdAttempt($db,$biz,$draft)){$db->commit();return respond($response,['ok'=>true,'reused'=>true,'attempt'=>$old]);}
            $ctx=dteNdEmissionContext($db,$biz,$id,$draft);if(!hash_equals($sha,$ctx['payload_sha256']))fail('Solicitud cambió; prepara nuevamente.',409);
            $h=$ctx['payload']['dte']['Encabezado'];if($h['Emisor']['RUTEmisor']!==$rut)fail('Emisor no coincide con proveedor.',409);
            $body=dteSandboxJson($ctx['payload']);$idem=dteSandboxUuid();
            $s=$db->prepare('INSERT INTO dte_nd_attempts(business_id,original_id,draft_id,verification_id,actor_id,request_id,idempotency_key,payload_sha256,payload_json,issuer_rut,issue_on) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$id,$draft,$ctx['verification_id'],$actor,$rid,$idem,$sha,$body,$rut,$h['IdDoc']['FchEmis']]);$attempt=(int)$db->lastInsertId();$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        try{$result=dteCommercialTransmit($biz,$key,$idem,$body);}catch(Throwable $e){$result=dteCommercialEmissionResult(0,null);}
        $s=$db->prepare("UPDATE dte_nd_attempts SET status=?,folio=?,http_status=?,provider_token=?,provider_code=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='reserved'");
        $s->execute([$result['status'],$result['folio'],$result['http_status'],$result['provider_token'],$result['provider_code'],$biz,$attempt]);if($s->rowCount()!==1)fail('Resultado incierto. No reemitir.',409);
        return respond($response,['ok'=>true,'attempt'=>dteNdAttempt($db,$biz,$draft)],201);
    });
}
