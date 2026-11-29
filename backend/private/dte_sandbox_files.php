<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
const DTE_SANDBOX_FILE_MAX=2097152;

function dteSandboxFilesReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_sandbox_files'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok&&dteSandboxReady($db);
}
function dteSandboxFileAttempt(PDO $db,int $biz,int $id,bool $lock=false):array{
    $a=dteOne($db,'SELECT * FROM dte_sandbox_attempts WHERE business_id=? AND id=?'.($lock?' FOR UPDATE':''),[$biz,$id]);
    if(!$a)fail('Intento no encontrado.',404);
    if($a['status']!=='provider_confirmed'||(int)$a['sandbox_folio']<=0||!is_string($a['provider_token'])||$a['provider_token']==='')fail('Se requiere emisión de desarrollo confirmada.',409);
    dteSandboxQueryOrigin($a);return $a;
}
function dteSandboxFileDecode(string $raw,string $kind):string{
    if(!in_array($kind,['pdf','xml'],true)||strlen($raw)>3000000)fail('Respuesta de archivo fuera de alcance.',502);
    try{$v=json_decode($raw,true,8,JSON_THROW_ON_ERROR);}catch(JsonException $e){fail('Respuesta de archivo no reconocida.',502);}
    // Contrato documentado: objeto con clave xml/pdf. Se admite string JSON base64.
    if(is_array($v)&&array_key_exists('error',$v))fail('Respuesta de archivo contradictoria.',502);
    $b=is_array($v)?($v[$kind]??null):$v;
    if(!is_string($b)||strlen($b)>2796204||!preg_match('/^[A-Za-z0-9+\/]+={0,2}$/D',$b))fail('Archivo base64 inválido.',502);
    $bytes=base64_decode($b,true);
    if($bytes===false||$bytes===''||strlen($bytes)>DTE_SANDBOX_FILE_MAX||base64_encode($bytes)!==$b)fail('Contenido de archivo inválido.',502);
    return $bytes;
}
function dteSandboxXmlCheck(string $xml,array $origin,int $folio):void{
    if(!class_exists(DOMDocument::class))fail('Extensión DOM requerida para cotejar XML.',503);
    // No DTD, entidades externas, sustitución de entidades ni acceso a red.
    if(str_contains($xml,"\0")||preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i',$xml))fail('XML con DTD, entidades o codificación no permitida.',502);
    $doc=new DOMDocument();$doc->resolveExternals=false;$doc->substituteEntities=false;$doc->validateOnParse=false;
    $previous=libxml_use_internal_errors(true);
    try{$ok=$doc->loadXML($xml,LIBXML_NONET); }finally{libxml_clear_errors();libxml_use_internal_errors($previous);}
    if(!$ok||$doc->doctype!==null)fail('XML inválido.',502);
    $xp=new DOMXPath($doc);
    $docs=$xp->query('//*[local-name()="DTE"]/*[local-name()="Documento"]');
    if(!$docs||$docs->length!==1)fail('Se requiere exactamente un documento DTE.',502);
    $node=$docs->item(0);
    $get=static function(string $path)use($xp,$node):string{
        $q=$xp->query('./'.implode('/',array_map(static fn($x)=>'*[local-name()="'.$x.'"]',explode('/',$path))),$node);
        if(!$q||$q->length!==1)fail('XML sin campo único: '.$path,502);
        return trim($q->item(0)->textContent);
    };
    $h='Encabezado/';
    if(titoCommercialRut($get($h.'Emisor/RUTEmisor'))!==$origin['issuer']||titoCommercialRut($get($h.'Receptor/RUTRecep'))!==$origin['recipient']||dteSandboxQueryNumber($get($h.'IdDoc/TipoDTE'))!==33||dteSandboxQueryNumber($get($h.'IdDoc/Folio'))!==$folio||$get($h.'IdDoc/FchEmis')!==$origin['day']||dteSandboxQueryNumber($get($h.'Totales/MntNeto'))!==$origin['net']||dteSandboxQueryNumber($get($h.'Totales/IVA'))!==$origin['vat']||dteSandboxQueryNumber($get($h.'Totales/MntTotal'))!==$origin['total'])fail('XML no coincide con el intento de prueba.',409);
    $details=$xp->query('./*[local-name()="Detalle"]',$node);
    if(!$details||$details->length!==1)fail('Detalle XML no corresponde a ficha de prueba.',409);
    $q=$xp->query('./*[local-name()="Detalle"]/*[local-name()="NmbItem"]',$node);
    if(!$q||$q->length!==1||trim($q->item(0)->textContent)!=='PRUEBA TECNICA - NO ES VENTA REAL')fail('Descripción XML no coincide con ficha de prueba.',409);
}
function dteSandboxPdfCheck(string $bytes):void{
    if(!preg_match('/^%PDF-[12]\.[0-9]/D',$bytes)||!str_contains(substr($bytes,-2048),'%%EOF'))fail('PDF no reconocido o incompleto.',502);
}
function dteSandboxFileFetch(array $a,string $kind,string $key):string{
    $rut=titoCommercialRut($a['sandbox_rut']);$folio=(int)$a['sandbox_folio'];
    if(!$rut||$folio<=0||!in_array($kind,['xml','pdf'],true))fail('Identidad de archivo inválida.',409);
    $url='https://dev-api.haulmer.com/v2/dte/document/'.rawurlencode($rut).'/33/'.$folio.'/'.$kind;
    $ch=curl_init($url);$raw='';
    curl_setopt_array($ch,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPHEADER=>['Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>3000000)return 0;$raw.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    if($ok===false||$http<200||$http>=300)fail('No se recuperó el archivo de desarrollo. Consulta nuevamente, sin reemitir.',502);
    return dteSandboxFileDecode($raw,$kind);
}
function dteSandboxStoredFile(PDO $db,int $biz,array $a,string $kind):?array{
    $f=dteOne($db,'SELECT id,content,byte_size,sha256,origin_sha256,sandbox_folio FROM dte_sandbox_files WHERE business_id=? AND attempt_id=? AND file_kind=?',[$biz,(int)$a['id'],$kind]);
    if(!$f)return null;
    if(!is_string($f['content'])||strlen($f['content'])!==(int)$f['byte_size']||strlen($f['content'])>DTE_SANDBOX_FILE_MAX||!hash_equals($f['sha256'],hash('sha256',$f['content']))||!hash_equals($f['origin_sha256'],$a['payload_sha256'])||(int)$f['sandbox_folio']!==(int)$a['sandbox_folio'])fail('Integridad del archivo almacenado no coincide.',409);
    return $f;
}
function registerDteSandboxFileRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/sandbox/attempts/{id:[0-9]+}/files',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();
        if(!dteSandboxFilesReady($db))return respond($response,['enabled'=>false,'files'=>[]]);
        dteSandboxFileAttempt($db,$biz,$id);
        $s=$db->prepare('SELECT file_kind,byte_size,sha256,created_at FROM dte_sandbox_files WHERE business_id=? AND attempt_id=? ORDER BY file_kind');$s->execute([$biz,$id]);$rows=$s->fetchAll();$s->closeCursor();
        return respond($response,['enabled'=>true,'environment'=>'development','files'=>$rows]);
    });
    $group->post('/dte/sandbox/attempts/{id:[0-9]+}/files/{kind:xml|pdf}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$kind=$args['kind'];$b=requestBody($request);
        if(array_diff(array_keys($b),['confirmed_test_only'])||($b['confirmed_test_only']??false)!==true)fail('Confirma recuperación de archivo de desarrollo.',422);
        $db=db();if(!dteSandboxFilesReady($db))fail('Instala SQL 059.',503);
        $attempt=dteSandboxFileAttempt($db,$biz,$id);
        if($old=dteSandboxStoredFile($db,$biz,$attempt,$kind))return respond($response,['ok'=>true,'reused'=>true,'file_id'=>(int)$old['id']]);
        if($kind==='pdf'&&!dteSandboxStoredFile($db,$biz,$attempt,'xml'))fail('Recupera y coteja primero el XML.',409);
        $key=getenv('TITO_OPENFACTURA_DEV_KEY_'.$biz);
        if(!function_exists('curl_init')||!is_string($key)||trim($key)===''||preg_match('/[\r\n]/',$key))fail('Falta clave de desarrollo o cURL.',503);
        $probe=openFacturaDevelopmentProbe($biz);
        if(($probe['status']??null)!=='connected'||titoCommercialRut($probe['sandbox_rut']??null)!==titoCommercialRut($attempt['sandbox_rut']))fail('Clave de desarrollo no corresponde al emisor.',409);
        $bytes=dteSandboxFileFetch($attempt,$kind,$key);
        if($kind==='xml')dteSandboxXmlCheck($bytes,dteSandboxQueryOrigin($attempt),(int)$attempt['sandbox_folio']);else dteSandboxPdfCheck($bytes);
        $db->beginTransaction();try{originLockCompany($db,$biz);
            $current=dteSandboxFileAttempt($db,$biz,$id,true);
            if(!hash_equals($current['payload_sha256'],$attempt['payload_sha256'])||!hash_equals($current['provider_token'],$attempt['provider_token'])||(int)$current['sandbox_folio']!==(int)$attempt['sandbox_folio'])fail('Intento cambió; consulta nuevamente.',409);
            if($old=dteSandboxStoredFile($db,$biz,$current,$kind)){$db->commit();return respond($response,['ok'=>true,'reused'=>true,'file_id'=>(int)$old['id']]);}
            if($kind==='pdf'&&!dteSandboxStoredFile($db,$biz,$current,'xml'))fail('Falta XML cotejado.',409);
            $s=$db->prepare('INSERT INTO dte_sandbox_files(business_id,attempt_id,file_kind,content,byte_size,sha256,origin_sha256,sandbox_folio,actor_id) VALUES(?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$id,$kind,$bytes,strlen($bytes),hash('sha256',$bytes),$current['payload_sha256'],(int)$current['sandbox_folio'],$uid]);$fid=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'file_id'=>$fid],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/dte/sandbox/attempts/{id:[0-9]+}/files/{kind:xml|pdf}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$kind=$args['kind'];$db=db();if(!dteSandboxFilesReady($db))fail('Instala SQL 059.',503);
        $attempt=dteSandboxFileAttempt($db,$biz,$id);$f=dteSandboxStoredFile($db,$biz,$attempt,$kind);if(!$f)fail('Archivo no recuperado.',404);
        // JSON autenticado compatible con cliente actual; nunca URL pública ni token proveedor.
        return respond($response,['environment'=>'development','filename'=>'PRUEBA_NO_TRIBUTARIA_'.$id.'_33_'.(int)$attempt['sandbox_folio'].'.'.$kind,'file_kind'=>$kind,'sha256'=>$f['sha256'],'byte_size'=>(int)$f['byte_size'],'base64'=>base64_encode($f['content'])])->withHeader('Cache-Control','private, no-store');
    });
}
