<?php
declare(strict_types=1);
require_once __DIR__.'/return_authorizations.php';
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// Checkout permission: ordinary cashier, own sale only; no administrative DTE access.
function dteSaleTestAuthorize(PDO $db,array $u,int $sale,?int $type=null,?int $returnId=null):void{
    if(!in_array($u['role']??null,['admin','cashier'],true)||!empty($u['custom_role']))fail('Sin permiso para emitir documentos de venta.',403);
    if($type===61&&$returnId!==null&&advanceSaleCommitment($db,(int)$u['business_id'],$sale)&&!advanceCommercialActorAllowed($u))fail('Nota anticipada solo para administrador QA.',403);
    if(($u['role']??null)==='cashier'&&$type===61){if($returnId===null||!returnTaxAllowed($db,$u,$sale,$returnId))fail('Sin devolución autorizada para esta nota.',403);return;}
    if(($u['role']??null)==='cashier'&&$returnId===null&&returnTaxAllowed($db,$u,$sale))return;
    $s=dteOne($db,'SELECT sold_by,payment_method FROM sales WHERE business_id=? AND id=?',[(int)$u['business_id'],$sale]);
    if(!$s)fail('Venta no encontrada.',404);
    if($u['role']==='cashier'&&((int)$s['sold_by']!==(int)$u['id']||!in_array($s['payment_method'],['efectivo','transferencia'],true)))fail('Sin permiso sobre esta venta.',403);
}
function dteSaleTestReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_sale_test_attempts'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteSaleTestEnabled(int $biz):bool{
    return getenv('TITO_OPENFACTURA_DEV_EMIT_'.$biz)==='1'&&getenv('TITO_OPENFACTURA_DEV_SALES_'.$biz)==='1';
}
function dteSaleTestGuard(PDO $db,int $biz):void{
    if(dteSaleTestReady($db)&&dteOne($db,"SELECT id FROM dte_sale_test_attempts WHERE business_id=? AND status IN ('reserved','uncertain') LIMIT 1",[$biz]))fail('Hay una prueba de venta sin resolver. No reemitas; consulta soporte.',409);
}
function dteSaleTestAttempt(PDO $db,int $biz,int $id):array{
    $a=dteOne($db,'SELECT * FROM dte_sale_test_attempts WHERE business_id=? AND id=?',[$biz,$id]);if(!$a)fail('Prueba no encontrada.',404);
    foreach(['payload','snapshot'] as $k)if(!hash_equals($a[$k.'_sha256'],hash('sha256',$a[$k.'_json'])))fail('Huella de prueba inconsistente.',409);
    return $a;
}
function dteSaleTestRows(PDO $db,int $biz,int $sale):array{
    $s=$db->prepare('SELECT id,document_type,folio,issue_on,status,http_status,provider_code,xml_sha256,pdf_sha256,reference_id FROM dte_sale_test_attempts WHERE business_id=? AND sale_id=? ORDER BY id');$s->execute([$biz,$sale]);$rows=$s->fetchAll();$s->closeCursor();return $rows;
}
function dteSaleTestInput(array $b):array{
    $type=$b['document_type']??null;$qty=$b['quantities']??[];
    if(!is_int($type)||!in_array($type,[33,39,61],true)||!is_array($qty)||!array_is_list($qty)||count($qty)>80||($type!==61&&$qty))fail('Tipo o cantidades de prueba inválidos.',422);
    $returnId=$b['return_id']??null;
    if($returnId!==null&&(!is_int($returnId)||$returnId<1||$type!==61||$qty!==[]))fail('Origen de devolución de prueba inválido.',422);
    return [$type,$qty,$returnId];
}
function dteSaleTestSource(int $sale,int $type,?int $returnId=null):string{return $type===61&&$returnId!==null?'return:'.$returnId:($type===61?'note:':'sale:').$sale;}
function dteSaleTestExisting(PDO $db,int $biz,int $sale,int $type,?int $returnId):?array{
    $row=dteOne($db,'SELECT id FROM dte_sale_test_attempts WHERE business_id=? AND source_key=?',[$biz,dteSaleTestSource($sale,$type,$returnId)]);
    if($row||$type!==61||$returnId===null)return $row;
    foreach(dteSaleTestRows($db,$biz,$sale) as $r)if((int)$r['document_type']===61){$a=dteSaleTestAttempt($db,$biz,(int)$r['id']);$p=json_decode($a['snapshot_json'],true,64,JSON_THROW_ON_ERROR);if(($p['source_kind']??null)==='customer_return'&&(int)($p['source_id']??0)===$returnId)return ['id'=>$a['id']];}
    return null;
}
function dteSaleTestTax(array $lines,int $type,int $total):array{
    if(!$lines||count($lines)>80||$total<1||$total>1000000)fail('Prueba: 1 a 80 líneas y hasta $1.000.000 CLP.',422);
    $calc=dteTaxCalculate($lines,'gross',$type,$total);$detail=dteTaxDetail($lines,$calc);
    if($calc['issues']||!$detail['complete']||$detail['issues'])fail(implode(' ',array_merge($calc['issues'],$detail['issues'])),409);
    return ['calculation'=>$calc,'lines'=>$detail['lines']];
}
function dteSaleTestFixtureCheck(array $fixture):void{
    $h=$fixture['dte']['Encabezado'];$e=$h['Emisor'];$r=$h['Receptor'];
    if(!is_string($e['CdgSIISucur']??null)||!preg_match('/^[0-9]{1,9}$/D',$e['CdgSIISucur']))fail('Completa branch_code de la ficha privada de prueba.',422);
    dteProviderText($r['Contacto']??null,'contacto de prueba',80);
}
function dteSaleTestSalePayload(array $fixture,array $lines,int $type,string $day,string $method,int $total,?array $mixed=null):array{
    if($method==='mixto'){
        if($type!==33||!$mixed||!$mixed['internal_draft_allowed']||!($mixed['payment_policy']['invoices_enabled']??false)||$mixed['total_clp']!==$total||$mixed['initial_received_clp']!==$total)fail('Prueba mixta: solo factura al contado efectivo/transferencia conciliada.',409);
    }elseif($mixed||!in_array($type,[33,39],true)||!in_array($method,['efectivo','transferencia'],true))fail('Prueba: venta al contado en efectivo o transferencia.',422);
    dteSaleTestFixtureCheck($fixture);
    $tax=dteSaleTestTax($lines,$type,$total);$c=$tax['calculation'];$h=$fixture['dte']['Encabezado'];$e=$h['Emisor'];$r=$h['Receptor'];
    $id=['TipoDTE'=>$type,'Folio'=>0,'FchEmis'=>$day,'FmaPago'=>1];
    if($type===39){
        $id=['TipoDTE'=>39,'Folio'=>0,'FchEmis'=>$day,'IndServicio'=>3,'MedioPago'=>$method==='efectivo'?1:3];
        $e=['RUTEmisor'=>$e['RUTEmisor'],'RznSocEmisor'=>$e['RznSoc'],'GiroEmisor'=>$e['GiroEmis'],'DirOrigen'=>$e['DirOrigen'],'CmnaOrigen'=>$e['CmnaOrigen']];
        $r=['RUTRecep'=>$r['RUTRecep'],'RznSocRecep'=>$r['RznSocRecep']];
    }
    $items=[];foreach($tax['lines'] as $l){
        $amount=$type===39?$l['tax_detail']['total_clp']:$l['tax_detail']['net_clp'];
        $u=dteProviderUnit($amount,$l['quantity']);
        $items[]=['NroLinDet'=>count($items)+1,'NmbItem'=>$l['product_name'],'QtyItem'=>$u['quantity'],'PrcItem'=>$u['price'],'MontoItem'=>$amount];
    }
    $totals=['MntNeto'=>$c['net_clp'],'IVA'=>$c['vat_clp'],'MntTotal'=>$total];if($type===33)$totals['TasaIVA']=19;
    $payload=['response'=>['FOLIO'],'dte'=>['Encabezado'=>['IdDoc'=>$id,'Emisor'=>$e,'Receptor'=>$r,'Totales'=>$totals],'Detalle'=>$items]];
    return ['payload'=>$payload,'snapshot'=>['lines'=>$tax['lines'],'fixture_issuer'=>$h['Emisor'],'fixture_recipient'=>$h['Receptor']]+($mixed?['mixed_review_sha256'=>dteSandboxHash($mixed)]:[])];
}
// Synthetic source: no customer_returns, refunds, cash or stock writes.
function dteSaleTestSimulatedSource(array $base,array $quantities,int $sale,string $day):array{
    $map=[];foreach($base['lines'] as $l)$map[(int)$l['sale_item_id']]=$l;
    $seen=[];$out=[];$total=0;
    foreach($quantities as $q){
        if(!is_array($q)||array_diff(array_keys($q),['sale_item_id','quantity'])||!is_int($q['sale_item_id']??null))fail('Línea simulada inválida.',422);
        $id=$q['sale_item_id'];$l=$map[$id]??null;
        if(!$l||isset($seen[$id]))fail('Línea simulada repetida o ajena a la venta.',422);$seen[$id]=true;
        $qty=decimalQuantity($q['quantity']??null,false,measureFraction(($l['sale_unit']??'unidad')));$units=dteNcQty($qty);
        if($units===0)continue;
        $amount=dteNcShare((int)$l['tax_detail']['total_clp'],$units,dteNcQty($l['quantity']));
        $out[]=['sale_item_id'=>$id,'product_id'=>$l['product_id'],'quantity'=>$qty,'amount_clp'=>$amount,'restocked'=>false];$total+=$amount;
    }
    if(!$out||$total<=0)fail('Selecciona cantidades positivas para simular la nota de crédito.',422);
    return ['source_kind'=>'development_simulation','source_id'=>$sale,'reason'=>'Simulacion sin devolucion ni reembolso','created_at'=>$day,'lines'=>$out,'amount_clp'=>$total];
}
function dteSaleTestNotePayload(array $base,array $fixture,array $note,string $day):array{
    dteSaleTestFixtureCheck($fixture);$h=$fixture['dte']['Encabezado'];$ref=$note['reference'];$t=$note['totals'];
    if($base['fixture_issuer']!==$h['Emisor']||$base['fixture_recipient']!==$h['Receptor']||$h['Emisor']['RUTEmisor']!==$ref['issuer_rut']||$h['Receptor']['RUTRecep']!==$ref['recipient_rut']||$day<$ref['issue_on'])fail('Ficha de prueba cambió respecto al original.',409);
    $items=[];foreach($note['lines'] as $l){$amount=$l['tax_detail']['net_clp'];$u=dteProviderUnit($amount,(string)$l['quantity']);$items[]=['NroLinDet'=>count($items)+1,'NmbItem'=>$l['product_name'],'QtyItem'=>$u['quantity'],'PrcItem'=>$u['price'],'MontoItem'=>$amount];}
    return ['response'=>['FOLIO'],'dte'=>['Encabezado'=>['IdDoc'=>['TipoDTE'=>61,'Folio'=>0,'FchEmis'=>$day],'Emisor'=>$h['Emisor'],'Receptor'=>$h['Receptor'],'Totales'=>['MntNeto'=>$t['net_clp'],'TasaIVA'=>19,'IVA'=>$t['vat_clp'],'MntTotal'=>$t['total_clp']]],'Detalle'=>$items,'Referencia'=>[['NroLinRef'=>1,'TpoDocRef'=>(string)$ref['document_type'],'FolioRef'=>(string)$ref['folio'],'FchRef'=>$ref['issue_on'],'CodRef'=>$note['reference_code'],'RazonRef'=>'PRUEBA SIN VALOR TRIBUTARIO']]]];
}
function dteSaleTestBuild(PDO $db,int $biz,int $sale,int $type,array $quantities,?int $returnId=null):array{
    if($type===61&&$returnId!==null&&advanceSaleCommitment($db,$biz,$sale)){
        if(!advanceCommercialEnabled($biz)||!advanceCommercialReturn($db,$biz,$sale,$returnId))fail('Nota anticipada disponible solo para reversión QA conciliada.',409);
    }else advanceRequireInvoiceType($db,$biz,$sale,$type);
    $source=dteSaleTestSource($sale,$type,$returnId);$day=quoteToday();
    $s=dteOne($db,'SELECT id,status,created_at,total_clp,payment_method FROM sales WHERE business_id=? AND id=? FOR UPDATE',[$biz,$sale]);
    if(!$s)fail('Venta no encontrada.',404);
    if(!in_array($s['status'],$type===61?['completed','voided']:['completed'],true)||dteOne($db,'SELECT id FROM credit_accounts WHERE business_id=? AND sale_id=?',[$biz,$sale]))fail('Usa venta de prueba vigente al contado, efectivo o transferencia.',409);
    $mixed=null;$method=$s['payment_method'];
    if($method==='otro'){
        $mixed=dteMixedPaymentReview($db,$biz,$s+['credit_account_id'=>null]);
        if(!$mixed||!$mixed['internal_draft_allowed']||!($mixed['payment_policy']['invoices_enabled']??false)||!in_array($type,[33,61],true)||$returnId!==null)fail('Prueba mixta: solo factura y nota simulada de efectivo/transferencia conciliados; boleta, tarjeta y devoluciones reales requieren revisión.',409);
        $method='mixto';
    }elseif(!in_array($method,['efectivo','transferencia'],true))fail('Usa venta de prueba vigente al contado, efectivo o transferencia.',409);
    if(dteOriginalSummary($db,$biz,$sale)||dteCommercialAttempt($db,$biz,$sale)||dteGuideInvoiceState($db,$biz,$sale))fail('Venta con antecedente tributario comercial; no usar para pruebas.',409);
    if(dteOne($db,'SELECT id FROM dte_sale_test_attempts WHERE business_id=? AND source_key=?',[$biz,$source]))fail('Ya existe una prueba para esta operación. Consulta el estado.',409);
    $fixture=dteSandboxFixture($biz,$day,true);
    if($type!==61){
        $saleDay=(new DateTimeImmutable($s['created_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Santiago'))->format('Y-m-d');
        if($saleDay!==$day||dteOne($db,'SELECT id FROM customer_returns WHERE business_id=? AND sale_id=? LIMIT 1',[$biz,$sale]))fail('Usa una venta del día sin devoluciones previas.',409);
        $q=$db->prepare('SELECT i.id AS sale_item_id,i.product_id,COALESCE(i.product_name_snapshot,p.name) AS product_name,p.sku,p.sale_unit,i.quantity,i.subtotal_clp FROM sale_items i JOIN products p ON p.id=i.product_id AND p.business_id=? WHERE i.sale_id=? ORDER BY i.id LIMIT 81');
        $q->execute([$biz,$sale]);$lines=[];foreach($q->fetchAll() as $l){$lines[]=['sale_item_id'=>(int)$l['sale_item_id'],'product_id'=>(int)$l['product_id'],'product_name'=>dteProviderText('PRUEBA '.mb_substr($l['product_name'],0,73),'nombre de prueba',80),'sku'=>$l['sku'],'sale_unit'=>$l['sale_unit'],'quantity'=>(string)$l['quantity'],'commercial_clp'=>(int)$l['subtotal_clp'],'treatment'=>'vat19'];}$q->closeCursor();
        return dteSaleTestSalePayload($fixture,$lines,$type,$day,$method,(int)$s['total_clp'],$mixed)+['reference_id'=>null];
    }
    $a=dteOne($db,'SELECT id FROM dte_sale_test_attempts WHERE business_id=? AND sale_id=? AND source_key=?',[$biz,$sale,'sale:'.$sale]);
    if(!$a)fail('Emite primero la factura o boleta de desarrollo de esta venta.',409);
    $a=dteSaleTestAttempt($db,$biz,(int)$a['id']);$o=dteLabOrigin($a);
    if(!in_array($o['type'],[33,39],true)||$a['status']!=='provider_confirmed'||!$a['folio']||!$a['xml_bytes']||!hash_equals((string)$a['xml_sha256'],hash('sha256',$a['xml_bytes'])))fail('Recupera primero el XML conciliado del original de prueba.',409);
    dteLabCheckXml($a,$a['xml_bytes']);$base=json_decode($a['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    if($mixed&&($o['type']!==33||!is_string($base['mixed_review_sha256']??null)||!hash_equals($base['mixed_review_sha256'],dteSandboxHash($mixed))))fail('Cambió el desglose mixto de la factura de prueba.',409);
    if(!$mixed&&isset($base['mixed_review_sha256']))fail('Falta el desglose mixto de la factura de prueba.',409);
    $original=['declared'=>['document_type'=>$o['type'],'folio'=>(int)$a['folio'],'issue_on'=>$o['day'],'issuer_rut'=>$o['issuer'],'recipient_rut'=>$o['recipient'],'net_clp'=>$o['net'],'vat_clp'=>$o['vat'],'exempt_clp'=>$o['exempt'],'total_clp'=>$o['total']],'lines'=>$base['lines']];
    $sourceData=$returnId===null?dteSaleTestSimulatedSource($base,$quantities,$sale,$day):dteNcSource($db,$biz,['sale_id'=>$sale],'customer_return',$returnId);
    $prior=[];
    foreach(dteSaleTestRows($db,$biz,$sale) as $row){
        if((int)$row['document_type']!==61)continue;
        $previous=dteSaleTestAttempt($db,$biz,(int)$row['id']);$snap=json_decode($previous['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
        if($returnId===null||($snap['source_kind']??null)!=='customer_return'||$previous['status']!=='provider_confirmed'||(int)$previous['reference_id']!==(int)$a['id'])fail('Nota anterior sin conciliar o simulada; requiere revisión, no reenvío.',409);
        if((int)$snap['source_id']===$returnId)fail('Ya existe nota para esta devolución.',409);
        $prior[]=$snap;
    }
    $note=dteNcBuild($original,$sourceData,$prior);
    return ['payload'=>dteSaleTestNotePayload($base,$fixture,$note,$day),'snapshot'=>$note,'reference_id'=>(int)$a['id']];
}
// Reuses the same source key, company lock and durable reservation as manual emission.
// The automatic route accepts commercial consent, never arbitrary payloads or simulated quantities.
function dteSaleTestEmit(PDO $db,array $u,int $sale,array $b,bool $automatic=false):array{
    if(!$automatic&&($u['role']??null)!=='admin')fail('Solo administrador.',403);
    $biz=(int)$u['business_id'];
        if(array_diff(array_keys($b),$automatic?['document_type','return_id','request_id','confirmed_test_only']:['document_type','quantities','return_id','request_id','sha256','confirmed_test_only'])||($b['confirmed_test_only']??null)!==true)fail('Confirma prueba sin efecto tributario ni comercial.',422);
        [$type,$qty,$returnId]=dteSaleTestInput($b);dteSaleTestAuthorize($db,$u,$sale,$type,$returnId);$rid=titoCreditUuid($b['request_id']??null);$sha=$b['sha256']??null;
        if(!$automatic&&(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)))fail('Prepara primero la prueba.',422);
        if($automatic&&(($type===61)!==($returnId!==null)))fail('La nota automática requiere una devolución registrada.',422);
        if(!dteOne($db,'SELECT id FROM sales WHERE business_id=? AND id=?',[$biz,$sale]))fail('Venta no encontrada.',404);
        if(!dteSaleTestReady($db)||!dteSaleTestEnabled($biz))fail('Habilita configuración privada de desarrollo y SQL 080.',503);
        $source=dteSaleTestSource($sale,$type,$returnId);$fixture=dteSandboxFixture($biz,quoteToday(),true);$issuer=$fixture['dte']['Encabezado']['Emisor']['RUTEmisor'];$key=dteLabKey($biz,$issuer);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $existing=dteSaleTestExisting($db,$biz,$sale,$type,$returnId);
            if($existing){
                if(!$automatic)fail('Ya existe una prueba de esta operación; no reemitas.',409);
                $old=dteSaleTestAttempt($db,$biz,(int)$existing['id']);
                $snapshot=json_decode($old['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
                if((int)$old['sale_id']!==$sale||(int)$old['document_type']!==$type||($type===61&&(($snapshot['source_kind']??null)!=='customer_return'||(int)($snapshot['source_id']??0)!==$returnId)))fail('Existe otro documento para esta operación. No reemitir.',409);
                $db->commit();
                return ['ok'=>true,'reused'=>true,'attempt_id'=>(int)$old['id'],'status'=>$old['status'],'folio'=>$old['folio'],'environment'=>'development','production_enabled'=>false];
            }
            dteSaleTestGuard($db,$biz);dteReviewTestGuard($db,$biz);
            $x=dteSaleTestBuild($db,$biz,$sale,$type,$qty,$returnId);
            if(!dteSaleTestEnabled($biz)||(!$automatic&&!hash_equals($sha,dteSandboxHash($x)))||$x['payload']['dte']['Encabezado']['Emisor']['RUTEmisor']!==$issuer)fail('Vista previa cambió; vuelve a prepararla.',409);
            $p=$x['payload'];$body=dteSandboxJson($p);$snapshot=dteSandboxJson($x['snapshot']);$idem=dteSandboxUuid();
            $s=$db->prepare('INSERT INTO dte_sale_test_attempts(business_id,actor_id,sale_id,source_key,reference_id,request_id,idempotency_key,payload_sha256,payload_json,snapshot_json,snapshot_sha256,sandbox_rut,document_type,issue_on) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,(int)$u['id'],$sale,$source,$x['reference_id'],$rid,$idem,hash('sha256',$body),$body,$snapshot,hash('sha256',$snapshot),$issuer,$type,$p['dte']['Encabezado']['IdDoc']['FchEmis']]);$id=(int)$db->lastInsertId();$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        try{$r=dteSandboxSend($key,$idem,$body);}catch(Throwable $e){$r=dteSandboxResult(0,null);}
        $s=$db->prepare("UPDATE dte_sale_test_attempts SET status=?,http_status=?,provider_token=?,folio=?,provider_code=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='reserved'");
        $s->execute([$r['status'],$r['http_status'],$r['provider_token'],$r['sandbox_folio'],$r['provider_code'],$biz,$id]);if($s->rowCount()!==1)fail('Resultado incierto. No reemitas.',409);
        return ['ok'=>true,'attempt_id'=>$id,'status'=>$r['status'],'folio'=>$r['sandbox_folio'],'environment'=>'development','production_enabled'=>false];
}
function registerDteSaleTestRoutes(RouteCollectorProxy $group):void{
    $root='/sales/{id:[0-9]+}/dte-test';
    // Read-only listing of sales test documents, isolated from commercial originals.
    $group->get('/dte/sale-test',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();
        $q=$request->getQueryParams();$page=filter_var($q['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10000]]);
        if($page===false)fail('Página inválida.',422);
        $type=$q['document_type']??'';$sale=$q['sale_id']??'';$folio=$q['folio']??'';
        if(!is_string($type)||!in_array($type,['','33','39','61'],true)||!is_string($sale)||($sale!==''&&!preg_match('/^[1-9][0-9]{0,9}$/D',$sale))||!is_string($folio)||($folio!==''&&!preg_match('/^[0-9]{1,12}$/D',$folio)))fail('Filtros inválidos.',422);
        $ready=dteSaleTestReady($db);$rows=[];$more=false;
        if($ready){
            $sql='SELECT id,sale_id,document_type,folio,issue_on,status,xml_sha256,pdf_sha256 FROM dte_sale_test_attempts WHERE business_id=?';$params=[$biz];
            if($type!==''){$sql.=' AND document_type=?';$params[]=(int)$type;}
            if($sale!==''){$sql.=' AND sale_id=?';$params[]=(int)$sale;}
            if($folio!==''){$sql.=' AND folio=?';$params[]=$folio;}
            $offset=($page-1)*25;
            $st=$db->prepare($sql.' ORDER BY id DESC LIMIT 26 OFFSET '.$offset);$st->execute($params);$rows=$st->fetchAll();$st->closeCursor();
            $more=count($rows)>25;$rows=array_slice($rows,0,25);
        }
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>$ready,'environment'=>'development','production_enabled'=>false,'rows'=>$rows,'page'=>$page,'more'=>$more]);
    });
    $group->get($root,static function(Request $request,Response $response,array $args):Response{
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$sale=(int)$args['id'];$db=db();dteSaleTestAuthorize($db,$u,$sale);
        if(!dteOne($db,'SELECT id FROM sales WHERE business_id=? AND id=?',[$biz,$sale]))fail('Venta no encontrada.',404);
        $ready=dteSaleTestReady($db);$rows=$ready?dteSaleTestRows($db,$biz,$sale):[];$lines=[];if($u['role']!=='admin')$rows=array_values(array_filter($rows,static function($row)use($db,$u,$biz,$sale){if(in_array((int)$row['document_type'],[33,39],true))return true;$a=dteSaleTestAttempt($db,$biz,(int)$row['id']);$p=json_decode($a['snapshot_json'],true,64,JSON_THROW_ON_ERROR);return ($p['source_kind']??null)==='customer_return'&&returnTaxAllowed($db,$u,$sale,(int)$p['source_id']);}));
        foreach($rows as &$row)if((int)$row['document_type']===61){$saved=dteSaleTestAttempt($db,$biz,(int)$row['id']);$p=json_decode($saved['snapshot_json'],true,64,JSON_THROW_ON_ERROR);$row['return_id']=($p['source_kind']??null)==='customer_return'?(int)$p['source_id']:null;}unset($row);
        foreach($rows as $a)if(in_array((int)$a['document_type'],[33,39],true)){$saved=dteSaleTestAttempt($db,$biz,(int)$a['id']);$lines=json_decode($saved['snapshot_json'],true,64,JSON_THROW_ON_ERROR)['lines'];break;}
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>$ready,'environment'=>'development','production_enabled'=>false,'enabled'=>dteSaleTestEnabled($biz),'attempts'=>$rows,'lines'=>$lines]);
    });
    $group->post($root.'/preview',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$sale=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['document_type','quantities','return_id']))fail('Campos no permitidos.',422);
        if(!dteSaleTestReady($db))fail('Instala SQL 080.',503);[$type,$qty,$returnId]=dteSaleTestInput($b);
        $db->beginTransaction();try{originLockCompany($db,$biz);$x=dteSaleTestBuild($db,$biz,$sale,$type,$qty,$returnId);$db->rollBack();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        return respond($response->withHeader('Cache-Control','no-store'),['environment'=>'development','production_enabled'=>false,'enabled'=>dteSaleTestEnabled($biz),'sale_id'=>$sale,'document_type'=>$type,'sha256'=>dteSandboxHash($x),'payload'=>$x['payload']]);
    });
    $group->post($root.'/auto',static function(Request $request,Response $response,array $args):Response{
        $u=$request->getAttribute('currentUser');$sale=(int)$args['id'];$b=requestBody($request);
        try{return respond($response,dteSaleTestEmit(db(),$u,$sale,$b,true),201);}
        catch(Throwable $e){
            // Persist a minimal blocked-event record in the existing PHP log; no customer data/payload.
            error_log('DTE_AUTO_BLOCKED '.json_encode(['business_id'=>(int)$u['business_id'],'actor_id'=>(int)$u['id'],'sale_id'=>$sale,'http_status'=>$e instanceof HttpError?$e->status:500,'document_type'=>is_int($b['document_type']??null)?$b['document_type']:null,'return_id'=>is_int($b['return_id']??null)?$b['return_id']:null],JSON_THROW_ON_ERROR));
            throw $e;
        }
    });
    $group->post($root.'/emit',static function(Request $request,Response $response,array $args):Response{
        return respond($response,dteSaleTestEmit(db(),adminOnly($request),(int)$args['id'],requestBody($request)),201);
    });
    $group->post('/dte/sale-test/{id:[0-9]+}/files/{kind:xml|pdf}',static function(Request $request,Response $response,array $args):Response{
        $u=$request->getAttribute('currentUser');$biz=(int)$u['business_id'];$db=db();$id=(int)$args['id'];$kind=$args['kind'];
        if(!dteSaleTestReady($db)||requestBody($request)!==[])fail('Solicitud no admitida.',422);
        $a=dteSaleTestAttempt($db,$biz,$id);$snap=json_decode($a['snapshot_json'],true,64,JSON_THROW_ON_ERROR);dteSaleTestAuthorize($db,$u,(int)$a['sale_id'],(int)$a['document_type'],(int)$a['document_type']===61&&($snap['source_kind']??null)==='customer_return'?(int)$snap['source_id']:null);$o=dteLabOrigin($a);
        if($a['status']!=='provider_confirmed'||!$a['folio']||!$a['provider_token'])fail('Falta folio de prueba confirmado.',409);
        $bytes=$a[$kind.'_bytes'];$sha=$a[$kind.'_sha256'];
        if($bytes!==null){if(!is_string($bytes)||strlen($bytes)<1||strlen($bytes)>2097152||!is_string($sha)||!hash_equals($sha,hash('sha256',$bytes)))fail('Archivo inconsistente.',409);}
        else{
            if($kind==='pdf'){if(!$a['xml_bytes']||!hash_equals((string)$a['xml_sha256'],hash('sha256',$a['xml_bytes'])))fail('Recupera primero XML conciliado.',409);dteLabCheckXml($a,$a['xml_bytes']);}
            $bytes=dteLabFetch($a,$kind,dteLabKey($biz,$o['issuer']));if($kind==='xml')dteLabCheckXml($a,$bytes);else dteSandboxPdfCheck($bytes);
            $sha=hash('sha256',$bytes);$s=$db->prepare("UPDATE dte_sale_test_attempts SET {$kind}_bytes=?,{$kind}_sha256=? WHERE business_id=? AND id=? AND status='provider_confirmed' AND folio=? AND {$kind}_bytes IS NULL");$s->execute([$bytes,$sha,$biz,$id,$a['folio']]);if($s->rowCount()!==1)fail('Archivo cambió; consulta nuevamente.',409);
        }
        return respond($response->withHeader('Cache-Control','no-store'),['environment'=>'development','production_enabled'=>false,'document_type'=>$o['type'],'folio'=>(string)$a['folio'],'kind'=>$kind,'sha256'=>$sha,'base64'=>base64_encode($bytes),'byte_size'=>strlen($bytes),'filename'=>'PRUEBA_NO_TRIBUTARIA_VENTA_'.$id.'_'.$o['type'].'_'.$a['folio'].'.'.$kind]);
    });
}
