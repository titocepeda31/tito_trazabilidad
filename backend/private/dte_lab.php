<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteLabReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('dte_lab_attempts','dte_lab_queries')");
    $ok=(int)$s->fetchColumn()===2;$s->closeCursor();return $ok;
}
function dteLabEnabled(int $biz,int $type):bool{
    $types=explode(',',(string)getenv('TITO_OPENFACTURA_DEV_LAB_TYPES_'.$biz));
    return getenv('TITO_OPENFACTURA_DEV_EMIT_'.$biz)==='1'&&getenv('TITO_OPENFACTURA_DEV_LAB_EMIT_'.$biz)==='1'&&in_array((string)$type,array_map('trim',$types),true);
}
function dteLabAttempt(PDO $db,int $biz,int $id):array{
    $a=dteOne($db,'SELECT * FROM dte_lab_attempts WHERE business_id=? AND id=?',[$biz,$id]);
    if(!$a)fail('Prueba no encontrada.',404);
    if(!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json'])))fail('Huella de prueba inconsistente.',409);
    return $a;
}
function dteLabOrigin(array $a):array{
    $p=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$p['dte']['Encabezado'];$t=$h['Totales'];
    $issuer=titoCommercialRut($h['Emisor']['RUTEmisor']);$recipient=titoCommercialRut($h['Receptor']['RUTRecep']);$type=(int)$a['document_type'];
    if(!$issuer||!$recipient||$issuer!==titoCommercialRut($a['sandbox_rut'])||($h['IdDoc']['TipoDTE']??null)!==$type||($h['IdDoc']['FchEmis']??null)!==$a['issue_on'])fail('Identidad de prueba inconsistente.',409);
    $net=(int)($t['MntNeto']??0);$free=(int)($t['MntExe']??0);$vat=(int)($t['IVA']??0);$total=(int)$t['MntTotal'];
    if(min($net,$free,$vat)<0||$total<=0||$net+$free+$vat!==$total)fail('Totales de prueba inconsistentes.',409);
    return ['issuer'=>$issuer,'recipient'=>$recipient,'day'=>$a['issue_on'],'type'=>$type,'net'=>$net,'exempt'=>$free,'vat'=>$vat,'total'=>$total];
}
function dteLabPayload(PDO $db,int $biz,int $type,string $case,?int $ref,string $day):array{
    if(!in_array($type,[33,34,39,41,52,56,61],true))fail('Tipo de prueba inválido.',422);
    $p=dteSandboxFixture($biz,$day,true);$h=&$p['dte']['Encabezado'];$item=&$p['dte']['Detalle'][0];
    $h['IdDoc']['TipoDTE']=$type;$item['NmbItem']='PRUEBA TITO '.substr($case,0,8).' - SIN VENTA REAL';
    if(in_array($type,[34,41],true)){$h['Totales']=['MntExe'=>1000,'MntTotal'=>1000];$item['IndExe']=1;}
    if(in_array($type,[39,41],true)){
        unset($h['Totales']['TasaIVA']); // EnvioBOLETA_v11: Totales has IVA, not a TasaIVA element.
        $e=$h['Emisor'];$h['Emisor']=['RUTEmisor'=>$e['RUTEmisor'],'RznSocEmisor'=>$e['RznSoc'],'GiroEmisor'=>$e['GiroEmis'],'DirOrigen'=>$e['DirOrigen'],'CmnaOrigen'=>$e['CmnaOrigen']];
        $r=$h['Receptor'];$h['Receptor']=['RUTRecep'=>$r['RUTRecep'],'RznSocRecep'=>$r['RznSocRecep']];
        $h['IdDoc']=['TipoDTE'=>$type,'Folio'=>0,'FchEmis'=>$day,'IndServicio'=>3,'MedioPago'=>1];
        if($type===39){$item['PrcItem']=1190;$item['MontoItem']=1190;}
    }
    if($type===52){
        $raw=getenv('TITO_OPENFACTURA_DEV_LAB_TRANSPORT_'.$biz);
        if(!is_string($raw)||strlen($raw)>4096)fail('Configura transporte ficticio autorizado para la guía de prueba.',503);
        $t=json_decode($raw,true);if(!is_array($t)||($t['test_only']??false)!==true)fail('Transporte de prueba no confirmado.',503);
        $carrier=titoCommercialRut($t['carrier_rut']??null);$driver=titoCommercialRut($t['driver_rut']??null);
        $plate=$t['vehicle_plate']??null;if(!$carrier||!$driver||!is_string($plate)||!preg_match('/^[A-Z0-9-]{4,8}$/D',$plate))fail('Datos de transporte de prueba inválidos.',422);
        $h['IdDoc']=['TipoDTE'=>52,'Folio'=>0,'FchEmis'=>$day,'IndTraslado'=>1];
        $h['Transporte']=['Patente'=>$plate,'RUTTrans'=>$carrier,'Chofer'=>['RUTChofer'=>$driver,'NombreChofer'=>dteProviderText($t['driver_name']??null,'conductor de prueba',50)],'DirDest'=>$h['Receptor']['DirRecep'],'CmnaDest'=>$h['Receptor']['CmnaRecep'],'FchSalida'=>$day,'FchLlegada'=>$day];
        $item['UnmdItem']='UN';$item['DscItem']='Carga ficticia para prueba tecnica';
    }
    if(in_array($type,[56,61],true)){
        if(!$ref)fail('Selecciona una factura confirmada y con XML de este laboratorio.',422);
        $a=dteLabAttempt($db,$biz,$ref);$o=dteLabOrigin($a);
        if(!in_array($o['type'],[33,34],true)||$a['status']!=='provider_confirmed'||!$a['folio']||!$a['xml_bytes']||!hash_equals((string)$a['xml_sha256'],hash('sha256',$a['xml_bytes']))||$o['issuer']!==$h['Emisor']['RUTEmisor']||$o['recipient']!==$h['Receptor']['RUTRecep']||$o['day']>$day)fail('Factura de prueba no elegible.',409);
        $base=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);
        dteReconcileXml($a['xml_bytes'],$a+['issuer_rut'=>$o['issuer'],'recipient_rut'=>$o['recipient']],$base);
        unset($h,$item);$p=$base;$h=&$p['dte']['Encabezado'];
        $h['IdDoc']=['TipoDTE'=>$type,'Folio'=>0,'FchEmis'=>$day];
        if($type===56){$p['dte']['Detalle'][0]['PrcItem']=100;$p['dte']['Detalle'][0]['MontoItem']=100;$h['Totales']=$o['type']===34?['MntExe'=>100,'MntTotal'=>100]:['MntNeto'=>100,'TasaIVA'=>19,'IVA'=>19,'MntTotal'=>119];}
        $p['dte']['Referencia']=[['NroLinRef'=>1,'TpoDocRef'=>(string)$o['type'],'FolioRef'=>(string)$a['folio'],'FchRef'=>$o['day'],'CodRef'=>$type===61?1:3,'RazonRef'=>'Prueba tecnica sin efecto comercial']];
    }elseif($ref!==null)fail('Este tipo no requiere referencia.',422);
    unset($h,$item);dteLabValidatePayload($p,$type,$day);return $p;
}
// Local checks for our fixed single-item test cases, not an implementation of the entire SII schema.
function dteLabValidatePayload(array $p,int $type,string $day):void{
    $h=$p['dte']['Encabezado']??[];$id=$h['IdDoc']??[];$t=$h['Totales']??[];$lines=$p['dte']['Detalle']??[];
    if(($p['response']??null)!==['FOLIO']||array_diff(array_keys($p),['response','dte'])||!in_array($type,[33,34,39,41,52,56,61],true)||($id['TipoDTE']??null)!==$type||($id['Folio']??null)!==0||($id['FchEmis']??null)!==$day||count($lines)!==1)fail('Estructura local de prueba inválida.',422);
    if(!titoCommercialRut($h['Emisor']['RUTEmisor']??null)||!titoCommercialRut($h['Receptor']['RUTRecep']??null))fail('Identidad de prueba inválida.',422);
    $boleta=in_array($type,[39,41],true);
    if($boleta&&array_key_exists('TasaIVA',$t))fail('El esquema de boleta no admite TasaIVA en Totales.',422);
    if(!$boleta){
        if(!is_string($h['Emisor']['CdgSIISucur']??null)||!preg_match('/^[0-9]{1,9}$/D',$h['Emisor']['CdgSIISucur']))fail('Completa branch_code de la ficha privada del emisor de prueba.',422);
        dteProviderText($h['Receptor']['Contacto']??null,'contact de la ficha privada de prueba',80);
    }else{
        dteProviderText($h['Emisor']['RznSocEmisor']??null,'razón social de prueba',100);
        dteProviderText($h['Emisor']['GiroEmisor']??null,'giro de prueba',80);
        if(($id['IndServicio']??null)!==3||($id['MedioPago']??null)!==1)fail('Boleta de prueba no corresponde a ficha local.',422);
    }
    $net=$t['MntNeto']??0;$free=$t['MntExe']??0;$vat=$t['IVA']??0;$total=$t['MntTotal']??null;
    foreach([$net,$free,$vat,$total] as $n)if(!is_int($n)||$n<0||$n>1000000)fail('Monto de prueba fuera de rango.',422);
    if($total<=0||$net+$free+$vat!==$total||($net>0&&intdiv($net*19+50,100)!==$vat)||($net===0&&$vat!==0)||($net>0&&$free>0))fail('Totales de prueba inconsistentes.',422);
    if(in_array($type,[34,41],true)&&($net!==0||$vat!==0||$free!==$total))fail('Documento exento con impuestos.',422);
    $item=$lines[0];$amount=$type===39?$total:$net+$free;
    if(($item['NroLinDet']??null)!==1||($item['QtyItem']??null)!==1||($item['PrcItem']??null)!==$amount||($item['MontoItem']??null)!==$amount||($item['IndExe']??0)!==($free>0?1:0))fail('Detalle de prueba no concilia.',422);
    $refs=$p['dte']['Referencia']??[];
    if(in_array($type,[56,61],true)){
        if(count($refs)!==1||($refs[0]['NroLinRef']??null)!==1||!in_array($refs[0]['TpoDocRef']??null,['33','34'],true)||!preg_match('/^[1-9][0-9]{0,9}$/D',(string)($refs[0]['FolioRef']??''))||($refs[0]['CodRef']??null)!==($type===61?1:3)||($refs[0]['FchRef']??'')>$day)fail('Referencia de nota de prueba inválida.',422);
    }elseif($refs)fail('Referencia inesperada.',422);
    if($type===52&&(($id['IndTraslado']??null)!==1||($h['Transporte']['FchSalida']??null)!==$day||($h['Transporte']['FchLlegada']??null)!==$day||array_intersect(['FchSalida','HraSalida','FchLlegada'],array_keys($id))||empty($h['Transporte']['Chofer'])||empty($item['UnmdItem'])))fail('Transporte de prueba incompleto.',422);
}
function dteLabInput(array $b):array{
    $type=$b['document_type']??null;if(!is_int($type)||!in_array($type,[33,34,39,41,52,56,61],true))fail('Tipo DTE inválido.',422);
    $case=titoCreditUuid($b['case_id']??null);$ref=$b['reference_id']??null;
    if($ref!==null&&(!is_int($ref)||$ref<=0))fail('Referencia inválida.',422);
    return [$type,$case,$ref];
}
function dteLabKey(int $biz,string $issuer):string{
    [$rut,$key]=dteLookupIdentity(db(),$biz,'development');if($rut!==$issuer)fail('La clave de prueba no corresponde al emisor.',409);return $key;
}
function dteLabSummary(PDO $db,int $biz):array{
    $s=$db->prepare('SELECT id,case_id,document_type,reference_id,sandbox_rut,issue_on,status,http_status,folio,provider_code,xml_sha256,pdf_sha256,created_at,finished_at FROM dte_lab_attempts WHERE business_id=? ORDER BY id DESC LIMIT 50');$s->execute([$biz]);$r=$s->fetchAll();$s->closeCursor();return $r;
}
function dteLabFetch(array $a,string $kind,string $key):string{
    $o=dteLabOrigin($a);$folio=(string)$a['folio'];if(!in_array($kind,['xml','pdf'],true)||!preg_match('/^[1-9][0-9]{0,9}$/D',$folio)||$a['status']!=='provider_confirmed'||!$a['provider_token'])fail('Folio de prueba no confirmado.',409);
    $url='https://dev-api.haulmer.com/v2/dte/document/'.rawurlencode($o['issuer']).'/'.$o['type'].'/'.$folio.'/'.$kind;
    $ch=curl_init($url);$raw='';curl_setopt_array($ch,[CURLOPT_HTTPGET=>true,CURLOPT_HTTPHEADER=>['Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>3000000)return 0;$raw.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($ok===false||$http<200||$http>=300)fail('No se recuperó archivo de prueba.',502);
    return dteSandboxFileDecode($raw,$kind);
}
function dteLabCheckXml(array $a,string $xml):void{
    $o=dteLabOrigin($a);$p=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);
    dteReconcileXml($xml,$a+['issuer_rut'=>$o['issuer'],'recipient_rut'=>$o['recipient']],$p);
    if($o['type']===52)dteGuideReconcileTransport($xml,$p);
}
function registerDteLabRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/lab',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$ready=dteLabReady($db);
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>$ready,'environment'=>'development','production_enabled'=>false,'types'=>array_values(array_filter([33,34,39,41,52,56,61],static fn($t)=>dteLabEnabled($biz,$t))),'attempts'=>$ready?dteLabSummary($db,$biz):[]]);
    });
    $group->post('/dte/lab/preview',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$b=requestBody($request);if(array_diff(array_keys($b),['document_type','case_id','reference_id']))fail('Campos no admitidos.',422);
        if(!dteLabReady($db))fail('Instala SQL 072.',503);[$type,$case,$ref]=dteLabInput($b);
        $p=dteLabPayload($db,$biz,$type,$case,$ref,quoteToday());$h=$p['dte']['Encabezado'];
        return respond($response->withHeader('Cache-Control','no-store'),['environment'=>'development','production_enabled'=>false,'enabled'=>dteLabEnabled($biz,$type),'document_type'=>$type,'case_id'=>$case,'reference_id'=>$ref,'sha256'=>dteSandboxHash($p),'issuer'=>$h['Emisor']['RUTEmisor'],'recipient'=>$h['Receptor']['RUTRecep'],'total'=>$h['Totales']['MntTotal'],'payload'=>$p]);
    });
    $group->post('/dte/lab/emit',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$b=requestBody($request);
        if(array_diff(array_keys($b),['document_type','case_id','reference_id','request_id','sha256','confirmed_test_only'])||($b['confirmed_test_only']??false)!==true)fail('Confirma prueba de desarrollo.',422);
        if(!dteLabReady($db))fail('Instala SQL 072.',503);[$type,$case,$ref]=dteLabInput($b);$rid=titoCreditUuid($b['request_id']??null);$sha=$b['sha256']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha))fail('Prepara primero la prueba.',422);
        $old=dteOne($db,'SELECT id,payload_sha256 FROM dte_lab_attempts WHERE business_id=? AND case_id=?',[$biz,$case]);if($old){if(!hash_equals($sha,$old['payload_sha256']))fail('Caso reutilizado.',409);return respond($response,['ok'=>true,'attempt_id'=>(int)$old['id'],'reused'=>true]);}
        if(!dteLabEnabled($biz,$type))fail('Tipo no habilitado en configuración privada del laboratorio.',503);
        $p=dteLabPayload($db,$biz,$type,$case,$ref,quoteToday());if(!hash_equals($sha,dteSandboxHash($p)))fail('La prueba cambió; vuelve a preparar.',409);
        $issuer=$p['dte']['Encabezado']['Emisor']['RUTEmisor'];$key=dteLabKey($biz,$issuer);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_sha256 FROM dte_lab_attempts WHERE business_id=? AND case_id=?',[$biz,$case]);if($old){if(!hash_equals($sha,$old['payload_sha256']))fail('Caso reutilizado.',409);$db->commit();return respond($response,['ok'=>true,'attempt_id'=>(int)$old['id'],'reused'=>true]);}
            dteReviewTestGuard($db,$biz);
            if(!dteLabEnabled($biz,$type))fail('Tipo de prueba deshabilitado.',503);
            $p=dteLabPayload($db,$biz,$type,$case,$ref,quoteToday());if(!hash_equals($sha,dteSandboxHash($p)))fail('La prueba cambió.',409);
            $idem=dteSandboxUuid();$body=dteSandboxJson($p);$s=$db->prepare('INSERT INTO dte_lab_attempts(business_id,actor_id,request_id,case_id,idempotency_key,payload_sha256,payload_json,sandbox_rut,document_type,reference_id,issue_on) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,(int)$u['id'],$rid,$case,$idem,$sha,$body,$issuer,$type,$ref,$p['dte']['Encabezado']['IdDoc']['FchEmis']]);$id=(int)$db->lastInsertId();$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Caso o referencia ya utilizados.',409);throw $e;}
        try{$r=dteSandboxSend($key,$idem,$body);}catch(Throwable $e){$r=dteSandboxResult(0,null);}
        $s=$db->prepare("UPDATE dte_lab_attempts SET status=?,http_status=?,provider_token=?,folio=?,provider_code=?,finished_at=UTC_TIMESTAMP() WHERE business_id=? AND id=? AND status='reserved'");$s->execute([$r['status'],$r['http_status'],$r['provider_token'],$r['sandbox_folio'],$r['provider_code'],$biz,$id]);
        if($s->rowCount()!==1)fail('Resultado incierto. No reemitir.',409);
        return respond($response,['ok'=>true,'attempt_id'=>$id,'status'=>$r['status'],'environment'=>'development','production_enabled'=>false],201);
    });
    $group->post('/dte/lab/{id:[0-9]+}/files/{kind:xml|pdf}',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$id=(int)$args['id'];$kind=$args['kind'];
        if(!dteLabReady($db))fail('Instala SQL 072.',503);if(requestBody($request)!==[])fail('Sin archivos externos.',422);
        $a=dteLabAttempt($db,$biz,$id);$o=dteLabOrigin($a);
        if($a['status']!=='provider_confirmed'||!$a['folio']||!$a['provider_token'])fail('Falta folio confirmado.',409);
        $bytes=$a[$kind.'_bytes'];$sha=$a[$kind.'_sha256'];
        if($bytes!==null){if(!is_string($bytes)||strlen($bytes)<1||strlen($bytes)>2097152||!is_string($sha)||!hash_equals($sha,hash('sha256',$bytes)))fail('Archivo almacenado inconsistente.',409);}
        else{
            if($kind==='pdf'){if(!$a['xml_bytes']||!hash_equals((string)$a['xml_sha256'],hash('sha256',$a['xml_bytes'])))fail('Recupera primero XML conciliado.',409);dteLabCheckXml($a,$a['xml_bytes']);}
            $key=dteLabKey($biz,$o['issuer']);$bytes=dteLabFetch($a,$kind,$key);
            if($kind==='xml')dteLabCheckXml($a,$bytes);else dteSandboxPdfCheck($bytes);
            $sha=hash('sha256',$bytes);$s=$db->prepare("UPDATE dte_lab_attempts SET {$kind}_bytes=?,{$kind}_sha256=? WHERE business_id=? AND id=? AND status='provider_confirmed' AND folio=? AND {$kind}_bytes IS NULL");$s->execute([$bytes,$sha,$biz,$id,$a['folio']]);
            if($s->rowCount()!==1)fail('Archivo cambió; consulta nuevamente.',409);
        }
        return respond($response->withHeader('Cache-Control','no-store'),['environment'=>'development','production_enabled'=>false,'document_type'=>$o['type'],'folio'=>(string)$a['folio'],'kind'=>$kind,'sha256'=>$sha,'base64'=>base64_encode($bytes),'byte_size'=>strlen($bytes),'filename'=>'PRUEBA_NO_TRIBUTARIA_'.$id.'_'.$o['type'].'_'.$a['folio'].'.'.$kind]);
    });
    $group->post('/dte/lab/{id:[0-9]+}/query',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$id=(int)$args['id'];$b=requestBody($request);
        if(!dteLabReady($db))fail('Instala SQL 072.',503);
        $page=$b['page']??1;if(array_diff(array_keys($b),['page'])||!is_int($page)||$page<1||$page>1000)fail('Página inválida.',422);
        $a=dteLabAttempt($db,$biz,$id);$o=dteLabOrigin($a);$key=dteLabKey($biz,$o['issuer']);[$http,$raw]=dteSandboxListRead($key,$o,$page);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$cur=dteLabAttempt($db,$biz,$id);
            if(!hash_equals($a['payload_sha256'],$cur['payload_sha256'])||$a['provider_token']!==$cur['provider_token'])fail('Intento modificado.',409);
            $r=dteCommercialRecoveryResult($http,$raw,$o,$cur,$page);
            if($r['status']==='token_match'){
                $match=array_values(array_filter($r['candidates'],static fn($x)=>$x['token_matches']));$folio=$match[0]['folio'];
                if($cur['status']==='provider_confirmed')$r['status']=(int)$cur['folio']===$folio?'confirmed_match':'conflict';
                elseif($cur['status']==='uncertain'&&($cur['folio']===null||(int)$cur['folio']===$folio)){
                    $dup=dteOne($db,'SELECT id FROM dte_lab_attempts WHERE sandbox_rut=? AND document_type=? AND folio=? AND id<>?',[$o['issuer'],$o['type'],$folio,$id]);
                    if($dup)$r['status']='conflict';
                    else{$s=$db->prepare("UPDATE dte_lab_attempts SET status='provider_confirmed',folio=?,finished_at=COALESCE(finished_at,UTC_TIMESTAMP()) WHERE business_id=? AND id=? AND status='uncertain'");$s->execute([$folio,$biz,$id]);if($s->rowCount()!==1)fail('Estado modificado.',409);$r['status']='recovered';}
                }else $r['status']='manual_review';
            }
            $s=$db->prepare('INSERT INTO dte_lab_queries(business_id,attempt_id,actor_id,result_json) VALUES(?,?,?,?)');$s->execute([$biz,$id,(int)$u['id'],dteSandboxJson($r)]);$db->commit();
            return respond($response,['environment'=>'development','production_enabled'=>false,'result'=>$r]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/dte/lab/{id:[0-9]+}/queries',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();$id=(int)$args['id'];if(!dteLabReady($db))fail('Instala SQL 072.',503);dteLabAttempt($db,$biz,$id);
        $s=$db->prepare('SELECT id,result_json,created_at FROM dte_lab_queries WHERE business_id=? AND attempt_id=? ORDER BY id DESC LIMIT 20');$s->execute([$biz,$id]);$rows=$s->fetchAll();$s->closeCursor();
        foreach($rows as &$row){$row['result']=json_decode($row['result_json'],true,32,JSON_THROW_ON_ERROR);unset($row['result_json']);}unset($row);
        return respond($response->withHeader('Cache-Control','no-store'),['environment'=>'development','queries'=>$rows]);
    });

}
