<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteCardPolicyReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('dte_payment_policies','dte_card_sale_evidence')");
    $n=(int)$s->fetchColumn();$s->closeCursor();return $n===2;
}
function dteCardPolicy(PDO $db,int $biz,string $day):?array{
    return dteOne($db,'SELECT id,effective_on,invoices_enabled,receipts_enabled,card_provider,other_provider,sii_receipt_model,card_receipt_issuer,evidence_reference FROM dte_payment_policies WHERE business_id=? AND effective_on<=? ORDER BY effective_on DESC,id DESC LIMIT 1',[$biz,$day]);
}
function dteCardPolicyLatest(PDO $db,int $biz):?int{
    $r=dteOne($db,'SELECT id FROM dte_payment_policies WHERE business_id=? ORDER BY id DESC LIMIT 1',[$biz]);return $r?(int)$r['id']:null;
}
function dteCardRoute(array $policy,int $type,string $method):string{
    if(!in_array($type,[33,34,39,41],true))fail('Tipo DTE inválido.',422);
    if(in_array($type,[33,34],true)){
        if(!(int)$policy['invoices_enabled'])fail('Facturación Tito deshabilitada para esa fecha.',409);return 'tito';
    }
    if($method==='tarjeta'){
        $route=$policy['card_receipt_issuer'];
        if(($policy['sii_receipt_model']==='voucher'&&$route!=='voucher')||($policy['sii_receipt_model']==='always_receipt'&&!in_array($route,['external','tito'],true)))fail('Modelo de emisión inconsistente.',409);
        if($route!=='tito')return $route;
    }
    if(!(int)$policy['receipts_enabled'])fail('Boletas Tito deshabilitadas para esa fecha.',409);
    return 'tito';
}
function dteCardEvidence(PDO $db,int $biz,int $sale):?array{
    return dteOne($db,'SELECT e.id,e.policy_id,e.document_type,e.document_route,e.paid_on,e.amount_clp,e.terminal_alias,e.operation_reference,e.authorization_code,e.external_folio,e.evidence_reference,p.card_provider,p.other_provider,p.sii_receipt_model,p.card_receipt_issuer,p.invoices_enabled,p.receipts_enabled FROM dte_card_sale_evidence e JOIN dte_payment_policies p ON p.id=e.policy_id AND p.business_id=e.business_id WHERE e.business_id=? AND e.sale_id=?',[$biz,$sale]);
}
function dteCardSaleDay(string $created):string{
    return (new DateTimeImmutable($created,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Santiago'))->format('Y-m-d');
}
function dteCardDraftGuard(PDO $db,int $biz,array $sale,int $type):?array{
    if(!dteCardPolicyReady($db))fail('Instala SQL 049 y configura emisión tributaria.',503);
    $day=dteCardSaleDay($sale['created_at']);
    if($sale['payment_method']!=='tarjeta'){
        $p=dteCardPolicy($db,$biz,$day);if(!$p)fail('Falta configuración de emisión vigente a fecha de venta.',409);
        dteCardRoute($p,$type,$sale['payment_method']);return null;
    }
    if($sale['credit_account_id']!==null)fail('Venta a crédito con tarjeta: revisión específica pendiente.',409);
    $e=dteCardEvidence($db,$biz,(int)$sale['id']);if(!$e)fail('Registra el comprobante manual de tarjeta en Documentos tributarios → Pagos con tarjeta.',409);
    if((int)$e['amount_clp']!==(int)$sale['total_clp']||(int)$e['document_type']!==$type)fail('El comprobante registrado no corresponde al importe o tipo solicitado.',409);
    if(dteCardRoute($e,$type,'tarjeta')!==$e['document_route'])fail('Ruta tributaria inconsistente.',409);
    if($e['document_route']!=='tito')fail('Esta venta ya tiene voucher válido como boleta o boleta externa registrada. No preparar otro DTE.',409);
    return $e;
}
function registerDteCardPolicyRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/payment-policy',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();$ready=dteCardPolicyReady($db);$day=quoteToday();
        return respond($response,['enabled'=>$ready,'today'=>$day,'policy'=>$ready?dteCardPolicy($db,$biz,$day):null,'latest_id'=>$ready?dteCardPolicyLatest($db,$biz):null,'terminal_mode'=>'manual']);
    });
    $group->post('/dte/payment-policy',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','expected_id','effective_on','invoices_enabled','receipts_enabled','card_provider','other_provider','sii_receipt_model','card_receipt_issuer','evidence_reference']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$expected=originId($b['expected_id']??null,'expected_id');$day=dteTaxDay($b['effective_on']??null);$invoice=$b['invoices_enabled']??null;$receipt=$b['receipts_enabled']??null;$provider=$b['card_provider']??null;$model=$b['sii_receipt_model']??null;$issuer=$b['card_receipt_issuer']??null;
        if(!is_bool($invoice)||!is_bool($receipt)||!in_array($provider,['transbank','getnet','sumup','other'],true)||!in_array($model,['voucher','always_receipt'],true)||($model==='voucher'&&$issuer!=='voucher')||($model==='always_receipt'&&!in_array($issuer,['external','tito'],true))||($issuer==='tito'&&!$receipt))fail('Configuración de emisión inválida.',422);
        $other=$provider==='other'?dteText($b,'other_provider',80):null;$ref=dteText($b,'evidence_reference',250);
        $hash=hash('sha256',json_encode([$uid,$expected,$day,$invoice,$receipt,$provider,$other,$model,$issuer,$ref],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);if(!dteCardPolicyReady($db))fail('Instala SQL 049.',503);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_payment_policies WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'policy_id'=>(int)$old['id']]);}
            if(dteCardPolicyLatest($db,$biz)!==$expected)fail('Configuración modificada. Consulta nuevamente.',409);
            $s=$db->prepare('INSERT INTO dte_payment_policies(business_id,effective_on,invoices_enabled,receipts_enabled,card_provider,other_provider,sii_receipt_model,card_receipt_issuer,evidence_reference,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$day,(int)$invoice,(int)$receipt,$provider,$other,$model,$issuer,$ref,$uid,$rid,$hash]);$id=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'policy_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/dte/card-sales/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$sale=(int)$args['id'];$db=db();if(!dteCardPolicyReady($db))fail('Instala SQL 049.',503);
        $s=dteOne($db,'SELECT s.id,s.total_clp,s.payment_method,s.status,s.created_at,a.id AS credit_account_id FROM sales s LEFT JOIN credit_accounts a ON a.sale_id=s.id AND a.business_id=s.business_id WHERE s.business_id=? AND s.id=?',[$biz,$sale]);
        if(!$s||$s['payment_method']!=='tarjeta'||$s['credit_account_id']!==null||$s['status']!=='completed')fail('Venta directa con tarjeta vigente no encontrada.',404);
        $day=dteCardSaleDay($s['created_at']);return respond($response,['sale_id'=>$sale,'amount_clp'=>(int)$s['total_clp'],'sale_on'=>$day,'policy'=>dteCardPolicy($db,$biz,$day),'evidence'=>dteCardEvidence($db,$biz,$sale)]);
    });
    $group->post('/dte/card-sales/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$sale=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','policy_id','document_type','amount_clp','paid_on','terminal_alias','operation_reference','authorization_code','external_folio','evidence_reference','confirmed']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$pid=originId($b['policy_id']??null,'policy_id');$type=$b['document_type']??null;$amount=titoCreditUnsigned($b['amount_clp']??null,'importe comprobado',1);$day=dteTaxDay($b['paid_on']??null);
        $terminal=dteText($b,'terminal_alias',80);$op=dteText($b,'operation_reference',120);$auth=dteText($b,'authorization_code',80,false);$folio=dteText($b,'external_folio',30,false);$ref=dteText($b,'evidence_reference',250);
        if(!$pid||!in_array($type,[33,34,39,41],true)||($b['confirmed']??false)!==true)fail('Confirma datos del comprobante y documento.',422);
        if($folio!==null&&!preg_match('/^[1-9][0-9]{0,19}$/D',$folio))fail('Folio externo inválido.',422);
        $hash=hash('sha256',json_encode([$uid,$sale,$pid,$type,$amount,$day,$terminal,$op,$auth,$folio,$ref],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);if(!dteCardPolicyReady($db))fail('Instala SQL 049.',503);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_card_sale_evidence WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'evidence_id'=>(int)$old['id']]);}
            $s=dteOne($db,'SELECT s.id,s.total_clp,s.payment_method,s.status,s.created_at,a.id AS credit_account_id FROM sales s LEFT JOIN credit_accounts a ON a.sale_id=s.id AND a.business_id=s.business_id WHERE s.business_id=? AND s.id=? FOR UPDATE',[$biz,$sale]);
            if(!$s||$s['status']!=='completed'||$s['payment_method']!=='tarjeta'||$s['credit_account_id']!==null||$amount!==(int)$s['total_clp']||$day!==dteCardSaleDay($s['created_at']))fail('La venta debe estar vigente y coincidir con el importe y fecha del comprobante; casos distintos requieren revisión.',409);
            $p=dteCardPolicy($db,$biz,$day);if(!$p||(int)$p['id']!==$pid)fail('Modelo de emisión cambió o no está configurado para la fecha.',409);
            $route=dteCardRoute($p,$type,'tarjeta');
            if(($route==='external')!==($folio!==null))fail('Solo boleta externa requiere folio externo.',422);
            dteOriginalGuard($db,$biz,$sale);
            if($folio!==null&&dteOne($db,'SELECT id FROM dte_original_documents WHERE business_id=? AND document_type=? AND folio=?',[$biz,$type,(int)$folio]))fail('Folio original ya registrado.',409);
            if(dteCardEvidence($db,$biz,$sale)||dteOne($db,'SELECT id FROM dte_documents WHERE business_id=? AND active_sale_id=?',[$biz,$sale]))fail('Venta ya tiene registro tributario o borrador activo. Revisa antes de continuar.',409);
            $st=$db->prepare('INSERT INTO dte_card_sale_evidence(business_id,sale_id,policy_id,document_type,document_route,paid_on,amount_clp,terminal_alias,operation_reference,authorization_code,external_folio,evidence_reference,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([$biz,$sale,$pid,$type,$route,$day,$amount,$terminal,$op,$auth,$folio,$ref,$uid,$rid,$hash]);$id=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'evidence_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Comprobante, folio o venta ya registrado.',409);throw $e;}
    });
}
