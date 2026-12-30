<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteNcReady(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='dte_credit_note_drafts'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok&&dteOriginalReady($db);
}
function dteNcOriginal(PDO $db,int $biz,int $id):array{
    $r=dteOne($db,'SELECT * FROM dte_original_documents WHERE business_id=? AND id=? FOR UPDATE',[$biz,$id]);if(!$r)fail('Original no encontrado.',404);
    if($r['environment']!=='production'||!hash_equals($r['original_sha256'],hash('sha256',$r['original_json'])))fail('Original o huella inconsistente.',409);
    $r['original']=json_decode($r['original_json'],true,64,JSON_THROW_ON_ERROR);unset($r['original_json']);return $r;
}
function dteNcSources(PDO $db,int $biz,array $r):array{
    $sale=(int)$r['sale_id'];$out=[];
    $s=$db->prepare("SELECT r.id,r.amount_clp,r.created_at,r.reason,r.resolution,r.return_kind,r.refund_status,n.id AS draft_id FROM customer_returns r LEFT JOIN dte_credit_note_drafts n ON n.business_id=r.business_id AND n.source_kind='customer_return' AND n.source_id=r.id AND n.active_slot=1 WHERE r.business_id=? AND r.sale_id=? AND r.resolution='refund' AND r.amount_clp>0 ORDER BY r.id LIMIT 501");
    $s->execute([$biz,$sale]);foreach($s->fetchAll() as $x)$out[]=$x+['source_kind'=>'customer_return'];$s->closeCursor();
    $s=$db->prepare("SELECT a.id,a.amount_clp,a.created_at,a.reason,a.kind,a.return_kind,n.id AS draft_id FROM credit_adjustments a JOIN credit_accounts c ON c.id=a.account_id AND c.business_id=a.business_id LEFT JOIN dte_credit_note_drafts n ON n.business_id=a.business_id AND n.source_kind='credit_adjustment' AND n.source_id=a.id AND n.active_slot=1 WHERE a.business_id=? AND c.sale_id=? AND a.kind IN ('return','void') ORDER BY a.id LIMIT 501");
    $s->execute([$biz,$sale]);foreach($s->fetchAll() as $x)$out[]=$x+['source_kind'=>'credit_adjustment'];$s->closeCursor();
    if(count($out)>500)fail('Demasiadas operaciones para revisión automática.',409);
    return $out;
}
function dteNcSource(PDO $db,int $biz,array $r,string $kind,int $id):array{
    $sale=(int)$r['sale_id'];$account=$r['original']['payment']['credit_account_id']??null;
    if($kind==='customer_return'&&$account===null){
        if(isset($r['original'])&&advanceCommercialReturn($db,$biz,$sale,$id))fail('La reversión de QA no se puede usar como origen tributario comercial.',409);
        $x=dteOne($db,"SELECT id,sale_id,amount_clp,reason,created_at,return_kind,resolution,refund_status FROM customer_returns WHERE business_id=? AND sale_id=? AND id=? AND resolution='refund' FOR UPDATE",[$biz,$sale,$id]);
        $sql='SELECT sale_item_id,product_id,quantity,amount_clp,restocked FROM customer_return_items WHERE return_id=? ORDER BY sale_item_id';
    }elseif($kind==='credit_adjustment'&&$account!==null){
        $x=dteOne($db,"SELECT a.id,a.account_id,a.amount_clp,a.reason,a.created_at,a.return_kind,a.kind FROM credit_adjustments a JOIN credit_accounts c ON c.id=a.account_id AND c.business_id=a.business_id WHERE a.business_id=? AND c.sale_id=? AND a.account_id=? AND a.id=? AND a.kind IN ('return','void') FOR UPDATE",[$biz,$sale,(int)$account,$id]);
        $sql='SELECT sale_item_id,product_id,quantity,amount_clp,restocked FROM credit_adjustment_items WHERE adjustment_id=? ORDER BY sale_item_id';
    }else fail('Origen comercial no corresponde al tipo de venta.',409);
    if(!$x||(int)$x['amount_clp']<=0)fail('Devolución o ajuste no elegible.',404);
    $s=$db->prepare($sql);$s->execute([$id]);$lines=$s->fetchAll();$s->closeCursor();if(!$lines||count($lines)>80)fail('El origen no contiene detalle suficiente.',409);
    $x['source_kind']=$kind;$x['source_id']=$id;$x['lines']=$lines;return $x;
}
function dteNcQty(mixed $v):int{return titoCurrencyScaled((string)$v,3,11);}
function dteNcGcd(int $a,int $b):int{while($b!==0){$t=$a%$b;$a=$b;$b=$t;}return $a;}
// Porción exacta sin desbordar productos grandes ni asignar pesos arbitrariamente.
function dteNcShare(int $amount,int $qty,int $original):int{
    if($amount<0||$amount>1000000000000||$qty<=0||$original<$qty)fail('Proporción inválida.',409);
    $g=dteNcGcd($qty,$original);$n=intdiv($qty,$g);$den=intdiv($original,$g);
    if($amount%$den!==0)fail('La devolución requiere distribuir diferencias de redondeo. Revisión fiscal manual pendiente.',409);
    return intdiv($amount,$den)*$n;
}
function dteNcBuild(array $original,array $source,array $prior):array{
    $decl=$original['declared'];$base=[];$used=[];$usedTotal=0;$usedNet=0;$usedVat=0;$usedFree=0;
    foreach($original['lines'] as $l){$id=(int)$l['sale_item_id'];if(isset($base[$id]))fail('Línea original duplicada.',409);$base[$id]=$l;}
    foreach($prior as $p){
        if(($p['reference_code']??null)===1)fail('Ya existe una propuesta de anulación completa.',409);
        foreach($p['lines'] as $l){$id=(int)$l['sale_item_id'];if(!isset($base[$id]))fail('Historial inconsistente.',409);$u=$used[$id]??['qty'=>0,'net_clp'=>0,'vat_clp'=>0,'exempt_clp'=>0,'non_taxable_clp'=>0,'total_clp'=>0];$u['qty']+=dteNcQty($l['quantity']);foreach(['net_clp','vat_clp','exempt_clp','non_taxable_clp','total_clp'] as $k)$u[$k]+=(int)$l['tax_detail'][$k];$used[$id]=$u;}
        $usedTotal+=(int)$p['totals']['total_clp'];$usedNet+=(int)$p['totals']['net_clp'];$usedVat+=(int)$p['totals']['vat_clp'];$usedFree+=(int)$p['totals']['exempt_clp']+(int)$p['totals']['non_taxable_clp'];
    }
    $totals=['net_clp'=>0,'vat_clp'=>0,'exempt_clp'=>0,'non_taxable_clp'=>0,'total_clp'=>0];$out=[];$seen=[];$complete=count($source['lines'])===count($base);
    foreach($source['lines'] as $l){
        $id=(int)$l['sale_item_id'];$b=$base[$id]??null;if(!$b||isset($seen[$id])||(int)$b['product_id']!==(int)$l['product_id'])fail('Detalle de devolución no coincide con original.',409);$seen[$id]=true;
        $qty=dteNcQty($l['quantity']);$all=dteNcQty($b['quantity']);$u=$used[$id]??['qty'=>0];if($qty<=0||$u['qty']+$qty>$all)fail('La cantidad acumulada supera la original.',409);
        if($qty!==$all)$complete=false;
        $d=[];foreach($totals as $k=>$unused){$orig=$b['tax_detail'][$k]??null;if(!is_int($orig))fail('Detalle fiscal original incompleto.',409);$d[$k]=dteNcShare($orig,$qty,$all);if(($u[$k]??0)+$d[$k]>$orig)fail('Importe acumulado supera la línea original.',409);$totals[$k]+=$d[$k];}
        if($d['total_clp']!==$d['net_clp']+$d['vat_clp']+$d['exempt_clp']+$d['non_taxable_clp']||$d['total_clp']!==(int)$l['amount_clp'])fail('Importe comercial de devolución no coincide con el desglose tributario original.',409);
        $out[]=['sale_item_id'=>$id,'product_id'=>(int)$b['product_id'],'product_name'=>$b['product_name'],'sku'=>$b['sku'],'quantity'=>(string)$l['quantity'],'treatment'=>$b['treatment'],'tax_detail'=>$d,'restocked'=>(bool)$l['restocked']];
    }
    $free=$totals['exempt_clp']+$totals['non_taxable_clp'];
    if($totals['total_clp']<=0||$totals['total_clp']!==(int)$source['amount_clp']||$usedTotal+$totals['total_clp']>(int)$decl['total_clp']||$usedNet+$totals['net_clp']>(int)$decl['net_clp']||$usedVat+$totals['vat_clp']>(int)$decl['vat_clp']||$usedFree+$free>(int)$decl['exempt_clp'])fail('La suma de notas supera el documento original o no concilia con devolución.',409);
    if($totals['vat_clp']!==dteTaxRound($totals['net_clp']*19,100))fail('IVA proporcional requiere revisión de redondeo.',409);
    $full=$complete&&!$prior&&$totals['total_clp']===(int)$decl['total_clp'];
    if(($source['kind']??null)==='void'&&!$full)fail('Anulación comercial no corresponde a anulación tributaria íntegra sin notas previas.',409);
    return ['version'=>1,'purpose'=>'internal_credit_note_proposal','document_type'=>61,'reference_code'=>$full?1:3,'reference'=>['document_type'=>$decl['document_type'],'folio'=>$decl['folio'],'issue_on'=>$decl['issue_on'],'issuer_rut'=>$decl['issuer_rut'],'recipient_rut'=>$decl['recipient_rut']],'source_kind'=>$source['source_kind'],'source_id'=>$source['source_id'],'source_reason'=>$source['reason'],'source_created_at'=>$source['created_at'],'lines'=>$out,'totals'=>$totals,'reserved_before_clp'=>$usedTotal,'remaining_after_proposals_clp'=>(int)$decl['total_clp']-$usedTotal-$totals['total_clp'],'emission_enabled'=>false,'warnings'=>['Propuesta interna; el original está pendiente de verificación.','Código de referencia propuesto, no autorización tributaria. Validar motivo, fechas, evidencia del comprador y plazos fiscales.','No genera reembolso, movimiento de stock ni ajuste adicional de deuda.']];
}
function dteNcHistory(PDO $db,int $biz,int $id):array{
    $s=$db->prepare('SELECT n.id,n.source_kind,n.source_id,n.reference_code,n.total_clp,n.snapshot_json,n.snapshot_sha256,n.created_at,n.active_slot,d.draft_sha256 AS discard_sha,d.reason AS discard_reason,d.evidence_reference AS discard_evidence,d.actor_id AS discard_actor,d.created_at AS discard_at FROM dte_credit_note_drafts n LEFT JOIN dte_credit_note_discards d ON d.draft_id=n.id AND d.business_id=n.business_id AND d.original_id=n.original_id WHERE n.business_id=? AND n.original_id=? ORDER BY n.id LIMIT 501');$s->execute([$biz,$id]);$rows=$s->fetchAll();$s->closeCursor();if(count($rows)>500)fail('Historial supera límite de revisión.',409);
    foreach($rows as &$r){if(!hash_equals($r['snapshot_sha256'],hash('sha256',$r['snapshot_json'])))fail('Huella de propuesta inconsistente.',409);$r['snapshot']=json_decode($r['snapshot_json'],true,64,JSON_THROW_ON_ERROR);unset($r['snapshot_json']);$r['discard']=$r['discard_sha']!==null?['draft_sha256'=>$r['discard_sha'],'reason'=>$r['discard_reason'],'evidence_reference'=>$r['discard_evidence'],'actor_id'=>$r['discard_actor'],'created_at'=>$r['discard_at']]:null;unset($r['discard_sha'],$r['discard_reason'],$r['discard_evidence'],$r['discard_actor'],$r['discard_at']);}unset($r);return $rows;
}
function dteNcPreview(PDO $db,int $biz,int $id,string $kind,int $sourceId):array{
    $r=dteNcOriginal($db,$biz,$id);if(dteNdActive($db,$biz,$id))fail('Existe una propuesta ND activa. Revisión conjunta pendiente.',409);if(!dteNcDiscardReady($db))fail('Instala SQL 056.',503);if(!dteExternalNcReady($db))fail('Instala SQL 055 antes de preparar notas de crédito.',503);if(!dteVerificationReady($db))fail('Instala SQL 054 antes de preparar notas de crédito.',503);$verification=dteVerificationLatest($db,$biz,$id);if(dteVerificationBlocked($verification))fail('Original observado o estado externo no conforme. Revisa el historial de verificación.',409);$source=dteNcSource($db,$biz,$r,$kind,$sourceId);$allHistory=dteNcHistory($db,$biz,$id);$history=dteNcActiveHistory($allHistory);dteExternalNcBalances((int)$r['total_clp'],$history,dteExternalNcRows($db,$biz,$id));
    foreach($history as $h)if($h['source_kind']===$kind&&(int)$h['source_id']===$sourceId)fail('Ya existe una propuesta para esta operación.',409);
    $result=dteNcBuild($r['original'],$source,array_column($history,'snapshot'));
    $result['original_id']=$id;$result['original_sha256']=$r['original_sha256'];$result['verification_id']=$verification?(int)$verification['id']:null;$result['verification_at_preview']=$verification?['local_status'=>$verification['local_status'],'reported_status'=>$verification['reported_status'],'reported_source'=>$verification['reported_source']]:null;$result['warnings'][0]='Propuesta interna; consulta el estado de verificación del original. No acredita aceptación SII ni autoriza emisión.';$result['history_ids']=array_map(static fn($h)=>(int)$h['id'],$history);$result['history_revision']=dteSandboxHash(array_map(static fn($h)=>[(int)$h['id'],$h['active_slot']],$allHistory));
    return ['snapshot'=>$result,'preview_hash'=>dteSandboxHash($result)];
}
function registerDteCreditNoteRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/originals/{id:[0-9]+}/credit-notes',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();if(!dteNcReady($db))return respond($response,['enabled'=>false,'sources'=>[],'drafts'=>[]]);if(!dteNcDiscardReady($db))return respond($response,['enabled'=>false,'required_sql'=>'056','sources'=>[],'drafts'=>[]]);
        $db->beginTransaction();try{originLockCompany($db,$biz);$r=dteNcOriginal($db,$biz,$id);$history=dteNcHistory($db,$biz,$id);foreach($history as &$h)$h['emission_attempt']=dteNcAttempt($db,$biz,(int)$h['id']);unset($h);$external=dteExternalNcRows($db,$biz,$id);$ready=dteExternalNcReady($db);$data=['enabled'=>true,'external_enabled'=>$ready,'verification'=>dteVerificationLatest($db,$biz,$id),'sources'=>dteNcSources($db,$biz,$r),'drafts'=>$history,'external'=>$external,'balances'=>$ready?dteExternalNcBalances((int)$r['total_clp'],dteNcActiveHistory($history),$external):null];$db->commit();return respond($response,$data);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/dte/originals/{id:[0-9]+}/credit-notes/preview',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['source_kind','source_id']))fail('Campos no permitidos.',422);
        $kind=$b['source_kind']??null;$source=originId($b['source_id']??null,'source_id');if(!in_array($kind,['customer_return','credit_adjustment'],true)||!$source)fail('Origen inválido.',422);
        $db=db();if(!dteNcReady($db))fail('Instala SQL 053.',503);$db->beginTransaction();try{originLockCompany($db,$biz);$p=dteNcPreview($db,$biz,$id,$kind,$source);$db->commit();return respond($response,$p);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->post('/dte/originals/{id:[0-9]+}/credit-notes',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$uid=(int)$a['id'];$id=(int)$args['id'];$b=requestBody($request);
        if(array_diff(array_keys($b),['source_kind','source_id','request_id','preview_hash','confirmed']))fail('Campos no permitidos.',422);
        $kind=$b['source_kind']??null;$source=originId($b['source_id']??null,'source_id');$rid=titoCreditUuid($b['request_id']??null);$expected=$b['preview_hash']??null;
        if(!in_array($kind,['customer_return','credit_adjustment'],true)||!$source||!is_string($expected)||!preg_match('/^[a-f0-9]{64}$/D',$expected)||($b['confirmed']??false)!==true)fail('Confirma propuesta revisada.',422);
        $hash=dteSandboxHash([$uid,$id,$kind,$source,$expected]);$db=db();if(!dteNcReady($db))fail('Instala SQL 053.',503);$db->beginTransaction();try{originLockCompany($db,$biz);
            $old=dteOne($db,'SELECT id,payload_hash FROM dte_credit_note_drafts WHERE business_id=? AND request_id=?',[$biz,$rid]);if($old){if(!hash_equals($old['payload_hash'],$hash))fail('Solicitud reutilizada.',409);$db->commit();return respond($response,['ok'=>true,'draft_id'=>(int)$old['id'],'already_recorded'=>true]);}
            $p=dteNcPreview($db,$biz,$id,$kind,$source);if(!hash_equals($expected,$p['preview_hash']))fail('Cambió el origen o historial; recalcula.',409);
            $json=dteSandboxJson($p['snapshot']);$st=$db->prepare('INSERT INTO dte_credit_note_drafts(business_id,original_id,source_kind,source_id,reference_code,total_clp,snapshot_json,snapshot_sha256,actor_id,request_id,payload_hash) VALUES(?,?,?,?,?,?,?,?,?,?,?)');$st->execute([$biz,$id,$kind,$source,$p['snapshot']['reference_code'],$p['snapshot']['totals']['total_clp'],$json,hash('sha256',$json),$uid,$rid,$hash]);$nid=(int)$db->lastInsertId();$db->commit();return respond($response,['ok'=>true,'draft_id'=>$nid],201);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();if($e instanceof PDOException&&(int)($e->errorInfo[1]??0)===1062)fail('Origen o solicitud ya registrado.',409);throw $e;}
    });
}
