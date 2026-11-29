<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteNcAttemptReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_nc_attempts'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteNcAttempt(PDO $db,int $biz,int $draft):?array{
    if(!dteNcAttemptReady($db))return null;
    return dteOne($db,'SELECT id,original_id,draft_id,issue_on,status,folio,http_status,provider_code,created_at,finished_at FROM dte_nc_attempts WHERE business_id=? AND draft_id=?'.dteAttemptActiveSql($db,'nc'),[$biz,$draft]);
}
function dteNcAttemptGuard(PDO $db,int $biz,int $draft):void{
    if(dteNcAttempt($db,$biz,$draft))fail('Existe un intento de emisión de esta nota. Consulta su resultado; no descartar ni registrar otro folio.',409);
}
function dteNcEmissionEnabled(int $biz):bool{
    // Separate release gate: NC reconciliation/recovery and contract tests are pending.
    return false;
}
function dteNcProviderPayload(array $original,array $p,string $day):array{
    $ref=$p['reference'];$o=$original['declared'];$t=$p['totals'];$type=(int)$ref['document_type'];$code=(int)$p['reference_code'];
    if(!in_array($type,[33,34,39,41],true)||!in_array($code,[1,3],true)||$p['document_type']!==61||$day<$ref['issue_on']||$ref['document_type']!==$o['document_type']||$ref['folio']!==$o['folio']||$ref['issue_on']!==$o['issue_on']||$ref['issuer_rut']!==$o['issuer_rut']||$ref['recipient_rut']!==$o['recipient_rut'])fail('Referencia tributaria inconsistente.',409);
    // Do not invent a purchaser or silently substitute the issuer for anonymous receipts.
    if($o['recipient_rut']==='66666666-6')fail('Boleta con receptor genérico: requiere procedimiento tributario específico y validación del proveedor. No se inventará un receptor.',409);
    $e=$original['issuer'];$r=$original['recipient']??[];
    if(titoCommercialRut($e['rut']??null)!==$o['issuer_rut']||titoCommercialRut($r['rut']??null)!==$o['recipient_rut']||!preg_match('/^[0-9]{6}$/D',(string)($e['activity_code']??'')))fail('Identidad o actividad tributaria histórica incompleta.',409);
    $issuer=['RUTEmisor'=>$e['rut'],'RznSoc'=>dteProviderText($e['legal_name']??null,'razón social emisor',100),'GiroEmis'=>dteProviderText($e['business_activity']??null,'giro emisor',80),'Acteco'=>(int)$e['activity_code'],'DirOrigen'=>dteProviderText($e['address']??null,'dirección emisor',70),'CmnaOrigen'=>dteProviderText($e['commune']??null,'comuna emisor',20)];
    $email=dteProviderText($r['billing_email']??null,'correo receptor',80);if(!filter_var($email,FILTER_VALIDATE_EMAIL))fail('Correo receptor inválido.',422);
    $recipient=['RUTRecep'=>$r['rut'],'RznSocRecep'=>dteProviderText($r['name']??null,'razón social receptor',100),'GiroRecep'=>dteProviderText($r['business_activity']??null,'giro receptor',40),'Contacto'=>$email,'DirRecep'=>dteProviderText($r['address']??null,'dirección receptor',70),'CmnaRecep'=>dteProviderText($r['commune']??null,'comuna receptor',20)];
    $items=[];$net=0;$free=0;$vat=0;
    if(!$p['lines']||count($p['lines'])>80)fail('Detalle NC inválido.',409);
    foreach($p['lines'] as $l){
        $d=$l['tax_detail'];$treatment=$l['treatment'];
        if(!in_array($treatment,['vat19','exempt','non_taxable'],true)||($treatment==='vat19'&&in_array($type,[34,41],true)))fail('Clasificación incompatible con original.',409);
        $n=(int)$d['net_clp'];$f=(int)$d['exempt_clp']+(int)$d['non_taxable_clp'];$v=(int)$d['vat_clp'];
        if(min($n,$f,$v)<0||$n+$f+$v!==(int)$d['total_clp']||($treatment==='vat19'?$f!==0:($n!==0||$v!==0)))fail('Desglose de nota inconsistente.',409);
        $amount=$treatment==='vat19'?$n:$f;$u=dteProviderUnit($amount,(string)$l['quantity']);$item=['NroLinDet'=>count($items)+1];
        if($treatment!=='vat19')$item['IndExe']=1;
        $items[]=$item+['NmbItem'=>dteProviderText($l['product_name'],'nombre producto',80),'QtyItem'=>$u['quantity'],'PrcItem'=>$u['price'],'MontoItem'=>$amount];$net+=$n;$free+=$f;$vat+=$v;
    }
    if($net!==(int)$t['net_clp']||$free!==(int)$t['exempt_clp']+(int)$t['non_taxable_clp']||$vat!==(int)$t['vat_clp']||$net+$free+$vat!==(int)$t['total_clp']||$vat!==dteTaxRound($net*19,100))fail('Totales NC no conciliados.',409);
    $totals=[];if($net){$totals['MntNeto']=$net;$totals['TasaIVA']=19;$totals['IVA']=$vat;}if($free)$totals['MntExe']=$free;$totals['MntTotal']=$net+$free+$vat;
    $reference=['NroLinRef'=>1,'TpoDocRef'=>(string)$type,'FolioRef'=>(string)$ref['folio'],'FchRef'=>$ref['issue_on'],'CodRef'=>$code,'RazonRef'=>$code===1?'Anulacion por devolucion total':'Correccion de montos por devolucion'];
    return ['response'=>['FOLIO'],'dte'=>['Encabezado'=>['IdDoc'=>['TipoDTE'=>61,'Folio'=>0,'FchEmis'=>$day],'Emisor'=>$issuer,'Receptor'=>$recipient,'Totales'=>$totals],'Detalle'=>$items,'Referencia'=>[$reference]]];
}
function dteNcEmissionContext(PDO $db,int $biz,int $id,int $draft):array{
    if(!dteNcReady($db)||!dteNcDiscardReady($db)||!dteExternalNcReady($db)||!dteVerificationReady($db))fail('Instala SQL 052–056 completos.',503);
    $r=dteNcOriginal($db,$biz,$id);if(dteNdActive($db,$biz,$id))fail('Existe propuesta ND activa.',409);
    $v=dteVerificationLatest($db,$biz,$id);
    if(!$v||$v['local_status']!=='matched'||$v['reported_status']!=='accepted'||!hash_equals($r['original_sha256'],$v['original_sha256']))fail('Requiere verificación conforme y aceptación informada del original.',409);
    $n=dteOne($db,'SELECT * FROM dte_credit_note_drafts WHERE business_id=? AND original_id=? AND id=? FOR UPDATE',[$biz,$id,$draft]);
    if(!$n||(string)$n['active_slot']!=='1'||!hash_equals($n['snapshot_sha256'],hash('sha256',$n['snapshot_json'])))fail('Propuesta no disponible o huella inconsistente.',409);
    dteNcAttemptGuard($db,$biz,$draft);
    if(dteOne($db,'SELECT id FROM dte_external_credit_notes WHERE business_id=? AND draft_id=?',[$biz,$draft]))fail('Nota ya registrada como emitida.',409);
    $p=json_decode($n['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    if((int)$p['original_id']!==$id||!hash_equals($r['original_sha256'],$p['original_sha256'])||$p['source_kind']!==$n['source_kind']||(int)$p['source_id']!==(int)$n['source_id'])fail('Origen de propuesta inconsistente.',409);
    $history=dteNcActiveHistory(dteNcHistory($db,$biz,$id));dteExternalNcBalances((int)$r['total_clp'],$history,dteExternalNcRows($db,$biz,$id));
    $source=dteNcSource($db,$biz,$r,$n['source_kind'],(int)$n['source_id']);
    $prior=array_values(array_filter($history,static fn($h)=>(int)$h['id']<$draft));
    $rebuilt=dteNcBuild($r['original'],$source,array_column($prior,'snapshot'));
    foreach(['reference','reference_code','lines','totals','source_kind','source_id'] as $k)if($rebuilt[$k]!==$p[$k])fail('La propuesta ya no concilia; revisar origen e historial.',409);
    $payload=dteNcProviderPayload($r['original'],$p,quoteToday());
    return ['payload'=>$payload,'payload_sha256'=>dteSandboxHash($payload),'draft_sha256'=>$n['snapshot_sha256'],'verification_id'=>(int)$v['id']];
}
function registerDteNcEmissionRoutes(RouteCollectorProxy $group):void{
    $root='/dte/originals/{id:[0-9]+}/credit-notes/{draft:[0-9]+}';
    $group->get($root.'/emission',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$draft=(int)$args['draft'];
        if(!dteOne($db,'SELECT id FROM dte_credit_note_drafts WHERE business_id=? AND original_id=? AND id=?',[$biz,(int)$args['id'],$draft]))fail('Propuesta no encontrada.',404);
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>dteNcAttemptReady($db),'enabled'=>dteNcEmissionEnabled($biz),'attempt'=>dteNcAttempt($db,$biz,$draft)]);
    });
    $group->post($root.'/provider-preview',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];if(requestBody($request)!==[])fail('Sin parámetros externos.',422);$db=db();
        $db->beginTransaction();try{originLockCompany($db,$biz);$ctx=dteNcEmissionContext($db,$biz,(int)$args['id'],(int)$args['draft']);$db->rollBack();return respond($response->withHeader('Cache-Control','no-store'),$ctx+['environment'=>'local_preview','transmission_enabled'=>false]);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post($root.'/emit',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$id=(int)$args['id'];$draft=(int)$args['draft'];$b=requestBody($request);$db=db();
        if(array_diff(array_keys($b),['request_id','payload_sha256','confirmed'])||($b['confirmed']??false)!==true)fail('Confirma emisión oficial.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['payload_sha256']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha))fail('Prepara primero la solicitud.',422);
        if(!dteNcAttemptReady($db))fail('Instala SQL 064.',503);
        if(!dteOne($db,'SELECT id FROM dte_credit_note_drafts WHERE business_id=? AND original_id=? AND id=?',[$biz,$id,$draft]))fail('Propuesta no encontrada.',404);
        if($old=dteNcAttempt($db,$biz,$draft))return respond($response,['ok'=>true,'reused'=>true,'attempt'=>$old]);
        if(!dteNcEmissionEnabled($biz)||!dteCommercialEmissionEnabled($biz))fail('Emisión de NC deshabilitada. No se realizó envío.',503);
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            if($old=dteNcAttempt($db,$biz,$draft)){$db->commit();return respond($response,['ok'=>true,'reused'=>true,'attempt'=>$old]);}
            $ctx=dteNcEmissionContext($db,$biz,$id,$draft);if(!hash_equals($sha,$ctx['payload_sha256']))fail('Solicitud cambió; prepara nuevamente.',409);
            $h=$ctx['payload']['dte']['Encabezado'];if($h['Emisor']['RUTEmisor']!==$rut)fail('Emisor no coincide con proveedor.',409);
            $body=dteSandboxJson($ctx['payload']);$idem=dteSandboxUuid();
            $s=$db->prepare('INSERT INTO dte_nc_attempts(business_id,original_id,draft_id,verification_id,actor_id,request_id,idempotency_key,payload_sha256,payload_json,issuer_rut,issue_on) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$id,$draft,$ctx['verification_id'],$actor,$rid,$idem,$sha,$body,$rut,$h['IdDoc']['FchEmis']]);$attempt=(int)$db->lastInsertId();$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        try{$result=dteCommercialTransmit($biz,$key,$idem,$body);}catch(Throwable $e){$result=dteCommercialEmissionResult(0,null);}
        $s=$db->prepare("UPDATE dte_nc_attempts SET status=?,folio=?,http_status=?,provider_token=?,provider_code=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='reserved'");
        $s->execute([$result['status'],$result['folio'],$result['http_status'],$result['provider_token'],$result['provider_code'],$biz,$attempt]);if($s->rowCount()!==1)fail('Resultado incierto. No reemitir.',409);
        return respond($response,['ok'=>true,'attempt'=>dteNcAttempt($db,$biz,$draft)],201);
    });
}
