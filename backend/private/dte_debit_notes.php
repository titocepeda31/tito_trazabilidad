<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteNdReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('dte_debit_note_drafts','dte_debit_note_discards')");
    $ok=(int)$s->fetchColumn()===2;$s->closeCursor();return $ok;
}
function dteNdActive(PDO $db,int $biz,int $id):?array{
    if(!dteNdReady($db))fail('Instala SQL 057 antes de preparar ajustes tributarios.',503);
    return dteOne($db,'SELECT id FROM dte_debit_note_drafts WHERE business_id=? AND original_id=? AND active_slot=1',[$biz,$id]);
}
function dteNdInputs(array $b):array{
    $rows=$b['lines']??null;
    if(!is_array($rows)||!array_is_list($rows)||count($rows)<1||count($rows)>80)fail('Selecciona líneas originales a corregir.',422);
    $lines=[];
    foreach($rows as $l){
        if(!is_array($l)||array_diff(array_keys($l),['sale_item_id','increase_clp']))fail('Campos de línea inválidos.',422);
        $id=originId($l['sale_item_id']??null,'sale_item_id');if(!$id||isset($lines[$id]))fail('Línea inválida o repetida.',422);
        $lines[$id]=['sale_item_id'=>$id,'increase_clp'=>titoCreditUnsigned($l['increase_clp']??null,'aumento antes de IVA',1)];
    }
    ksort($lines,SORT_NUMERIC);
    return ['lines'=>array_values($lines),'reason'=>dteText($b,'reason',250),'evidence_reference'=>dteText($b,'evidence_reference',250)];
}
function dteNdBuild(array $o,array $in):array{
    $d=$o['declared'];$type=(int)$d['document_type'];
    if(!in_array($type,[33,34],true))fail('Primera versión: solo corrección de montos de facturas 33 y 34.',409);
    $base=[];foreach($o['lines'] as $l){$id=(int)$l['sale_item_id'];if(isset($base[$id]))fail('Original con líneas duplicadas.',409);$base[$id]=$l;}
    $totals=['net_clp'=>0,'exempt_clp'=>0,'non_taxable_clp'=>0,'vat_clp'=>0,'total_clp'=>0];$out=[];$seen=[];
    foreach($in['lines'] as $l){
        $id=$l['sale_item_id'];$orig=$base[$id]??null;$amount=$l['increase_clp'];
        if(!$orig||isset($seen[$id])||!is_int($amount)||$amount<=0||$amount>1000000000000)fail('Línea o aumento inválido.',422);
        $seen[$id]=true;$t=$orig['treatment'];
        if(!in_array($t,['vat19','exempt','non_taxable'],true)||($type===34&&$t==='vat19'))fail('Clasificación tributaria histórica incompatible.',409);
        $tax=['net_clp'=>0,'exempt_clp'=>0,'non_taxable_clp'=>0,'vat_clp'=>0,'total_clp'=>0];
        if($t==='vat19'){$tax['net_clp']=$amount;$tax['vat_clp']=dteTaxRound($amount*19,100);}
        elseif($t==='exempt')$tax['exempt_clp']=$amount;
        else $tax['non_taxable_clp']=$amount;
        $tax['total_clp']=$amount+$tax['vat_clp'];
        foreach($totals as $k=>$v)$totals[$k]+=$tax[$k];
        if($totals['total_clp']>1000000000000)fail('Monto fuera de rango.',422);
        $out[]=['sale_item_id'=>$id,'product_id'=>(int)$orig['product_id'],'product_name'=>$orig['product_name'],'treatment'=>$t,'policy_id'=>$orig['policy_id']??null,'increase_before_tax_clp'=>$amount,'tax_detail'=>$tax];
    }
    if(!$out||$totals['vat_clp']!==dteTaxRound($totals['net_clp']*19,100))fail('Revisa diferencias de redondeo del IVA.',409);
    if((int)$d['total_clp']+$totals['total_clp']>1000000000000)fail('Importe corregido fuera de rango.',422);
    return ['version'=>1,'purpose'=>'internal_debit_note_proposal','document_type'=>56,'reference_code'=>3,'reference'=>['document_type'=>$type,'folio'=>$d['folio'],'issue_on'=>$d['issue_on'],'issuer_rut'=>$d['issuer_rut'],'recipient_rut'=>$d['recipient_rut']],'reason'=>$in['reason'],'evidence_reference'=>$in['evidence_reference'],'lines'=>$out,'totals'=>$totals,'original_clp'=>(int)$d['total_clp'],'hypothetical_corrected_clp'=>(int)$d['total_clp']+$totals['total_clp'],'emission_enabled'=>false,'commercial_effect'=>false];
}
function dteNdHistory(PDO $db,int $biz,int $id):array{
    $s=$db->prepare('SELECT n.id,n.active_slot,n.total_clp,n.snapshot_json,n.snapshot_sha256,n.created_at,d.reason AS discard_reason,d.evidence_reference AS discard_evidence,d.draft_sha256 AS discard_sha,d.actor_id AS discard_actor,d.created_at AS discard_at FROM dte_debit_note_drafts n LEFT JOIN dte_debit_note_discards d ON d.draft_id=n.id AND d.business_id=n.business_id WHERE n.business_id=? AND n.original_id=? ORDER BY n.id DESC LIMIT 101');
    $s->execute([$biz,$id]);$rows=$s->fetchAll();$s->closeCursor();
    if(count($rows)>100)fail('Historial de ND supera límite de revisión.',409);
    foreach($rows as &$r){
        if(!hash_equals($r['snapshot_sha256'],hash('sha256',$r['snapshot_json']))||($r['active_slot']===null?(!is_string($r['discard_sha'])||!hash_equals($r['snapshot_sha256'],$r['discard_sha'])):((string)$r['active_slot']!=='1'||$r['discard_sha']!==null)))fail('Historial ND inconsistente.',409);
        $r['emission_attempt']=dteNdAttempt($db,$biz,(int)$r['id']);
        $r['snapshot']=json_decode($r['snapshot_json'],true,64,JSON_THROW_ON_ERROR);unset($r['snapshot_json']);$r['discard']=$r['active_slot']===null?['reason'=>$r['discard_reason'],'evidence_reference'=>$r['discard_evidence'],'actor_id'=>$r['discard_actor'],'created_at'=>$r['discard_at']]:null;
        unset($r['discard_reason'],$r['discard_evidence'],$r['discard_sha'],$r['discard_actor'],$r['discard_at']);
    }unset($r);return $rows;
}
function dteNdPreview(PDO $db,int $biz,int $id,array $inputs):array{
    if(!dteNdReady($db)||!dteNcReady($db)||!dteNcDiscardReady($db)||!dteExternalNcReady($db)||!dteVerificationReady($db))fail('Instala SQL 052–057 completos.',503);
    $r=dteNcOriginal($db,$biz,$id);$v=dteVerificationLatest($db,$biz,$id);
    if(!$v||!hash_equals($v['original_sha256'],$r['original_sha256'])||$v['local_status']!=='matched'||$v['reported_status']!=='accepted')fail('Requiere cotejo conforme y aceptación informada respaldada del original.',409);
    if(dteNdActive($db,$biz,$id))fail('Ya existe una propuesta de ND activa para este original.',409);
    $nc=dteNcHistory($db,$biz,$id);$active=dteNcActiveHistory($nc);$external=dteExternalNcRows($db,$biz,$id);
    dteExternalNcBalances((int)$r['total_clp'],$active,$external);
    if($active||$external)fail('Original con notas de crédito activas o registradas: requiere revisión conjunta.',409);
    $sale=(int)$r['sale_id'];
    if(!dteOne($db,"SELECT id FROM sales WHERE business_id=? AND id=? AND status='completed' FOR UPDATE",[$biz,$sale]))fail('Venta no vigente.',409);
    if(dteOne($db,'SELECT id FROM customer_returns WHERE business_id=? AND sale_id=? LIMIT 1',[$biz,$sale])||dteOne($db,'SELECT a.id FROM credit_adjustments a JOIN credit_accounts c ON c.id=a.account_id AND c.business_id=a.business_id WHERE c.business_id=? AND c.sale_id=? LIMIT 1',[$biz,$sale]))fail('Venta con devoluciones o ajustes: revisión conjunta pendiente.',409);
    $p=dteNdBuild($r['original'],$inputs);$p['original_id']=$id;$p['original_sha256']=$r['original_sha256'];$p['verification_id']=(int)$v['id'];$p['history_revision']=dteSandboxHash(array_map(static fn($h)=>[(int)$h['id'],$h['active_slot']],dteNdHistory($db,$biz,$id)));
    return ['snapshot'=>$p,'preview_hash'=>dteSandboxHash($p)];
}
function registerDteDebitNoteRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/originals/{id:[0-9]+}/debit-notes',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();if(!dteNdReady($db))return respond($response,['enabled'=>false,'drafts'=>[]]);
        $db->beginTransaction();try{originLockCompany($db,$biz);$r=dteNcOriginal($db,$biz,$id);$data=['enabled'=>true,'supported'=>in_array((int)$r['document_type'],[33,34],true),'verification'=>dteVerificationLatest($db,$biz,$id),'drafts'=>dteNdHistory($db,$biz,$id),'active'=>dteNdActive($db,$biz,$id)!==null];$db->commit();return respond($response,$data);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/dte/originals/{id:[0-9]+}/debit-notes/preview',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['lines','reason','evidence_reference']))fail('Campos no permitidos.',422);
        $in=dteNdInputs($b);$db=db();$db->beginTransaction();try{originLockCompany($db,$biz);$p=dteNdPreview($db,$biz,$id,$in);$db->commit();return respond($response,$p);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/dte/originals/{id:[0-9]+}/debit-notes',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['lines','reason','evidence_reference','request_id','preview_hash','confirmed']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['preview_hash']??null;
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)||($b['confirmed']??false)!==true)fail('Confirma propuesta revisada.',422);
        $in=dteNdInputs($b);$hash=dteSandboxHash([$uid,$id,$in,$sha]);$db=db();if(!dteNdReady($db))fail('Instala SQL 057.',503);
        $db->beginTransaction();try{originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_debit_note_drafts WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'draft_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $p=dteNdPreview($db,$biz,$id,$in);if(!hash_equals($sha,$p['preview_hash']))fail('Vista previa cambió, recalcula.',409);
            $v=$p['snapshot'];$json=dteSandboxJson($v);$s=$db->prepare('INSERT INTO dte_debit_note_drafts(business_id,original_id,verification_id,total_clp,snapshot_json,snapshot_sha256,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?)');
            $s->execute([$biz,$id,$v['verification_id'],$v['totals']['total_clp'],$json,hash('sha256',$json),$uid,$rid,$hash]);$nid=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'draft_id'=>$nid],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Propuesta activa o solicitud duplicada.',409);throw $e;}
    });
    $group->post('/dte/originals/{id:[0-9]+}/debit-notes/{draft:[0-9]+}/discard',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$nid=(int)$args['draft'];$b=requestBody($request);
        if(array_diff(array_keys($b),['request_id','draft_sha256','reason','evidence_reference','confirmed_not_issued']))fail('Campos no permitidos.',422);
        $rid=titoCreditUuid($b['request_id']??null);$sha=$b['draft_sha256']??null;if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)||($b['confirmed_not_issued']??false)!==true)fail('Confirma que no se ha emitido dentro ni fuera de Tito.',422);
        $reason=dteText($b,'reason',500);$evidence=dteText($b,'evidence_reference',250);$hash=dteSandboxHash([$uid,$id,$nid,$sha,$reason,$evidence]);$db=db();if(!dteNdReady($db))fail('Instala SQL 057.',503);
        $db->beginTransaction();try{originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT draft_id,payload_hash FROM dte_debit_note_discards WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'draft_id'=>(int)$old['draft_id']]);}
            dteNcOriginal($db,$biz,$id);dteNdAttemptGuard($db,$biz,$nid);$n=dteOne($db,'SELECT active_slot,snapshot_sha256,snapshot_json FROM dte_debit_note_drafts WHERE business_id=? AND original_id=? AND id=? FOR UPDATE',[$biz,$id,$nid]);
            if(!$n||(string)$n['active_slot']!=='1'||!hash_equals($sha,$n['snapshot_sha256'])||!hash_equals($sha,hash('sha256',$n['snapshot_json'])))fail('Propuesta no activa o inconsistente.',409);
            $s=$db->prepare('INSERT INTO dte_debit_note_discards(draft_id,business_id,actor_id,reason,evidence_reference,draft_sha256,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?)');$s->execute([$nid,$biz,$uid,$reason,$evidence,$sha,$rid,$hash]);
            $s=$db->prepare('UPDATE dte_debit_note_drafts SET active_slot=NULL WHERE business_id=? AND original_id=? AND id=? AND active_slot=1');$s->execute([$biz,$id,$nid]);if($s->rowCount()!==1)fail('Estado modificado.',409);
            $db->commit();return respond($response,['ok'=>true,'draft_id'=>$nid],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
