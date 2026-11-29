<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteAttemptHistoryReady(PDO $db,string $kind):bool{
    $map=['sale'=>'dte_commercial_attempts','nc'=>'dte_nc_attempts','nd'=>'dte_nd_attempts','guide'=>'dte_guide_attempts'];
    if(!isset($map[$kind]))return false;
    $s=$db->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME IN ('active_slot','previous_attempt_id','retry_id')");
    $s->execute([$map[$kind]]);$ok=(int)$s->fetchColumn()===3;$s->closeCursor();return $ok;
}
function dteAttemptActiveSql(PDO $db,string $kind,string $alias=''):string{
    if($alias!==''&&$alias!=='a')fail('Alias interno inválido.',500);
    return dteAttemptHistoryReady($db,$kind)?' AND '.($alias!==''?$alias.'.':'').'active_slot=1':'';
}
function dteRequireActiveAttempt(PDO $db,int $biz,string $kind,int $id):void{
    if(!dteAttemptHistoryReady($db,$kind))return;
    [$table]=dteReviewKind($db,$kind);
    if(!dteOne($db,"SELECT id FROM {$table} WHERE business_id=? AND id=? AND active_slot=1",[$biz,$id]))fail('Intento histórico: no modificar su estado ni asociar otro folio.',409);
}
function dteRetryAttemptHistory(PDO $db,int $biz,string $kind,int $id):array{
    [$table]=dteReviewKind($db,$kind);
    $op=['sale'=>'sale_id','nc'=>'draft_id','nd'=>'draft_id','guide'=>'dispatch_id'][$kind]??null;
    if(!$op)fail('Tipo de historial inválido.',422);
    $a=dteOne($db,"SELECT {$op} AS operation_id FROM {$table} WHERE business_id=? AND id=?",[$biz,$id]);
    if(!$a)fail('Intento no encontrado.',404);
    $s=$db->prepare("SELECT id,status,folio,http_status,provider_code,active_slot,previous_attempt_id,retry_id,issue_on,created_at,finished_at FROM {$table} WHERE business_id=? AND {$op}=? ORDER BY id DESC LIMIT 100");
    $s->execute([$biz,$a['operation_id']]);$rows=$s->fetchAll();$s->closeCursor();return $rows;
}
function dteRetryApprovedContext(PDO $db,int $biz,string $kind,int $id,int $retry):array{
    if(!dteAttemptHistoryReady($db,$kind)||!dteRetryReady($db))fail('Instala SQL 077 y 076.',503);
    [$table]=dteReviewKind($db,$kind);
    $a=dteOne($db,"SELECT * FROM {$table} WHERE business_id=? AND id=? FOR UPDATE",[$biz,$id]);
    if(!$a||(string)$a['active_slot']!=='1')fail('El intento ya no es el activo.',409);
    $r=dteOne($db,"SELECT r.*,d.id AS decision_id FROM dte_retry_requests r JOIN dte_retry_decisions d ON d.business_id=r.business_id AND d.retry_id=r.id WHERE r.business_id=? AND r.attempt_kind=? AND r.attempt_id=? AND r.id=? AND d.decision='approved_for_preparation'",[$biz,$kind,$id,$retry]);
    if(!$r)fail('Falta aprobación para preparar.',409);
    $p=dteRetryContext($db,$biz,$kind,$id);
    if((int)$r['review_id']!==$p['review_id']||!hash_equals($r['attempt_sha256'],$p['attempt_sha256'])||$r['prior_status']!==$p['prior_status'])fail('Evidencia cambió desde aprobación.',409);
    if(dteOne($db,"SELECT id FROM {$table} WHERE retry_id=? OR previous_attempt_id=?",[$retry,$id]))fail('Ya existe un intento sucesor.',409);
    return ['attempt'=>$a,'approval'=>$r];
}
function dteRetryBuildPreview(PDO $db,int $biz,string $kind,int $id,int $retry):array{
    // Caller owns the transaction and ALWAYS rolls back. Temporary retirement is visible only inside it.
    $c=dteRetryApprovedContext($db,$biz,$kind,$id,$retry);$a=$c['attempt'];[$table]=dteReviewKind($db,$kind);
    $s=$db->prepare("UPDATE {$table} SET active_slot=NULL WHERE business_id=? AND id=? AND active_slot=1 AND folio IS NULL AND provider_token IS NULL AND finished_at IS NOT NULL AND status IN ('uncertain','rejected_review')");
    $s->execute([$biz,$id]);if($s->rowCount()!==1)fail('Intento cambió.',409);
    $draft=(int)$a['draft_id'];
    if($kind==='nc')$ctx=dteNcEmissionContext($db,$biz,(int)$a['original_id'],$draft);
    elseif($kind==='nd')$ctx=dteNdEmissionContext($db,$biz,(int)$a['original_id'],$draft);
    elseif($kind==='guide')$ctx=dteGuideEmissionContext($db,$biz,(int)$a['dispatch_id'],$draft,json_decode($a['logistics_json'],true,64,JSON_THROW_ON_ERROR));
    else{
        $sale=(int)$a['sale_id'];dteOriginalGuard($db,$biz,$sale);
        $fresh=dteTaxReviewData($db,$biz,$draft);
        $saved=dteOne($db,'SELECT id,result_status,result_json FROM dte_tax_reviews WHERE business_id=? AND document_id=? ORDER BY id DESC LIMIT 1',[$biz,$draft]);
        if(!$saved||$saved['result_status']!=='reconciled'||dteProviderReviewContent($fresh)!==dteProviderReviewContent(json_decode($saved['result_json'],true,64,JSON_THROW_ON_ERROR)))fail('Requiere revisión tributaria vigente.',409);
        $row=dteOne($db,'SELECT snapshot_json FROM dte_documents WHERE business_id=? AND id=? AND sale_id=?',[$biz,$draft,$sale]);if(!$row)fail('Borrador no encontrado.',409);
        $snapshot=json_decode($row['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
        $day=quoteToday();$rate=in_array((int)$fresh['document_type'],[39,41],true)?titoCurrencyRate($db,$biz,$day):null;
        $built=dteInvoicePayloadForSale($db,$biz,$snapshot,$fresh,$day,$rate);
        $ctx=['payload'=>$built['payload'],'review_id'=>(int)$saved['id']];
    }
    $p=$ctx['payload'];$p['response']=['FOLIO'];$h=$p['dte']['Encabezado'];
    if(titoCommercialRut($h['Emisor']['RUTEmisor'])!==$a['issuer_rut'])fail('Emisor cambió.',409);
    return ['retry_id'=>$retry,'previous_attempt_id'=>$id,'document_type'=>$h['IdDoc']['TipoDTE'],'issue_on'=>$h['IdDoc']['FchEmis'],'total_clp'=>$h['Totales']['MntTotal'],'payload_sha256'=>dteSandboxHash($p),'environment'=>'local_preview','transmission_enabled'=>false,'reservation_created'=>false];
}
function registerDteAttemptHistoryRoutes(RouteCollectorProxy $group):void{
    $root='/dte/reviews/{kind:sale|nc|nd|guide}/{id:[0-9]+}/attempt-history';
    $group->get($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$db=db();$kind=$args['kind'];
        if(!dteAttemptHistoryReady($db,$kind))return respond($response,['ready'=>false,'rows'=>[]]);
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>true,'rows'=>dteRetryAttemptHistory($db,(int)$u['business_id'],$kind,(int)$args['id']),'transmission_enabled'=>false]);
    });
    $group->post($root.'/preview/{retry:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();
        if(requestBody($request)!==[])fail('Sin parámetros externos.',422);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$p=dteRetryBuildPreview($db,$biz,$args['kind'],(int)$args['id'],(int)$args['retry']);
            $db->rollBack();
            return respond($response->withHeader('Cache-Control','no-store'),$p);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
