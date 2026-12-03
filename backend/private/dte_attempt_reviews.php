<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteAttemptReviewsReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_attempt_reviews'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function dteReviewKinds():array{
    // Only constant identifiers, never a table or column from the browser.
    return ['sale'=>['dte_commercial_attempts','document_type','folio','production'],
        'nc'=>['dte_nc_attempts','61','folio','production'],
        'nd'=>['dte_nd_attempts','56','folio','production'],
        'guide'=>['dte_guide_attempts','52','folio','production'],
        'lab'=>['dte_lab_attempts','document_type','folio','development'],
        'sandbox'=>['dte_sandbox_attempts','document_type','sandbox_folio','development']];
}
function dteReviewKind(PDO $db,string $kind):array{
    $k=dteReviewKinds()[$kind]??null;if(!$k)fail('Tipo de expediente inválido.',422);
    $s=$db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$s->execute([$k[0]]);$ready=(int)$s->fetchColumn()===1;$s->closeCursor();
    if(!$ready)fail('Falta instalar registro de intentos.',503);return $k;
}
function dteReviewAttempt(PDO $db,int $biz,string $kind,int $id,bool $lock=false):array{
    [$table,$type,$folio,$env]=dteReviewKind($db,$kind);
    $a=dteOne($db,"SELECT id,actor_id,status,http_status,provider_code,payload_sha256,payload_json,provider_token,{$type} AS document_type,{$folio} AS folio,issue_on,created_at,finished_at FROM {$table} WHERE business_id=? AND id=?".($lock?' FOR UPDATE':''),[$biz,$id]);
    if(!$a)fail('Intento no encontrado.',404);
    if(!hash_equals($a['payload_sha256'],hash('sha256',$a['payload_json'])))fail('Huella de intento inconsistente.',409);
    return $a;
}
function dteReviewRelease(PDO $db,int $biz,string $kind,int $id,string $sha):bool{
    if(!in_array($kind,['lab','sandbox'],true)||!dteAttemptReviewsReady($db))return false;
    return (bool)dteOne($db,"SELECT id FROM dte_attempt_reviews WHERE business_id=? AND attempt_kind=? AND attempt_id=? AND attempt_sha256=? AND decision='lab_release_approved' LIMIT 1",[$biz,$kind,$id,$sha]);
}
function dteReviewTestGuard(PDO $db,int $biz):void{
    if(function_exists('dteSaleTestGuard'))dteSaleTestGuard($db,$biz);
    // Applies to BOTH test systems. Never exempts an in-flight reservation.
    foreach(['lab','sandbox'] as $kind){
        $table=dteReviewKinds()[$kind][0];
        $s=$db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$s->execute([$table]);$ready=(int)$s->fetchColumn()===1;$s->closeCursor();if(!$ready)continue;
        $folio=dteReviewKinds()[$kind][2];
        $exclude=dteAttemptReviewsReady($db)?" AND NOT (a.status='uncertain' AND a.finished_at IS NOT NULL AND a.provider_token IS NULL AND a.{$folio} IS NULL AND EXISTS (SELECT 1 FROM dte_attempt_reviews r WHERE r.business_id=a.business_id AND r.attempt_kind=? AND r.attempt_id=a.id AND r.attempt_sha256=a.payload_sha256 AND r.decision='lab_release_approved'))":"";
        $params=$exclude?[$biz,$kind]:[$biz];
        if(dteOne($db,"SELECT a.id FROM {$table} a WHERE a.business_id=? AND a.status IN ('reserved','uncertain')".$exclude." LIMIT 1",$params))fail('Existe una prueba sin resolver. Revisa el expediente antes de emitir otra.',409);
    }
}
function dteReviewHistory(PDO $db,int $biz,string $kind,int $id):array{
    $s=$db->prepare('SELECT id,actor_id,decision,ticket,evidence,reported_folio,review_of_id,attempt_status,created_at FROM dte_attempt_reviews WHERE business_id=? AND attempt_kind=? AND attempt_id=? ORDER BY id DESC LIMIT 50');$s->execute([$biz,$kind,$id]);$r=$s->fetchAll();$s->closeCursor();return $r;
}
function registerDteAttemptReviewRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/reviews',static function(Request $request,Response $response):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();
        if(!dteAttemptReviewsReady($db))return respond($response,['ready'=>false,'rows'=>[]]);
        $rows=[];foreach(dteReviewKinds() as $kind=>$k){
            [$table,$type,$folio,$env]=$k;
            $s=$db->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');$s->execute([$table]);$ready=(int)$s->fetchColumn()===1;$s->closeCursor();if(!$ready)continue;
            $s=$db->prepare("SELECT id,status,http_status,provider_code,{$type} AS document_type,{$folio} AS folio,issue_on,created_at,finished_at,payload_sha256 FROM {$table} WHERE business_id=? AND status IN ('reserved','uncertain','rejected_review') ORDER BY id DESC LIMIT 50");$s->execute([$biz]);$r=$s->fetchAll();$s->closeCursor();
            foreach($r as $a){$a['kind']=$kind;$a['environment']=$env;$a['lab_released']=dteReviewRelease($db,$biz,$kind,(int)$a['id'],$a['payload_sha256']);unset($a['payload_sha256']);$rows[]=$a;}
        }
        usort($rows,static fn($a,$b)=>strcmp($b['created_at'],$a['created_at']));
        return respond($response->withHeader('Cache-Control','no-store'),['ready'=>true,'rows'=>$rows,'actor_id'=>(int)$u['id'],'limited_per_kind'=>50]);
    });
    $root='/dte/reviews/{kind:sale|nc|nd|guide|lab|sandbox}/{id:[0-9]+}';
    $group->get($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$db=db();if(!dteAttemptReviewsReady($db))fail('Instala SQL 073.',503);
        $kind=$args['kind'];$id=(int)$args['id'];$a=dteReviewAttempt($db,$biz,$kind,$id);
        $released=dteReviewRelease($db,$biz,$kind,$id,$a['payload_sha256']);$can=in_array($kind,['lab','sandbox'],true)&&$a['status']==='uncertain'&&$a['finished_at']!==null&&$a['provider_token']===null&&$a['folio']===null&&!$released;
        unset($a['payload_json'],$a['provider_token']);
        return respond($response->withHeader('Cache-Control','no-store'),['attempt'=>$a,'history'=>dteReviewHistory($db,$biz,$kind,$id),'lab_released'=>$released,'lab_release_eligible'=>$can,'actor_id'=>(int)$u['id'],'commercial_release_enabled'=>false]);
    });
    $group->post($root,static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$actor=(int)$u['id'];$db=db();if(!dteAttemptReviewsReady($db))fail('Instala SQL 073.',503);
        $kind=$args['kind'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','decision','ticket','evidence','reported_folio','review_of_id','confirmed']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$decision=$b['decision']??null;
        if(!in_array($decision,['escalated','provider_issued','provider_no_issue','lab_release_approved'],true)||($b['confirmed']??false)!==true)fail('Confirma decisión y evidencia.',422);
        $ticket=dteText($b,'ticket',160);$ev=dteText($b,'evidence',8000);
        $folio=$b['reported_folio']??null;if($folio!==null&&(!is_int($folio)||$folio<1||$folio>9999999999))fail('Folio informado inválido.',422);
        if(($decision==='provider_issued')!==($folio!==null))fail('Solo la confirmación de emisión requiere folio informado.',422);
        $ref=$b['review_of_id']??null;
        if(($decision==='lab_release_approved')!==($ref!==null)||($ref!==null&&(!is_int($ref)||$ref<1)))fail('Referencia de aprobación inválida.',422);
        $hash=dteSandboxHash([$actor,$kind,$id,$decision,$ticket,$ev,$folio,$ref]);
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_attempt_reviews WHERE business_id=? AND request_id=?',[$biz,$rid]);
            if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'review_id'=>(int)$old['id'],'reused'=>true]);}
            $a=dteReviewAttempt($db,$biz,$kind,$id,true);
            if(!in_array($a['status'],['reserved','uncertain','rejected_review'],true))fail('El intento ya tiene un resultado confirmado.',409);
            if(dteReviewRelease($db,$biz,$kind,$id,$a['payload_sha256']))fail('Expediente de prueba ya cerrado.',409);
            if($decision==='lab_release_approved'){
                if(!in_array($kind,['lab','sandbox'],true)||$a['status']!=='uncertain'||$a['finished_at']===null||$a['provider_token']!==null||$a['folio']!==null)fail('Solo una prueba finalizada sin token ni folio admite este cierre.',409);
                if(dteOne($db,"SELECT id FROM dte_attempt_reviews WHERE business_id=? AND attempt_kind=? AND attempt_id=? AND decision='provider_issued' LIMIT 1",[$biz,$kind,$id]))fail('Existe evidencia contradictoria de emisión. Requiere resolución específica.',409);
                $prior=dteOne($db,"SELECT id,actor_id,decision,ticket,attempt_sha256 FROM dte_attempt_reviews WHERE business_id=? AND attempt_kind=? AND attempt_id=? ORDER BY id DESC LIMIT 1",[$biz,$kind,$id]);
                if(!$prior||(int)$prior['id']!==$ref||(int)$prior['actor_id']===$actor||$prior['decision']!=='provider_no_issue'||$prior['ticket']!==$ticket||!hash_equals($prior['attempt_sha256'],$a['payload_sha256']))fail('Requiere último respaldo de no emisión y aprobación de otro administrador.',409);
            }
            $s=$db->prepare('INSERT INTO dte_attempt_reviews(business_id,attempt_kind,attempt_id,actor_id,request_id,payload_hash,attempt_sha256,attempt_status,decision,ticket,evidence,reported_folio,review_of_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$kind,$id,$actor,$rid,$hash,$a['payload_sha256'],$a['status'],$decision,$ticket,$ev,$folio,$ref]);$review=(int)$db->lastInsertId();$db->commit();
            return respond($response,['ok'=>true,'review_id'=>$review,'lab_released'=>$decision==='lab_release_approved','commercial_release_enabled'=>false],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
