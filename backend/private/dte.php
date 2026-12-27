<?php
declare(strict_types=1);
require_once __DIR__.'/credit_mixed_initial.php';
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteOne(PDO $db,string $sql,array $args):?array{
    $s=$db->prepare($sql);$s->execute($args);$r=$s->fetch();$s->closeCursor();return $r?:null;
}
function dteConfig(PDO $db,int $biz):?array{
    $r=dteOne($db,'SELECT id,provider,issuer_json,price_basis,evidence_reference,created_at FROM dte_config_versions WHERE business_id=? ORDER BY id DESC LIMIT 1',[$biz]);
    if($r){$r['issuer']=json_decode($r['issuer_json'],true,512,JSON_THROW_ON_ERROR);unset($r['issuer_json']);}return $r;
}
function dteProfile(PDO $db,int $biz):array{
    $r=dteOne($db,'SELECT legal_name,tax_id,address,city,email FROM business_profiles WHERE business_id=?',[$biz]);return $r??[];
}
function dteText(array $b,string $key,int $max,bool $required=true):?string{
    return titoCreditString($b,$key,$max,$required);
}
/** Admite borrador interno a partir de la liquidación comercial histórica.
 * No convierte nuevamente UF, no cambia deuda ni confirma cálculo fiscal por línea. */
function dteCommercialReference(PDO $db,int $biz,int $sale,array $lines,int $total,array $config):?array{
    if(!quoteSaleCommercialTable($db))return null;
    $r=dteOne($db,'SELECT id,quote_id,quote_version_id,operation_unit,settlement_date,uf_rate_id,clp_per_uf,total_clp,agreed_total_uf,snapshot_json FROM sale_commercial_snapshots WHERE business_id=? AND sale_id=?',[$biz,$sale]);
    if(!$r)return null;
    // Las versiones comerciales registran importes finales de venta, no sumar IVA nuevamente.
    if($config['price_basis']!=='gross')fail('Venta comercial: confirma la base de precios finales con impuestos en configuración tributaria.',409);
    $v=json_decode($r['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
    if(!is_array($v)||!in_array($r['operation_unit'],['CLP','UF'],true)||($v['operation_unit']??null)!==$r['operation_unit']||($v['settlement_date']??null)!==$r['settlement_date']||(int)$r['total_clp']!==$total||!isset($v['total_clp'])||(int)$v['total_clp']!==$total||!is_array($v['lines']??null))fail('Liquidación comercial histórica inconsistente.',409);
    if(($r['quote_id']===null)!==($r['quote_version_id']===null))fail('Origen comercial inconsistente.',409);
    if($r['quote_id']!==null&&((int)($v['quote_id']??0)!==(int)$r['quote_id']||(int)($v['quote_version_id']??0)!==(int)$r['quote_version_id']))fail('Versión de cotización inconsistente.',409);
    if(($r['uf_rate_id']===null)!==($r['clp_per_uf']===null)||($r['operation_unit']==='UF'&&$r['uf_rate_id']===null))fail('Falta respaldo histórico de UF.',409);
    if($r['uf_rate_id']!==null){
        $rate=dteOne($db,'SELECT rate_on,clp_per_uf FROM business_uf_rates WHERE business_id=? AND id=?',[$biz,(int)$r['uf_rate_id']]);
        if(!$rate||$rate['rate_on']!==$r['settlement_date']||(int)($v['uf_rate_id']??0)!==(int)$r['uf_rate_id']||titoCurrencyScaled((string)$rate['clp_per_uf'],2,6)!==titoCurrencyScaled((string)$r['clp_per_uf'],2,6)||titoCurrencyScaled((string)($v['clp_per_uf']??''),2,6)!==titoCurrencyScaled((string)$r['clp_per_uf'],2,6))fail('Tasa histórica no coincide con la liquidación.',409);
    }elseif(isset($v['uf_rate_id'])||isset($v['clp_per_uf']))fail('Tasa comercial inconsistente.',409);
    $by=[];foreach($v['lines'] as $l){
        $id=(int)($l['product_id']??0);if(!$id||isset($by[$id])||!isset($l['quantity'],$l['unit_price_clp'],$l['subtotal_clp']))fail('Detalle comercial inconsistente.',409);$by[$id]=$l;
    }
    if(count($by)!==count($lines))fail('Detalle comercial no coincide con la venta.',409);
    foreach($lines as $l){
        $pid=(int)$l['product_id'];$h=$by[$pid]??null;
        if(!$h||titoCurrencyScaled((string)$h['quantity'],3,10)!==titoCurrencyScaled((string)$l['quantity'],3,10)||(int)$h['unit_price_clp']!==(int)$l['unit_price_clp']||(int)$h['subtotal_clp']!==(int)$l['subtotal_clp'])fail('Importes o cantidades históricos no coinciden.',409);
        unset($by[$pid]);
    }
    if($by)fail('Productos históricos no conciliados.',409);
    $uf=(string)$r['agreed_total_uf'];$snapshotUF=$r['quote_id']===null?($v['total_uf']??null):($v['quoted_total_uf']??null);
    if($snapshotUF===null||quoteAdvanceUFScaled($uf)!==quoteAdvanceUFScaled((string)$snapshotUF))fail('Capital UF de origen inconsistente.',409);
    return ['snapshot_id'=>(int)$r['id'],'quote_id'=>$r['quote_id']===null?null:(int)$r['quote_id'],'quote_version_id'=>$r['quote_version_id']===null?null:(int)$r['quote_version_id'],'operation_unit'=>$r['operation_unit'],'settlement_date'=>$r['settlement_date'],'uf_rate_id'=>$r['uf_rate_id']===null?null:(int)$r['uf_rate_id'],'clp_per_uf'=>$r['clp_per_uf'],'agreed_total_uf'=>$uf,'total_clp'=>$total,'snapshot_sha256'=>hash('sha256',$r['snapshot_json'])];
}
/** Internal review only: reconstruct the immutable payment breakdown from the ledger.
 * No provider payload, folio, fiscal approval or additional payment is generated. */
function dteMixedPaymentReview(PDO $db,int $biz,array $sale):?array{
    $id=(int)$sale['id'];$account=$sale['credit_account_id']===null?null:(int)$sale['credit_account_id'];
    $direct=mixedPaymentLines($db,$biz,$id);
    $pie=$account===null?[]:creditMixedPieRead($db,$biz,$account);
    if(!$direct&&!$pie)return null;
    if(($direct&&$account!==null)||($direct&&$pie)||$sale['payment_method']!=='otro')fail('Origen de pago mixto inconsistente.',409);
    $rows=$direct?:$pie;$total=(int)$sale['total_clp'];
    if(count($rows)<2||count($rows)>12||$total<=0)fail('Detalle mixto histórico incompleto.',409);
    $lines=[];$paid=0;$cash=0;$methods=[];$refs=[];
    foreach($rows as $i=>$row){
        $method=$row['method'];$amount=(int)$row['amount_clp'];$reference=$row['reference'];
        if((int)$row['line_number']!==$i+1||!in_array($method,['efectivo','transferencia','debito','tarjeta_credito','otro'],true)||$amount<=0||$amount>$total-$paid)fail('Importes o secuencia de pago mixto inconsistentes.',409);
        if($method!=='efectivo'&&(!is_string($reference)||trim($reference)===''||mb_strlen($reference)>120))fail('Falta referencia histórica de componente no efectivo.',409);
        if($method==='transferencia'){
            $key=strtoupper(trim($reference));
            if(!preg_match('/^[A-Z0-9._:-]{1,120}$/D',$key)||isset($refs[$key]))fail('Referencia histórica de transferencia inconsistente.',409);
            $refs[$key]=true;
        }
        $paid+=$amount;if($method==='efectivo')$cash+=$amount;
        $methods[$method]=true;
        $lines[]=['source_id'=>(int)($direct?$row['id']:$row['payment_id']),'line_number'=>$i+1,'method'=>$method,'amount_clp'=>$amount,'reference'=>$reference];
    }
    $financed=0;
    if($direct){
        if($paid!==$total)fail('Cobros mixtos no concilian con el total de la venta.',409);
    }else{
        $plan=dteOne($db,'SELECT initial_payment_id,initial_payment_clp FROM credit_installment_plans WHERE business_id=? AND account_id=?',[$biz,$account]);
        if(!$plan||(int)$plan['initial_payment_id']!==$lines[0]['source_id']||(int)$plan['initial_payment_clp']!==$paid||$paid>=$total)fail('Pie mixto no concilia con el plan histórico.',409);
        $financed=$total-$paid;
    }
    $policy=dteCardPolicyReady($db)?dteCardPolicy($db,$biz,dteCardSaleDay($sale['created_at'])):null;
    $issues=[];
    if($sale['status']!=='completed')$issues[]='sale_not_active';
    if(!$policy)$issues[]='missing_historical_payment_policy';
    if($account!==null)$issues[]='credit_with_initial_payments_requires_review';
    if(isset($methods['debito'])||isset($methods['tarjeta_credito']))$issues[]='card_component_evidence_pending';
    if(isset($methods['otro']))$issues[]='other_payment_evidence_pending';
    if(!isset($methods['efectivo'],$methods['transferencia'])||count($methods)!==2)$issues[]='outside_cash_transfer_draft_scope';
    if(dteOne($db,'SELECT id FROM customer_returns WHERE business_id=? AND sale_id=? LIMIT 1',[$biz,$id])||($account!==null&&dteOne($db,'SELECT id FROM credit_adjustments WHERE business_id=? AND account_id=? LIMIT 1',[$biz,$account])))$issues[]='returns_or_adjustments_require_review';
    if(dteCardPolicyReady($db)&&dteCardEvidence($db,$biz,$id))$issues[]='existing_card_evidence_requires_review';
    return ['mode'=>$direct?'cash_sale':'credit_initial_payment','sale_id'=>$id,'total_clp'=>$total,'initial_received_clp'=>$paid,'initial_financed_clp'=>$financed,'cash_clp'=>$cash,'lines'=>$lines,'payment_policy'=>$policy?['id'=>(int)$policy['id'],'effective_on'=>$policy['effective_on'],'invoices_enabled'=>(bool)$policy['invoices_enabled'],'receipts_enabled'=>(bool)$policy['receipts_enabled'],'card_receipt_issuer'=>$policy['card_receipt_issuer'],'sii_receipt_model'=>$policy['sii_receipt_model']]:null,'issues'=>$issues,'internal_draft_allowed'=>!$issues,'transmission_enabled'=>false];
}

function dteSaleSnapshot(PDO $db,int $biz,int $sale,int $type,array $config):array{
    advanceRequireInvoiceType($db,$biz,$sale,$type);
    $s=dteOne($db,"SELECT s.id,s.status,s.created_at,s.total_clp,s.payment_method,s.client_id,s.client_name_snapshot,s.client_rut_snapshot,s.customer_mode,h.name AS current_name,h.rut AS current_rut,h.business_activity,h.address,h.commune,h.billing_email,a.id AS credit_account_id,a.client_id AS credit_client_id,a.status AS credit_status,a.original_total_clp AS credit_original_total_clp,a.due_date FROM sales s LEFT JOIN habitual_clients h ON h.business_id=s.business_id AND h.id=s.client_id LEFT JOIN credit_accounts a ON a.business_id=s.business_id AND a.sale_id=s.id WHERE s.business_id=? AND s.id=? FOR UPDATE",[$biz,$sale]);
    if(!$s)fail('Venta no encontrada.',404);
    $mixed=dteMixedPaymentReview($db,$biz,$s);
    if($mixed&&!$mixed['internal_draft_allowed'])fail('Venta con pagos mixtos: revisión tributaria específica pendiente; consulta el desglose interno de pagos.',409);
    if($s['status']!=='completed')fail('Solo se preparan documentos para ventas vigentes.',409);
    $cardEvidence=dteCardDraftGuard($db,$biz,$s,$type);
    $creditReference=null;
    if($s['credit_account_id']!==null){
        if(!in_array($type,[33,34],true))fail('En esta etapa la venta a crédito requiere factura.',409);
        if($s['credit_status']!=='active'||$s['client_id']===null||(int)$s['credit_client_id']!==(int)$s['client_id']||(int)$s['credit_original_total_clp']!==(int)$s['total_clp']||$s['payment_method']!=='otro')fail('Cuenta a crédito no coincide con la venta y cliente originales.',409);
        $account=(int)$s['credit_account_id'];
        $ufTables=creditUFLedgerTables($db);if(count($ufTables)===1)fail('Instalación parcial de libro UF.',503);
        if(creditUFAccount($db,$biz,$account))fail('Crédito reajustable en UF: tratamiento tributario pendiente.',409);
        $due=titoCreditDate($s['due_date']);$saleDay=dteCardSaleDay($s['created_at']);
        if(!$due||$due<=$saleDay||$due>'2050-12-31')fail('Factura a crédito: registra una fecha de vencimiento válida posterior a la venta.',422);
        if(dteOne($db,'SELECT id FROM credit_payments WHERE business_id=? AND account_id=? LIMIT 1',[$biz,$account])||dteOne($db,'SELECT id FROM credit_refunds WHERE business_id=? AND account_id=? LIMIT 1',[$biz,$account]))fail('Cuenta con abonos, anticipos aplicados o reembolsos: revisión tributaria específica pendiente.',409);
        $creditReference=['account_id'=>$account,'mode'=>'CLP_FIXED','original_total_clp'=>(int)$s['credit_original_total_clp'],'due_date'=>$due,'unpaid_at_preview'=>true];
    }
    if(dteOne($db,'SELECT id FROM customer_returns WHERE business_id=? AND sale_id=? LIMIT 1',[$biz,$sale])||dteOne($db,'SELECT ca.id FROM credit_adjustments ca JOIN credit_accounts a ON a.id=ca.account_id AND a.business_id=ca.business_id WHERE a.business_id=? AND a.sale_id=? LIMIT 1',[$biz,$sale]))fail('Venta con ajustes o devoluciones: requiere conciliación tributaria específica.',409);
    $recipient=null;
    if($s['client_id']!==null){
        $rut=titoCommercialRut($s['current_rut']);
        $historical=titoCommercialRut($s['client_rut_snapshot']);
        if($historical!==null&&$rut!==$historical)fail('El RUT actual no coincide con el de la venta. Conciliar identidad.',409);
        if($s['current_name']===null)fail('Ficha de cliente no disponible.',409);
        $recipient=['client_id'=>(int)$s['client_id'],'name'=>$s['current_name'],'rut'=>$rut,'business_activity'=>$s['business_activity'],'address'=>$s['address'],'commune'=>$s['commune'],'billing_email'=>$s['billing_email'],'sale_name_snapshot'=>$s['client_name_snapshot'],'sale_rut_snapshot'=>$s['client_rut_snapshot']];
    }
    if(in_array($type,[33,34],true)){
        if(!$recipient||!$recipient['rut']||!trim((string)$recipient['name'])||!trim((string)$recipient['business_activity'])||!trim((string)$recipient['address'])||!trim((string)$recipient['commune']))fail('Factura: completa RUT, razón social/nombre, giro, dirección y comuna del cliente.',422);
        if($recipient['sale_rut_snapshot']===null)fail('Venta sin RUT histórico: confirmar identidad tributaria antes de preparar factura.',409);
    }
    $st=$db->prepare('SELECT si.id AS sale_item_id,si.product_id,COALESCE(si.product_name_snapshot,p.name) AS product_name,p.sku,si.quantity,si.unit_price_clp,si.subtotal_clp FROM sale_items si JOIN products p ON p.id=si.product_id AND p.business_id=? WHERE si.sale_id=? ORDER BY si.id');
    $st->execute([$biz,$sale]);$lines=$st->fetchAll();$st->closeCursor();
    if(!$lines||count($lines)>80)fail('Detalle de venta no admitido.',409);
    $sum=0;foreach($lines as &$line){
        $sum+=(int)$line['subtotal_clp'];$line['serial_numbers']=serialSaleLineUnits($db,$biz,$sale,(int)$line['sale_item_id']);
    }unset($line);
    if($sum!==(int)$s['total_clp'])fail('Detalle de venta no concilia con su total.',409);
    $commercial=dteCommercialReference($db,$biz,$sale,$lines,$sum,$config);
    return ['version'=>$commercial?2:1,'commercial_reference'=>$commercial,'card_evidence'=>$cardEvidence,'purpose'=>'internal_draft_not_tax_document','document_type'=>$type,'prepared_on'=>quoteToday(),'sale_id'=>$sale,'sale_date'=>$s['created_at'],'issuer'=>$config['issuer'],'config_id'=>(int)$config['id'],'recipient'=>$recipient,'payment'=>['commercial_method'=>$mixed?'mixto':$s['payment_method'],'credit_account_id'=>$s['credit_account_id'],'due_date'=>$s['due_date'],'credit_reference'=>$creditReference]+($mixed?['mixed_review'=>$mixed]:[]),'lines'=>$lines,'commercial_total_clp'=>$sum,'price_basis'=>$config['price_basis'],'tax_status'=>'requires_validation','official_folio'=>null];
}
function openFacturaDevelopmentProbe(int $biz):array{
    // No user-controlled URL, no production endpoint, no secrets in DB/browser/logs.
    $key=getenv('TITO_OPENFACTURA_DEV_KEY_'.$biz);
    if(!is_string($key)||trim($key)==='')return ['status'=>'not_configured'];
    if(!function_exists('curl_init'))return ['status'=>'curl_unavailable'];
    if(preg_match('/[\r\n]/',$key))return ['status'=>'invalid_server_configuration'];
    $ch=curl_init('https://dev-api.haulmer.com/v2/dte/organization');
    curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>['Accept: application/json','apikey: '.$key],CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>12,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
    $raw=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    if($raw===false||$code===0)return ['status'=>'unreachable'];
    if($code!==200)return ['status'=>'provider_error','http_status'=>$code];
    $data=json_decode($raw,true);if(!is_array($data)||!isset($data['rut'])||!is_scalar($data['rut']))return ['status'=>'unexpected_response'];
    return ['status'=>'connected','sandbox_rut'=>(string)$data['rut']];
}
function registerDteRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/config',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];return respond($response,['profile'=>dteProfile(db(),$biz),'config'=>dteConfig(db(),$biz),'environment'=>'development','production_enabled'=>false,'sandbox_key_configured'=>(bool)getenv('TITO_OPENFACTURA_DEV_KEY_'.$biz)]);
    });
    $group->post('/dte/config',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','expected_config_id','business_activity','activity_code','commune','price_basis','evidence_reference']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$expected=originId($b['expected_config_id']??null,'expected_config_id');$basis=$b['price_basis']??'unknown';
        if(!in_array($basis,['unknown','gross','net'],true))fail('Base de precios inválida.',422);
        $activity=dteText($b,'business_activity',80);$code=dteText($b,'activity_code',6);$commune=dteText($b,'commune',20);$ref=dteText($b,'evidence_reference',250);
        if(!preg_match('/^[0-9]{6}$/D',$code))fail('Código de actividad SII de seis dígitos.',422);
        $hash=hash('sha256',json_encode([$uid,$expected,$activity,$code,$commune,$basis,$ref],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));$db=db();$db->beginTransaction();try{originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_config_versions WHERE business_id=? AND request_id=?',[$biz,$rid]);
            if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'config_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $current=dteConfig($db,$biz);if(($current?(int)$current['id']:null)!==$expected)fail('Configuración modificada por otro usuario.',409);
            $profile=dteProfile($db,$biz);$rut=titoCommercialRut($profile['tax_id']??null);
            if(!$rut||!trim((string)($profile['legal_name']??''))||!trim((string)($profile['address']??''))||!trim((string)($profile['city']??'')))fail('Completa la ficha de empresa: RUT válido, razón social, dirección y ciudad.',422);
            $issuer=['rut'=>$rut,'legal_name'=>$profile['legal_name'],'address'=>$profile['address'],'city'=>$profile['city'],'email'=>$profile['email'],'business_activity'=>$activity,'activity_code'=>$code,'commune'=>$commune];
            $s=$db->prepare('INSERT INTO dte_config_versions(business_id,actor_id,issuer_json,price_basis,evidence_reference,request_id,payload_hash) VALUES(?,?,?,?,?,?,?)');$s->execute([$biz,$uid,json_encode($issuer,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$basis,$ref,$rid,$hash]);$id=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'config_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/dte/sandbox/check',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$result=openFacturaDevelopmentProbe($biz);
        return respond($response,$result+['environment'=>'development','production_enabled'=>false]);
    });
    $group->get('/dte/documents',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$p=$request->getQueryParams();$page=filter_var($p['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);$sale=null;if(isset($p['sale_id'])){$sale=filter_var($p['sale_id'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($sale===false)fail('Venta inválida.',422);}
        if($page===false)fail('Página inválida.',422);
        $sql='SELECT d.id,d.sale_id,d.document_type,d.status,d.commercial_total_clp,d.created_at,d.discarded_at,d.discard_reason,s.status AS sale_status FROM dte_documents d JOIN sales s ON s.id=d.sale_id AND s.business_id=d.business_id WHERE d.business_id=?';$args=[$biz];if($sale!==null){$sql.=' AND d.sale_id=?';$args[]=$sale;}
        $s=db()->prepare($sql.' ORDER BY d.id DESC LIMIT 26 OFFSET '.(($page-1)*25));$s->execute($args);$rows=$s->fetchAll();$s->closeCursor();return respond($response,['rows'=>array_slice($rows,0,25),'more'=>count($rows)>25]);
    });
    $group->get('/dte/documents/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$r=dteOne(db(),'SELECT d.id,d.sale_id,d.document_type,d.status,d.snapshot_json,d.created_at,d.discarded_at,d.discard_reason,s.status AS sale_status FROM dte_documents d JOIN sales s ON s.id=d.sale_id AND s.business_id=d.business_id WHERE d.business_id=? AND d.id=?',[$biz,(int)$args['id']]);if(!$r)fail('Borrador no encontrado.',404);
        $r['snapshot']=json_decode($r['snapshot_json'],true,512,JSON_THROW_ON_ERROR);unset($r['snapshot_json']);$r['original']=dteOriginalSummary(db(),$biz,(int)$r['sale_id']);return respond($response,['document'=>$r]);
    });
    $group->post('/dte/documents',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','sale_id','document_type','config_id']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sale=originId($b['sale_id']??null,'sale_id');$cid=originId($b['config_id']??null,'config_id');$type=$b['document_type']??null;
        if(!$sale||!$cid||!in_array($type,[33,34,39,41],true))fail('Selecciona venta y factura o boleta.',422);
        $hash=hash('sha256',json_encode([$uid,$sale,$cid,$type],JSON_THROW_ON_ERROR));$db=db();$db->beginTransaction();try{originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_documents WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'document_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $config=dteConfig($db,$biz);if(!$config||(int)$config['id']!==$cid)fail('Actualiza la configuración tributaria.',409);
            $profile=dteProfile($db,$biz);if(titoCommercialRut($profile['tax_id']??null)!==$config['issuer']['rut']||($profile['legal_name']??null)!==$config['issuer']['legal_name']||($profile['address']??null)!==$config['issuer']['address']||($profile['city']??null)!==$config['issuer']['city'])fail('La ficha de empresa cambió: registra una nueva versión tributaria.',409);
            if(dteOne($db,'SELECT id FROM dte_documents WHERE business_id=? AND active_sale_id=?',[$biz,$sale]))fail('Ya hay un borrador activo para esta venta. Revísalo o descártalo.',409);
            dteOriginalGuard($db,$biz,$sale);
            $snapshot=dteSaleSnapshot($db,$biz,$sale,$type,$config);
            $s=$db->prepare('INSERT INTO dte_documents(business_id,sale_id,active_sale_id,config_id,document_type,snapshot_json,commercial_total_clp,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$sale,$sale,$cid,$type,json_encode($snapshot,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$snapshot['commercial_total_clp'],$uid,$rid,$hash]);$id=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'document_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Ya existe un borrador activo o solicitud duplicada.',409);throw $e;}
    });
    $group->post('/dte/documents/{id:[0-9]+}/discard',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['reason']))fail('Campos no permitidos.',422);$reason=dteText($b,'reason',500);$db=db();$db->beginTransaction();try{originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT sale_id,status,discard_reason,discarded_by FROM dte_documents WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);if(!$old)fail('Borrador no encontrado.',404);
            if($old['status']==='discarded'){if($old['discard_reason']!==$reason||(int)$old['discarded_by']!==$uid)fail('Borrador previamente descartado.',409);$db->commit();return respond($response,['ok'=>true,'already_recorded'=>true]);}
            dteOriginalGuard($db,$biz,(int)$old['sale_id']);
            $s=$db->prepare("UPDATE dte_documents SET status='discarded',active_sale_id=NULL,discard_reason=?,discarded_by=?,discarded_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='draft'");$s->execute([$reason,$uid,$biz,$id]);if($s->rowCount()!==1)fail('Estado modificado.',409);
            $db->commit();return respond($response,['ok'=>true]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
