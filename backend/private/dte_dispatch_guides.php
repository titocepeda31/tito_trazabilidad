<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteGuideReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('dte_dispatch_guide_drafts','quote_dispatches')");
    $ok=(int)$s->fetchColumn()===2;$s->closeCursor();return $ok;
}
function dteGuideInputs(array $b,string $today):array{
    $day=titoCreditDate($b['departure_on']??null);
    if(!$day||$day<$today)fail('La fecha prevista de salida no puede ser pasada.',422);
    $carrier=titoCommercialRut($b['carrier_rut']??null);$driver=titoCommercialRut($b['driver_rut']??null);
    if(!$carrier||!$driver||$carrier==='66666666-6'||$driver==='66666666-6')fail('RUT de transportista o conductor inválido.',422);
    $plate=strtoupper(dteText($b,'vehicle_plate',10));
    if(!preg_match('/^[A-Z0-9-]{4,10}$/D',$plate))fail('Patente inválida.',422);
    if(($b['confirmed_not_departed']??false)!==true||($b['confirmed_no_external_guide']??false)!==true)fail('Confirma que el traslado no ha comenzado y que no hay guía externa emitida para esta entrega.',422);
    return ['departure_on'=>$day,'origin_address'=>dteText($b,'origin_address',70),'origin_commune'=>dteText($b,'origin_commune',20),'destination_address'=>dteText($b,'destination_address',70),'destination_commune'=>dteText($b,'destination_commune',20),'carrier_rut'=>$carrier,'driver_rut'=>$driver,'driver_name'=>dteText($b,'driver_name',50),'vehicle_plate'=>$plate,'evidence_reference'=>dteText($b,'evidence_reference',250)];
}
function dteGuideLines(array $lines,int $total,int $warehouse):array{
    if(!$lines||count($lines)>80)fail('Detalle de despacho fuera del alcance del piloto.',409);
    $sum=0;$seen=[];$seenSerial=[];$out=[];
    foreach($lines as $l){
        $id=(int)$l['sale_item_id'];$pid=(int)$l['product_id'];$qty=dteNcQty($l['quantity']);$amount=(int)$l['subtotal_clp'];
        if(!$id||!$pid||$qty<=0||isset($seen[$id])||$amount<0||$amount>1000000000000)fail('Línea de despacho inconsistente.',409);
        $seen[$id]=true;$serial=[];
        foreach($l['serial_numbers'] as $u){
            $uid=(int)$u['unit_id'];if(!$uid||isset($seenSerial[$uid])||(int)$u['product_id']!==$pid||(int)$u['warehouse_id']!==$warehouse||$u['reversal_kind']!==null||trim((string)$u['serial_number'])==='')fail('Serie de despacho inconsistente o revertida.',409);
            $seenSerial[$uid]=true;$serial[]=['unit_id'=>$uid,'serial_number'=>$u['serial_number']];
        }
        if(($serial||!empty($l['serial_control']))&&count($serial)*1000!==$qty)fail('Cantidad y series de despacho no coinciden.',409);
        $sum+=$amount;if($sum>1000000000000)fail('Total de despacho fuera de rango.',409);
        $out[]=['sale_item_id'=>$id,'product_id'=>$pid,'product_name'=>$l['product_name'],'sku'=>$l['sku'],'quantity'=>(string)$l['quantity'],'serial_numbers'=>$serial,'commercial_subtotal_clp'=>$amount];
    }
    if($sum!==$total)fail('Detalle no coincide con el total de despacho y venta.',409);
    return $out;
}
function dteGuideSource(PDO $db,int $biz,int $dispatch):array{
    $r=dteOne($db,"SELECT d.id,d.quote_id,d.reservation_id,d.sale_id,d.total_clp,d.created_at,s.status,s.total_clp AS sale_total,s.warehouse_id,s.client_id,s.client_rut_snapshot,s.client_name_snapshot,h.rut,h.name,h.business_activity,h.address,h.commune,w.name AS warehouse_name FROM quote_dispatches d JOIN sales s ON s.id=d.sale_id AND s.business_id=d.business_id JOIN quotes q ON q.id=d.quote_id AND q.business_id=d.business_id LEFT JOIN habitual_clients h ON h.id=s.client_id AND h.business_id=s.business_id LEFT JOIN warehouses w ON w.id=s.warehouse_id AND w.business_id=s.business_id WHERE d.business_id=? AND d.id=? FOR UPDATE",[$biz,$dispatch]);
    if(!$r)fail('Despacho registrado no encontrado.',404);
    $sale=(int)$r['sale_id'];$warehouse=(int)$r['warehouse_id'];
    if($r['status']!=='completed'||!$warehouse||!$r['warehouse_name']||(int)$r['sale_total']!==(int)$r['total_clp'])fail('Venta, ubicación o importe de despacho no concilian.',409);
    if(dteOne($db,'SELECT id FROM customer_returns WHERE business_id=? AND sale_id=? LIMIT 1',[$biz,$sale])||dteOne($db,'SELECT a.id FROM credit_adjustments a JOIN credit_accounts c ON c.id=a.account_id AND c.business_id=a.business_id WHERE c.business_id=? AND c.sale_id=? LIMIT 1',[$biz,$sale]))fail('Despacho con devoluciones o ajustes: revisión específica pendiente.',409);
    $rut=titoCommercialRut($r['rut']);if(!$r['client_id']||!$rut||$rut!==titoCommercialRut($r['client_rut_snapshot'])||$rut==='66666666-6')fail('Receptor requiere identidad histórica y ficha tributaria.',409);
    $recipient=['client_id'=>(int)$r['client_id'],'rut'=>$rut,'name'=>dteProviderText($r['name'],'receptor',100),'business_activity'=>dteProviderText($r['business_activity'],'giro receptor',40),'address'=>dteProviderText($r['address'],'dirección receptor',70),'commune'=>dteProviderText($r['commune'],'comuna receptor',20),'sale_name_snapshot'=>$r['client_name_snapshot']];
    $s=$db->prepare('SELECT si.id AS sale_item_id,si.product_id,COALESCE(si.product_name_snapshot,p.name) AS product_name,p.sku,si.quantity,si.subtotal_clp,EXISTS(SELECT 1 FROM serial_product_controls c WHERE c.business_id=p.business_id AND c.product_id=p.id) AS serial_control FROM sale_items si JOIN products p ON p.id=si.product_id AND p.business_id=? WHERE si.sale_id=? ORDER BY si.id');$s->execute([$biz,$sale]);$lines=$s->fetchAll();$s->closeCursor();
    foreach($lines as &$l)$l['serial_numbers']=serialSaleLineUnits($db,$biz,$sale,(int)$l['sale_item_id']);unset($l);
    return ['dispatch_id'=>$dispatch,'quote_id'=>(int)$r['quote_id'],'reservation_id'=>(int)$r['reservation_id'],'sale_id'=>$sale,'dispatch_recorded_at'=>$r['created_at'],'warehouse_id'=>$warehouse,'warehouse_name'=>$r['warehouse_name'],'recipient'=>$recipient,'commercial_total_clp'=>(int)$r['total_clp'],'lines'=>dteGuideLines($lines,(int)$r['total_clp'],$warehouse)];
}
function dteGuidePreview(PDO $db,int $biz,int $dispatch,array $inputs):array{
    if(!dteGuideReady($db))fail('Instala SQL 021 y 058.',503);
    dteGuideAttemptGuard($db,$biz,$dispatch);
    $src=dteGuideSource($db,$biz,$dispatch);
    if(dteOne($db,'SELECT id FROM dte_dispatch_guide_drafts WHERE business_id=? AND dispatch_id=? AND active_slot=1',[$biz,$dispatch]))fail('Ya existe una propuesta activa de guía para esta entrega.',409);
    $c=dteConfig($db,$biz);$profile=dteProfile($db,$biz);
    if(!$c||titoCommercialRut($profile['tax_id']??null)!==($c['issuer']['rut']??null)||($profile['legal_name']??null)!==($c['issuer']['legal_name']??null)||($profile['address']??null)!==($c['issuer']['address']??null))fail('Confirma configuración tributaria vigente del emisor.',409);
    $p=['version'=>1,'purpose'=>'internal_dispatch_guide_proposal','document_type'=>52,'transfer_indicator_proposed'=>1,'official_folio'=>null,'emission_enabled'=>false,'transport_authorized'=>false,'config_id'=>(int)$c['id'],'issuer'=>$c['issuer'],'source'=>$src,'transport'=>$inputs,'tax_status'=>'requires_validation','warnings'=>['Borrador interno, no es guía tributaria válida para transporte.','Importes comerciales informativos; falta revisión fiscal, modalidad y referencias DTE.','No autoriza salida ni crea otra venta, cobro o movimiento de inventario.']];
    return ['snapshot'=>$p,'preview_hash'=>dteSandboxHash($p)];
}
function registerDteGuideRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/dispatch-guides',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();if(!dteGuideReady($db))return respond($response,['enabled'=>false,'rows'=>[],'more'=>false]);
        $q=$request->getQueryParams();$page=filter_var($q['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);$sale=isset($q['sale_id'])?filter_var($q['sale_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):null;if($page===false||$sale===false)fail('Filtro inválido.',422);
        $sql='SELECT d.id,d.quote_id,d.sale_id,d.created_at,d.total_clp,s.status AS sale_status,g.id AS guide_id FROM quote_dispatches d JOIN sales s ON s.id=d.sale_id AND s.business_id=d.business_id LEFT JOIN dte_dispatch_guide_drafts g ON g.business_id=d.business_id AND g.dispatch_id=d.id AND g.active_slot=1 WHERE d.business_id=?';$p=[$biz];if($sale!==null){$sql.=' AND d.sale_id=?';$p[]=$sale;}
        $st=$db->prepare($sql.' ORDER BY d.id DESC LIMIT 26 OFFSET '.(($page-1)*25));$st->execute($p);$rows=$st->fetchAll();$st->closeCursor();return respond($response,['enabled'=>true,'today'=>quoteToday(),'rows'=>array_slice($rows,0,25),'more'=>count($rows)>25]);
    });
    $group->get('/dte/dispatch-guides/{dispatch:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['dispatch'];$db=db();if(!dteGuideReady($db))fail('Instala SQL 058.',503);
        if(!dteOne($db,'SELECT id FROM quote_dispatches WHERE business_id=? AND id=?',[$biz,$id]))fail('Despacho no encontrado.',404);
        $s=$db->prepare('SELECT id,active_slot,snapshot_json,snapshot_sha256,created_at,discarded_by,discarded_at,discard_reason,discard_evidence FROM dte_dispatch_guide_drafts WHERE business_id=? AND dispatch_id=? ORDER BY id DESC LIMIT 101');$s->execute([$biz,$id]);$rows=$s->fetchAll();$s->closeCursor();if(count($rows)>100)fail('Historial excede límite.',409);
        foreach($rows as &$r){$r['emission_attempt']=dteGuideAttempt($db,$biz,$id);if(!hash_equals($r['snapshot_sha256'],hash('sha256',$r['snapshot_json'])))fail('Huella de guía inconsistente.',409);$r['snapshot']=json_decode($r['snapshot_json'],true,64,JSON_THROW_ON_ERROR);unset($r['snapshot_json']);}unset($r);
        return respond($response,['drafts'=>$rows,'today'=>quoteToday()]);
    });
    $group->post('/dte/dispatch-guides/{dispatch:[0-9]+}/preview',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['dispatch'];$b=requestBody($request);
        if(array_diff(array_keys($b),['departure_on','origin_address','origin_commune','destination_address','destination_commune','carrier_rut','driver_rut','driver_name','vehicle_plate','evidence_reference','confirmed_not_departed','confirmed_no_external_guide']))fail('Campos no permitidos.',422);
        $in=dteGuideInputs($b,quoteToday());$db=db();$db->beginTransaction();try{originLockCompany($db,$biz);$p=dteGuidePreview($db,$biz,$id,$in);$db->commit();return respond($response,$p);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/dte/dispatch-guides/{dispatch:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['dispatch'];$b=requestBody($request);
        if(array_diff(array_keys($b),['departure_on','origin_address','origin_commune','destination_address','destination_commune','carrier_rut','driver_rut','driver_name','vehicle_plate','evidence_reference','confirmed_not_departed','confirmed_no_external_guide','request_id','preview_hash','confirmed']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['preview_hash']??null;if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)||($b['confirmed']??false)!==true)fail('Confirma vista previa.',422);
        // Hash del contenido recibido para reconocer una repetición aun después de cambiar la fecha.
        $hash=dteSandboxHash([$uid,$id,$sha,$b]);$db=db();if(!dteGuideReady($db))fail('Instala SQL 058.',503);$db->beginTransaction();try{originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_dispatch_guide_drafts WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'draft_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $p=dteGuidePreview($db,$biz,$id,dteGuideInputs($b,quoteToday()));if(!hash_equals($sha,$p['preview_hash']))fail('Despacho o configuración cambió. Recalcula.',409);
            $v=$p['snapshot'];$json=dteSandboxJson($v);$st=$db->prepare('INSERT INTO dte_dispatch_guide_drafts(business_id,dispatch_id,sale_id,config_id,snapshot_json,snapshot_sha256,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?)');$st->execute([$biz,$id,$v['source']['sale_id'],$v['config_id'],$json,hash('sha256',$json),$uid,$rid,$hash]);$gid=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'draft_id'=>$gid],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Propuesta activa o solicitud duplicada.',409);throw $e;}
    });
    $group->post('/dte/dispatch-guides/{dispatch:[0-9]+}/{draft:[0-9]+}/discard',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['dispatch'];$gid=(int)$args['draft'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','draft_sha256','reason','evidence_reference','confirmed_not_issued']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['draft_sha256']??null;if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)||($b['confirmed_not_issued']??false)!==true)fail('Confirma no emisión interna ni externa.',422);
        $reason=dteText($b,'reason',500);$ev=dteText($b,'evidence_reference',250);$hash=dteSandboxHash([$uid,$id,$gid,$sha,$reason,$ev]);$db=db();if(!dteGuideReady($db))fail('Instala SQL 058.',503);
        $db->beginTransaction();try{originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,discard_hash FROM dte_dispatch_guide_drafts WHERE business_id=? AND discard_request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['discard_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'draft_id'=>(int)$old['id']]);}
            dteGuideAttemptGuard($db,$biz,$id);
            $r=dteOne($db,'SELECT active_slot,snapshot_sha256,snapshot_json FROM dte_dispatch_guide_drafts WHERE business_id=? AND dispatch_id=? AND id=? FOR UPDATE',[$biz,$id,$gid]);if(!$r||(string)$r['active_slot']!=='1'||!hash_equals($sha,$r['snapshot_sha256'])||!hash_equals($sha,hash('sha256',$r['snapshot_json'])))fail('Propuesta no activa o inconsistente.',409);
            $s=$db->prepare('UPDATE dte_dispatch_guide_drafts SET active_slot=NULL,discarded_by=?,discarded_at=UTC_TIMESTAMP(),discard_reason=?,discard_evidence=?,discard_request_id=?,discard_hash=? WHERE business_id=? AND dispatch_id=? AND id=? AND active_slot=1');$s->execute([$uid,$reason,$ev,$rid,$hash,$biz,$id,$gid]);if($s->rowCount()!==1)fail('Estado modificado.',409);
            $db->commit();return respond($response,['ok'=>true,'draft_id'=>$gid],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
