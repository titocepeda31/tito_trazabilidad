<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// Recover existing documents only. No issuance, no public storage, no sandbox credential fallback.
function dteCommercialFileFetch(string $rut,int $type,string $folio,string $kind,string $key):string{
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
function dteCommercialXmlIdentity(string $xml,string $rut,int $type,string $folio):void{
    if(!class_exists(DOMDocument::class))fail('Extensión DOM requerida para validar XML.',503);
    // Preserve provider bytes (including ISO-8859-1). No DTD, external entities or network.
    if(str_contains($xml,"\0")||preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i',$xml))fail('XML con DTD, entidades o codificación no admitida.',502);
    $doc=new DOMDocument();$doc->resolveExternals=false;$doc->substituteEntities=false;$doc->validateOnParse=false;
    $prev=libxml_use_internal_errors(true);
    try{$ok=$doc->loadXML($xml,LIBXML_NONET);}finally{libxml_clear_errors();libxml_use_internal_errors($prev);}
    if(!$ok||$doc->doctype!==null)fail('XML no reconocido.',502);
    $xp=new DOMXPath($doc);
    $docs=$xp->query('//*[local-name()="DTE"]/*[local-name()="Documento"]');
    if(!$docs||$docs->length!==1)fail('Se requiere exactamente un DTE en el archivo.',502);
    $node=$docs->item(0);
    $get=static function(string $path)use($xp,$node):string{
        $q=$xp->query('./'.implode('/',array_map(static fn($x)=>'*[local-name()="'.$x.'"]',explode('/',$path))),$node);
        if(!$q||$q->length!==1)fail('Identidad XML incompleta o ambigua.',502);
        return trim($q->item(0)->textContent);
    };
    $h='Encabezado/';
    try{$xmlRut=titoCommercialRut($get($h.'Emisor/RUTEmisor'));}catch(HttpError $e){fail('RUT emisor XML no reconocido.',502);}
    if($xmlRut!==$rut||$get($h.'IdDoc/TipoDTE')!==(string)$type||$get($h.'IdDoc/Folio')!==$folio)fail('XML no coincide con el emisor, tipo y folio solicitados.',409);
}
function registerDteCommercialFileRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/provider/files/{kind:xml|pdf}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$input=dteLookupInput($request->getQueryParams());$kind=$args['kind'];
        [$rut,$key]=dteLookupIdentity(db(),$biz,'production');
        $type=$input['type'];$folio=$input['folio'];
        $xml=dteCommercialFileFetch($rut,$type,$folio,'xml',$key);
        dteCommercialXmlIdentity($xml,$rut,$type,$folio);
        $bytes=$xml;
        if($kind==='pdf'){
            $bytes=dteCommercialFileFetch($rut,$type,$folio,'pdf',$key);
            dteSandboxPdfCheck($bytes);
        }
        return respond($response->withHeader('Cache-Control','private, no-store')->withHeader('Pragma','no-cache'),[
            'environment'=>'production','source'=>'openfactura','issuer_rut'=>$rut,'document_type'=>$type,'folio'=>$folio,
            'file_kind'=>$kind,'filename'=>'DTE_'.$rut.'_'.$type.'_'.$folio.'.'.$kind,'byte_size'=>strlen($bytes),'sha256'=>hash('sha256',$bytes),'base64'=>base64_encode($bytes),
            'xml_identity_checked'=>true,'production_emission_enabled'=>false
        ]);
    });
}
