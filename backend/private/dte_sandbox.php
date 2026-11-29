<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteSandboxReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_sandbox_attempts'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteSandboxJson(array $v):string{return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}
function dteSandboxHash(array $v):string{return hash('sha256',dteSandboxJson($v));}
function dteSandboxUuid():string{
    $b=random_bytes(16);$b[6]=chr((ord($b[6])&15)|64);$b[8]=chr((ord($b[8])&63)|128);$h=bin2hex($b);
    return substr($h,0,8).'-'.substr($h,8,4).'-'.substr($h,12,4).'-'.substr($h,16,4).'-'.substr($h,20);
}
function dteSandboxFixture(int $biz,string $day,bool $previewOnly=false):array{
    // Exclusivamente datos de prueba autorizados configurados fuera del navegador.
    // No se consulta sales, clientes reales, borradores o perfiles de producción.
    if(!$previewOnly&&getenv('TITO_OPENFACTURA_DEV_EMIT_'.$biz)!=='1')fail('Envío de prueba deshabilitado por configuración privada.',503);
    $raw=getenv('TITO_OPENFACTURA_DEV_FIXTURE_'.$biz);$key=getenv('TITO_OPENFACTURA_DEV_KEY_'.$biz);
    if(!is_string($raw)||$raw===''||strlen($raw)>8192||(!$previewOnly&&(!is_string($key)||trim($key)===''||preg_match('/[\r\n]/',$key))))fail('Falta clave o ficha ficticia autorizada en servidor.',503);
    try{$f=json_decode($raw,true,16,JSON_THROW_ON_ERROR);}catch(JsonException $e){fail('Ficha de desarrollo JSON inválida.',503);}
    if(!is_array($f)||($f['test_only']??null)!==true||!is_array($f['issuer']??null)||!is_array($f['recipient']??null))fail('Ficha de prueba no confirmada.',503);
    return dteSandboxFixturePayload($f,$day);
}
function dteSandboxFixturePayload(array $f,string $day):array{
    if(($f['test_only']??null)!==true||!is_array($f['issuer']??null)||!is_array($f['recipient']??null))fail('Ficha de prueba no confirmada.',503);
    $e=$f['issuer'];$r=$f['recipient'];$er=titoCommercialRut($e['rut']??null);$rr=titoCommercialRut($r['rut']??null);
    if(!$er||!$rr||$er===$rr||$rr==='66666666-6'||!preg_match('/^[0-9]{6}$/D',(string)($e['activity_code']??'')))fail('Identidades de prueba o actividad inválidas.',503);
    $issuer=['RUTEmisor'=>$er,'RznSoc'=>dteProviderText($e['name']??null,'emisor de prueba',100),'GiroEmis'=>dteProviderText($e['activity']??null,'giro de prueba',80),'Acteco'=>(int)$e['activity_code'],'DirOrigen'=>dteProviderText($e['address']??null,'dirección de prueba',70),'CmnaOrigen'=>dteProviderText($e['commune']??null,'comuna de prueba',20)];
    $recipient=['RUTRecep'=>$rr,'RznSocRecep'=>dteProviderText($r['name']??null,'receptor de prueba',100),'GiroRecep'=>dteProviderText($r['activity']??null,'giro receptor prueba',40),'DirRecep'=>dteProviderText($r['address']??null,'dirección receptor prueba',70),'CmnaRecep'=>dteProviderText($r['commune']??null,'comuna receptor prueba',20)];
    if(isset($e['branch_code'])){
        if(!is_string($e['branch_code'])||!preg_match('/^[0-9]{1,9}$/D',$e['branch_code']))fail('Código de sucursal SII de prueba inválido.',422);
        $issuer['CdgSIISucur']=$e['branch_code'];
    }
    if(isset($r['contact']))$recipient['Contacto']=dteProviderText($r['contact'],'contacto receptor de prueba',80);
    return ['response'=>['FOLIO'],'dte'=>['Encabezado'=>['IdDoc'=>['TipoDTE'=>33,'Folio'=>0,'FchEmis'=>$day,'FmaPago'=>1],'Emisor'=>$issuer,'Receptor'=>$recipient,'Totales'=>['MntNeto'=>1000,'TasaIVA'=>19,'IVA'=>190,'MntTotal'=>1190]],'Detalle'=>[['NroLinDet'=>1,'NmbItem'=>'PRUEBA TECNICA - NO ES VENTA REAL','QtyItem'=>1,'PrcItem'=>1000,'MontoItem'=>1000]]]];
}
// OF-06 may carry the original token. Never choose between conflicting tokens.
function dteProviderResponseToken(array $v):?string{
    $tokens=[];
    foreach([$v['TOKEN']??null,$v['token']??null,$v['error']['token']??null,$v['error']['TOKEN']??null] as $t){
        if($t===null)continue;
        if(!is_string($t)||trim($t)===''||strlen($t)>250||preg_match('/[\\x00-\\x1f\\x7f]/',$t))return null;
        $tokens[]=$t;
    }
    $tokens=array_values(array_unique($tokens,SORT_STRING));
    return count($tokens)===1?$tokens[0]:null;
}
function dteSandboxResult(int $http,mixed $raw):array{
    $result=['status'=>'uncertain','http_status'=>$http?:null,'provider_token'=>null,'sandbox_folio'=>null,'provider_code'=>null];
    if(!is_string($raw)||strlen($raw)>65536)return $result;
    try{$v=json_decode($raw,true,16,JSON_THROW_ON_ERROR);}catch(JsonException $e){return $result;}
    if(!is_array($v))return $result;
    $token=dteProviderResponseToken($v);$folio=$v['FOLIO']??null;$code=$v['error']['code']??null;
    if(is_string($code)&&preg_match('/^OF-[0-9]{2}$/D',$code))$result['provider_code']=$code;
    if($token!==null)$result['provider_token']=$token;
    if($http>=200&&$http<300&&!array_key_exists('error',$v)&&$result['provider_token']!==null&&is_int($folio)&&$folio>0&&$folio<=9999999999){
        $result['status']='provider_confirmed';$result['sandbox_folio']=$folio;
    }
    return $result;
}
function dteSandboxSend(string $key,string $idempotency,string $body):array{
    // Destino literal de desarrollo, sin redirecciones, sin reintentos.
    $ch=curl_init('https://dev-api.haulmer.com/v2/dte/document');$raw='';
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','apikey: '.$key,'Idempotency-Key: '.$idempotency],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>65536)return 0;$raw.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    return dteSandboxResult($http,$ok===false?null:$raw);
}
function dteSandboxHistory(PDO $db,int $biz):array{
    $s=$db->prepare('SELECT id,issue_on,document_type,sandbox_rut,status,http_status,sandbox_folio,provider_code,payload_sha256,created_at,finished_at FROM dte_sandbox_attempts WHERE business_id=? ORDER BY id DESC LIMIT 30');$s->execute([$biz]);$rows=$s->fetchAll();$s->closeCursor();return $rows;
}
function registerDteSandboxRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/sandbox/attempts',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();$ready=dteSandboxReady($db);$preview=null;$error=null;
        if($ready){try{$p=dteSandboxFixture($biz,quoteToday());$preview=['sha256'=>dteSandboxHash($p),'issuer_rut'=>$p['dte']['Encabezado']['Emisor']['RUTEmisor'],'recipient_rut'=>$p['dte']['Encabezado']['Receptor']['RUTRecep'],'total_clp'=>1190,'issue_on'=>quoteToday()];}catch(HttpError $e){$error=$e->getMessage();}}
        return respond($response,['enabled'=>$ready,'environment'=>'development','production_enabled'=>false,'fixture'=>$preview,'fixture_error'=>$error,'attempts'=>$ready?dteSandboxHistory($db,$biz):[]]);
    });
    $group->post('/dte/sandbox/attempts',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','fixture_sha256','confirmed_test_only'])||($b['confirmed_test_only']??false)!==true)fail('Confirma emisión exclusivamente de prueba.',422);
        $rid=titoCreditUuid($b['request_id']??null);$expected=$b['fixture_sha256']??null;
        if(!is_string($expected)||!preg_match('/^[a-f0-9]{64}$/D',$expected))fail('Consulta primero la ficha de prueba.',422);
        $db=db();if(!dteSandboxReady($db))fail('Instala SQL 050.',503);
        // Una repetición nunca llama otra vez al proveedor, incluso si cambió la configuración.
        $prior=dteOne($db,'SELECT id,payload_sha256 FROM dte_sandbox_attempts WHERE business_id=? AND request_id=?',[$biz,$rid]);
        if($prior){if(!hash_equals($prior['payload_sha256'],$expected))fail('Solicitud reutilizada.',409);return respond($response,['ok'=>true,'attempt_id'=>(int)$prior['id'],'reused'=>true]);}
        if(!function_exists('curl_init'))fail('cURL no disponible.',503);
        $day=quoteToday();$payload=dteSandboxFixture($biz,$day);$hash=dteSandboxHash($payload);
        if(!hash_equals($hash,$expected))fail('Ficha o fecha de prueba cambió; consulta nuevamente.',409);
        $issuer=$payload['dte']['Encabezado']['Emisor']['RUTEmisor'];
        $probe=openFacturaDevelopmentProbe($biz);
        if(($probe['status']??null)!=='connected'||titoCommercialRut($probe['sandbox_rut']??null)!==$issuer)fail('La clave de desarrollo no corresponde al emisor de la ficha de prueba.',409);
        $key=getenv('TITO_OPENFACTURA_DEV_KEY_'.$biz);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $prior=dteOne($db,'SELECT id,payload_sha256 FROM dte_sandbox_attempts WHERE business_id=? AND request_id=?',[$biz,$rid]);
            if($prior){if(!hash_equals($prior['payload_sha256'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'attempt_id'=>(int)$prior['id'],'reused'=>true]);}
            $prior=dteOne($db,'SELECT id FROM dte_sandbox_attempts WHERE business_id=? AND payload_sha256=?',[$biz,$hash]);
            if($prior){$db->commit();return respond($response,['ok'=>true,'attempt_id'=>(int)$prior['id'],'reused'=>true]);}
            dteReviewTestGuard($db,$biz);
            $idempotency=dteSandboxUuid();$body=dteSandboxJson($payload);
            $st=$db->prepare('INSERT INTO dte_sandbox_attempts(business_id,actor_id,request_id,idempotency_key,payload_sha256,payload_json,sandbox_rut,issue_on) VALUES(?,?,?,?,?,?,?,?)');
            $st->execute([$biz,$uid,$rid,$idempotency,$hash,$body,$issuer,$day]);$id=(int)$db->lastInsertId();$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        // Si el proceso termina aquí, queda reservado: nunca reenviar automáticamente.
        try{$result=dteSandboxSend($key,$idempotency,$body);}catch(Throwable $e){$result=dteSandboxResult(0,null);}
        $st=$db->prepare("UPDATE dte_sandbox_attempts SET status=?,http_status=?,provider_token=?,sandbox_folio=?,provider_code=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='reserved'");
        $st->execute([$result['status'],$result['http_status'],$result['provider_token'],$result['sandbox_folio'],$result['provider_code'],$biz,$id]);
        if($st->rowCount()!==1)fail('Resultado de prueba no confirmado; consultar historial, no reenviar.',409);
        return respond($response,['ok'=>true,'attempt_id'=>$id,'status'=>$result['status'],'environment'=>'development','production_enabled'=>false],201);
    });
}
