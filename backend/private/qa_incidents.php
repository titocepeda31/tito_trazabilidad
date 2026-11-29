<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function qaIncidentModules():array{return ['configuration','inventory','receipts','transfers','reservations','quotes','sales','cash','returns','warranty','security','dte','interface','other'];}
function qaIncidentStatuses():array{return ['open','in_progress','resolved','verified'];}
function qaIncidentTransition(string $from,string $to):bool{
    return in_array($to,['open'=>['open','in_progress'],'in_progress'=>['open','in_progress','resolved'],'resolved'=>['open','resolved','verified'],'verified'=>['verified','open']][$from]??[],true);
}
function qaIncidentText(array $b,string $key,int $max,bool $optional=false):?string{
    $v=$b[$key]??null;
    if($optional&&($v===null||$v===''))return null;
    if(!is_string($v)||trim($v)===''||mb_strlen(trim($v))>$max||str_contains($v,"\0"))throw new HttpError('Completa o revisa este campo.',422,$key);
    return trim($v);
}
function qaIncidentReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('qa_incidents','qa_incident_events')");
    $ok=(int)$s->fetchColumn()===2;$s->closeCursor();return $ok;
}
function qaIncidentRequire(PDO $db):void{if(!qaIncidentReady($db))fail('Instala SQL 078 para registrar incidencias.',503);}
function qaIncidentInput(array $b):array{
    if(array_diff(array_keys($b),['request_id','module_code','title','priority','description','steps','expected_result','observed_result','evidence_reference']))fail('Campos no permitidos.',422);
    $module=$b['module_code']??null;$priority=$b['priority']??null;
    if(!in_array($module,qaIncidentModules(),true)||!in_array($priority,['low','medium','high','critical'],true))fail('Módulo o prioridad inválidos.',422);
    return [$module,qaIncidentText($b,'title',160),$priority,qaIncidentText($b,'description',3000),qaIncidentText($b,'steps',3000),qaIncidentText($b,'expected_result',2000),qaIncidentText($b,'observed_result',2000),qaIncidentText($b,'evidence_reference',250,true)];
}
function registerQaIncidentRoutes(RouteCollectorProxy $group):void{
    $group->get('/incidents',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$db=db();
        if(!qaIncidentReady($db))return respond($response,['ready'=>false,'rows'=>[]]);
        $q=$request->getQueryParams();$status=$q['status']??'all';$module=$q['module']??'all';$search=$q['q']??'';$page=filter_var($q['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100000]]);
        if($page===false||!in_array($status,array_merge(['all'],qaIncidentStatuses()),true)||!in_array($module,array_merge(['all'],qaIncidentModules()),true)||!is_string($search)||mb_strlen($search)>120)fail('Filtro inválido.',422);
        $sql='SELECT i.id,i.module_code,i.title,i.priority,i.status,i.revision,i.created_at,i.updated_at,u.email AS reporter FROM qa_incidents i JOIN users u ON u.id=i.created_by AND u.business_id=i.business_id WHERE i.business_id=?';$params=[$biz];
        if($status!=='all'){$sql.=' AND i.status=?';$params[]=$status;}
        if($module!=='all'){$sql.=' AND i.module_code=?';$params[]=$module;}
        if(trim($search)!==''){$sql.=' AND (LOCATE(?,i.title)>0 OR CAST(i.id AS CHAR)=?)';$params[]=trim($search);$params[]=trim($search);}
        $s=$db->prepare($sql.' ORDER BY i.id DESC LIMIT 26 OFFSET '.(($page-1)*25));$s->execute($params);$rows=$s->fetchAll();$s->closeCursor();
        $s=$db->prepare('SELECT status,COUNT(*) AS total FROM qa_incidents WHERE business_id=? GROUP BY status');$s->execute([$biz]);$counts=$s->fetchAll();$s->closeCursor();
        return respond($response,['ready'=>true,'rows'=>array_slice($rows,0,25),'more'=>count($rows)>25,'counts'=>$counts]);
    });
    $group->get('/incidents/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();qaIncidentRequire($db);
        $s=$db->prepare('SELECT i.id,i.module_code,i.title,i.priority,i.description,i.steps,i.expected_result,i.observed_result,i.evidence_reference,i.status,i.revision,i.created_at,i.updated_at,u.email AS reporter FROM qa_incidents i JOIN users u ON u.id=i.created_by AND u.business_id=i.business_id WHERE i.business_id=? AND i.id=?');$s->execute([$biz,$id]);$row=$s->fetch();$s->closeCursor();if(!$row)fail('Incidencia no encontrada.',404);
        $s=$db->prepare('SELECT e.id,e.from_status,e.to_status,e.note,e.created_at,u.email AS actor FROM qa_incident_events e JOIN users u ON u.id=e.actor_id AND u.business_id=e.business_id WHERE e.business_id=? AND e.incident_id=? ORDER BY e.id DESC LIMIT 100');$s->execute([$biz,$id]);$events=$s->fetchAll();$s->closeCursor();return respond($response,['incident'=>$row,'events'=>$events]);
    });
    $group->post('/incidents',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$db=db();qaIncidentRequire($db);$b=requestBody($request);$rid=titoCreditUuid($b['request_id']??null);$v=qaIncidentInput($b);$hash=hash('sha256',json_encode([$uid,$v],JSON_THROW_ON_ERROR));
        $db->beginTransaction();try{originLockCompany($db,$biz);
            $s=$db->prepare('SELECT id,payload_hash FROM qa_incidents WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$old=$s->fetch();$s->closeCursor();
            if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada con otros datos.',409);$db->commit();return respond($response,['ok'=>true,'id'=>(int)$old['id'],'already_recorded'=>true]);}
            $s=$db->prepare('INSERT INTO qa_incidents(business_id,created_by,request_id,payload_hash,module_code,title,priority,description,steps,expected_result,observed_result,evidence_reference) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');$s->execute(array_merge([$biz,$uid,$rid,$hash],$v));$id=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/incidents/{id:[0-9]+}/events',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$db=db();qaIncidentRequire($db);$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','revision','status','note']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$rev=$b['revision']??null;$to=$b['status']??null;$note=qaIncidentText($b,'note',3000);
        if(!is_int($rev)||$rev<1||!in_array($to,qaIncidentStatuses(),true))fail('Estado o revisión inválida.',422);
        $hash=hash('sha256',json_encode([$uid,$id,$rev,$to,$note],JSON_THROW_ON_ERROR));
        $db->beginTransaction();try{originLockCompany($db,$biz);
            $s=$db->prepare('SELECT id,incident_id,payload_hash FROM qa_incident_events WHERE business_id=? AND request_id=?');$s->execute([$biz,$rid]);$old=$s->fetch();$s->closeCursor();if($old){if(!hash_equals($old['payload_hash'],$hash)||(int)$old['incident_id']!==$id)fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'already_recorded'=>true]);}
            $s=$db->prepare('SELECT status,revision FROM qa_incidents WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$id]);$row=$s->fetch();$s->closeCursor();if(!$row)fail('Incidencia no encontrada.',404);
            if((int)$row['revision']!==$rev||!qaIncidentTransition($row['status'],$to))fail('Estado cambió o transición no permitida; actualiza la incidencia.',409);
            $s=$db->prepare('INSERT INTO qa_incident_events(business_id,incident_id,actor_id,request_id,payload_hash,from_status,to_status,note) VALUES(?,?,?,?,?,?,?,?)');$s->execute([$biz,$id,$uid,$rid,$hash,$row['status'],$to,$note]);
            $s=$db->prepare('UPDATE qa_incidents SET status=?,revision=revision+1 WHERE business_id=? AND id=? AND revision=?');$s->execute([$to,$biz,$id,$rev]);if($s->rowCount()!==1)fail('Incidencia modificada.',409);
            $db->commit();return respond($response,['ok'=>true],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
