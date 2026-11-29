<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteCommercialReconciliationReady(PDO $db):bool{
    if(!dteCommercialAttemptsReady($db)||!dteOriginalReady($db))return false;
    $st=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_commercial_reconciliations'");
    $ok=(int)$st->fetchColumn()===1;$st->closeCursor();
    if(!$ok)return false;
    $st=$db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_original_documents' AND COLUMN_NAME='source'");
    $type=$st->fetchColumn();$st->closeCursor();return is_string($type)&&str_contains($type,"'openfactura'");
}
function dteReconcileDecimal(string $v):string{
    if(!preg_match('/^[0-9]{1,16}(?:\.[0-9]{1,6})?$/D',$v))fail('Número XML no admitido para conciliación.',409);
    $p=explode('.',$v,2);$whole=ltrim($p[0],'0');$fraction=rtrim($p[1]??'','0');
    return ($whole===''?'0':$whole).($fraction===''?'':'.'.$fraction);
}
function dteReconcileXml(string $xml,array $a,array $payload):void{
    dteCommercialXmlIdentity($xml,$a['issuer_rut'],(int)$a['document_type'],(string)$a['folio']);
    $doc=new DOMDocument();$doc->resolveExternals=false;$doc->substituteEntities=false;
    $prev=libxml_use_internal_errors(true);
    try{$ok=$doc->loadXML($xml,LIBXML_NONET);}finally{libxml_clear_errors();libxml_use_internal_errors($prev);}
    if(!$ok||$doc->doctype!==null)fail('XML no reconocido.',502);
    $xp=new DOMXPath($doc);$nodes=$xp->query('//*[local-name()="DTE"]/*[local-name()="Documento"]');$node=$nodes->item(0);
    $get=static function(DOMNode $n,string $path,bool $required=true)use($xp):?string{
        $q=$xp->query('./'.implode('/',array_map(static fn($s)=>'*[local-name()="'.$s.'"]',explode('/',$path))),$n);
        if(!$q||$q->length>1||($required&&$q->length!==1))fail('Campo XML ausente o ambiguo: '.$path,409);
        return $q->length===1?trim($q->item(0)->textContent):null;
    };
    $h=$payload['dte']['Encabezado'];$expected=$h['Totales'];$base='Encabezado/';
    if(titoCommercialRut($get($node,$base.'Receptor/RUTRecep'))!==$a['recipient_rut']||$get($node,$base.'IdDoc/FchEmis')!==$a['issue_on'])fail('Receptor o fecha XML no coincide con el intento.',409);
    foreach(['MntNeto','MntExe','IVA','MntTotal'] as $k){
        $actual=$get($node,$base.'Totales/'.$k,$k==='MntTotal')??'0';
        if(dteReconcileDecimal($actual)!==dteReconcileDecimal((string)($expected[$k]??0)))fail('Monto XML no coincide: '.$k,409);
    }
    foreach(['FmaPago','FchVenc','IndServicio','MedioPago'] as $k){
        if(isset($h['IdDoc'][$k])&&$get($node,$base.'IdDoc/'.$k)!==(string)$h['IdDoc'][$k])fail('Condición de pago o servicio XML no coincide: '.$k,409);
    }
    // Global discounts and extra taxes are unsupported; references must match exactly.
    $extra=$xp->query('./*[local-name()="DscRcgGlobal"] | ./*[local-name()="Encabezado"]/*[local-name()="Totales"]/*[local-name()="ImptoReten"]',$node);
    if(!$extra||$extra->length)fail('XML contiene ajustes o referencias no previstos.',409);
    $refs=$xp->query('./*[local-name()="Referencia"]',$node);$expectedRefs=$payload['dte']['Referencia']??[];
    if(!$refs||$refs->length!==count($expectedRefs))fail('Referencias XML no coinciden.',409);
    foreach($expectedRefs as $i=>$ref){
        $n=$refs->item($i);
        foreach(['NroLinRef','TpoDocRef','FolioRef','FchRef','CodRef','RazonRef'] as $k){
            if($get($n,$k,isset($ref[$k]))!== (isset($ref[$k])?(string)$ref[$k]:null))fail('Referencia XML no coincide: '.$k,409);
        }
    }
    $lines=$xp->query('./*[local-name()="Detalle"]',$node);$items=$payload['dte']['Detalle'];
    if(!$lines||$lines->length!==count($items))fail('Cantidad de líneas XML no coincide.',409);
    foreach($items as $i=>$item){
        $n=$lines->item($i);
        if($get($n,'NroLinDet')!==(string)$item['NroLinDet']||$get($n,'NmbItem')!==$item['NmbItem'])fail('Identidad de línea XML no coincide.',409);
        foreach(['QtyItem','PrcItem','MontoItem'] as $k){
            if(dteReconcileDecimal($get($n,$k))!==dteReconcileDecimal((string)$item[$k]))fail('Cantidad o importe de línea XML no coincide: '.$k,409);
        }
        if(($get($n,'IndExe',false)??'0')!==(string)($item['IndExe']??0))fail('Clasificación fiscal de línea XML no coincide.',409);
        foreach(['DescuentoPct','DescuentoMonto','RecargoPct','RecargoMonto'] as $k){
            if(dteReconcileDecimal($get($n,$k,false)??'0')!=='0')fail('Ajuste de línea XML no previsto.',409);
        }
    }
}
function registerDteCommercialReconciliationRoutes(RouteCollectorProxy $group):void{
    $group->post('/dte/commercial-attempts/{id:[0-9]+}/reconcile',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$id=(int)$args['id'];
        if(requestBody($request)!==[])fail('Conciliación sin parámetros externos.',422);
        $db=db();if(!dteCommercialReconciliationReady($db))fail('Instala SQL 062.',503);
        $a=dteOne($db,'SELECT * FROM dte_commercial_attempts WHERE business_id=? AND id=?',[$biz,$id]);if(!$a)fail('Intento no encontrado.',404);
        $existing=dteOne($db,'SELECT original_id,xml_sha256 FROM dte_commercial_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$id]);
        if($existing)return respond($response,['ok'=>true,'reused'=>true]+$existing);
        if($a['status']!=='provider_confirmed'||!$a['folio'] )fail('Falta folio y token confirmados por el proveedor. No reemitas.',409);
        if(!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json'])))fail('Huella de solicitud inconsistente.',409);
        $payload=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$payload['dte']['Encabezado'];
        if(titoCommercialRut($h['Emisor']['RUTEmisor'])!==$a['issuer_rut']||titoCommercialRut($h['Receptor']['RUTRecep'])!==$a['recipient_rut']||(int)$h['IdDoc']['TipoDTE']!==(int)$a['document_type']||$h['IdDoc']['FchEmis']!==$a['issue_on']||(int)$h['Totales']['MntTotal']!==(int)$a['total_clp'])fail('Identidad histórica inconsistente.',409);
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');if($rut!==$a['issuer_rut'])fail('Emisor histórico no coincide con la organización.',409);
        $xml=dteCommercialFileFetch($rut,(int)$a['document_type'],(string)$a['folio'],'xml',$key);
        dteReconcileXml($xml,$a,$payload);$xmlHash=hash('sha256',$xml);
        $association=dteReviewVerifiedAssociation($db,$biz,'sale',$a,$xmlHash);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $current=dteOne($db,'SELECT * FROM dte_commercial_attempts WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);
            $existing=dteOne($db,'SELECT original_id,xml_sha256 FROM dte_commercial_reconciliations WHERE business_id=? AND attempt_id=?',[$biz,$id]);
            if($existing){$db->commit();return respond($response,['ok'=>true,'reused'=>true]+$existing);}
            if(!$current||$current['status']!=='provider_confirmed'||!hash_equals($a['payload_sha256'],$current['payload_sha256'])||$a['folio']!==$current['folio']||$a['provider_token']!==$current['provider_token'])fail('El intento cambió durante la consulta.',409);
            dteRequireActiveAttempt($db,$biz,'sale',$id);
            dteReviewVerifiedAssociation($db,$biz,'sale',$current,$xmlHash);
            $sale=(int)$a['sale_id'];$draft=(int)$a['draft_id'];$review=(int)$a['review_id'];
            if(dteOne($db,'SELECT id FROM dte_original_documents WHERE business_id=? AND sale_id=?',[$biz,$sale]))fail('Ya existe un original para esta venta; revisar conflicto.',409);
            $d=dteOne($db,'SELECT snapshot_json,document_type FROM dte_documents WHERE business_id=? AND id=? AND sale_id=?',[$biz,$draft,$sale]);
            $r=dteOne($db,"SELECT result_json FROM dte_tax_reviews WHERE business_id=? AND id=? AND document_id=? AND result_status='reconciled'",[$biz,$review,$draft]);
            if(!$d||!$r)fail('Faltan antecedentes históricos del intento.',409);
            $snapshot=json_decode($d['snapshot_json'],true,64,JSON_THROW_ON_ERROR);$saved=json_decode($r['result_json'],true,64,JSON_THROW_ON_ERROR);
            $type=(int)$a['document_type'];$rate=in_array($type,[39,41],true)?titoCurrencyRate($db,$biz,$a['issue_on']):null;
            $calc=$saved['calculation'];
            $declared=['document_type'=>$type,'folio'=>(int)$a['folio'],'issue_on'=>$a['issue_on'],'issuer_rut'=>$a['issuer_rut'],'recipient_rut'=>$a['recipient_rut'],'net_clp'=>(int)$calc['net_clp'],'exempt_clp'=>(int)$calc['exempt_clp'],'vat_clp'=>(int)$calc['vat_clp'],'total_clp'=>(int)$a['total_clp'],'evidence_reference'=>'OpenFactura: intento #'.$id.' / XML SHA-256 '.$xmlHash];
            // Rebuild the historical payload, never use today's client or prices.
            $built=dteInvoicePayloadForSale($db,$biz,$snapshot,$saved,$a['issue_on'],$rate);$rebuilt=$built['payload'];$rebuilt['response']=['FOLIO'];
            if(!hash_equals($a['payload_sha256'],dteSandboxHash($rebuilt)))fail('La solicitud histórica no puede reconstruirse; requiere revisión.',409);
            $original=dteOriginalMatch($declared,$snapshot,$saved,$rate,$built['guide']);
            if($built['guide']!==null)$original['guide_reference']=$built['guide'];
            $original['source']='openfactura';if($association!==null)$original['administrative_association_id']=(int)$association['id'];$original['provider_evidence']=['attempt_id'=>$id,'payload_sha256'=>$a['payload_sha256'],'xml_sha256'=>$xmlHash,'identity_and_lines_checked'=>true,'signature_verified'=>false];
            $json=dteSandboxJson($original);
            if(dteOne($db,'SELECT id FROM dte_card_sale_evidence WHERE business_id=? AND document_type=? AND external_folio=? AND sale_id<>? LIMIT 1',[$biz,$type,(string)$a['folio'],$sale]))fail('Folio vinculado a otro comprobante.',409);
            $st=$db->prepare("INSERT INTO dte_original_documents(business_id,sale_id,draft_id,review_id,source,issuer_rut,recipient_rut,document_type,folio,issue_on,net_clp,exempt_clp,vat_clp,total_clp,original_json,original_sha256,evidence_reference,actor_id,request_id,payload_hash) VALUES(?,?,?,?,'openfactura',?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $st->execute([$biz,$sale,$draft,$review,$declared['issuer_rut'],$declared['recipient_rut'],$type,$declared['folio'],$declared['issue_on'],$declared['net_clp'],$declared['exempt_clp'],$declared['vat_clp'],$declared['total_clp'],$json,hash('sha256',$json),$declared['evidence_reference'],$actor,dteSandboxUuid(),dteSandboxHash([$id,$xmlHash])]);$oid=(int)$db->lastInsertId();
            $st=$db->prepare('INSERT INTO dte_commercial_reconciliations(business_id,attempt_id,original_id,actor_id,xml_sha256,xml_bytes,byte_size) VALUES(?,?,?,?,?,?,?)');
            $st->execute([$biz,$id,$oid,$actor,$xmlHash,$xml,strlen($xml)]);$db->commit();
            return respond($response,['ok'=>true,'original_id'=>$oid,'xml_sha256'=>$xmlHash,'sii_status'=>'not_checked'],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Conflicto de folio u original. No reemitas.',409);throw $e;}
    });
}
