<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteSandboxQueriesReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_sandbox_queries'");
    $ready=(int)$s->fetchColumn()===1;$s->closeCursor();return $ready&&dteSandboxReady($db);
}
function dteSandboxQueryOrigin(array $a):array{
    $v=json_decode($a['payload_json'],true,32,JSON_THROW_ON_ERROR);
    if(!hash_equals($a['payload_sha256'],dteSandboxHash($v)))fail('Huella del intento inconsistente.',409);
    $h=$v['dte']['Encabezado'];$issuer=titoCommercialRut($h['Emisor']['RUTEmisor']??null);
    $recipient=titoCommercialRut($h['Receptor']['RUTRecep']??null);
    if(!$issuer||!$recipient||$issuer!==titoCommercialRut($a['sandbox_rut'])||(int)$a['document_type']!==33||($h['IdDoc']['TipoDTE']??null)!==33||($h['IdDoc']['FchEmis']??null)!==$a['issue_on']||($h['Totales']['MntTotal']??null)!==1190||($h['Totales']['MntNeto']??null)!==1000||($h['Totales']['IVA']??null)!==190)fail('Origen de prueba no coincide.',409);
    return ['issuer'=>$issuer,'recipient'=>$recipient,'day'=>$a['issue_on'],'type'=>33,'total'=>1190,'net'=>1000,'vat'=>190];
}
function dteSandboxQueryNumber(mixed $v):?int{
    if(is_int($v)&&$v>=0&&$v<=9999999999)return $v;
    if(is_string($v)&&preg_match('/^[0-9]{1,10}$/D',$v))return (int)$v;
    return null;
}
function dteSandboxQueryResult(int $http,mixed $raw,array $origin,array $attempt,int $page):array{
    $result=['status'=>'provider_error','http_status'=>$http?:null,'page'=>$page,'last_page'=>null,'total'=>null,'candidates'=>[]];
    if($http<200||$http>=300||!is_string($raw))return $result;
    $result['status']='invalid_response';
    try{$v=json_decode($raw,true,32,JSON_THROW_ON_ERROR);}catch(JsonException $e){return $result;}
    if(!is_array($v)||!is_array($v['data']??null)||!array_is_list($v['data'])||count($v['data'])>30)return $result;
    $cur=dteSandboxQueryNumber($v['current_page']??null);$last=dteSandboxQueryNumber($v['last_page']??null);$total=dteSandboxQueryNumber($v['total']??null);
    if($cur!==$page||$last===null||$total===null||($total>0&&$last<1))return $result;
    $result['last_page']=$last;$result['total']=$total;$seen=[];$matches=0;
    foreach($v['data'] as $row){
        if(!is_array($row))continue;
        $body=dteSandboxQueryNumber($row['RUTRecep']??null);$dv=$row['DV']??null;
        try{$rut=$body!==null&&is_scalar($dv)?titoCommercialRut((string)$body.'-'.(string)$dv):null;}
        catch(HttpError $e){$result['status']='invalid_response';$result['candidates']=[];return $result;}
        $folio=dteSandboxQueryNumber($row['Folio']??null);
        if($rut!==$origin['recipient']||dteSandboxQueryNumber($row['TipoDTE']??null)!==$origin['type']||($row['FchEmis']??null)!==$origin['day']||dteSandboxQueryNumber($row['MntTotal']??null)!==$origin['total']||dteSandboxQueryNumber($row['MntNeto']??null)!==$origin['net']||dteSandboxQueryNumber($row['IVA']??null)!==$origin['vat']||($row['MntExe']??0)!==0&&dteSandboxQueryNumber($row['MntExe'])!==0||!$folio)continue;
        $token=$row['token']??null;$saved=$attempt['provider_token']??null;
        $match=is_string($saved)&&$saved!==''&&is_string($token)&&hash_equals($saved,$token);
        if(isset($seen[$folio])){$result['status']='conflict';$result['candidates']=[];return $result;}
        $seen[$folio]=true;if($match)$matches++;
        // No devolver ni registrar el token del proveedor o información de otros receptores.
        $result['candidates'][]=['folio'=>$folio,'token_matches'=>$match,'known_folio'=>(int)($attempt['sandbox_folio']??0)===$folio];
    }
    $result['status']=$result['candidates']?'candidates':'no_match';
    if($matches>1){$result['status']='conflict';return $result;}
    if($matches===1){
        foreach($result['candidates'] as $c)if($c['token_matches']){
            $result['status']=$attempt['status']==='provider_confirmed'?($c['known_folio']?'confirmed_match':'conflict'):'token_match';
        }
    }
    return $result;
}
function dteSandboxListRead(string $key,array $origin,int $page):array{
    // POST de consulta (no emisión), host y ruta fijos.
    $body=dteSandboxJson(['Page'=>(string)$page,'TipoDTE'=>['eq'=>(string)$origin['type']],'FchEmis'=>['eq'=>$origin['day']],'RUTRecep'=>['eq'=>(int)explode('-',$origin['recipient'])[0]]]);
    $ch=curl_init('https://dev-api.haulmer.com/v2/dte/document/issued');$raw='';
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>262144)return 0;$raw.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return [$http,$ok===false?null:$raw];
}
function registerDteSandboxRecoveryRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/sandbox/attempts/{id:[0-9]+}/queries',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();
        if(!dteSandboxQueriesReady($db))return respond($response,['enabled'=>false,'queries'=>[]]);
        if(!dteOne($db,'SELECT id FROM dte_sandbox_attempts WHERE business_id=? AND id=?',[$biz,$id]))fail('Intento no encontrado.',404);
        $st=$db->prepare('SELECT id,result_status,result_json,created_at FROM dte_sandbox_queries WHERE business_id=? AND attempt_id=? ORDER BY id DESC LIMIT 20');$st->execute([$biz,$id]);$rows=$st->fetchAll();$st->closeCursor();
        foreach($rows as &$r){$r['result']=json_decode($r['result_json'],true,32,JSON_THROW_ON_ERROR);unset($r['result_json']);}unset($r);
        return respond($response,['enabled'=>true,'queries'=>$rows]);
    });
    $group->post('/dte/sandbox/attempts/{id:[0-9]+}/queries',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['page']))fail('Campos no permitidos.',422);
        $page=$b['page']??1;if(!is_int($page)||$page<1||$page>1000)fail('Página inválida.',422);
        $db=db();if(!dteSandboxQueriesReady($db))fail('Instala SQL 050 y 051.',503);
        $attempt=dteOne($db,'SELECT * FROM dte_sandbox_attempts WHERE business_id=? AND id=?',[$biz,$id]);if(!$attempt)fail('Intento no encontrado.',404);
        $origin=dteSandboxQueryOrigin($attempt);$key=getenv('TITO_OPENFACTURA_DEV_KEY_'.$biz);
        if(!function_exists('curl_init')||!is_string($key)||trim($key)===''||preg_match('/[\r\n]/',$key))fail('Falta clave privada de desarrollo o cURL.',503);
        $probe=openFacturaDevelopmentProbe($biz);
        if(($probe['status']??null)!=='connected'||titoCommercialRut($probe['sandbox_rut']??null)!==$origin['issuer'])fail('Clave de desarrollo no coincide con el emisor histórico.',409);
        // Consulta fuera de transacción; la reconciliación vuelve a verificar estado y token bajo bloqueo.
        [$http,$raw]=dteSandboxListRead($key,$origin,$page);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $current=dteOne($db,'SELECT * FROM dte_sandbox_attempts WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);
            if(!$current||!hash_equals($attempt['payload_sha256'],$current['payload_sha256']))fail('Intento modificado.',409);
            $result=dteSandboxQueryResult($http,$raw,$origin,$current,$page);
            // Un intento reservado podría seguir enviándose; jamás modificarlo desde consulta.
            if($result['status']==='token_match'&&$current['status']==='uncertain'){
                $matches=array_values(array_filter($result['candidates'],static fn($x)=>$x['token_matches']));
                $folio=$matches[0]['folio'];
                $duplicate=dteOne($db,'SELECT id FROM dte_sandbox_attempts WHERE business_id=? AND sandbox_rut=? AND document_type=33 AND sandbox_folio=? AND id<>? LIMIT 1',[$biz,$origin['issuer'],$folio,$id]);
                if($duplicate||($current['sandbox_folio']!==null&&(int)$current['sandbox_folio']!==$folio)){$result['status']='conflict';}
                else{
                    $st=$db->prepare("UPDATE dte_sandbox_attempts SET status='provider_confirmed',sandbox_folio=? WHERE business_id=? AND id=? AND status='uncertain'");
                    $st->execute([$folio,$biz,$id]);if($st->rowCount()!==1)fail('Estado modificado.',409);
                    $result['status']='recovered';
                }
            }
            $st=$db->prepare('INSERT INTO dte_sandbox_queries(business_id,attempt_id,actor_id,page_number,result_status,http_status,result_json) VALUES(?,?,?,?,?,?,?)');
            $st->execute([$biz,$id,$uid,$page,$result['status'],$result['http_status'],dteSandboxJson($result)]);$qid=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'query_id'=>$qid,'result'=>$result,'environment'=>'development','production_enabled'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
