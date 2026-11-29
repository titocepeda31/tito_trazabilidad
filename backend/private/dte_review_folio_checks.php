<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteReviewFolioReady(PDO $db):bool{
    if(!dteAttemptReviewsReady($db))return false;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_review_folio_checks'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteReviewFolioReport(PDO $db,int $biz,string $kind,int $id,array $a):array{
    if(!in_array($kind,['sale','nc','nd','guide'],true))fail('Solo expedientes comerciales.',422);
    if(!in_array($a['status'],['uncertain','rejected_review'],true)||$a['finished_at']===null)fail('Solo intento terminado sin resultado confirmado.',409);
    $r=dteOne($db,'SELECT id,actor_id,decision,ticket,reported_folio,attempt_sha256 FROM dte_attempt_reviews WHERE business_id=? AND attempt_kind=? AND attempt_id=? ORDER BY id DESC LIMIT 1',[$biz,$kind,$id]);
    if(!$r||$r['decision']!=='provider_issued'||!hash_equals($r['attempt_sha256'],$a['payload_sha256'])||!preg_match('/^[1-9][0-9]{0,9}$/D',(string)$r['reported_folio']))fail('Registra primero la respuesta de emisión del proveedor.',409);
    if($a['folio']!==null&&(string)$a['folio']!==(string)$r['reported_folio'])fail('Folio informado contradice el intento.',409);
    if(dteOne($db,"SELECT id FROM dte_attempt_reviews WHERE business_id=? AND attempt_kind=? AND attempt_id=? AND decision='provider_issued' AND reported_folio<>? LIMIT 1",[$biz,$kind,$id,$r['reported_folio']]))fail('Hay folios informados contradictorios.',409);
    return $r;
}
function dteReviewFolioIdentity(array $a):array{
    $p=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$p['dte']['Encabezado']??[];
    $issuer=titoCommercialRut($h['Emisor']['RUTEmisor']??null);$recipient=titoCommercialRut($h['Receptor']['RUTRecep']??null);
    $type=(int)$a['document_type'];
    if(!$issuer||!$recipient||!in_array($type,[33,34,39,41,52,56,61],true)||($h['IdDoc']['TipoDTE']??null)!==$type||($h['IdDoc']['FchEmis']??null)!==$a['issue_on'])fail('Identidad histórica no coincide.',409);
    return ['issuer'=>$issuer,'recipient'=>$recipient,'type'=>$type,'payload'=>$p];
}
function dteReviewFolioConflict(PDO $db,int $biz,string $kind,int $id,array $o,string $folio):void{
    [$table,$typeCol,$folioCol]=dteReviewKind($db,$kind);
    $typeFilter=$kind==='sale'?' AND document_type=?':'';
    $params=[$o['issuer'],$folio,$id];if($typeFilter)$params[]=$o['type'];
    if(dteOne($db,"SELECT id FROM {$table} WHERE issuer_rut=? AND {$folioCol}=? AND id<>?".$typeFilter.' LIMIT 1',$params))fail('El folio corresponde a otro intento.',409);
    if($kind==='sale'&&dteOriginalReady($db)&&dteOne($db,"SELECT id FROM dte_original_documents WHERE environment='production' AND issuer_rut=? AND document_type=? AND folio=? LIMIT 1",[$o['issuer'],$o['type'],$folio]))fail('Folio ya registrado como original.',409);
    if($kind==='nc'&&dteExternalNcReady($db)&&dteOne($db,'SELECT id FROM dte_external_credit_notes WHERE issuer_rut=? AND folio=? LIMIT 1',[$o['issuer'],$folio]))fail('Folio ya registrado como nota de crédito.',409);
    if(dteOne($db,'SELECT id FROM dte_review_folio_checks WHERE issuer_rut=? AND document_type=? AND folio=? AND NOT (business_id=? AND attempt_kind=? AND attempt_id=?) LIMIT 1',[$o['issuer'],$o['type'],$folio,$biz,$kind,$id]))fail('Folio ya cotejado para otro expediente.',409);
}
function registerDteReviewFolioRoutes(RouteCollectorProxy $group):void{
    $root='/dte/reviews/{kind:sale|nc|nd|guide}/{id:[0-9]+}/folio-checks';
    $group->get($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$kind=$args['kind'];$id=(int)$args['id'];
        if(!dteReviewFolioReady($db))return respond($response,['ready'=>false,'checks'=>[]]);
        dteReviewAttempt($db,$biz,$kind,$id);
        $s=$db->prepare('SELECT id,review_id,actor_id,document_type,folio,xml_sha256,byte_size,created_at FROM dte_review_folio_checks WHERE business_id=? AND attempt_kind=? AND attempt_id=? ORDER BY id DESC LIMIT 50');
        $s->execute([$biz,$kind,$id]);$rows=$s->fetchAll();$s->closeCursor();
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>true,'checks'=>$rows,'association_confirmed'=>false]);
    });
    $group->post($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$db=db();$kind=$args['kind'];$id=(int)$args['id'];
        if(requestBody($request)!==[])fail('El folio debe provenir del expediente, no de la solicitud.',422);
        if(!dteReviewFolioReady($db))fail('Instala SQL 074.',503);
        $a=dteReviewAttempt($db,$biz,$kind,$id);$r=dteReviewFolioReport($db,$biz,$kind,$id,$a);$o=dteReviewFolioIdentity($a);$folio=(string)$r['reported_folio'];
        $old=dteOne($db,'SELECT id,xml_sha256 FROM dte_review_folio_checks WHERE business_id=? AND review_id=?',[$biz,$r['id']]);
        if($old)return respond($response,['ok'=>true,'reused'=>true,'check_id'=>(int)$old['id'],'xml_sha256'=>$old['xml_sha256'],'association_confirmed'=>false]);
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');if($rut!==$o['issuer'])fail('Organización no coincide con solicitud.',409);
        $xml=dteCommercialFileFetch($rut,$o['type'],$folio,'xml',$key);
        // Replace the unknown folio only in the comparison copy, never in the stored attempt.
        $candidate=array_replace($a,['issuer_rut'=>$rut,'recipient_rut'=>$o['recipient'],'document_type'=>$o['type'],'folio'=>$folio]);
        dteReconcileXml($xml,$candidate,$o['payload']);if($o['type']===52)dteGuideReconcileTransport($xml,$o['payload']);
        $sha=hash('sha256',$xml);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$current=dteReviewAttempt($db,$biz,$kind,$id,true);$report=dteReviewFolioReport($db,$biz,$kind,$id,$current);
            if(!hash_equals($a['payload_sha256'],$current['payload_sha256'])||$current['provider_token']!==$a['provider_token']||$current['status']!==$a['status']||(int)$report['id']!==(int)$r['id'])fail('Expediente o intento modificado. Vuelve a consultar.',409);
            $old=dteOne($db,'SELECT id,xml_sha256 FROM dte_review_folio_checks WHERE business_id=? AND review_id=?',[$biz,$r['id']]);
            if($old){if(!hash_equals($old['xml_sha256'],$sha))fail('XML cambió.',409);$db->commit();return respond($response,['ok'=>true,'reused'=>true,'check_id'=>(int)$old['id'],'xml_sha256'=>$sha,'association_confirmed'=>false]);}
            dteReviewFolioConflict($db,$biz,$kind,$id,$o,$folio);
            $s=$db->prepare('INSERT INTO dte_review_folio_checks(business_id,attempt_kind,attempt_id,review_id,actor_id,attempt_sha256,issuer_rut,document_type,folio,xml_sha256,xml_bytes,byte_size) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$kind,$id,$r['id'],$actor,$a['payload_sha256'],$rut,$o['type'],$folio,$sha,$xml,strlen($xml)]);$check=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'check_id'=>$check,'xml_sha256'=>$sha,'association_confirmed'=>false,'commercial_release_enabled'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
