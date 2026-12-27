<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function receiptXmlReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('receipt_xml_sources','receipt_supplier_codes')");
    $ok=(int)$s->fetchColumn()===2;$s->closeCursor();return $ok;
}
function receiptXmlDecode(mixed $b):string{
    if(!is_string($b)||strlen($b)>699052)fail('XML supera 512 KiB o no es válido.',422);
    $raw=base64_decode($b,true);
    if($raw===false||$raw===''||strlen($raw)>524288||base64_encode($raw)!==$b||str_contains($raw,"\0")||preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i',$raw))fail('XML inválido o con entidades no permitidas.',422);
    return $raw;
}
function receiptXmlMoney(?string $v):int{
    if($v===null||!preg_match('/^[0-9]{1,12}$/D',$v))fail('Monto CLP XML no compatible.',422);
    return (int)$v;
}
function receiptXmlParse(string $raw):array{
    if(!class_exists(DOMDocument::class))fail('Se requiere extensión PHP DOM.',503);
    $doc=new DOMDocument();$doc->resolveExternals=false;$doc->substituteEntities=false;$doc->validateOnParse=false;
    $prev=libxml_use_internal_errors(true);try{$ok=$doc->loadXML($raw,LIBXML_NONET);}finally{libxml_clear_errors();libxml_use_internal_errors($prev);}
    if(!$ok||$doc->doctype!==null)fail('No se pudo leer el XML.',422);
    $xp=new DOMXPath($doc);$xp->registerNamespace('s','http://www.sii.cl/SiiDte');
    $nodes=$xp->query('//s:DTE/s:Documento');if(!$nodes||$nodes->length!==1)fail('Carga un XML que contenga exactamente una factura DTE del SII.',422);
    $n=$nodes->item(0);
    $get=static function(DOMNode $node,string $path,bool $required=true)use($xp):?string{
        $q=$xp->query('./'.implode('/',array_map(static fn($k)=>'s:'.$k,explode('/',$path))),$node);
        if(!$q||$q->length>1||($required&&$q->length!==1))fail('Campo XML faltante o ambiguo: '.$path,422);
        if(!$q->length)return null;
        $v=trim($q->item(0)->textContent);if($v===''||mb_strlen($v)>2000)fail('Campo XML inválido: '.$path,422);return $v;
    };
    $h='Encabezado/';$type=$get($n,$h.'IdDoc/TipoDTE');$folio=$get($n,$h.'IdDoc/Folio');$day=$get($n,$h.'IdDoc/FchEmis');
    if(!in_array($type,['33','34'],true)||!preg_match('/^[1-9][0-9]{0,9}$/D',$folio)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$day,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1]))fail('Solo facturas nacionales 33/34 con folio y fecha válidos.',422);
    $issuer=titoCommercialRut($get($n,$h.'Emisor/RUTEmisor'));$recipient=titoCommercialRut($get($n,$h.'Receptor/RUTRecep'));
    if(!$issuer||!$recipient||$issuer===$recipient)fail('RUT emisor/receptor inválidos.',422);
    $net=receiptXmlMoney($get($n,$h.'Totales/MntNeto',false)??'0');$free=receiptXmlMoney($get($n,$h.'Totales/MntExe',false)??'0');$vat=receiptXmlMoney($get($n,$h.'Totales/IVA',false)??'0');$total=receiptXmlMoney($get($n,$h.'Totales/MntTotal'));
    $blockers=[];
    if($net+$free+$vat!==$total||($type==='34'&&($net||$vat))||($net&&intdiv($net*19+50,100)!==$vat)||(!$net&&$vat))$blockers[]='Totales o impuestos fuera del caso simple compatible.';
    if($xp->query('./s:DscRcgGlobal | ./s:Encabezado/s:Totales/s:ImptoReten | ./s:Encabezado/s:OtraMoneda | ./s:Encabezado/s:IdDoc/s:IndMntNeto | ./s:Encabezado/s:IdDoc/s:MntBruto',$n)->length)$blockers[]='Descuentos globales, impuestos adicionales u otra base de precios requieren revisión manual.';
    $refs=$xp->query('./s:Referencia',$n);foreach($refs as $ref){if($get($ref,'TpoDocRef',false)==='52')$blockers[]='Factura referencia guía de despacho: revisar recepción anterior para evitar doble stock.';}
    $lines=$xp->query('./s:Detalle',$n);if(!$lines||$lines->length<1||$lines->length>80)fail('Se admiten 1 a 80 líneas por factura.',422);
    $items=[];$taxedSum=0;$freeSum=0;
    foreach($lines as $i=>$line){
        $num=$get($line,'NroLinDet');if($num!==(string)($i+1))fail('Numeración de líneas no consecutiva.',422);
        $name=$get($line,'NmbItem');$qty=$get($line,'QtyItem',false);$unit=$get($line,'UnmdItem',false);$price=$get($line,'PrcItem',false);$amount=receiptXmlMoney($get($line,'MontoItem'));$ex=$get($line,'IndExe',false);
        $codes=[];foreach($xp->query('./s:CdgItem',$line) as $code){$t=$get($code,'TpoCodigo');$v=$get($code,'VlrCodigo');if(mb_strlen($t)>20||mb_strlen($v)>80||count($codes)>=10)fail('Código de producto XML fuera de rango.',422);$codes[]=['type'=>$t,'value'=>$v];}
        $qtyValid=$qty!==null&&preg_match('/^[0-9]{1,9}(?:\.[0-9]{1,3})?$/D',$qty)&&(float)$qty>0;
        $cost=null;if($qtyValid){$q=(int)round((float)$qty*1000);if($q>0&&($amount*1000)%$q===0){$c=intdiv($amount*1000,$q);if($c<=1000000000)$cost=$c;}}
        if(!$qtyValid||$cost===null||$price===null||!preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,6})?$/D',$price))$blockers[]='Línea '.$num.': cantidad o costo unitario neto no representable sin redondear.';
        $discount=$get($line,'DescuentoMonto',false);$surcharge=$get($line,'RecargoMonto',false);
        if($discount!==null)$discount=receiptXmlMoney($discount);if($surcharge!==null)$surcharge=receiptXmlMoney($surcharge);
        if($qtyValid&&$price!==null&&is_numeric($price)&&abs(round((float)$qty*(float)$price)-($discount??0)+($surcharge??0)-$amount)>0.001)$blockers[]='Línea '.$num.': precio, descuentos y subtotal no concilian.';
        if(($get($line,'DescuentoPct',false)!==null&&$discount===null)||($get($line,'RecargoPct',false)!==null&&$surcharge===null))$blockers[]='Línea '.$num.': ajuste porcentual sin importe.';
        if($xp->query('./s:CodImpAdic | ./s:OtrMnda',$line)->length||($ex!==null&&$ex!=='1'))$blockers[]='Línea '.$num.': impuesto o exención especial.';
        if($type==='34'||$ex==='1')$freeSum+=$amount;else $taxedSum+=$amount;
        $items[]=['line'=>$i+1,'name'=>$name,'codes'=>$codes,'quantity'=>$qty,'unit'=>$unit,'price'=>$price,'amount'=>$amount,'unit_cost_clp'=>$cost,'discount'=>$discount,'surcharge'=>$surcharge,'is_exempt'=>$type==='34'||$ex==='1'];
    }
    if($taxedSum!==$net||$freeSum!==$free)$blockers[]='El detalle no coincide con los totales neto/exento.';
    return ['issuer'=>$issuer,'recipient'=>$recipient,'supplier_name'=>$get($n,$h.'Emisor/RznSoc'),'supplier_address'=>$get($n,$h.'Emisor/DirOrigen',false),'type'=>(int)$type,'folio'=>$folio,'issue_on'=>$day,'net'=>$net,'exempt'=>$free,'vat'=>$vat,'total'=>$total,'items'=>$items,'blockers'=>array_values(array_unique($blockers)),'sha256'=>hash('sha256',$raw)];
}
function receiptXmlRut(mixed $v):?string{try{return titoCommercialRut($v);}catch(HttpError $e){return null;}}
function receiptXmlSuppliers(PDO $db,int $biz,string $rut):array{
    $s=$db->prepare("SELECT id,name,tax_id,is_active FROM suppliers WHERE business_id=? AND tax_country='CL'");$s->execute([$biz]);return array_values(array_filter($s->fetchAll(),static fn($r)=>receiptXmlRut($r['tax_id'])===$rut));
}
function receiptXmlRecipient(PDO $db,int $biz):?string{
    $s=$db->prepare('SELECT tax_id FROM business_profiles WHERE business_id=?');$s->execute([$biz]);$v=$s->fetchColumn();return receiptXmlRut($v===false?null:$v);
}
function receiptXmlDuplicate(PDO $db,int $biz,string $rut,string $folio):bool{
    $s=$db->prepare('SELECT receipt_id FROM receipt_xml_sources WHERE business_id=? AND issuer_rut=? AND folio=?');$s->execute([$biz,$rut,$folio]);$found=$s->fetchColumn();$s->closeCursor();if($found!==false)return true;
    // Includes manually entered invoices with a supplier snapshot.
    $s=$db->prepare("SELECT h.tax_id FROM goods_receipts r JOIN receipt_supplier_snapshots h ON h.receipt_id=r.id AND h.business_id=r.business_id WHERE r.business_id=? AND r.document_type='factura' AND TRIM(LEADING '0' FROM TRIM(r.document_number))=?");$s->execute([$biz,$folio]);
    foreach($s->fetchAll() as $r)if(receiptXmlRut($r['tax_id'])===$rut)return true;
    return false;
}
function receiptXmlUnit(?string $v):?string{return ['UN'=>'unidad','UND'=>'unidad','UNIDAD'=>'unidad','U'=>'unidad','KG'=>'kg','KILO'=>'kg','KILOGRAMO'=>'kg','LT'=>'litro','L'=>'litro','LITRO'=>'litro'][mb_strtoupper(trim($v??''))]??null;}
function receiptXmlValidateItems(array $doc,array $items):void{
    if($doc['blockers'])fail(implode(' ',$doc['blockers']),422);
    if(count($doc['items'])!==count($items))fail('Recepción XML inicial debe incluir todas las líneas; no admite recepción parcial.',422);
    foreach($doc['items'] as $i=>$l){
        $it=$items[$i];if(decimalQuantity($it['quantity']??null)!==decimalQuantity($l['quantity'])||($it['unit_cost_clp']??null)!==$l['unit_cost_clp'])fail('Cantidad o costo difiere de factura XML en línea '.$l['line'].'.',422);
    }
}
function receiptXmlCandidates(array $line,array $products,array $maps):array{
    $ids=[];$mapped=[];
    foreach($line['codes'] as $c){
        foreach($maps as $m)if($m['code_type']===$c['type']&&$m['code_value']===$c['value'])$mapped[(int)$m['product_id']]=true;
        foreach($products as $p)if($p['sku']===$c['value']||$p['barcode']===$c['value'])$ids[(int)$p['id']]=true;
    }
    $name=mb_strtolower(trim($line['name']));foreach($products as $p)if(mb_strtolower(trim($p['name']))===$name)$ids[(int)$p['id']]=true;
    // Prefer established supplier mapping, but flag conflicts; no name-only auto-match.
    $all=$mapped+$ids;
    return ['candidates'=>array_map('intval',array_keys($all)),'suggested_id'=>count($mapped)===1&&count($all)===1?(int)array_key_first($mapped):null];
}
function receiptXmlConfirm(PDO $db,int $biz,array $supplier,array $doc,string $dtype,?string $folio,array $items):void{
    if(!receiptXmlReady($db))fail('Instala SQL 079.',503);
    if($dtype!=='factura'||$folio!==$doc['folio']||($supplier['tax_country']??null)!=='CL'||receiptXmlRut($supplier['tax_id']??null)!==$doc['issuer']||receiptXmlRecipient($db,$biz)!==$doc['recipient'])fail('Proveedor, receptor o folio no coincide con el XML.',409);
    if(receiptXmlDuplicate($db,$biz,$doc['issuer'],$doc['folio']))fail('Factura ya utilizada en una recepción.',409);
    receiptXmlValidateItems($doc,$items);
    $s=$db->prepare('SELECT sale_unit FROM products WHERE business_id=? AND id=? AND is_active=1 FOR UPDATE');
    foreach($items as $i=>$it){$unit=receiptXmlUnit($doc['items'][$i]['unit']);if(isset($it['product_id'])){$s->execute([$biz,$it['product_id']]);$actual=$s->fetchColumn();$s->closeCursor();}else{$actual=$it['new_product']['sale_unit']??null;}if($unit===null||$actual!==$unit)fail('Unidad de medida incompatible en línea '.($i+1).'.',422);}
}
function receiptXmlPersist(PDO $db,int $biz,int $receiptId,int $sid,array $doc,string $raw,array $items,array $newIds):void{
    $mapping=[];$newIndex=0;
    $find=$db->prepare('SELECT product_id FROM receipt_supplier_codes WHERE business_id=? AND supplier_id=? AND code_type=? AND code_value=? FOR UPDATE');
    $insert=$db->prepare('INSERT INTO receipt_supplier_codes(business_id,supplier_id,code_type,code_value,product_id) VALUES(?,?,?,?,?)');
    foreach($items as $i=>$it){
        $pid=isset($it['product_id'])?(int)$it['product_id']:($newIds[$newIndex++]??0);
        if($pid<=0)fail('No se pudo vincular producto con XML.',409);
        $line=$doc['items'][$i];
        foreach($line['codes'] as $c){
            $params=[$biz,$sid,$c['type'],$c['value']];$find->execute($params);$old=$find->fetchColumn();$find->closeCursor();
            if($old!==false&&(int)$old!==$pid)fail('Código de proveedor ya vinculado a otro producto. Revisa la equivalencia.',409);
            if($old===false)$insert->execute(array_merge($params,[$pid]));
        }
        $mapping[]=['line'=>$line['line'],'product_id'=>$pid,'codes'=>$line['codes'],'quantity'=>$line['quantity'],'unit_cost_clp'=>$line['unit_cost_clp']];
    }
    $s=$db->prepare('INSERT INTO receipt_xml_sources(receipt_id,business_id,issuer_rut,recipient_rut,document_type,folio,issue_on,xml_sha256,xml_bytes,mapping_json) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $s->execute([$receiptId,$biz,$doc['issuer'],$doc['recipient'],$doc['type'],$doc['folio'],$doc['issue_on'],$doc['sha256'],$raw,json_encode($mapping,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}
// RT-007: invoices from manual and XML share a conservative supplier/folio guard.
function receiptInvoiceFolio(?string $folio):?string{
    if($folio===null)return null;
    $v=trim($folio);if(!preg_match('/^[0-9]{1,80}$/D',$v))return null;
    $v=ltrim($v,'0');return $v===''?null:$v;
}
function receiptXmlManualGuard(PDO $db,int $biz,?array $supplier,string $dtype,?string $folio):void{
    if($dtype!=='factura'||$folio===null||!$supplier)return;
    $normalized=receiptInvoiceFolio($folio);
    $rut=($supplier['tax_country']??null)==='CL'?receiptXmlRut($supplier['tax_id']??null):null;
    if($rut!==null&&$normalized!==null&&receiptXmlReady($db)&&receiptXmlDuplicate($db,$biz,$rut,$normalized))fail('Factura ya registrada en una recepción manual o XML.',409);
    // Reuses the supplier snapshot even when the XML feature is not installed.
    $s=$db->prepare("SELECT h.supplier_id,h.tax_country,h.tax_id,r.document_number FROM goods_receipts r JOIN receipt_supplier_snapshots h ON h.receipt_id=r.id AND h.business_id=r.business_id WHERE r.business_id=? AND r.document_type='factura' AND (TRIM(r.document_number)=? OR TRIM(LEADING '0' FROM TRIM(r.document_number))=?) AND (h.supplier_id=? OR h.tax_country='CL')");
    $s->execute([$biz,trim($folio),$normalized??trim($folio),(int)$supplier['id']]);$rows=$s->fetchAll();$s->closeCursor();
    foreach($rows as $r){
        $sameSupplier=(int)$r['supplier_id']===(int)$supplier['id']||($rut!==null&&$r['tax_country']==='CL'&&receiptXmlRut($r['tax_id'])===$rut);
        $sameFolio=$normalized!==null?receiptInvoiceFolio($r['document_number'])===$normalized:trim((string)$r['document_number'])===trim($folio);
        if($sameSupplier&&$sameFolio)fail('Factura ya registrada para este proveedor. Consulta el historial antes de recibir nuevamente.',409);
    }
}
function receiptXmlSupplierState(array $matches):string{
    if(count($matches)===0)return 'missing';
    if(count($matches)!==1)return 'ambiguous';
    return (int)$matches[0]['is_active']===1?'active':'inactive';
}
function registerReceiptXmlRoutes(RouteCollectorProxy $group):void{
    $group->post('/receipts/xml/supplier',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();originReady($db);
        if(!receiptXmlReady($db))fail('Instala SQL 079.',503);
        $b=requestBody($request);
        if(array_diff(array_keys($b),['xml_base64','confirmed'])||($b['confirmed']??null)!==true)fail('Confirma el alta del proveedor.',422);
        $d=receiptXmlParse(receiptXmlDecode($b['xml_base64']??null));
        if($d['blockers']||receiptXmlRecipient($db,$biz)!==$d['recipient'])fail('Revisa el documento y su receptor antes de crear el proveedor.',422);
        $name=originText(['name'=>$d['supplier_name']],'name',150,true);
        $address=originText(['address'=>$d['supplier_address']??''],'address',200);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            if(receiptXmlRecipient($db,$biz)!==$d['recipient']||receiptXmlDuplicate($db,$biz,$d['issuer'],$d['folio']))fail('Documento no disponible para recepción.',409);
            $matches=receiptXmlSuppliers($db,$biz,$d['issuer']);$state=receiptXmlSupplierState($matches);
            if($state==='active'){$db->commit();return respond($response,['ok'=>true,'id'=>(int)$matches[0]['id'],'already_exists'=>true]);}
            if($state!=='missing')fail('Proveedor inactivo o ambiguo. Revisa el catálogo.',409);
            $s=$db->prepare('SELECT id FROM suppliers WHERE business_id=? AND name=?');$s->execute([$biz,$name]);$found=$s->fetchColumn();$s->closeCursor();if($found!==false)fail('Existe un proveedor con ese nombre. Revisa su RUT en el catálogo.',409);
            $v=['name'=>$name,'tax_country'=>'CL','tax_id'=>$d['issuer'],'contact_name'=>'','email'=>'','phone'=>'','address'=>$address,'is_active'=>1];
            $s=$db->prepare('INSERT INTO suppliers(business_id,name,tax_country,tax_id,contact_name,email,phone,address,is_active) VALUES(?,?,?,?,?,?,?,?,?)');$s->execute(array_merge([$biz],array_values($v)));$id=(int)$db->lastInsertId();
            originEvent($db,$u,'suppliers',$id,['before'=>null,'after'=>$v,'source'=>'receipt_xml']);$db->commit();
            return respond($response,['ok'=>true,'id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Proveedor duplicado. Actualiza la vista previa.',409);throw $e;}
    });
    $group->post('/receipts/xml/preview',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();if(!receiptXmlReady($db))fail('Instala SQL 079.',503);
        $b=requestBody($request);if(array_keys($b)!==['xml_base64'])fail('Carga solo XML.',422);
        $d=receiptXmlParse(receiptXmlDecode($b['xml_base64']));$sup=receiptXmlSuppliers($db,$biz,$d['issuer']);
        $state=receiptXmlSupplierState($sup);
        if($state!=='active')$d['blockers'][]=$state==='missing'?'Proveedor no registrado. Confirma su alta.':'Proveedor inactivo o ambiguo. Revisa el catálogo.';
        if(receiptXmlRecipient($db,$biz)!==$d['recipient'])$d['blockers'][]='RUT receptor no coincide con la empresa de la sesión.';
        if(receiptXmlDuplicate($db,$biz,$d['issuer'],$d['folio']))$d['blockers'][]='Factura ya utilizada en una recepción.';
        $s=$db->prepare('SELECT p.id,p.name,p.sku,p.barcode,p.sale_unit,p.stock_qty,(c.product_id IS NOT NULL) AS serial_control FROM products p LEFT JOIN serial_product_controls c ON c.product_id=p.id AND c.business_id=p.business_id WHERE p.business_id=? AND p.is_active=1');$s->execute([$biz]);$products=$s->fetchAll();$maps=[];
        if($state==='active'){$s=$db->prepare('SELECT code_type,code_value,product_id FROM receipt_supplier_codes WHERE business_id=? AND supplier_id=?');$s->execute([$biz,$sup[0]['id']]);$maps=$s->fetchAll();}
        foreach($d['items'] as &$l)$l+=receiptXmlCandidates($l,$products,$maps);unset($l);
        return respond($response->withHeader('Cache-Control','no-store'),['document'=>$d,'supplier_id'=>$state==='active'?(int)$sup[0]['id']:null,'supplier_status'=>$state,'can_create_supplier'=>$state==='missing'&&count($d['blockers'])===1]);
    });
}
