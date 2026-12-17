<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteOriginalReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_original_documents'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteOriginalSummary(PDO $db,int $biz,int $sale):?array{
    if(!dteOriginalReady($db))return null;
    $r=dteOne($db,'SELECT id,sale_id,draft_id,review_id,environment,source,verification_status,issuer_rut,recipient_rut,document_type,folio,issue_on,net_clp,exempt_clp,vat_clp,total_clp,evidence_reference,original_sha256,created_at FROM dte_original_documents WHERE business_id=? AND sale_id=?',[$biz,$sale]);if($r)$r['latest_verification']=dteVerificationLatest($db,$biz,(int)$r['id']);return $r;
}
function dteOriginalGuard(PDO $db,int $biz,int $sale):void{
    if(function_exists('dteCommercialAttemptGuard'))dteCommercialAttemptGuard($db,$biz,$sale);
    if(!dteOriginalReady($db))fail('Instala SQL 052 antes de continuar con borradores tributarios.',503);
    if(dteOriginalSummary($db,$biz,$sale))fail('Venta con documento tributario original registrado; no preparar otro documento.',409);
}
function dteOriginalDeclared(array $b):array{
    $type=$b['document_type']??null;if(!in_array($type,[33,34,39,41],true))fail('Tipo de documento no admitido.',422);
    $folio=titoCreditUnsigned($b['folio']??null,'folio',1,9999999999);
    $day=titoCreditDate($b['issue_on']??null);if(!$day||$day<'2000-01-01'||$day>quoteToday())fail('Fecha de emisión inválida.',422);
    $issuer=titoCommercialRut($b['issuer_rut']??null);$recipient=titoCommercialRut($b['recipient_rut']??null);
    if(!$issuer||!$recipient||$issuer==='66666666-6'||(in_array($type,[33,34],true)&&$recipient==='66666666-6'))fail('RUT del documento inválido.',422);
    $net=titoCreditUnsigned($b['net_clp']??null,'neto');$exempt=titoCreditUnsigned($b['exempt_clp']??null,'exento/no afecto');$vat=titoCreditUnsigned($b['vat_clp']??null,'IVA');$total=titoCreditUnsigned($b['total_clp']??null,'total',1);
    if($net+$exempt+$vat!==$total|| (in_array($type,[34,41],true)&&($net!==0||$vat!==0)) || (in_array($type,[33,39],true)&&$net<=0))fail('Montos o tipo del documento no cuadran.',422);
    if(($b['confirmed_real']??false)!==true||($b['confirmed_lines']??false)!==true)fail('Confirma documento real externo y cotejo de sus líneas.',422);
    return ['document_type'=>$type,'folio'=>$folio,'issue_on'=>$day,'issuer_rut'=>$issuer,'recipient_rut'=>$recipient,'net_clp'=>$net,'exempt_clp'=>$exempt,'vat_clp'=>$vat,'total_clp'=>$total,'evidence_reference'=>dteText($b,'evidence_reference',250)];
}
function dteOriginalMatch(array $declared,array $snapshot,array $review,?array $rate,?array $guide=null):array{
    if((int)$review['document_type']!==$declared['document_type']||($snapshot['document_type']??null)!==$declared['document_type']||(($review['sale_on']??null)!==$declared['issue_on']&&$guide===null))fail('Esta etapa solo admite documentos originales emitidos en fecha de venta, con el mismo tipo.',409);
    if($guide!==null&&(!in_array($declared['document_type'],[33,34],true)||$guide['sale_on']!==$review['sale_on']||$declared['issue_on']<$guide['issue_on']||substr($declared['issue_on'],0,7)!==substr($guide['issue_on'],0,7)))fail('Fecha de factura y guía no coinciden con el período admitido.',409);
    $calc=$review['calculation'];$detail=$review['line_calculation']??null;
    if($calc['status']!=='reconciled'||!$detail||!$detail['complete']||$calc['issues']||$detail['issues'])fail('Se requiere revisión tributaria conciliada y vigente.',409);
    $issuer=titoCommercialRut($snapshot['issuer']['rut']??null);
    $receipt=in_array($declared['document_type'],[39,41],true);
    if($receipt){
        $recipient=dteReceiptRecipient($snapshot['recipient']??[],$calc['commercial_total_clp'],$rate,$declared['issue_on'])['RUTRecep'];
    }else{$recipient=titoCommercialRut($snapshot['recipient']['rut']??null);}
    if($issuer!==$declared['issuer_rut']||$recipient!==$declared['recipient_rut'])fail('Emisor o receptor no coincide con la venta original.',409);
    foreach(['net_clp','exempt_clp','vat_clp','total_clp'] as $k)if($declared[$k]!==$calc[$k])fail('Los importes del documento no coinciden con la revisión de la venta.',409);
    if($declared['total_clp']!==$calc['commercial_total_clp']||$declared['total_clp']!==$snapshot['commercial_total_clp'])fail('Total original no coincide con venta.',409);
    $by=[];foreach($snapshot['lines'] as $l)$by[(int)$l['sale_item_id']]=$l;
    $lines=[];foreach($review['lines'] as $l){
        $id=(int)$l['sale_item_id'];$s=$by[$id]??null;
        if(!$s||(int)$l['product_id']!==(int)$s['product_id']||(string)$l['quantity']!==(string)$s['quantity']||(int)$l['commercial_clp']!==(int)$s['subtotal_clp']||!isset($l['tax_detail']))fail('Detalle fiscal no corresponde al detalle comercial.',409);
        $lines[]=['sale_item_id'=>$id,'product_id'=>(int)$s['product_id'],'product_name'=>$s['product_name'],'sku'=>$s['sku'],'quantity'=>(string)$s['quantity'],'unit_price_clp'=>(int)$s['unit_price_clp'],'subtotal_clp'=>(int)$s['subtotal_clp'],'serial_numbers'=>$s['serial_numbers'],'treatment'=>$l['treatment'],'policy_id'=>$l['policy_id'],'tax_detail'=>$l['tax_detail']];
        unset($by[$id]);
    }
    if(!$lines||$by)fail('Detalle original incompleto.',409);
    return ['version'=>1,'environment'=>'production','source'=>'external_manual','verification_status'=>'pending_verification','declared'=>$declared,'sale_id'=>(int)$snapshot['sale_id'],'issuer'=>$snapshot['issuer'],'recipient'=>$snapshot['recipient'],'payment'=>$snapshot['payment'],'commercial_reference'=>$snapshot['commercial_reference']??null,'card_evidence'=>$snapshot['card_evidence']??null,'receipt_uf_reference'=>$rate?['id'=>(int)$rate['id'],'rate_on'=>$rate['rate_on'],'clp_per_uf'=>$rate['clp_per_uf']]:null,'lines'=>$lines,'calculation'=>$calc,'line_calculation'=>$detail];
}
/** Import only an already issued Chilean invoice (33/34); never emit a DTE. */
function dteOriginalXmlDeclared(string $raw):array{
    if($raw===''||strlen($raw)>524288||str_contains($raw,"\0")||preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i',$raw))fail('XML inválido o con entidades no permitidas.',422);
    if(!class_exists(DOMDocument::class))fail('Se requiere extensión PHP DOM.',503);
    $doc=new DOMDocument();$doc->resolveExternals=false;$doc->substituteEntities=false;$doc->validateOnParse=false;
    $prev=libxml_use_internal_errors(true);try{$ok=$doc->loadXML($raw,LIBXML_NONET);}finally{libxml_clear_errors();libxml_use_internal_errors($prev);}
    if(!$ok||$doc->doctype!==null)fail('XML no reconocido.',422);
    $xp=new DOMXPath($doc);$xp->registerNamespace('s','http://www.sii.cl/SiiDte');
    $nodes=$xp->query('//s:DTE/s:Documento');if(!$nodes||$nodes->length!==1)fail('Carga exactamente una factura DTE del SII.',422);
    $node=$nodes->item(0);
    $get=static function(string $path,bool $required=true)use($xp,$node):?string{
        $q=$xp->query('./'.implode('/',array_map(static fn($v)=>'s:'.$v,explode('/',$path))),$node);
        if(!$q||$q->length>1||($required&&$q->length!==1))fail('Campo XML faltante o ambiguo: '.$path,422);
        return $q->length?trim($q->item(0)->textContent):null;
    };
    $h='Encabezado/';$type=$get($h.'IdDoc/TipoDTE');$folio=$get($h.'IdDoc/Folio');
    if(!in_array($type,['33','34'],true)||!preg_match('/^[1-9][0-9]{0,9}$/D',$folio))fail('Solo facturas 33/34 con folio válido.',422);
    $extra=$xp->query('./s:Encabezado/s:OtraMoneda | ./s:Encabezado/s:IdDoc/s:MntBruto | ./s:Encabezado/s:IdDoc/s:IndMntNeto | ./s:Encabezado/s:Totales/s:ImptoReten',$node);
    if(!$extra||$extra->length)fail('Factura con otra moneda, base bruta o impuestos adicionales: usa revisión manual.',409);
    $lines=$xp->query('./s:Detalle',$node);if(!$lines||$lines->length<1||$lines->length>80)fail('Se admiten 1 a 80 líneas por factura.',422);
    $lineExtra=$xp->query('./s:Detalle/s:CodImpAdic | ./s:Detalle/s:OtrMnda | ./s:Detalle/s:SubDscto | ./s:Detalle/s:SubRecargo',$node);
    if(!$lineExtra||$lineExtra->length)fail('Impuestos adicionales, otra moneda o ajustes especiales de línea requieren revisión manual.',409);
    if($type==='33'&&$get($h.'Totales/TasaIVA')!=='19')fail('La tasa IVA de esta factura no corresponde al caso simple.',409);
    return dteOriginalDeclared(['document_type'=>(int)$type,'folio'=>(int)$folio,'issue_on'=>$get($h.'IdDoc/FchEmis'),'issuer_rut'=>$get($h.'Emisor/RUTEmisor'),'recipient_rut'=>$get($h.'Receptor/RUTRecep'),'net_clp'=>receiptXmlMoney($get($h.'Totales/MntNeto',false)??'0'),'exempt_clp'=>receiptXmlMoney($get($h.'Totales/MntExe',false)??'0'),'vat_clp'=>receiptXmlMoney($get($h.'Totales/IVA',false)??'0'),'total_clp'=>receiptXmlMoney($get($h.'Totales/MntTotal')),'evidence_reference'=>'XML SHA-256: '.hash('sha256',$raw),'confirmed_real'=>true,'confirmed_lines'=>true]);
}
function dteOriginalXmlMatch(string $raw,array $declared,array $snapshot,array $fresh):array{
    $original=dteOriginalMatch($declared,$snapshot,$fresh,null);
    // Reuse exact XML comparison used by existing DTE reconciliation without contacting provider.
    $items=[];
    foreach($fresh['lines'] as $l){
        $t=$l['treatment'];$tax=$l['tax_detail'];
        if(!in_array($t,['vat19','exempt','non_taxable'],true))fail('Clasificación tributaria no compatible.',409);
        $amount=$t==='vat19'?(int)$tax['net_clp']:(int)$tax['exempt_clp']+(int)$tax['non_taxable_clp'];
        $u=dteProviderUnit($amount,(string)$l['quantity']);
        $item=['NroLinDet'=>count($items)+1,'NmbItem'=>dteProviderText($l['product_name'],'nombre de producto',80),'QtyItem'=>$u['quantity'],'PrcItem'=>$u['price'],'MontoItem'=>$amount];if($t!=='vat19')$item['IndExe']=1;$items[]=$item;
    }
    $payload=['dte'=>['Encabezado'=>['IdDoc'=>dteInvoicePayment($snapshot['payment'],$declared['total_clp'],$declared['issue_on']),'Totales'=>['MntNeto'=>$declared['net_clp'],'MntExe'=>$declared['exempt_clp'],'IVA'=>$declared['vat_clp'],'MntTotal'=>$declared['total_clp']]],'Detalle'=>$items]];
    dteReconcileXml($raw,$declared,$payload);
    // Keep original bytes and SHA in existing MEDIUMTEXT snapshot; source enum unchanged.
    $original['external_xml']=['sha256'=>hash('sha256',$raw),'byte_size'=>strlen($raw),'base64'=>base64_encode($raw),'signature_verified'=>false,'sii_status_verified'=>false];
    return $original;
}
function registerDteOriginalRoutes(RouteCollectorProxy $group):void{
    $group->post('/dte/documents/{id:[0-9]+}/external-xml-preview',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['xml_base64','review_id']))fail('Campos no permitidos.',422);
        $reviewId=originId($b['review_id']??null,'review_id');if(!$reviewId)fail('Selecciona revisión tributaria.',422);
        $raw=receiptXmlDecode($b['xml_base64']??null);$declared=dteOriginalXmlDeclared($raw);$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);$fresh=dteTaxReviewData($db,$biz,$id);
            $saved=dteOne($db,'SELECT id,result_status,result_json FROM dte_tax_reviews WHERE business_id=? AND document_id=? ORDER BY id DESC LIMIT 1',[$biz,$id]);
            if(!$saved||(int)$saved['id']!==$reviewId||$saved['result_status']!=='reconciled'||dteProviderReviewContent($fresh)!==dteProviderReviewContent(json_decode($saved['result_json'],true,64,JSON_THROW_ON_ERROR)))fail('Actualiza la revisión tributaria.',409);
            $draft=dteOne($db,'SELECT sale_id,snapshot_json FROM dte_documents WHERE business_id=? AND id=?',[$biz,$id]);dteGuideInvoiceGuard($db,$biz,(int)$draft['sale_id']);
            $original=dteOriginalXmlMatch($raw,$declared,json_decode($draft['snapshot_json'],true,64,JSON_THROW_ON_ERROR),$fresh);
            $db->rollBack();return respond($response->withHeader('Cache-Control','private, no-store'),['preview_only'=>true,'declared'=>$declared,'xml_sha256'=>$original['external_xml']['sha256'],'lines'=>$original['lines'],'verification_status'=>'pending_verification']);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/dte/originals',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();if(!dteOriginalReady($db))return respond($response,['enabled'=>false,'rows'=>[],'more'=>false]);
        $p=$request->getQueryParams();$page=filter_var($p['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        $sale=isset($p['sale_id'])?filter_var($p['sale_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):null;
        if($page===false||$sale===false)fail('Filtro inválido.',422);
        $sql='SELECT id,sale_id,draft_id,document_type,folio,issue_on,issuer_rut,recipient_rut,total_clp,source,verification_status,created_at FROM dte_original_documents WHERE business_id=?';$params=[$biz];
        if($sale!==null){$sql.=' AND sale_id=?';$params[]=$sale;}
        $s=$db->prepare($sql.' ORDER BY id DESC LIMIT 26 OFFSET '.(($page-1)*25));$s->execute($params);$rows=$s->fetchAll();$s->closeCursor();$visible=array_slice($rows,0,25);foreach($visible as &$row)$row['latest_verification']=dteVerificationLatest($db,$biz,(int)$row['id']);unset($row);return respond($response,['enabled'=>true,'rows'=>$visible,'more'=>count($rows)>25]);
    });
    $group->get('/dte/originals/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();if(!dteOriginalReady($db))fail('Instala SQL 052.',503);
        $r=dteOne($db,'SELECT id,sale_id,draft_id,review_id,original_json,original_sha256,verification_status,created_at FROM dte_original_documents WHERE business_id=? AND id=?',[$biz,(int)$args['id']]);if(!$r)fail('Original no encontrado.',404);
        if(!hash_equals($r['original_sha256'],hash('sha256',$r['original_json'])))fail('Huella de original inconsistente.',409);
        $r['original']=json_decode($r['original_json'],true,64,JSON_THROW_ON_ERROR);unset($r['original_json']);$r['latest_verification']=dteVerificationLatest($db,$biz,(int)$r['id']);return respond($response->withHeader('Cache-Control','private, no-store'),['document'=>$r]);
    });
    $group->post('/dte/documents/{id:[0-9]+}/register-original',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','review_id','document_type','folio','issue_on','issuer_rut','recipient_rut','net_clp','exempt_clp','vat_clp','total_clp','evidence_reference','confirmed_real','confirmed_lines','xml_base64']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$reviewId=originId($b['review_id']??null,'review_id');if(!$reviewId)fail('Selecciona revisión tributaria.',422);
        $raw=null;
        if(array_key_exists('xml_base64',$b)){
            if(array_diff(array_keys($b),['request_id','review_id','confirmed_real','confirmed_lines','xml_base64']))fail('La carga XML no admite datos manuales adicionales.',422);
            if(($b['confirmed_real']??false)!==true||($b['confirmed_lines']??false)!==true)fail('Confirma documento real y revisión de líneas.',422);
            $raw=receiptXmlDecode($b['xml_base64']);$declared=dteOriginalXmlDeclared($raw);
        }else{$declared=dteOriginalDeclared($b);}
        $hash=dteSandboxHash([$uid,$id,$reviewId,$declared]);$db=db();if(!dteOriginalReady($db))fail('Instala SQL 052.',503);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_original_documents WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'original_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $draft=dteOne($db,'SELECT sale_id,status,snapshot_json FROM dte_documents WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);if(!$draft||$draft['status']!=='draft')fail('Borrador activo no encontrado.',404);
            $sale=(int)$draft['sale_id'];dteOriginalGuard($db,$biz,$sale);dteGuideInvoiceGuard($db,$biz,$sale);
            // Revalidación de venta, clasificación, devolución, evidencia tarjeta y configuración.
            $fresh=dteTaxReviewData($db,$biz,$id);
            $saved=dteOne($db,'SELECT id,result_status,result_json FROM dte_tax_reviews WHERE business_id=? AND document_id=? ORDER BY id DESC LIMIT 1',[$biz,$id]);
            if(!$saved||(int)$saved['id']!==$reviewId||$saved['result_status']!=='reconciled'||dteProviderReviewContent($fresh)!==dteProviderReviewContent(json_decode($saved['result_json'],true,64,JSON_THROW_ON_ERROR)))fail('Revisión tributaria cambió. Calcula y registra nuevamente.',409);
            $snapshot=json_decode($draft['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            $rate=in_array($declared['document_type'],[39,41],true)?titoCurrencyRate($db,$biz,$declared['issue_on']):null;
            // No permitir folios externos ya vinculados por el módulo tarjeta a otra venta.
            if(dteOne($db,'SELECT id FROM dte_card_sale_evidence WHERE business_id=? AND document_type=? AND external_folio=? AND sale_id<>? LIMIT 1',[$biz,$declared['document_type'],(string)$declared['folio'],$sale]))fail('Folio ya registrado en otro comprobante.',409);
            $original=$raw===null?dteOriginalMatch($declared,$snapshot,$fresh,$rate):dteOriginalXmlMatch($raw,$declared,$snapshot,$fresh);$json=dteSandboxJson($original);
            $st=$db->prepare('INSERT INTO dte_original_documents(business_id,sale_id,draft_id,review_id,issuer_rut,recipient_rut,document_type,folio,issue_on,net_clp,exempt_clp,vat_clp,total_clp,original_json,original_sha256,evidence_reference,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([$biz,$sale,$id,$reviewId,$declared['issuer_rut'],$declared['recipient_rut'],$declared['document_type'],$declared['folio'],$declared['issue_on'],$declared['net_clp'],$declared['exempt_clp'],$declared['vat_clp'],$declared['total_clp'],$json,hash('sha256',$json),$declared['evidence_reference'],$uid,$rid,$hash]);$oid=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'original_id'=>$oid],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Original, folio fiscal o solicitud ya registrado.',409);throw $e;}
    });
}
