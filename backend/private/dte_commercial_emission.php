<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteCommercialEmissionEnabled(int $biz):bool{
    // Release gate: intentionally closed in this development stage.
    // Opening requires tested reconciliation, commercial mutation guards and explicit rollout.
    return false;
}
function dteCommercialAttemptsReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_commercial_attempts'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteCommercialAttempt(PDO $db,int $biz,int $sale):?array{
    if(!dteCommercialAttemptsReady($db))return null;
    return dteOne($db,'SELECT id,sale_id,draft_id,review_id,document_type,folio,issue_on,total_clp,status,http_status,provider_code,created_at,finished_at FROM dte_commercial_attempts WHERE business_id=? AND sale_id=?'.dteAttemptActiveSql($db,'sale'),[$biz,$sale]);
}
function dteCommercialAttemptGuard(PDO $db,int $biz,int $sale):void{
    if(dteCommercialAttempt($db,$biz,$sale))fail('La venta tiene un intento de emisión comercial. Consulta el resultado; no generes otro documento.',409);
}
// Called under the same company lock as commercial emission and reconciliation.
function dteMutationAllowedByEvidence(?array $attempt,?array $original,bool $reconciled,?array $guide):bool{
    if($attempt!==null&&($attempt['status']!=='provider_confirmed'||!$reconciled||$original===null))return false;
    if($guide!==null&&($guide['status']!=='provider_confirmed'||empty($guide['reconciliation'])||$original===null))return false;
    return true;
}
function dteSaleMutationGuard(PDO $db,int $biz,int $sale):void{
    if(!$db->inTransaction())throw new RuntimeException('Se requiere transacción para revisión tributaria de la venta.');
    $attempt=dteCommercialAttempt($db,$biz,$sale);
    $guide=dteGuideInvoiceState($db,$biz,$sale);
    if($attempt===null&&$guide===null)return;
    $original=dteOriginalReady($db)?dteOne($db,"SELECT id FROM dte_original_documents WHERE business_id=? AND sale_id=? AND environment='production'",[$biz,$sale]):null;
    $reconciled=$attempt!==null&&$original!==null&&dteCommercialReconciliationReady($db)&&
        (bool)dteOne($db,'SELECT id FROM dte_commercial_reconciliations WHERE business_id=? AND attempt_id=? AND original_id=?',[$biz,$attempt['id'],$original['id']]);
    if(!dteMutationAllowedByEvidence($attempt,$original,$reconciled,$guide))fail('La venta tiene un documento tributario pendiente de resolución. Registra la evaluación del cliente y coordina la regularización antes de modificar stock o saldo. No reemitas.',409);
}
function dteCommercialEmissionResult(int $http,?string $raw):array{
    $r=['status'=>'uncertain','http_status'=>$http?:null,'provider_token'=>null,'folio'=>null,'provider_code'=>null];
    if($raw===null||strlen($raw)>65536)return $r;
    $v=json_decode($raw,true,16);
    if(!is_array($v))return $r;
    $code=$v['error']['code']??null;
    if(is_string($code)&&preg_match('/^OF-[0-9]{2}$/D',$code))$r['provider_code']=$code;
    $token=dteProviderResponseToken($v);
    if(is_string($token)&&strlen($token)>0&&strlen($token)<=250&&!preg_match('/[\x00-\x1f\x7f]/',$token))$r['provider_token']=$token;
    $folio=$v['FOLIO']??null;
    if($http>=200&&$http<300&&!array_key_exists('error',$v)&&$r['provider_token']!==null&&(is_int($folio)||is_string($folio))&&preg_match('/^[1-9][0-9]{0,9}$/D',(string)$folio)){
        $r['status']='provider_confirmed';$r['folio']=(string)$folio;
    }elseif(in_array($http,[400,422],true)&&$r['provider_token']===null&&!isset($v['TOKEN'],$v['token'])&& !array_key_exists('TOKEN',$v)&&!array_key_exists('token',$v)&&!array_key_exists('token',is_array($v['error']??null)?$v['error']:[])&&!array_key_exists('TOKEN',is_array($v['error']??null)?$v['error']:[])&&$folio===null&&in_array($r['provider_code'],['OF-01','OF-02','OF-05','OF-08','OF-09','OF-10','OF-20'],true)){
        // Validation rejection requires review, not automatic release or retry.
        $r['status']='rejected_review';
    }
    return $r;
}
function dteCommercialTransmit(int $biz,string $key,string $idem,string $body):array{
    if(!dteCommercialEmissionEnabled($biz))fail('Emisión comercial deshabilitada en esta versión.',503);
    $ch=curl_init('https://api.haulmer.com/v2/dte/document');$raw='';
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','apikey: '.$key,'Idempotency-Key: '.$idem],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>65536)return 0;$raw.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    return dteCommercialEmissionResult($http,$ok===false?null:$raw);
}
function registerDteCommercialEmissionRoutes(RouteCollectorProxy $group):void{
    $group->get('/sales/{id:[0-9]+}/dte-emission',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$sale=(int)$args['id'];$db=db();
        if(!dteOne($db,'SELECT id FROM sales WHERE business_id=? AND id=?',[$biz,$sale]))fail('Venta no encontrada.',404);
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>dteCommercialAttemptsReady($db),'production_emission_enabled'=>dteCommercialEmissionEnabled($biz),'attempt'=>dteCommercialAttempt($db,$biz,$sale)]);
    });
    $group->post('/dte/documents/{id:[0-9]+}/emit',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','payload_sha256','confirmed'])||($b['confirmed']??false)!==true)fail('Confirma emisión oficial.',422);
        $rid=titoCreditUuid($b['request_id']??null);$expected=$b['payload_sha256']??null;
        if(!is_string($expected)||!preg_match('/^[a-f0-9]{64}$/D',$expected))fail('Prepara primero la solicitud.',422);
        $db=db();if(!dteCommercialAttemptsReady($db))fail('Instala SQL 061.',503);
        $draft=dteOne($db,'SELECT sale_id FROM dte_documents WHERE business_id=? AND id=?',[$biz,$id]);if(!$draft)fail('Borrador no encontrado.',404);
        $sale=(int)$draft['sale_id'];
        if($prior=dteCommercialAttempt($db,$biz,$sale))return respond($response,['ok'=>true,'reused'=>true,'attempt'=>$prior]);
        if(!dteCommercialEmissionEnabled($biz))fail('Emisión oficial aún deshabilitada. No se realizó ningún envío.',503);
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            if($prior=dteCommercialAttempt($db,$biz,$sale)){$db->commit();return respond($response,['ok'=>true,'reused'=>true,'attempt'=>$prior]);}
            $fresh=dteTaxReviewData($db,$biz,$id);
            $saved=dteOne($db,'SELECT id,result_status,result_json FROM dte_tax_reviews WHERE business_id=? AND document_id=? ORDER BY id DESC LIMIT 1',[$biz,$id]);
            if(!$saved||$saved['result_status']!=='reconciled'||dteProviderReviewContent($fresh)!==dteProviderReviewContent(json_decode($saved['result_json'],true,64,JSON_THROW_ON_ERROR)))fail('Revisión tributaria no vigente.',409);
            $row=dteOne($db,'SELECT snapshot_json FROM dte_documents WHERE business_id=? AND id=?',[$biz,$id]);$snapshot=json_decode($row['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
            $day=quoteToday();$type=(int)$fresh['document_type'];$rate=in_array($type,[39,41],true)?titoCurrencyRate($db,$biz,$day):null;
            $built=dteInvoicePayloadForSale($db,$biz,$snapshot,$fresh,$day,$rate);$payload=$built['payload'];
            if(!hash_equals(dteSandboxHash($payload),$expected))fail('Solicitud cambió; prepara nuevamente.',409);
            $h=$payload['dte']['Encabezado'];if(titoCommercialRut($h['Emisor']['RUTEmisor'])!==$rut)fail('Emisor no coincide con proveedor.',409);
            // Only request folio/token. XML/PDF are recovered independently; do not retain large responses.
            $payload['response']=['FOLIO'];$body=dteSandboxJson($payload);$idem=dteSandboxUuid();
            $st=$db->prepare('INSERT INTO dte_commercial_attempts(business_id,sale_id,draft_id,review_id,actor_id,request_id,idempotency_key,payload_sha256,payload_json,issuer_rut,recipient_rut,document_type,issue_on,total_clp) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $st->execute([$biz,$sale,$id,(int)$saved['id'],$uid,$rid,$idem,hash('sha256',$body),$body,$rut,$h['Receptor']['RUTRecep'],$type,$day,$h['Totales']['MntTotal']]);$attemptId=(int)$db->lastInsertId();$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        // Durable reservation before remote side effect; no automatic retry even on timeout.
        try{$r=dteCommercialTransmit($biz,$key,$idem,$body);}catch(Throwable $e){$r=dteCommercialEmissionResult(0,null);}
        $st=$db->prepare("UPDATE dte_commercial_attempts SET status=?,http_status=?,provider_token=?,folio=?,provider_code=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='reserved'");
        $st->execute([$r['status'],$r['http_status'],$r['provider_token'],$r['folio'],$r['provider_code'],$biz,$attemptId]);
        if($st->rowCount()!==1)fail('Resultado no confirmado; consulta el intento, no reemitas.',409);
        return respond($response,['ok'=>true,'attempt'=>dteCommercialAttempt($db,$biz,$sale)],201);
    });
}
