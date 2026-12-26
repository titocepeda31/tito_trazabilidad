<?php
declare(strict_types=1);

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function manualAgendaReady(PDO $db): bool {
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='quote_followups' AND (COLUMN_NAME IN ('revision','due_time') OR (COLUMN_NAME='quote_id' AND IS_NULLABLE='YES'))");
    $count=(int)$s->fetchColumn();$s->closeCursor();
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='quote_followup_edits'");
    $table=(int)$s->fetchColumn();$s->closeCursor();
    return $count===3&&$table===1;
}
function manualAgendaUuid(array $b): string {
    $rid=$b['request_id']??null;
    if(!is_string($rid)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',$rid))fail('Solicitud inválida.',422);
    return strtolower($rid);
}
function manualAgendaPayload(array $b,string $kind): array {
    $channel=$b['channel']??null;
    if(!in_array($kind,['contact','task'],true)||!in_array($channel,['phone','email','whatsapp','meeting','other'],true))fail('Tipo o canal inválido.',422);
    $note=requireString($b,'note',1000);if(mb_strlen($note)<3)fail('Describe la gestión comercial.',422);
    $assigned=originId($b['assigned_to']??null,'assigned_to');if(!$assigned)fail('Selecciona responsable.',422);
    $due=$kind==='task'?reservationDate($b['due_on']??null):null;
    $time=$b['due_time']??null;
    if($kind==='contact'&&(isset($b['due_on'])||$time!==null))fail('Un contacto registrado no tiene fecha pendiente.',422);
    if($time!==null&&(!is_string($time)||!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$time)))fail('Hora inválida.',422);
    return ['channel'=>$channel,'note'=>$note,'assigned_to'=>$assigned,'due_on'=>$due,'due_time'=>$time===null?null:$time.':00'];
}
function manualAgendaValidate(PDO $db,int $biz,array $data): void {
    if($data['due_on']!==null&&$data['due_on']<quoteToday())fail('La próxima acción no puede programarse en el pasado.',422);
    $s=$db->prepare("SELECT id FROM users WHERE business_id=? AND id=? AND role='admin' AND is_active=1 FOR UPDATE");
    $s->execute([$biz,$data['assigned_to']]);$ok=$s->fetchColumn();$s->closeCursor();if(!$ok)fail('Responsable no disponible.',422);
}
function manualAgendaHash(array $v): string {return hash('sha256',json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));}
function registerManualAgendaRoutes(RouteCollectorProxy $group): void {
    $group->get('/quotes/followups/quotes',static function(Request $request,Response $response): Response {
        $a=adminOnly($request);$biz=(int)$a['business_id'];$cid=filter_var($request->getQueryParams()['client_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if(!$cid)fail('Selecciona cliente.',422);
        $s=db()->prepare("SELECT q.id,q.status,q.valid_until FROM quotes q JOIN habitual_clients h ON h.id=q.client_id AND h.business_id=q.business_id WHERE q.business_id=? AND q.client_id=? AND h.is_active=1 AND q.status<>'draft' ORDER BY q.id DESC LIMIT 51");
        $s->execute([$biz,$cid]);$rows=$s->fetchAll();$s->closeCursor();
        return respond($response,['rows'=>array_slice($rows,0,50),'more'=>count($rows)>50]);
    });
    $group->post('/quotes/followups',static function(Request $request,Response $response): Response {
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$b=requestBody($request);$db=db();
        if(!manualAgendaReady($db))fail('Falta la migración de agenda comercial (SQL 112).',409);
        if(array_diff(array_keys($b),['request_id','client_id','quote_id','kind','channel','note','assigned_to','due_on','due_time']))fail('Campos no permitidos.',422);
        $rid=manualAgendaUuid($b);$cid=originId($b['client_id']??null,'client_id');$qid=originId($b['quote_id']??null,'quote_id');
        if(!$cid)fail('Selecciona cliente.',422);
        $kind=$b['kind']??'';if(!is_string($kind))fail('Tipo inválido.',422);
        $data=manualAgendaPayload($b,$kind);$hash=manualAgendaHash([$uid,$cid,$qid,$kind,$data]);
        $db->beginTransaction();
        try{
            originLockCompany($db,$biz);
            $s=$db->prepare('SELECT id,payload_hash FROM quote_followups WHERE business_id=? AND request_id=? FOR UPDATE');$s->execute([$biz,$rid]);$old=$s->fetch();$s->closeCursor();
            if($old){if(!hash_equals((string)$old['payload_hash'],$hash))fail('Solicitud reutilizada con otros datos.',409);$db->commit();return respond($response,['ok'=>true,'followup_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $s=$db->prepare('SELECT id FROM habitual_clients WHERE business_id=? AND id=? AND is_active=1 FOR UPDATE');$s->execute([$biz,$cid]);$ok=$s->fetchColumn();$s->closeCursor();if(!$ok)fail('Cliente no disponible.',422);
            if($qid!==null){$q=quoteLock($db,$biz,$qid);if($q['status']==='draft'||(int)$q['client_id']!==$cid)fail('La cotización no corresponde al cliente o es borrador.',422);}
            manualAgendaValidate($db,$biz,$data);
            $s=$db->prepare('INSERT INTO quote_followups(business_id,quote_id,client_id,kind,channel,note,assigned_to,due_on,due_time,created_by,request_id,payload_hash,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$qid,$cid,$kind,...array_values($data),$uid,$rid,$hash,$kind==='task'?'pending':'recorded']);$id=(int)$db->lastInsertId();
            $db->commit();return respond($response,['ok'=>true,'followup_id'=>$id],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/quotes/followups/{fid:[0-9]+}/edit',static function(Request $request,Response $response,array $args): Response {
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$fid=(int)$args['fid'];$b=requestBody($request);$db=db();
        if(!manualAgendaReady($db))fail('Falta la migración de agenda comercial (SQL 112).',409);
        if(array_diff(array_keys($b),['request_id','revision','channel','note','assigned_to','due_on','due_time']))fail('Campos no permitidos.',422);
        $rid=manualAgendaUuid($b);$rev=filter_var($b['revision']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($rev===false||!isset($b['revision']))fail('Revisión inválida.',422);
        $data=manualAgendaPayload($b,'task');$hash=manualAgendaHash([$fid,$uid,$rev,$data]);
        $db->beginTransaction();
        try{
            originLockCompany($db,$biz);
            $s=$db->prepare('SELECT followup_id,payload_hash FROM quote_followup_edits WHERE business_id=? AND request_id=? FOR UPDATE');$s->execute([$biz,$rid]);$old=$s->fetch();$s->closeCursor();
            if($old){if((int)$old['followup_id']!==$fid||!hash_equals((string)$old['payload_hash'],$hash))fail('Solicitud reutilizada con otros datos.',409);$db->commit();return respond($response,['ok'=>true,'already_recorded'=>true]);}
            $s=$db->prepare('SELECT channel,note,assigned_to,due_on,due_time,revision,status,kind FROM quote_followups WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$fid]);$row=$s->fetch();$s->closeCursor();
            if(!$row||$row['kind']!=='task'||$row['status']!=='pending'||(int)$row['revision']!==$rev)fail('Acción no disponible o modificada; actualiza el listado.',409);
            manualAgendaValidate($db,$biz,$data);
            $before=array_intersect_key($row,$data);
            $s=$db->prepare('UPDATE quote_followups SET channel=?,note=?,assigned_to=?,due_on=?,due_time=?,revision=revision+1 WHERE business_id=? AND id=?');
            $s->execute([...array_values($data),$biz,$fid]);
            $s=$db->prepare('INSERT INTO quote_followup_edits(business_id,followup_id,edited_by,request_id,payload_hash,before_data,after_data) VALUES(?,?,?,?,?,?,?)');
            $s->execute([$biz,$fid,$uid,$rid,$hash,json_encode($before,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
            $db->commit();return respond($response,['ok'=>true]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/quotes/followups/{fid:[0-9]+}/close',static function(Request $request,Response $response,array $args): Response {
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$fid=(int)$args['fid'];$b=requestBody($request);$db=db();
        if(!manualAgendaReady($db))fail('Falta la migración de agenda comercial (SQL 112).',409);
        if(array_diff(array_keys($b),['request_id','status','note']))fail('Campos no permitidos.',422);
        $rid=manualAgendaUuid($b);$to=$b['status']??null;if(!in_array($to,['done','cancelled'],true))fail('Estado inválido.',422);
        $note=requireString($b,'note',500);if(mb_strlen($note)<3)fail('Indica resultado o motivo.',422);
        $db->beginTransaction();
        try{
            originLockCompany($db,$biz);
            $s=$db->prepare('SELECT quote_id FROM quote_followups WHERE business_id=? AND id=? FOR UPDATE');$s->execute([$biz,$fid]);$row=$s->fetch();$s->closeCursor();if(!$row)fail('Acción no disponible.',409);
            $qid=$row['quote_id']===null?null:(int)$row['quote_id'];$hash=manualAgendaHash([$qid,$fid,$uid,$to,$note]);
            $s=$db->prepare('SELECT id,close_payload_hash FROM quote_followups WHERE business_id=? AND close_request_id=? FOR UPDATE');$s->execute([$biz,$rid]);$old=$s->fetch();$s->closeCursor();
            if($old){if((int)$old['id']!==$fid||!hash_equals((string)$old['close_payload_hash'],$hash))fail('Solicitud reutilizada con otros datos.',409);$db->commit();return respond($response,['ok'=>true,'already_recorded'=>true]);}
            $s=$db->prepare("UPDATE quote_followups SET status=?,closed_by=?,closed_at=UTC_TIMESTAMP(),close_note=?,close_request_id=?,close_payload_hash=? WHERE business_id=? AND id=? AND kind='task' AND status='pending'");
            $s->execute([$to,$uid,$note,$rid,$hash,$biz,$fid]);if($s->rowCount()!==1)fail('Acción no disponible o ya cerrada.',409);
            $db->commit();return respond($response,['ok'=>true]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
