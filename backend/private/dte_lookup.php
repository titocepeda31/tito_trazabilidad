<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// Read-only provider transport. Never accepts a client host, path, API key or issuer.
function dteLookupInput(array $q):array{
    $type=$q['type']??'';$folio=$q['folio']??'';
    if(!is_string($type)||!in_array($type,['33','34','39','41','52','56','61'],true)||!is_string($folio)||!preg_match('/^[1-9][0-9]{0,9}$/D',$folio))fail('Selecciona un tipo DTE y folio válidos.',422);
    return ['type'=>(int)$type,'folio'=>$folio];
}
function dteLookupHttp(string $environment,string $path,string $key):array{
    if(!function_exists('curl_init'))fail('Extensión cURL no disponible.',503);
    $hosts=['development'=>'https://dev-api.haulmer.com','production'=>'https://api.haulmer.com'];
    if(!isset($hosts[$environment])||!preg_match('#^/v2/dte/(?:organization|document/[0-9]+-[0-9Kk]/(?:33|34|39|41|52|56|61)/[1-9][0-9]{0,9}/status)$#D',$path))fail('Ruta de consulta inválida.',500);
    $ch=curl_init($hosts[$environment].$path);$raw='';
    curl_setopt_array($ch,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPHEADER=>['Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>65536)return 0;$raw.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    return [$http,$ok===false?null:$raw];
}
function dteLookupStatus(int $http,?string $raw,string $folio):array{
    $out=['result'=>'provider_error','sii_status'=>'not_checked','http_status'=>$http?:null];
    if($raw===null){$out['result']='unreachable';return $out;}
    if($http===404){$out['result']='not_found';return $out;}
    if(in_array($http,[401,403],true)){$out['result']='unauthorized';return $out;}
    if($http===429){$out['result']='rate_limited';return $out;}
    if($http<200||$http>=300)return $out;
    $v=json_decode($raw,true,8);
    if(!is_array($v)||array_key_exists('error',$v)||!is_string($v['status']??null)){$out['result']='unexpected_response';return $out;}
    if(isset($v['folio'])&&(!is_scalar($v['folio'])||(string)$v['folio']!==$folio)){$out['result']='identity_mismatch';return $out;}
    $map=['aceptado'=>'accepted','pendiente'=>'pending','rechazado'=>'rejected','aceptado con reparo'=>'accepted_with_observations'];
    $status=$map[strtolower(trim($v['status']))]??null;
    if($status===null){$out['result']='unexpected_response';return $out;}
    return ['result'=>'found','sii_status'=>$status,'http_status'=>$http];
}
function dteLookupIdentity(PDO $db,int $biz,string $environment):array{
    if($environment==='production'){
        // Independent opt-in for reads, not permission to emit.
        if(getenv('TITO_OPENFACTURA_PROD_READ_'.$biz)!=='1')fail('Consulta comercial a OpenFactura aún no habilitada para esta empresa.',503);
        $key=getenv('TITO_OPENFACTURA_PROD_KEY_'.$biz);
        $profile=dteProfile($db,$biz);$expected=titoCommercialRut($profile['tax_id']??null);
        if(!$expected)fail('Configura el RUT emisor de la empresa.',409);
    }else{
        // Shared public sandbox credentials cannot authorize browsing arbitrary test documents.
        $key=getenv('TITO_OPENFACTURA_DEV_KEY_'.$biz);$expected=null;
    }
    if(!is_string($key)||trim($key)===''||preg_match('/[\r\n]/',$key))fail('Falta clave privada válida para este ambiente.',503);
    [$http,$raw]=dteLookupHttp($environment,'/v2/dte/organization',$key);
    $v=$raw!==null?json_decode($raw,true,16):null;
    if($http!==200||!is_array($v))fail('No se pudo confirmar la organización de OpenFactura.',502);
    try{$rut=titoCommercialRut($v['rut']??null);}catch(HttpError $e){fail('RUT del proveedor no reconocido.',502);}
    if(!$rut||($expected!==null&&$rut!==$expected))fail('La organización del proveedor no coincide con el emisor autorizado.',409);
    return [$rut,$key];
}
function registerDteLookupRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/provider/lookup',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$q=$request->getQueryParams();$input=dteLookupInput($q);$db=db();
        [$rut,$key]=dteLookupIdentity($db,$biz,'production');
        [$http,$raw]=dteLookupHttp('production','/v2/dte/document/'.$rut.'/'.$input['type'].'/'.$input['folio'].'/status',$key);
        return respond($response->withHeader('Cache-Control','no-store'),['environment'=>'production','source'=>'openfactura','issuer_rut'=>$rut,'document_type'=>$input['type'],'folio'=>$input['folio'],'checked_at'=>gmdate('c'),'production_emission_enabled'=>false]+dteLookupStatus($http,$raw,$input['folio']));
    });
    $group->get('/dte/sandbox/lookup',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$input=dteLookupInput($request->getQueryParams());$db=db();
        if(!dteSandboxReady($db))fail('Instala el registro de pruebas.',503);
        $attempt=dteOne($db,"SELECT sandbox_rut FROM dte_sandbox_attempts WHERE business_id=? AND document_type=? AND sandbox_folio=? AND status='provider_confirmed' LIMIT 1",[$biz,$input['type'],$input['folio']]);
        if(!$attempt&&function_exists('dteLabReady')&&dteLabReady($db))$attempt=dteOne($db,"SELECT sandbox_rut FROM dte_lab_attempts WHERE business_id=? AND document_type=? AND folio=? AND status='provider_confirmed' LIMIT 1",[$biz,$input['type'],$input['folio']]);
        if(!$attempt)fail('Solo se consultan folios de prueba confirmados y asociados a esta empresa. Para intentos inciertos usa su recuperación.',404);
        [$rut,$key]=dteLookupIdentity($db,$biz,'development');
        if(titoCommercialRut($attempt['sandbox_rut'])!==$rut)fail('El emisor de prueba no coincide.',409);
        [$http,$raw]=dteLookupHttp('development','/v2/dte/document/'.$rut.'/'.$input['type'].'/'.$input['folio'].'/status',$key);
        return respond($response->withHeader('Cache-Control','no-store'),['environment'=>'development','source'=>'openfactura','issuer_rut'=>$rut,'document_type'=>$input['type'],'folio'=>$input['folio'],'checked_at'=>gmdate('c'),'production_emission_enabled'=>false]+dteLookupStatus($http,$raw,$input['folio']));
    });
}
