<?php
declare(strict_types=1);
require_once __DIR__.'/dte_transport.php';

final class TitoOpenFacturaTransport implements TitoDteTransport {
    public function submitCommercial(int $biz,string $key,string $idem,string $body):array{
        if(!dteCommercialEmissionEnabled($biz))fail('Emisión comercial deshabilitada en esta versión.',503);
        $ch=curl_init('https://api.haulmer.com/v2/dte/document');$raw='';
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','apikey: '.$key,'Idempotency-Key: '.$idem],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>65536)return 0;$raw.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        return dteCommercialEmissionResult($http,$ok===false?null:$raw);
    }

    public function submitSandbox(string $key,string $idempotency,string $body):array{
        // Destino literal de desarrollo, sin redirecciones, sin reintentos.
        $ch=curl_init('https://dev-api.haulmer.com/v2/dte/document');$raw='';
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','apikey: '.$key,'Idempotency-Key: '.$idempotency],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>65536)return 0;$raw.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        return dteSandboxResult($http,$ok===false?null:$raw);
    }

    public function searchCommercial(string $key,array $origin,int $page):array{
        // POST is a read-only search of already issued DTE. Never use /document here.
        $body=dteSandboxJson(['Page'=>(string)$page,'TipoDTE'=>['eq'=>(string)$origin['type']],'FchEmis'=>['eq'=>$origin['day']],'RUTRecep'=>['eq'=>(int)explode('-',$origin['recipient'])[0]]]);
        $ch=curl_init('https://api.haulmer.com/v2/dte/document/issued');$raw='';
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>262144)return 0;$raw.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return [$http,$ok===false?null:$raw];
    }

    public function probeSandbox(int $biz):array{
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

    public function searchSandbox(string $key,array $origin,int $page):array{
        // POST de consulta (no emisión), host y ruta fijos.
        $body=dteSandboxJson(['Page'=>(string)$page,'TipoDTE'=>['eq'=>(string)$origin['type']],'FchEmis'=>['eq'=>$origin['day']],'RUTRecep'=>['eq'=>(int)explode('-',$origin['recipient'])[0]]]);
        $ch=curl_init('https://dev-api.haulmer.com/v2/dte/document/issued');$raw='';
        curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>262144)return 0;$raw.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return [$http,$ok===false?null:$raw];
    }

    public function lookup(string $environment,string $path,string $key):array{
        if(!function_exists('curl_init'))fail('Extensión cURL no disponible.',503);
        $hosts=['development'=>'https://dev-api.haulmer.com','production'=>'https://api.haulmer.com'];
        if(!isset($hosts[$environment])||!preg_match('#^/v2/dte/(?:organization|document/[0-9]+-[0-9Kk]/(?:33|34|39|41|52|56|61)/[1-9][0-9]{0,9}/status)$#D',$path))fail('Ruta de consulta inválida.',500);
        $ch=curl_init($hosts[$environment].$path);$raw='';
        curl_setopt_array($ch,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPHEADER=>['Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>65536)return 0;$raw.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        return [$http,$ok===false?null:$raw];
    }

    public function sandboxFile(array $a,string $kind,string $key):string{
        $rut=titoCommercialRut($a['sandbox_rut']);$folio=(int)$a['sandbox_folio'];
        if(!$rut||$folio<=0||!in_array($kind,['xml','pdf'],true))fail('Identidad de archivo inválida.',409);
        $url='https://dev-api.haulmer.com/v2/dte/document/'.rawurlencode($rut).'/33/'.$folio.'/'.$kind;
        $ch=curl_init($url);$raw='';
        curl_setopt_array($ch,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPHEADER=>['Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>3000000)return 0;$raw.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        if($ok===false||$http<200||$http>=300)fail('No se recuperó el archivo de desarrollo. Consulta nuevamente, sin reemitir.',502);
        return dteSandboxFileDecode($raw,$kind);
    }

    public function commercialFile(string $rut,int $type,string $folio,string $kind,string $key):string{
        if(!in_array($kind,['xml','pdf'],true)||!in_array($type,[33,34,39,41,52,56,61],true)||!preg_match('/^[1-9][0-9]{0,9}$/D',$folio)||!preg_match('/^[0-9]+-[0-9Kk]$/D',$rut))fail('Identidad de archivo inválida.',422);
        $url='https://api.haulmer.com/v2/dte/document/'.rawurlencode($rut).'/'.$type.'/'.$folio.'/'.$kind;
        $ch=curl_init($url);$raw='';
        curl_setopt_array($ch,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPHEADER=>['Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>3000000)return 0;$raw.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
        if($ok===false)fail('No se pudo recuperar el archivo: comunicación o límite de tamaño.',502);
        if($http===404)fail('Archivo no encontrado en OpenFactura.',404);
        if(in_array($http,[401,403],true))fail('El proveedor no autorizó el archivo.',403);
        if($http===429)fail('Límite de consultas de OpenFactura. Intenta más tarde.',429);
        if($http<200||$http>=300)fail('OpenFactura no entregó el archivo solicitado.',502);
        return dteSandboxFileDecode($raw,$kind);
    }

    public function labFile(array $a,string $kind,string $key):string{
        $o=dteLabOrigin($a);$folio=(string)$a['folio'];if(!in_array($kind,['xml','pdf'],true)||!preg_match('/^[1-9][0-9]{0,9}$/D',$folio)||$a['status']!=='provider_confirmed'||!$a['provider_token'])fail('Folio de prueba no confirmado.',409);
        $url='https://dev-api.haulmer.com/v2/dte/document/'.rawurlencode($o['issuer']).'/'.$o['type'].'/'.$folio.'/'.$kind;
        $ch=curl_init($url);$raw='';curl_setopt_array($ch,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPHEADER=>['Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>3000000)return 0;$raw.=$chunk;return strlen($chunk);}]);
        $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($ok===false||$http<200||$http>=300)fail('No se recuperó archivo de prueba.',502);
        return dteSandboxFileDecode($raw,$kind);
    }
}
