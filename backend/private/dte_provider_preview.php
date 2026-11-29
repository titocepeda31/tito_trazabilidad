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
    if($rem||$whole>999999999999)fail('Precio unitario neto no representable exactamente con hasta seis decimales. Requiere revisión de redondeo.',409);
    $s=(string)$whole.($fraction!==''?'.'.$fraction:'');
    // Guardar como número JSON solo si no pierde cifras significativas.
    if(strlen(ltrim(str_replace('.','',$s),'0'))>15)fail('Precio unitario supera precisión del piloto.',409);
    return ['quantity'=>$q%1000===0?intdiv($q,1000):$q/1000,'price'=>$fraction===''?$whole:(float)$s];
}
function dteProviderReviewContent(array $data):array{
    unset($data['expected_review_id'],$data['preview_hash']);return $data;
}
function dteProviderPayload(array $snapshot,array $review,string $issueDay):array{
    $type=(int)$review['document_type'];$calc=$review['calculation'];$detail=$review['line_calculation']??null;
    if(!in_array($type,[33,34],true))fail('Esta etapa prepara facturas 33 y 34. Boletas requieren validación específica.',422);
    if($calc['status']!=='reconciled'||!$detail||!$detail['complete']||$calc['issues']||$detail['issues'])fail('Registra una revisión tributaria conciliada con detalle por producto.',409);
    if($issueDay!==$review['sale_on'])fail('Esta primera versión prepara facturas de ventas del día. Las fechas de emisión posteriores requieren revisión específica.',409);
    $e=$snapshot['issuer'];$r=$snapshot['recipient']??[];
    if(!titoCommercialRut($e['rut']??null)||!titoCommercialRut($r['rut']??null))fail('RUT de emisor o receptor inválido.',422);
    if(!preg_match('/^\d{6}$/D',(string)($e['activity_code']??'')))fail('Código de actividad inválido.',422);
    $issuer=['RUTEmisor'=>$e['rut'],'RznSoc'=>dteProviderText($e['legal_name'],'razón social emisor',100),'GiroEmis'=>dteProviderText($e['business_activity'],'giro emisor',80),'Acteco'=>(int)$e['activity_code'],'DirOrigen'=>dteProviderText($e['address'],'dirección emisor',70),'CmnaOrigen'=>dteProviderText($e['commune'],'comuna emisor',20)];
    $contact=dteProviderText($r['billing_email']??null,'correo de facturación del receptor',80);
    if(!filter_var($contact,FILTER_VALIDATE_EMAIL))fail('Correo de facturación del receptor inválido.',422);
    $recipient=['RUTRecep'=>$r['rut'],'RznSocRecep'=>dteProviderText($r['name']??null,'razón social receptor',100),'GiroRecep'=>dteProviderText($r['business_activity']??null,'giro receptor',40),'Contacto'=>$contact,'DirRecep'=>dteProviderText($r['address']??null,'dirección receptor',70),'CmnaRecep'=>dteProviderText($r['commune']??null,'comuna receptor',20)];
    // Por ahora solo ventas al contado: crédito, anticipos y vencimientos requieren su propio contrato.
    if(($snapshot['payment']['credit_account_id']??null)!==null||!in_array($snapshot['payment']['commercial_method']??null,['efectivo','transferencia','tarjeta'],true))fail('Vista previa inicial solo para ventas al contado; crédito/anticipos pendientes.',409);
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
    return ['response'=>['FOLIO','XML','PDF'],'dte'=>['Encabezado'=>['IdDoc'=>['TipoDTE'=>$type,'Folio'=>0,'FchEmis'=>$issueDay,'FmaPago'=>1],'Emisor'=>$issuer,'Receptor'=>$recipient,'Totales'=>$totals],'Detalle'=>$items]];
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
            $payload=dteProviderPayload($snapshot,$fresh,quoteToday());
            $hash=hash('sha256',json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
            $db->rollBack();
            return respond($response,['document_id'=>$id,'review_id'=>(int)$saved['id'],'environment'=>'local_preview','transmission_enabled'=>false,'payload_sha256'=>$hash,'payload'=>$payload,'warnings'=>['No es un documento tributario. No se realizó ninguna petición a OpenFactura.','Contiene datos reales de la empresa y cliente; no copiar a servicios externos.','El emisor de sandbox debe ser el autorizado para la clave de desarrollo. No enviar este JSON directamente.','Validar el contrato, descuentos, redondeos y condiciones tributarias antes de activar la emisión.']]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
