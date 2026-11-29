<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteCommercialQueriesReady(PDO $db):bool{
    if(!dteCommercialAttemptsReady($db))return false;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_commercial_queries'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteCommercialRecoveryOrigin(array $a):array{
    if(!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json'])))fail('Huella de solicitud inconsistente.',409);
    $p=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$p['dte']['Encabezado'];
    $issuer=titoCommercialRut($h['Emisor']['RUTEmisor']??null);$recipient=titoCommercialRut($h['Receptor']['RUTRecep']??null);
    $type=(int)$a['document_type'];$t=$h['Totales'];
    if(!$issuer||!$recipient||$issuer!==$a['issuer_rut']||$recipient!==$a['recipient_rut']||!in_array($type,[33,34,39,41],true)||($h['IdDoc']['TipoDTE']??null)!==$type||($h['IdDoc']['FchEmis']??null)!==$a['issue_on']||($t['MntTotal']??null)!==(int)$a['total_clp'])fail('Identidad histórica inconsistente.',409);
    return ['issuer'=>$issuer,'recipient'=>$recipient,'type'=>$type,'day'=>$a['issue_on'],'total'=>(int)$a['total_clp'],'net'=>(int)($t['MntNeto']??0),'exempt'=>(int)($t['MntExe']??0),'vat'=>(int)($t['IVA']??0)];
}
function dteCommercialRecoveryRead(string $key,array $origin,int $page):array{
    // POST is a read-only search of already issued DTE. Never use /document here.
    $body=dteSandboxJson(['Page'=>(string)$page,'TipoDTE'=>['eq'=>(string)$origin['type']],'FchEmis'=>['eq'=>$origin['day']],'RUTRecep'=>['eq'=>(int)explode('-',$origin['recipient'])[0]]]);
    $ch=curl_init('https://api.haulmer.com/v2/dte/document/issued');$raw='';
    curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$body,CURLOPT_HTTPHEADER=>['Content-Type: application/json','Accept: application/json','apikey: '.$key],CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_WRITEFUNCTION=>static function($ch,string $chunk)use(&$raw):int{if(strlen($raw)+strlen($chunk)>262144)return 0;$raw.=$chunk;return strlen($chunk);}]);
    $ok=curl_exec($ch);$http=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return [$http,$ok===false?null:$raw];
}
function dteCommercialRecoveryResult(int $http,?string $raw,array $origin,array $attempt,int $page):array{
    $result=['status'=>'provider_error','http_status'=>$http?:null,'page'=>$page,'last_page'=>null,'total'=>null,'candidates'=>[]];
    if($http<200||$http>=300||$raw===null)return $result;
    $result['status']='invalid_response';$v=json_decode($raw,true,32);
    if(!is_array($v)||!is_array($v['data']??null)||!array_is_list($v['data'])||count($v['data'])>30)return $result;
    $cur=dteSandboxQueryNumber($v['current_page']??null);$last=dteSandboxQueryNumber($v['last_page']??null);$total=dteSandboxQueryNumber($v['total']??null);
    if($cur!==$page||$last===null||$total===null||($total>0&&($last<1||$page>$last)))return $result;
    $result['last_page']=$last;$result['total']=$total;$seen=[];$matches=[];$saved=$attempt['provider_token']??null;
    foreach($v['data'] as $row){
        if(!is_array($row))return $result;
        $body=dteSandboxQueryNumber($row['RUTRecep']??null);$dv=$row['DV']??null;$token=$row['token']??null;
        $match=is_string($saved)&&$saved!==''&&is_string($token)&&hash_equals($saved,$token);
        try{$rut=$body!==null&&is_scalar($dv)?titoCommercialRut((string)$body.'-'.(string)$dv):null;}catch(HttpError $e){$rut=null;}
        $folio=dteSandboxQueryNumber($row['Folio']??null);
        $same=$rut===$origin['recipient']&&dteSandboxQueryNumber($row['TipoDTE']??null)===$origin['type']&&($row['FchEmis']??null)===$origin['day']&&dteSandboxQueryNumber($row['MntTotal']??null)===$origin['total']&&dteSandboxQueryNumber($row['MntNeto']??0)===$origin['net']&&dteSandboxQueryNumber($row['MntExe']??0)===$origin['exempt']&&dteSandboxQueryNumber($row['IVA']??0)===$origin['vat']&&$folio>0;
        if($match&&!$same){$result['status']='conflict';$result['candidates']=[];return $result;}
        if(!$same)continue;
        if(isset($seen[$folio])){$result['status']='conflict';$result['candidates']=[];return $result;}
        $seen[$folio]=true;
        $result['candidates'][]=['folio'=>$folio,'token_matches'=>$match];
        if($match)$matches[]=$folio;
    }
    if(count($matches)>1){$result['status']='conflict';return $result;}
    $result['status']=$matches?'token_match':($result['candidates']?'manual_review':'no_match');
    return $result;
}
function registerDteCommercialRecoveryRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/commercial-attempts/{id:[0-9]+}/queries',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$id=(int)$args['id'];$db=db();
        if(!dteCommercialQueriesReady($db))return respond($response,['enabled'=>false,'queries'=>[]]);
        if(!dteOne($db,'SELECT id FROM dte_commercial_attempts WHERE business_id=? AND id=?',[$biz,$id]))fail('Intento no encontrado.',404);
        $s=$db->prepare('SELECT id,result_status,result_json,created_at FROM dte_commercial_queries WHERE business_id=? AND attempt_id=? ORDER BY id DESC LIMIT 20');$s->execute([$biz,$id]);$rows=$s->fetchAll();$s->closeCursor();
        foreach($rows as &$r){$r['result']=json_decode($r['result_json'],true,32,JSON_THROW_ON_ERROR);unset($r['result_json']);}unset($r);
        return respond($response->withHeader('Cache-Control','no-store'),['enabled'=>true,'queries'=>$rows]);
    });
    $group->post('/dte/commercial-attempts/{id:[0-9]+}/queries',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['page']))fail('Campos no permitidos.',422);
        $page=$b['page']??1;if(!is_int($page)||$page<1||$page>1000)fail('Página inválida.',422);
        $db=db();if(!dteCommercialQueriesReady($db))fail('Instala SQL 063.',503);
        $a=dteOne($db,'SELECT * FROM dte_commercial_attempts WHERE business_id=? AND id=?',[$biz,$id]);if(!$a)fail('Intento no encontrado.',404);
        $origin=dteCommercialRecoveryOrigin($a);[$rut,$key]=dteLookupIdentity($db,$biz,'production');
        if($rut!==$origin['issuer'])fail('Organización no coincide con emisor histórico.',409);
        [$http,$raw]=dteCommercialRecoveryRead($key,$origin,$page);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $current=dteOne($db,'SELECT * FROM dte_commercial_attempts WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);
            if(!$current||!hash_equals($a['payload_sha256'],$current['payload_sha256'])||$a['provider_token']!==$current['provider_token'])fail('Intento modificado.',409);
            $result=dteCommercialRecoveryResult($http,$raw,$origin,$current,$page);
            if($result['status']==='token_match'){
                $matches=array_values(array_filter($result['candidates'],static fn($x)=>$x['token_matches']));$folio=$matches[0]['folio'];
                if($current['status']==='provider_confirmed')$result['status']=(int)$current['folio']===$folio?'confirmed_match':'conflict';
                elseif(dteAttemptHistoryReady($db,'sale')&&(string)$current['active_slot']!=='1'){$result['status']='conflict';}
                elseif($current['status']==='uncertain'){
                    $dup=dteOne($db,'SELECT id FROM dte_commercial_attempts WHERE issuer_rut=? AND document_type=? AND folio=? AND id<>?',[$origin['issuer'],$origin['type'],$folio,$id]);
                    $existing=dteOne($db,"SELECT id FROM dte_original_documents WHERE environment='production' AND issuer_rut=? AND document_type=? AND folio=?",[$origin['issuer'],$origin['type'],$folio]);
                    if($dup||$existing||($current['folio']!==null&&(int)$current['folio']!==$folio))$result['status']='conflict';
                    else{
                        $st=$db->prepare("UPDATE dte_commercial_attempts SET status='provider_confirmed',folio=?,finished_at=COALESCE(finished_at,UTC_TIMESTAMP()) WHERE business_id=? AND id=? AND status='uncertain'");
                        $st->execute([$folio,$biz,$id]);if($st->rowCount()!==1)fail('Estado modificado.',409);$result['status']='recovered';
                    }
                }else $result['status']='manual_review';
            }
            $s=$db->prepare('INSERT INTO dte_commercial_queries(business_id,attempt_id,actor_id,page_number,result_status,http_status,result_json) VALUES(?,?,?,?,?,?,?)');
            $s->execute([$biz,$id,$actor,$page,$result['status'],$result['http_status'],dteSandboxJson($result)]);$qid=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'query_id'=>$qid,'result'=>$result,'environment'=>'production','production_emission_enabled'=>dteCommercialEmissionEnabled($biz)],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Conflicto de folio. No reemitas.',409);throw $e;}
    });
}
