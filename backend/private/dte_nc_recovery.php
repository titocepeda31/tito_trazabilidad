<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteNcQueriesReady(PDO $db):bool{
    if(!dteNcAttemptReady($db)||!dteExternalNcReady($db))return false;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_nc_queries'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteNcRecoveryOrigin(array $a):array{
    if(!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json'])))fail('Huella NC inconsistente.',409);
    $p=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$p['dte']['Encabezado'];
    $issuer=titoCommercialRut($h['Emisor']['RUTEmisor']??null);$recipient=titoCommercialRut($h['Receptor']['RUTRecep']??null);
    $t=$h['Totales'];$total=$t['MntTotal']??null;
    if(!$issuer||!$recipient||$issuer!==$a['issuer_rut']||($h['IdDoc']['TipoDTE']??null)!==61||($h['IdDoc']['FchEmis']??null)!==$a['issue_on']||!is_int($total)||$total<=0)fail('Identidad histórica NC inconsistente.',409);
    $net=(int)($t['MntNeto']??0);$exempt=(int)($t['MntExe']??0);$vat=(int)($t['IVA']??0);
    if(min($net,$exempt,$vat)<0||$net+$exempt+$vat!==$total)fail('Totales históricos NC inconsistentes.',409);
    return ['issuer'=>$issuer,'recipient'=>$recipient,'type'=>61,'day'=>$a['issue_on'],'total'=>$total,'net'=>$net,'exempt'=>$exempt,'vat'=>$vat];
}
function registerDteNcRecoveryRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/nc-attempts/{id:[0-9]+}/queries',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$id=(int)$args['id'];$db=db();
        if(!dteNcQueriesReady($db))return respond($response,['enabled'=>false,'queries'=>[]]);
        if(!dteOne($db,'SELECT id FROM dte_nc_attempts WHERE business_id=? AND id=?',[$biz,$id]))fail('Intento no encontrado.',404);
        $s=$db->prepare('SELECT id,result_status,result_json,created_at FROM dte_nc_queries WHERE business_id=? AND attempt_id=? ORDER BY id DESC LIMIT 20');$s->execute([$biz,$id]);$rows=$s->fetchAll();$s->closeCursor();
        foreach($rows as &$r){$r['result']=json_decode($r['result_json'],true,32,JSON_THROW_ON_ERROR);unset($r['result_json']);}unset($r);
        return respond($response->withHeader('Cache-Control','no-store'),['enabled'=>true,'queries'=>$rows]);
    });
    $group->post('/dte/nc-attempts/{id:[0-9]+}/queries',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['page']))fail('Campos no permitidos.',422);
        $page=$b['page']??1;if(!is_int($page)||$page<1||$page>1000)fail('Página inválida.',422);
        $db=db();if(!dteNcQueriesReady($db))fail('Instala SQL 066.',503);
        $a=dteOne($db,'SELECT * FROM dte_nc_attempts WHERE business_id=? AND id=?',[$biz,$id]);if(!$a)fail('Intento no encontrado.',404);
        $origin=dteNcRecoveryOrigin($a);[$rut,$key]=dteLookupIdentity($db,$biz,'production');
        if($rut!==$origin['issuer'])fail('Organización no coincide con emisor histórico.',409);
        [$http,$raw]=dteCommercialRecoveryRead($key,$origin,$page);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $current=dteOne($db,'SELECT * FROM dte_nc_attempts WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);
            if(!$current||!hash_equals($a['payload_sha256'],$current['payload_sha256'])||$a['provider_token']!==$current['provider_token'])fail('Intento modificado.',409);
            $result=dteCommercialRecoveryResult($http,$raw,$origin,$current,$page);
            if($result['status']==='token_match'){
                $matches=array_values(array_filter($result['candidates'],static fn($x)=>$x['token_matches']));$folio=$matches[0]['folio'];
                if($current['status']==='provider_confirmed')$result['status']=(int)$current['folio']===$folio?'confirmed_match':'conflict';
                elseif(dteAttemptHistoryReady($db,'nc')&&(string)$current['active_slot']!=='1'){$result['status']='conflict';}
                elseif($current['status']==='uncertain'){
                    $dup=dteOne($db,'SELECT id FROM dte_nc_attempts WHERE issuer_rut=? AND folio=? AND id<>?',[$origin['issuer'],$folio,$id]);
                    $existing=dteOne($db,'SELECT id FROM dte_external_credit_notes WHERE issuer_rut=? AND folio=?',[$origin['issuer'],$folio]);
                    if($dup||$existing||($current['folio']!==null&&(int)$current['folio']!==$folio))$result['status']='conflict';
                    else{
                        $st=$db->prepare("UPDATE dte_nc_attempts SET status='provider_confirmed',folio=?,finished_at=COALESCE(finished_at,UTC_TIMESTAMP()) WHERE business_id=? AND id=? AND status='uncertain'");
                        $st->execute([$folio,$biz,$id]);if($st->rowCount()!==1)fail('Estado modificado.',409);$result['status']='recovered';
                    }
                }else $result['status']='manual_review';
            }
            $s=$db->prepare('INSERT INTO dte_nc_queries(business_id,attempt_id,actor_id,page_number,result_status,http_status,result_json) VALUES(?,?,?,?,?,?,?)');
            $s->execute([$biz,$id,$actor,$page,$result['status'],$result['http_status'],dteSandboxJson($result)]);$qid=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'query_id'=>$qid,'result'=>$result,'environment'=>'production','production_emission_enabled'=>dteNcEmissionEnabled($biz)],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Conflicto de folio. No reemitas.',409);throw $e;}
    });
}
