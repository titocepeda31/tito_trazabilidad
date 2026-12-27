<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteGuideReconciliationReady(PDO $db):bool{
    if(!dteGuideAttemptReady($db))return false;
    $s=$db->query("SELECT (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_guide_reconciliations')=1");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteGuideReconcileTransport(string $xml,array $payload):void{
    $doc=new DOMDocument();$doc->resolveExternals=false;$doc->substituteEntities=false;
    $prev=libxml_use_internal_errors(true);try{$ok=$doc->loadXML($xml,LIBXML_NONET);}finally{libxml_clear_errors();libxml_use_internal_errors($prev);}
    if(!$ok||$doc->doctype!==null)fail('XML de guía no reconocido.',502);
    $xp=new DOMXPath($doc);$nodes=$xp->query('//*[local-name()="DTE"]/*[local-name()="Documento"]');
    if(!$nodes||$nodes->length!==1)fail('XML de guía ambiguo.',409);
    $node=$nodes->item(0);
    $compare=static function(DOMNode $n,string $path,?string $expected)use($xp):void{
        $q=$xp->query('./'.implode('/',array_map(static fn($s)=>'*[local-name()="'.$s.'"]',explode('/',$path))),$n);
        if(!$q||$q->length>1||($expected!==null&&$q->length!==1))fail('Campo de transporte ausente o ambiguo: '.$path,409);
        $value=$q->length===1?trim($q->item(0)->textContent):null;
        if($value!==$expected)fail('Dato de transporte no coincide: '.$path,409);
    };
    $h=$payload['dte']['Encabezado'];
    foreach(['IndTraslado'] as $k)$compare($node,'Encabezado/IdDoc/'.$k,isset($h['IdDoc'][$k])?(string)$h['IdDoc'][$k]:null);
    foreach(['FchSalida','HraSalida','FchLlegada'] as $k)$compare($node,'Encabezado/IdDoc/'.$k,null);
    foreach(['DirOrigen','CmnaOrigen'] as $k)$compare($node,'Encabezado/Emisor/'.$k,(string)$h['Emisor'][$k]);
    foreach(['Patente','RUTTrans','DirDest','CmnaDest','PatenteCarro','FchSalida','HraSalida','FchLlegada'] as $k)$compare($node,'Encabezado/Transporte/'.$k,isset($h['Transporte'][$k])?(string)$h['Transporte'][$k]:null);
    foreach(['RUTChofer','NombreChofer'] as $k)$compare($node,'Encabezado/Transporte/Chofer/'.$k,(string)$h['Transporte']['Chofer'][$k]);
    $lines=$xp->query('./*[local-name()="Detalle"]',$node);
    if(!$lines||$lines->length!==count($payload['dte']['Detalle']))fail('Detalle de guía inconsistente.',409);
    foreach($payload['dte']['Detalle'] as $i=>$item)foreach(['UnmdItem','DscItem'] as $k)$compare($lines->item($i),$k,(string)$item[$k]);
}
function registerDteGuideReconciliationRoutes(RouteCollectorProxy $group):void{
    $group->post('/dte/guide-attempts/{id:[0-9]+}/reconcile',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$id=(int)$args['id'];$db=db();
        if(requestBody($request)!==[])fail('Conciliación sin parámetros externos.',422);
        if(!dteGuideReconciliationReady($db))fail('Instala SQL 070.',503);
        $a=dteOne($db,'SELECT * FROM dte_guide_attempts WHERE business_id=? AND id=?',[$biz,$id]);if(!$a)fail('Intento guía no encontrado.',404);
        $old=dteOne($db,'SELECT id AS reconciliation_id,xml_sha256 FROM dte_guide_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$id]);
        if($old)return respond($response,['ok'=>true,'reused'=>true]+$old);
        if($a['status']!=='provider_confirmed'||!$a['folio'] )fail('Falta folio y token confirmados. No reemitir.',409);
        if(!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json'])))fail('Huella de solicitud guía inconsistente.',409);
        $payload=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$payload['dte']['Encabezado'];
        $recipient=titoCommercialRut($h['Receptor']['RUTRecep']??null);
        if(!$recipient||titoCommercialRut($h['Emisor']['RUTEmisor']??null)!==$a['issuer_rut']||($h['IdDoc']['TipoDTE']??null)!==52||($h['IdDoc']['FchEmis']??null)!==$a['issue_on'])fail('Identidad histórica guía inconsistente.',409);
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');if($rut!==$a['issuer_rut'])fail('Organización no coincide con emisor.',409);
        $xml=dteCommercialFileFetch($rut,52,(string)$a['folio'],'xml',$key);
        dteReconcileXml($xml,$a+['document_type'=>52,'recipient_rut'=>$recipient],$payload);
        dteGuideReconcileTransport($xml,$payload);$xmlHash=hash('sha256',$xml);
        $association=dteReviewVerifiedAssociation($db,$biz,'guide',$a,$xmlHash);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $current=dteOne($db,'SELECT * FROM dte_guide_attempts WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);
            $old=dteOne($db,'SELECT id AS reconciliation_id,xml_sha256 FROM dte_guide_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$id]);
            if($old){$db->commit();return respond($response,['ok'=>true,'reused'=>true]+$old);}
            if(!$current||$current['status']!=='provider_confirmed'||!hash_equals($a['payload_sha256'],$current['payload_sha256'])||$current['folio']!==$a['folio']||$current['provider_token']!==$a['provider_token'])fail('Intento guía modificado.',409);
            dteRequireActiveAttempt($db,$biz,'guide',$id);
            dteReviewVerifiedAssociation($db,$biz,'guide',$current,$xmlHash);
            $n=dteOne($db,'SELECT * FROM dte_dispatch_guide_drafts WHERE business_id=? AND dispatch_id=? AND id=? FOR UPDATE',[$biz,$a['dispatch_id'],$a['draft_id']]);
            if(!$n||(string)$n['active_slot']!=='1'||!hash_equals($n['snapshot_sha256'],hash('sha256',$n['snapshot_json'])))fail('Propuesta histórica inconsistente.',409);
            $p=json_decode($n['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            if((int)$p['source']['dispatch_id']!==(int)$a['dispatch_id']||(int)$p['source']['sale_id']!==(int)$n['sale_id'])fail('Despacho histórico inconsistente.',409);
            $v=dteOne($db,'SELECT r.result_json,r.result_status,d.snapshot_json,d.sale_id,d.config_id FROM dte_tax_reviews r JOIN dte_documents d ON d.id=r.document_id AND d.business_id=r.business_id WHERE r.business_id=? AND r.id=?',[$biz,$a['review_id']]);
            if(!$v||$v['result_status']!=='reconciled'||(int)$v['sale_id']!==(int)$n['sale_id']||(int)$v['config_id']!==(int)$n['config_id'])fail('Revisión histórica no coincide.',409);
            $review=json_decode($v['result_json'],true,64,JSON_THROW_ON_ERROR);$snapshot=json_decode($v['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            $log=dteGuideLogistics(json_decode($current['logistics_json'],true,64,JSON_THROW_ON_ERROR),$p,$a['issue_on']);
            if(!hash_equals($a['payload_sha256'],dteSandboxHash(dteGuideProviderPayload($snapshot,$review,$p,$log,$a['issue_on']))))fail('No se reconstruyó solicitud histórica de guía.',409);
            $s=$db->prepare('INSERT INTO dte_guide_reconciliations(business_id,attempt_id,actor_id,xml_sha256,xml_bytes,byte_size) VALUES(?,?,?,?,?,?)');
            $s->execute([$biz,$id,$actor,$xmlHash,$xml,strlen($xml)]);$reconciliation=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'reconciliation_id'=>$reconciliation,'xml_sha256'=>$xmlHash,'sii_status'=>'not_checked','transport_authorized'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Folio o propuesta duplicados; no reemitir.',409);throw $e;}
    });
}

// A guide attempt must never be bypassed by a later invoice that omits its reference.
// Keep this guard until the complete guide-to-invoice reference workflow is validated.
function dteGuideInvoiceGuard(PDO $db,int $biz,int $sale):void{
    if(!dteGuideAttemptReady($db))return;
    $a=dteOne($db,'SELECT a.id,a.folio FROM dte_guide_attempts a JOIN dte_dispatch_guide_drafts g ON g.business_id=a.business_id AND g.id=a.draft_id WHERE a.business_id=? AND g.sale_id=? LIMIT 1',[$biz,$sale]);
    if($a)fail('Venta con intento de guía: concilia y prepara la facturación con su referencia tributaria. Emisión sin referencia bloqueada.',409);
}

/** Read the guide linked to this sale; never accept a folio supplied by the browser. */
function dteGuideInvoiceState(PDO $db,int $biz,int $sale):?array{
    if(!dteGuideAttemptReady($db))return null;
    $a=dteOne($db,'SELECT a.id,a.dispatch_id,a.draft_id,a.status,a.folio,a.issue_on FROM dte_guide_attempts a JOIN dte_dispatch_guide_drafts g ON g.business_id=a.business_id AND g.id=a.draft_id AND g.dispatch_id=a.dispatch_id WHERE a.business_id=? AND g.sale_id=?'.dteAttemptActiveSql($db,'guide','a'),[$biz,$sale]);
    if(!$a)return null;
    $a['reconciliation']=dteGuideReconciliationReady($db)?dteOne($db,'SELECT id,xml_sha256 FROM dte_guide_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$a['id']]):null;
    return $a;
}
function dteGuideInvoiceEvidence(PDO $db,int $biz,int $sale,array $snapshot,array $review,string $day):?array{
    $state=dteGuideInvoiceState($db,$biz,$sale);if(!$state)return null;
    if(!in_array((int)$review['document_type'],[33,34],true))fail('La guía requiere factura, no boleta.',409);
    if($state['status']!=='provider_confirmed'||!$state['folio']||!$state['reconciliation'])fail('Primero recupera y concilia la guía de despacho.',409);
    $a=dteOne($db,'SELECT a.*,r.xml_sha256,r.xml_bytes,r.byte_size FROM dte_guide_attempts a JOIN dte_guide_reconciliations r ON r.business_id=a.business_id AND r.attempt_id=a.id WHERE a.business_id=? AND a.id=?',[$biz,$state['id']]);
    if(!$a||!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json']))||strlen($a['xml_bytes'])!==(int)$a['byte_size']||!hash_equals($a['xml_sha256'],hash('sha256',$a['xml_bytes'])))fail('Evidencia histórica de guía inconsistente.',409);
    $g=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$g['dte']['Encabezado'];
    $saleDay=$review['sale_on'];$guideDay=$a['issue_on'];
    if(!titoCreditDate($day)||!titoCreditDate($saleDay)||!titoCreditDate($guideDay)||$guideDay<$saleDay||$day<$guideDay||substr($day,0,7)!==substr($guideDay,0,7)||substr($saleDay,0,7)!==substr($guideDay,0,7))fail('Primera versión: venta, guía y factura dentro del mismo período mensual; facturación de mes anterior requiere revisión.',409);
    if(($h['IdDoc']['TipoDTE']??null)!==52||($h['IdDoc']['IndTraslado']??null)!==1||($h['IdDoc']['FchEmis']??null)!==$guideDay)fail('Guía no corresponde a traslado por venta.',409);
    $base=dteProviderPayload($snapshot,$review,$saleDay);
    $bh=$base['dte']['Encabezado'];
    if(titoCommercialRut($h['Emisor']['RUTEmisor'])!==$a['issuer_rut']||$bh['Emisor']['RUTEmisor']!==$a['issuer_rut']||$bh['Receptor']['RUTRecep']!==$h['Receptor']['RUTRecep']||$bh['Totales']!==$h['Totales'])fail('Emisor, receptor o totales de guía no coinciden con factura.',409);
    $lines=$g['dte']['Detalle'];foreach($lines as &$l){unset($l['UnmdItem'],$l['DscItem']);}unset($l);
    if($lines!==$base['dte']['Detalle'])fail('Productos, cantidades o importes no coinciden con la guía.',409);
    $draft=dteOne($db,'SELECT snapshot_json,snapshot_sha256,sale_id FROM dte_dispatch_guide_drafts WHERE business_id=? AND id=? AND dispatch_id=?',[$biz,$a['draft_id'],$a['dispatch_id']]);
    if(!$draft||(int)$draft['sale_id']!==$sale||!hash_equals($draft['snapshot_sha256'],hash('sha256',$draft['snapshot_json'])))fail('Despacho de guía inconsistente.',409);
    $p=json_decode($draft['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    if((int)$p['source']['sale_id']!==$sale||(int)$p['source']['dispatch_id']!==(int)$a['dispatch_id'])fail('Origen comercial no coincide.',409);
    $units=[];foreach($snapshot['lines'] as $l){$serials=[];foreach($l['serial_numbers'] as $u)$serials[]=[(int)$u['unit_id'],(string)$u['serial_number']];sort($serials);$units[(int)$l['sale_item_id']]=$serials;}
    foreach($p['source']['lines'] as $l){$serials=[];foreach($l['serial_numbers'] as $u)$serials[]=[(int)$u['unit_id'],(string)$u['serial_number']];sort($serials);$k=(int)$l['sale_item_id'];if(!array_key_exists($k,$units)||$units[$k]!==$serials)fail('Series de guía no coinciden con factura.',409);unset($units[$k]);}
    if($units)fail('Detalle histórico de guía incompleto.',409);
    return ['attempt_id'=>(int)$a['id'],'dispatch_id'=>(int)$a['dispatch_id'],'folio'=>(int)$a['folio'],'issue_on'=>$guideDay,'xml_sha256'=>$a['xml_sha256'],'sale_on'=>$saleDay];
}
function dteInvoicePayloadForSale(PDO $db,int $biz,array $snapshot,array $review,string $day,?array $rate=null):array{
    $guide=dteGuideInvoiceEvidence($db,$biz,(int)$snapshot['sale_id'],$snapshot,$review,$day);
    return ['payload'=>dteProviderPayload($snapshot,$review,$day,$rate,$guide),'guide'=>$guide];
}
