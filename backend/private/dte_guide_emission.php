<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteGuideAttemptReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_guide_attempts'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteGuideAttempt(PDO $db,int $biz,int $dispatch):?array{
    if(!dteGuideAttemptReady($db))return null;
    $a=dteOne($db,'SELECT id,dispatch_id,draft_id,issue_on,status,folio,http_status,provider_code,created_at,finished_at FROM dte_guide_attempts WHERE business_id=? AND dispatch_id=?'.dteAttemptActiveSql($db,'guide'),[$biz,$dispatch]);
    if($a)$a['reconciliation']=function_exists('dteGuideReconciliationReady')&&dteGuideReconciliationReady($db)?dteOne($db,'SELECT id,xml_sha256,created_at FROM dte_guide_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$a['id']]):null;
    return $a;
}
function dteGuideAttemptGuard(PDO $db,int $biz,int $dispatch):void{
    if(dteGuideAttempt($db,$biz,$dispatch))fail('Hay intento de emisión para esta entrega; no crear ni descartar otra guía.',409);
}
function dteGuideEmissionEnabled(int $biz):bool{
    // Closed pending provider contract, fiscal references, reconciliation and dispatch controls.
    return false;
}
function dteGuideLogistics(array $b,array $p,string $day):array{
    if(array_diff(array_keys($b),['confirmed_single_trip','confirmed_no_external_guide','confirmed_not_departed','arrival_on','departure_time','trailer_plate','confirmed_no_trailer','lines']))fail('Datos logísticos no admitidos.',422);
    if(($b['confirmed_single_trip']??false)!==true||($b['confirmed_no_external_guide']??false)!==true||($b['confirmed_not_departed']??false)!==true)fail('Confirma un traslado, un vehículo, un receptor y que no existe guía previa ni salida iniciada.',422);
    if($p['transport']['departure_on']!==$day||($b['arrival_on']??null)!==$day)fail('Primera versión: salida y llegada el día de emisión. Traslados prolongados pendientes.',409);
    $hour=$b['departure_time']??'';if(!is_string($hour)||($hour!==''&&!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$hour)))fail('Hora prevista inválida.',422);
    $trailer=$b['trailer_plate']??'';if(!is_string($trailer))fail('Patente de carro inválida.',422);$trailer=strtoupper(trim($trailer));
    if($trailer!==''&&!preg_match('/^[A-Z0-9-]{4,8}$/D',$trailer))fail('Patente de carro inválida.',422);
    if(($trailer==='')!== (($b['confirmed_no_trailer']??false)===true))fail('Indica patente de carro o confirma que no se usa.',422);
    $lines=$b['lines']??null;if(!is_array($lines)||!array_is_list($lines)||count($lines)!==count($p['source']['lines']))fail('Completa unidad y descripción de todas las líneas.',422);
    $map=[];foreach($lines as $l){
        if(!is_array($l)||array_diff(array_keys($l),['sale_item_id','unit','description']))fail('Detalle logístico inválido.',422);
        $id=originId($l['sale_item_id']??null,'sale_item_id');if(!$id||isset($map[$id]))fail('Línea inválida o repetida.',422);
        $map[$id]=['sale_item_id'=>$id,'unit'=>dteProviderText($l['unit']??null,'unidad de medida',4),'description'=>dteProviderText($l['description']??null,'descripción de carga',1000)];
    }
    $out=[];foreach($p['source']['lines'] as $l){$id=(int)$l['sale_item_id'];if(!isset($map[$id]))fail('Falta descripción de un producto.',422);$out[]=$map[$id];}
    return ['arrival_on'=>$day,'departure_time'=>$hour,'trailer_plate'=>$trailer,'confirmed_single_trip'=>true,'confirmed_no_external_guide'=>true,'confirmed_not_departed'=>true,'confirmed_no_trailer'=>$trailer==='','lines'=>$out];
}
function dteGuideProviderPayload(array $snapshot,array $review,array $p,array $log,string $day):array{
    $src=$p['source'];
    if(!$src['lines']||count($src['lines'])>60)fail('Guía SII: máximo 60 líneas de detalle.',422);
    if(!preg_match('/^[A-Z0-9-]{4,8}$/D',(string)($p['transport']['vehicle_plate']??''))||(($log['trailer_plate']??'')!==''&&!preg_match('/^[A-Z0-9-]{4,8}$/D',$log['trailer_plate'])))fail('Guía SII: patente de vehículo/carro de hasta 8 caracteres.',422);
    $payload=dteProviderPayload($snapshot,$review,$review['sale_on']);
    $h=&$payload['dte']['Encabezado'];$transport=$p['transport'];
    $h['IdDoc']=['TipoDTE'=>52,'Folio'=>0,'FchEmis'=>$day,'IndTraslado'=>1];
    $h['Emisor']['DirOrigen']=$transport['origin_address'];$h['Emisor']['CmnaOrigen']=$transport['origin_commune'];
    // Invoice city is not necessarily the origin city; avoid claiming it is.
    $h['Transporte']=['Patente'=>$transport['vehicle_plate'],'RUTTrans'=>$transport['carrier_rut'],'Chofer'=>['RUTChofer'=>$transport['driver_rut'],'NombreChofer'=>$transport['driver_name']],'DirDest'=>$transport['destination_address'],'CmnaDest'=>$transport['destination_commune']];
    if($log['trailer_plate']!=='')$h['Transporte']['PatenteCarro']=$log['trailer_plate'];
    // SII DTE_v10.xsd: departure/arrival belong to Transporte, after Aduana.
    $h['Transporte']['FchSalida']=$day;
    if($log['departure_time']!=='')$h['Transporte']['HraSalida']=$log['departure_time'].':00';
    $h['Transporte']['FchLlegada']=$log['arrival_on'];
    foreach($payload['dte']['Detalle'] as $i=>&$item){
        $item['UnmdItem']=$log['lines'][$i]['unit'];$desc=$log['lines'][$i]['description'];
        $serials=array_column($src['lines'][$i]['serial_numbers'],'serial_number');if($serials)$desc.=' | Series: '.implode(', ',$serials);
        $item['DscItem']=dteProviderText($desc,'descripción y series',1000);
    }unset($item,$h);
    $payload['response']=['FOLIO'];
    return $payload;
}
function dteGuideEmissionContext(PDO $db,int $biz,int $dispatch,int $draft,array $raw):array{
    if(!dteGuideReady($db))fail('Instala SQL 058.',503);
    $n=dteOne($db,'SELECT * FROM dte_dispatch_guide_drafts WHERE business_id=? AND dispatch_id=? AND id=? FOR UPDATE',[$biz,$dispatch,$draft]);
    if(!$n||(string)$n['active_slot']!=='1'||!hash_equals($n['snapshot_sha256'],hash('sha256',$n['snapshot_json'])))fail('Propuesta de guía no disponible.',409);
    dteGuideAttemptGuard($db,$biz,$dispatch);
    $p=json_decode($n['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    if(($p['document_type']??null)!==52||($p['transfer_indicator_proposed']??null)!==1)fail('Tipo de traslado no admitido.',409);
    $src=dteGuideSource($db,$biz,$dispatch);
    if($src!==$p['source']||(int)$n['sale_id']!==$src['sale_id'])fail('Cambió el despacho; prepara una nueva propuesta.',409);
    $config=dteConfig($db,$biz);if(!$config||(int)$config['id']!==(int)$n['config_id']||$config['issuer']!==$p['issuer'])fail('Configuración tributaria cambió.',409);
    $day=quoteToday();$log=dteGuideLogistics($raw,$p,$day);
    $sale=$src['sale_id'];
    // Conservative first version: invoice still pending, tax review required; do not issue an additional guide on an already invoiced sale.
    dteOriginalGuard($db,$biz,$sale);
    $d=dteOne($db,"SELECT id,snapshot_json FROM dte_documents WHERE business_id=? AND sale_id=? AND active_sale_id=? AND status='draft' AND document_type IN (33,34)",[$biz,$sale,$sale]);
    if(!$d)fail('Prepara una factura 33/34 y registra su revisión tributaria desde ventas antes de preparar la guía.',409);
    $review=dteTaxReviewData($db,$biz,(int)$d['id']);
    $saved=dteOne($db,'SELECT id,result_status,result_json FROM dte_tax_reviews WHERE business_id=? AND document_id=? ORDER BY id DESC LIMIT 1',[$biz,$d['id']]);
    if(!$saved||$saved['result_status']!=='reconciled'||dteProviderReviewContent($review)!==dteProviderReviewContent(json_decode($saved['result_json'],true,64,JSON_THROW_ON_ERROR)))fail('Revisión tributaria no vigente.',409);
    if($review['calculation']['commercial_total_clp']!==$src['commercial_total_clp']||count($review['lines'])!==count($src['lines']))fail('Importes tributarios no coinciden con entrega.',409);
    foreach($src['lines'] as $i=>$l){$x=$review['lines'][$i];if((int)$x['sale_item_id']!==(int)$l['sale_item_id']||(int)$x['product_id']!==(int)$l['product_id']||dteNcQty($x['quantity'])!==dteNcQty($l['quantity'])||(int)$x['commercial_clp']!==$l['commercial_subtotal_clp'])fail('Detalle tributario no coincide con entrega.',409);}
    $snapshot=json_decode($d['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    $payload=dteGuideProviderPayload($snapshot,$review,$p,$log,$day);
    return ['payload'=>$payload,'payload_sha256'=>dteSandboxHash($payload),'draft_sha256'=>$n['snapshot_sha256'],'review_id'=>(int)$saved['id'],'logistics'=>$log];
}
function registerDteGuideEmissionRoutes(RouteCollectorProxy $group):void{
    $root='/dte/dispatch-guides/{dispatch:[0-9]+}/{draft:[0-9]+}';
    $group->get($root.'/emission',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$dispatch=(int)$args['dispatch'];$draft=(int)$args['draft'];
        if(!dteOne($db,'SELECT id FROM dte_dispatch_guide_drafts WHERE business_id=? AND dispatch_id=? AND id=?',[$biz,$dispatch,$draft]))fail('Propuesta no encontrada.',404);
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>dteGuideAttemptReady($db),'enabled'=>dteGuideEmissionEnabled($biz),'attempt'=>dteGuideAttempt($db,$biz,$dispatch)]);
    });
    $group->post($root.'/provider-preview',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$db=db();$db->beginTransaction();try{originLockCompany($db,(int)$u['business_id']);$c=dteGuideEmissionContext($db,(int)$u['business_id'],(int)$args['dispatch'],(int)$args['draft'],requestBody($request));$db->rollBack();return respond($response->withHeader('Cache-Control','no-store'),$c+['environment'=>'local_preview','transmission_enabled'=>false,'transport_authorized'=>false]);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post($root.'/emit',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$dispatch=(int)$args['dispatch'];$draft=(int)$args['draft'];$b=requestBody($request);$db=db();
        if(array_diff(array_keys($b),['request_id','payload_sha256','logistics','confirmed'])||($b['confirmed']??false)!==true||!is_array($b['logistics']??null))fail('Confirma datos logísticos y emisión.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['payload_sha256']??null;if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha))fail('Prepara primero la solicitud.',422);
        if(!dteGuideAttemptReady($db))fail('Instala SQL 069.',503);
        if(!dteOne($db,'SELECT id FROM dte_dispatch_guide_drafts WHERE business_id=? AND dispatch_id=? AND id=?',[$biz,$dispatch,$draft]))fail('Propuesta no encontrada.',404);
        if($old=dteGuideAttempt($db,$biz,$dispatch))return respond($response,['ok'=>true,'reused'=>true,'attempt'=>$old]);
        if(!dteGuideEmissionEnabled($biz)||!dteCommercialEmissionEnabled($biz))fail('Emisión oficial de guía deshabilitada. No se realizó envío.',503);
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            if($old=dteGuideAttempt($db,$biz,$dispatch)){$db->commit();return respond($response,['ok'=>true,'reused'=>true,'attempt'=>$old]);}
            $c=dteGuideEmissionContext($db,$biz,$dispatch,$draft,$b['logistics']);if(!hash_equals($sha,$c['payload_sha256']))fail('Solicitud cambió.',409);
            $h=$c['payload']['dte']['Encabezado'];if($h['Emisor']['RUTEmisor']!==$rut)fail('Emisor no coincide con proveedor.',409);
            $body=dteSandboxJson($c['payload']);$idem=dteSandboxUuid();
            $s=$db->prepare('INSERT INTO dte_guide_attempts(business_id,dispatch_id,draft_id,review_id,actor_id,request_id,idempotency_key,payload_sha256,payload_json,logistics_json,issuer_rut,issue_on) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$dispatch,$draft,$c['review_id'],$actor,$rid,$idem,$sha,$body,dteSandboxJson($c['logistics']),$rut,$h['IdDoc']['FchEmis']]);$attempt=(int)$db->lastInsertId();$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        try{$r=dteCommercialTransmit($biz,$key,$idem,$body);}catch(Throwable $e){$r=dteCommercialEmissionResult(0,null);}
        $s=$db->prepare("UPDATE dte_guide_attempts SET status=?,folio=?,http_status=?,provider_token=?,provider_code=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='reserved'");
        $s->execute([$r['status'],$r['folio'],$r['http_status'],$r['provider_token'],$r['provider_code'],$biz,$attempt]);if($s->rowCount()!==1)fail('Resultado incierto. No reemitir.',409);
        return respond($response,['ok'=>true,'attempt'=>dteGuideAttempt($db,$biz,$dispatch)],201);
    });
}
