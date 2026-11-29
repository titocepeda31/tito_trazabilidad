<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function monthlyClosuresReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('monthly_collection_closures','monthly_collection_reopenings')");
    $ok=(int)$s->fetchColumn()===2;$s->closeCursor();return $ok;
}
function monthlyClosureJson(array $report):string{return json_encode($report,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);}
function monthlyClosureHash(array $report):string{return hash('sha256',monthlyClosureJson($report));}
function monthlyClosureHistory(PDO $db,int $biz,string $month):array{
    if(!monthlyClosuresReady($db))return [];
    $s=$db->prepare("SELECT c.id,c.revision,c.report_sha256,c.close_reason,c.closed_by,c.created_at,u.email AS closed_by_email,r.reopened_by,r.reason AS reopen_reason,r.created_at AS reopened_at,ru.email AS reopened_by_email FROM monthly_collection_closures c JOIN users u ON u.id=c.closed_by LEFT JOIN monthly_collection_reopenings r ON r.closure_id=c.id AND r.business_id=c.business_id LEFT JOIN users ru ON ru.id=r.reopened_by WHERE c.business_id=? AND c.period_month=? ORDER BY c.revision DESC");
    $s->execute([$biz,$month]);$rows=$s->fetchAll();$s->closeCursor();return $rows;
}
function monthlyClosureSaved(PDO $db,int $biz,string $month,int $id):array{
    $s=$db->prepare('SELECT report_json,report_sha256 FROM monthly_collection_closures WHERE business_id=? AND period_month=? AND id=?');
    $s->execute([$biz,$month,$id]);$r=$s->fetch();$s->closeCursor();if(!$r)fail('Versión de cierre no encontrada.',404);
    if(!hash_equals($r['report_sha256'],hash('sha256',$r['report_json'])))fail('El cierre almacenado no supera la comprobación de integridad.',409);
    return json_decode($r['report_json'],true,128,JSON_THROW_ON_ERROR);
}
function monthlyClosureReport(PDO $db,int $biz,array $w,?int $id=null):array{
    $ready=monthlyClosuresReady($db);$history=monthlyClosureHistory($db,$biz,$w['month']);$latest=$history[0]??null;
    if($id!==null&&!$ready)fail('Instala SQL 046.',503);
    $selected=$id;
    if($selected===null&&$latest&&$latest['reopened_at']===null)$selected=(int)$latest['id'];
    $report=$selected!==null?monthlyClosureSaved($db,$biz,$w['month'],$selected):titoMonthlyCollections($db,$biz,$w);
    return ['report'=>$report,'business_id'=>$biz,'closure'=>['enabled'=>$ready,'state'=>$latest&&$latest['reopened_at']===null?'closed':'open','history'=>$history,'selected_id'=>$selected,'expected'=>$selected===null&&!$w['provisional']?monthlyClosureHash($report):null,'can_close'=>$ready&&$selected===null&&!$w['provisional']&&(!$latest||$latest['reopened_at']!==null),'can_reopen'=>$ready&&$selected!==null&&$latest&&(int)$latest['id']===$selected&&$latest['reopened_at']===null]];
}
function registerMonthlyClosureRoutes(RouteCollectorProxy $group):void{
    $group->post('/reports/monthly-collections/close',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['month','expected','request_id','reason'])||!is_string($b['month']??null)||!is_string($b['expected']??null)||!preg_match('/^[a-f0-9]{64}$/D',$b['expected']))fail('Solicitud de cierre inválida.',422);
        $w=titoMonthlyWindow($b['month']);if($w['provisional'])fail('Solo se cierra un mes terminado.',409);
        $rid=titoCreditUuid($b['request_id']??null);$reason=titoCreditString($b,'reason',250,true);
        if(mb_strlen($reason)<3)fail('Indica el motivo del cierre.',422);
        $hash=hash('sha256',monthlyClosureJson([$biz,$uid,$w['month'],$b['expected'],$reason]));$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);if(!monthlyClosuresReady($db))fail('Instala SQL 046.',503);
            $s=$db->prepare('SELECT id,payload_hash FROM monthly_collection_closures WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();
            if($prior){if(!hash_equals($prior['payload_hash'],$hash))fail('Solicitud reutilizada con otros datos.',409);$db->commit();return respond($response,['ok'=>true,'closure_id'=>(int)$prior['id'],'already_recorded'=>true]);}
            $history=monthlyClosureHistory($db,$biz,$w['month']);$latest=$history[0]??null;
            if($latest&&$latest['reopened_at']===null)fail('El período ya está cerrado.',409);
            $report=titoMonthlyCollections($db,$biz,$w);
            $digest=monthlyClosureHash($report);if(!hash_equals($digest,$b['expected']))fail('El informe cambió. Consulta y revisa nuevamente antes de cerrar.',409);
            $revision=$latest?(int)$latest['revision']+1:1;
            $s=$db->prepare('INSERT INTO monthly_collection_closures(business_id,period_month,revision,report_json,report_sha256,closed_by,close_reason,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$w['month'],$revision,monthlyClosureJson($report),$digest,$uid,$reason,$rid,$hash]);$id=(int)$db->lastInsertId();
            $db->commit();return respond($response,['ok'=>true,'closure_id'=>$id,'revision'=>$revision],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/reports/monthly-collections/reopen',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['month','closure_id','request_id','reason'])||!is_string($b['month']??null)||!is_int($b['closure_id']??null)||$b['closure_id']<=0)fail('Solicitud de reapertura inválida.',422);
        $w=titoMonthlyWindow($b['month']);$id=$b['closure_id'];$rid=titoCreditUuid($b['request_id']??null);$reason=titoCreditString($b,'reason',250,true);
        if(mb_strlen($reason)<5)fail('Explica la corrección que requiere reapertura.',422);
        $hash=hash('sha256',monthlyClosureJson([$biz,$uid,$w['month'],$id,$reason]));$db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);if(!monthlyClosuresReady($db))fail('Instala SQL 046.',503);
            $s=$db->prepare('SELECT closure_id,payload_hash FROM monthly_collection_reopenings WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$prior=$s->fetch();$s->closeCursor();
            if($prior){if(!hash_equals($prior['payload_hash'],$hash))fail('Solicitud reutilizada con otros datos.',409);$db->commit();return respond($response,['ok'=>true,'closure_id'=>(int)$prior['closure_id'],'already_recorded'=>true]);}
            $history=monthlyClosureHistory($db,$biz,$w['month']);$latest=$history[0]??null;
            if(!$latest||(int)$latest['id']!==$id||$latest['reopened_at']!==null)fail('Solo se puede reabrir el cierre vigente.',409);
            monthlyClosureSaved($db,$biz,$w['month'],$id);
            $s=$db->prepare('INSERT INTO monthly_collection_reopenings(closure_id,business_id,reopened_by,reason,request_id,payload_hash) VALUES(?,?,?,?,?,?)');$s->execute([$id,$biz,$uid,$reason,$rid,$hash]);
            $db->commit();return respond($response,['ok'=>true,'closure_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
