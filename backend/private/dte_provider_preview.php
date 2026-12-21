<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// PREVISUALIZACIÓN LOCAL. No contiene cliente HTTP ni ejecuta emisión.
function dteProviderText(mixed $raw,string $label,int $max):string{
    if(!is_string($raw)||trim($raw)===''||mb_strlen(trim($raw))>$max||preg_match('/[\x00-\x1f\x7f]/u',$raw))fail('Completa o revisa '.$label.' (máximo '.$max.' caracteres).',422);
    return trim($raw);
}
function dteProviderUnit(int $amount,string $quantity):array{
    // División decimal exacta: no ajustar un precio para forzar coincidencia.
    // Cantidad comercial hasta tres decimales; precio hasta seis.
    if(!preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D',$quantity)||$amount<=0||$amount>1000000000000)fail('Cantidad o monto fiscal no admitido en esta vista previa.',422);
    $parts=explode('.',$quantity);$q=(int)($parts[0].str_pad($parts[1]??'',3,'0'));
    if($q<=0)fail('Cantidad fiscal debe ser positiva.',422);
    $num=$amount*1000;$whole=intdiv($num,$q);$rem=$num%$q;$fraction='';
    for($i=0;$i<6&&$rem;$i++){$rem*=10;$fraction.=(string)intdiv($rem,$q);$rem%=$q;}
    if($rem||$whole>999999999999)fail('Precio unitario fiscal no representable exactamente con hasta seis decimales. Requiere revisión de redondeo.',409);
    $s=(string)$whole.($fraction!==''?'.'.$fraction:'');
    // Guardar como número JSON solo si no pierde cifras significativas.
    if(strlen(ltrim(str_replace('.','',$s),'0'))>15)fail('Precio unitario supera precisión del piloto.',409);
    return ['quantity'=>$q%1000===0?intdiv($q,1000):$q/1000,'price'=>$fraction===''?$whole:(float)$s];
}
function dteProviderReviewContent(array $data):array{
    unset($data['expected_review_id'],$data['preview_hash']);return $data;
}
/** Preview boleta: detalle bruto; no aplica IndMntNeto. Medio de pago real.
 * Para anonimato se exige UF de la fecha y se coteja el umbral sin float. */
function dteReceiptRecipient(array $r,int $total,?array $rate,string $day):array{
    $rut=titoCommercialRut($r['rut']??null);
    if($rut==='66666666-6')$rut=null;
    if(!$rut){
        if(!$rate||($rate['rate_on']??null)!==$day)fail('Sin UF registrada para la fecha: identifica al comprador con RUT y nombre, o registra la UF antes de preparar una boleta anónima.',409);
        $cents=titoCurrencyScaled((string)$rate['clp_per_uf'],2,10);
        if($cents<=0||$total*100>135*$cents)fail('Boleta superior a 135 UF: requiere RUT y nombre reales del comprador.',422);
        if(isset($r['client_id']))fail('Cliente registrado sin RUT válido: completa su ficha antes de preparar boleta.',422);
        return ['RUTRecep'=>'66666666-6','RznSocRecep'=>'Consumidor final'];
    }
    if(titoCommercialRut($r['sale_rut_snapshot']??null)!==$rut)fail('Confirma identidad histórica del comprador antes de preparar boleta.',409);
    return ['RUTRecep'=>$rut,'RznSocRecep'=>dteProviderText($r['name']??null,'nombre receptor',100)];
}
function dteProviderReceipt(array $snapshot,array $review,string $issueDay,?array $rate):array{
    if(isset($snapshot['payment']['mixed_review']))fail('Pago mixto: borrador exclusivamente interno, sin preparación de envío.',409);
    $type=(int)$review['document_type'];$calc=$review['calculation'];
    $method=$snapshot['payment']['commercial_method']??null;
    $paymentCodes=['efectivo'=>1,'tarjeta'=>2,'transferencia'=>3];
    if(($snapshot['payment']['credit_account_id']??null)!==null||!isset($paymentCodes[$method]))fail('Boleta: solo venta al contado de pago único en esta etapa.',409);
    if($method==='tarjeta'){
        $ev=$snapshot['card_evidence']??null;
        if(!$ev||($ev['document_route']??null)!=='tito'||(int)($ev['document_type']??0)!==$type||(int)($ev['amount_clp']??0)!==$calc['commercial_total_clp'])fail('Boleta tarjeta requiere comprobante registrado y ruta Tito; no duplicar voucher/boleta externa.',409);
    }
    $e=$snapshot['issuer'];$r=$snapshot['recipient']??[];
    if(!titoCommercialRut($e['rut']??null))fail('RUT emisor inválido.',422);
    $issuer=['RUTEmisor'=>$e['rut'],'RznSocEmisor'=>dteProviderText($e['legal_name'],'razón social emisor',100),'GiroEmisor'=>dteProviderText($e['business_activity'],'giro emisor',80),'DirOrigen'=>dteProviderText($e['address'],'dirección emisor',70),'CmnaOrigen'=>dteProviderText($e['commune'],'comuna emisor',20)];
    $recipient=dteReceiptRecipient($r,$calc['commercial_total_clp'],$rate,$issueDay);
    $items=[];$taxableGross=0;$free=0;
    if(!$review['lines']||count($review['lines'])>80)fail('Cantidad de líneas no admitida.',422);
    foreach($review['lines'] as $l){
        $t=$l['treatment'];$tax=$l['tax_detail'];
        if(!in_array($t,['vat19','exempt','non_taxable'],true)||($type===41&&$t==='vat19'))fail('Clasificación no compatible con boleta.',409);
        $amount=(int)$tax['total_clp'];
        $u=dteProviderUnit($amount,(string)$l['quantity']);
        $item=['NroLinDet'=>count($items)+1];if($t!=='vat19')$item['IndExe']=1;
        $item+=['NmbItem'=>dteProviderText($l['product_name'],'nombre de producto',80),'QtyItem'=>$u['quantity'],'PrcItem'=>$u['price'],'MontoItem'=>$amount];
        $items[]=$item;if($t==='vat19')$taxableGross+=$amount;else $free+=$amount;
    }
    if($taxableGross!==$calc['net_clp']+$calc['vat_clp']||$free!==$calc['exempt_clp']||$taxableGross+$free!==$calc['commercial_total_clp'])fail('Detalle bruto de boleta no coincide con revisión.',409);
    $totals=[];if($type===39){$totals['MntNeto']=$calc['net_clp'];if($free)$totals['MntExe']=$free;$totals['IVA']=$calc['vat_clp'];}else{$totals['MntExe']=$free;}
    $totals['MntTotal']=$calc['commercial_total_clp'];
    return ['response'=>['FOLIO','XML','PDF'],'dte'=>['Encabezado'=>['IdDoc'=>['TipoDTE'=>$type,'Folio'=>0,'FchEmis'=>$issueDay,'IndServicio'=>3,'MedioPago'=>$paymentCodes[$method]],'Emisor'=>$issuer,'Receptor'=>$recipient,'Totales'=>$totals],'Detalle'=>$items]];
}
function dteInvoicePayment(array $payment,int $total,string $issueDay):array{
    if(isset($payment['mixed_review']))fail('Pago mixto: borrador exclusivamente interno, sin preparación de envío.',409);
    $account=$payment['credit_account_id']??null;$method=$payment['commercial_method']??null;
    if($account===null){
        if(!in_array($method,['efectivo','transferencia','tarjeta'],true))fail('Forma de pago al contado no admitida.',409);
        return ['FmaPago'=>1];
    }
    $ref=$payment['credit_reference']??null;
    if(!$ref||$method!=='otro'||(int)$ref['account_id']!==(int)$account||$ref['mode']!=='CLP_FIXED'||$ref['unpaid_at_preview']!==true||(int)$ref['original_total_clp']!==$total)fail('Factura a crédito sin respaldo de cuenta fija e íntegramente pendiente.',409);
    $due=titoCreditDate($ref['due_date']??null);
    if(!$due||$due!==($payment['due_date']??null)||$due<=$issueDay||$due>'2050-12-31')fail('Fecha de vencimiento de factura inválida.',422);
    return ['FmaPago'=>2,'FchVenc'=>$due];
}
function dteProviderPayload(array $snapshot,array $review,string $issueDay,?array $rate=null,?array $guide=null):array{
    if(isset($snapshot['payment']['mixed_review']))fail('Pago mixto: borrador exclusivamente interno, sin preparación de envío.',409);
    $type=(int)$review['document_type'];$calc=$review['calculation'];$detail=$review['line_calculation']??null;
    if(!in_array($type,[33,34,39,41],true))fail('Tipo DTE no admitido.',422);
    if($calc['status']!=='reconciled'||!$detail||!$detail['complete']||$calc['issues']||$detail['issues'])fail('Registra una revisión tributaria conciliada con detalle por producto.',409);
    if($guide!==null&&(!in_array($type,[33,34],true)||$guide['sale_on']!==$review['sale_on']||$issueDay<$guide['issue_on']||substr($issueDay,0,7)!==substr($guide['issue_on'],0,7)||$guide['folio']<=0))fail('Referencia de guía inválida.',409);
    if($issueDay!==$review['sale_on']&&$guide===null)fail('Esta primera versión prepara documentos de ventas del día. Las fechas de emisión posteriores requieren revisión específica.',409);
    if(in_array($type,[39,41],true))return dteProviderReceipt($snapshot,$review,$issueDay,$rate);
    $e=$snapshot['issuer'];$r=$snapshot['recipient']??[];
    if(!titoCommercialRut($e['rut']??null)||!titoCommercialRut($r['rut']??null))fail('RUT de emisor o receptor inválido.',422);
    if(!preg_match('/^\d{6}$/D',(string)($e['activity_code']??'')))fail('Código de actividad inválido.',422);
    $issuer=['RUTEmisor'=>$e['rut'],'RznSoc'=>dteProviderText($e['legal_name'],'razón social emisor',100),'GiroEmis'=>dteProviderText($e['business_activity'],'giro emisor',80),'Acteco'=>(int)$e['activity_code'],'DirOrigen'=>dteProviderText($e['address'],'dirección emisor',70),'CmnaOrigen'=>dteProviderText($e['commune'],'comuna emisor',20)];
    $contact=dteProviderText($r['billing_email']??null,'correo de facturación del receptor',80);
    if(!filter_var($contact,FILTER_VALIDATE_EMAIL))fail('Correo de facturación del receptor inválido.',422);
    $recipient=['RUTRecep'=>$r['rut'],'RznSocRecep'=>dteProviderText($r['name']??null,'razón social receptor',100),'GiroRecep'=>dteProviderText($r['business_activity']??null,'giro receptor',40),'Contacto'=>$contact,'DirRecep'=>dteProviderText($r['address']??null,'dirección receptor',70),'CmnaRecep'=>dteProviderText($r['commune']??null,'comuna receptor',20)];
    $payment=dteInvoicePayment($snapshot['payment'],$calc['commercial_total_clp'],$issueDay);
    $items=[];$net=0;$free=0;
    if(!$review['lines']||count($review['lines'])>80)fail('Cantidad de líneas no admitida.',422);
    foreach($review['lines'] as $l){
        $t=$l['treatment'];$tax=$l['tax_detail'];
        if(!in_array($t,['vat19','exempt','non_taxable'],true)||($type===34&&$t==='vat19'))fail('Clasificación no compatible con factura.',409);
        $amount=$t==='vat19'?(int)$tax['net_clp']:(int)$tax['exempt_clp']+(int)$tax['non_taxable_clp'];
        $u=dteProviderUnit($amount,(string)$l['quantity']);
        $item=['NroLinDet'=>count($items)+1];if($t!=='vat19')$item['IndExe']=1;
        $item+=['NmbItem'=>dteProviderText($l['product_name'],'nombre de producto',80),'QtyItem'=>$u['quantity'],'PrcItem'=>$u['price'],'MontoItem'=>$amount];
        $items[]=$item;if($t==='vat19')$net+=$amount;else $free+=$amount;
    }
    if($net!==$calc['net_clp']||$free!==$calc['exempt_clp']||$net+$free+$calc['vat_clp']!==$calc['commercial_total_clp'])fail('Detalle fiscal no coincide con la revisión.',409);
    $totals=[];if($type===33){$totals['MntNeto']=$net;if($free)$totals['MntExe']=$free;$totals['TasaIVA']=19;$totals['IVA']=$calc['vat_clp'];}else{$totals['MntExe']=$free;}
    $totals['MntTotal']=$calc['commercial_total_clp'];
    $payload=['response'=>['FOLIO','XML','PDF'],'dte'=>['Encabezado'=>['IdDoc'=>['TipoDTE'=>$type,'Folio'=>0,'FchEmis'=>$issueDay]+$payment,'Emisor'=>$issuer,'Receptor'=>$recipient,'Totales'=>$totals],'Detalle'=>$items]];
    if($guide!==null)$payload['dte']['Referencia']=[['NroLinRef'=>1,'TpoDocRef'=>'52','FolioRef'=>(string)$guide['folio'],'FchRef'=>$guide['issue_on']]];
    return $payload;
}
function registerDteProviderPreviewRoutes(RouteCollectorProxy $group):void{
    $group->post('/dte/documents/{id:[0-9]+}/provider-preview',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$b=requestBody($request);
        if($b!==[])fail('Vista previa sin parámetros externos.',422);
        $db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);
            $fresh=dteTaxReviewData($db,$biz,$id);
            $saved=dteOne($db,'SELECT id,result_status,result_json FROM dte_tax_reviews WHERE business_id=? AND document_id=? ORDER BY id DESC LIMIT 1',[$biz,$id]);
            if(!$saved||$saved['result_status']!=='reconciled')fail('Registra primero la revisión tributaria conciliada.',409);
            $historical=json_decode($saved['result_json'],true,64,JSON_THROW_ON_ERROR);
            if(dteProviderReviewContent($fresh)!==dteProviderReviewContent($historical))fail('Cambió la revisión o falta el detalle vigente. Calcula y registra una nueva revisión.',409);
            $r=dteOne($db,'SELECT snapshot_json FROM dte_documents WHERE business_id=? AND id=?',[$biz,$id]);
            $snapshot=json_decode($r['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            $day=quoteToday();$isReceipt=in_array((int)$fresh['document_type'],[39,41],true);
            $rate=$isReceipt?titoCurrencyRate($db,$biz,$day):null;
            $built=dteInvoicePayloadForSale($db,$biz,$snapshot,$fresh,$day,$rate);$payload=$built['payload'];
            $hash=hash('sha256',json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
            $db->rollBack();
            return respond($response,['document_id'=>$id,'review_id'=>(int)$saved['id'],'environment'=>'local_preview','transmission_enabled'=>false,'payload_sha256'=>$hash,'payload'=>$payload,'guide_reference'=>$built['guide'],'receipt_uf_reference'=>$rate?['id'=>(int)$rate['id'],'date'=>$rate['rate_on'],'clp_per_uf'=>$rate['clp_per_uf']]:null,'warnings'=>['No es un documento tributario. No se realizó ninguna petición a OpenFactura.','Contiene datos reales de la empresa y cliente; no copiar a servicios externos.','El emisor de sandbox debe ser el autorizado para la clave de desarrollo. No enviar este JSON directamente.','Validar el contrato, descuentos, redondeos y condiciones tributarias antes de activar la emisión.']]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
