<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function dteRegistryFilters(array $q):array{
    $kind=$q['kind']??'all';$state=$q['state']??'all';
    if(!in_array($kind,['all','invoice','receipt','credit','debit','guide'],true)||!in_array($state,['all','pending','declared','issued','discarded','reserved','provider_confirmed','uncertain','rejected_review'],true))fail('Filtro tributario inválido.',422);
    $f=['kind'=>$kind,'state'=>$state];
    foreach(['folio','sale_id','page'] as $k){
        $v=$q[$k]??($k==='page'?'1':'');
        if($v===''&&$k!=='page'){$f[$k]=null;continue;}
        if(!is_scalar($v)||!preg_match('/^[1-9][0-9]{0,9}$/D',(string)$v)||($k==='page'&&(int)$v>10000))fail('Número de filtro inválido.',422);
        $f[$k]=(string)$v;
    }
    $rut=$q['rut']??'';
    if(!is_string($rut))fail('RUT inválido.',422);
    $f['rut']=$rut===''?null:titoCommercialRut($rut);
    if($rut!==''&&!$f['rut'])fail('RUT inválido.',422);
    foreach(['from','to'] as $k){
        $v=$q[$k]??'';
        if($v===''){$f[$k]=null;continue;}
        if(!is_string($v)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$v,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1]))fail('Fecha inválida.',422);
        $f[$k]=$v;
    }
    if($f['from']&&$f['to']&&$f['from']>$f['to'])fail('Rango de fechas inválido.',422);
    return $f;
}
function dteRegistryRead(PDO $db,int $biz,array $f,?int $productId=null):array{
    $names=['dte_documents','dte_original_documents','dte_original_verifications','dte_credit_note_drafts','dte_external_credit_notes','dte_debit_note_drafts','dte_dispatch_guide_drafts','quote_dispatches','dte_commercial_attempts','dte_nc_attempts','dte_nd_attempts','dte_nd_reconciliations','dte_guide_attempts','dte_guide_reconciliations'];
    $st=$db->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('.implode(',',array_fill(0,count($names),'?')).')');
    $st->execute($names);$present=array_fill_keys($st->fetchAll(PDO::FETCH_COLUMN),true);$st->closeCursor();
    $has=static fn($n)=>isset($present[$n]);$parts=[];$args=[];
    $add=static function(string $sql)use(&$parts,&$args,$biz){$parts[]=$sql;$args[]=$biz;};
    if($has('dte_documents')){
        $exclude=$has('dte_original_documents')?" AND NOT EXISTS (SELECT 1 FROM dte_original_documents o WHERE o.business_id=d.business_id AND o.draft_id=d.id AND o.environment='production')":'';
        $join=$has('dte_commercial_attempts')?' LEFT JOIN dte_commercial_attempts a ON a.business_id=d.business_id AND a.draft_id=d.id'.dteAttemptActiveSql($db,'sale','a'):'';
        $folio=$join?'a.folio':'NULL';$state=$join?"COALESCE(a.status,CASE WHEN d.status='discarded' THEN 'discarded' ELSE 'pending' END)":"CASE WHEN d.status='discarded' THEN 'discarded' ELSE 'pending' END";
        $add("SELECT 'sale_draft' AS origin,d.id,d.id AS target_id,d.document_type,d.sale_id,".$folio." AS folio,s.client_rut_snapshot AS recipient_rut,d.commercial_total_clp AS total_clp,DATE(d.created_at) AS record_on,d.created_at,".$state." AS emission_status,'not_checked' AS sii_status,s.status AS sale_status,NULL AS reference_folio FROM dte_documents d JOIN sales s ON s.business_id=d.business_id AND s.id=d.sale_id".$join." WHERE d.business_id=?".$exclude);
    }
    if($has('dte_original_documents')){
        $status=$has('dte_original_verifications')?"COALESCE((SELECT v.reported_status FROM dte_original_verifications v WHERE v.business_id=o.business_id AND v.original_id=o.id ORDER BY v.id DESC LIMIT 1),'not_checked')":"'not_checked'";
        $add("SELECT 'original' AS origin,o.id,o.id AS target_id,o.document_type,o.sale_id,o.folio,o.recipient_rut,o.total_clp,o.issue_on AS record_on,o.created_at,CASE WHEN o.source='openfactura' THEN 'issued' ELSE 'declared' END AS emission_status,".$status." AS sii_status,s.status AS sale_status,NULL AS reference_folio FROM dte_original_documents o JOIN sales s ON s.business_id=o.business_id AND s.id=o.sale_id WHERE o.business_id=? AND o.environment='production'");
        if($has('dte_credit_note_drafts')){
            $exclude=$has('dte_external_credit_notes')?' AND NOT EXISTS (SELECT 1 FROM dte_external_credit_notes e WHERE e.business_id=n.business_id AND e.draft_id=n.id)':'';
            $join=$has('dte_nc_attempts')?' LEFT JOIN dte_nc_attempts a ON a.business_id=n.business_id AND a.draft_id=n.id'.dteAttemptActiveSql($db,'nc','a'):'';
            $folio=$join?'a.folio':'NULL';$state=$join?"COALESCE(a.status,CASE WHEN n.active_slot IS NULL THEN 'discarded' ELSE 'pending' END)":"CASE WHEN n.active_slot IS NULL THEN 'discarded' ELSE 'pending' END";
            $add("SELECT 'credit_draft' AS origin,n.id,o.id AS target_id,61 AS document_type,o.sale_id,".$folio." AS folio,o.recipient_rut,n.total_clp,DATE(n.created_at) AS record_on,n.created_at,".$state." AS emission_status,'not_checked' AS sii_status,s.status AS sale_status,o.folio AS reference_folio FROM dte_credit_note_drafts n JOIN dte_original_documents o ON o.business_id=n.business_id AND o.id=n.original_id JOIN sales s ON s.business_id=o.business_id AND s.id=o.sale_id".$join." WHERE n.business_id=? AND o.environment='production'".$exclude);
        }
        if($has('dte_external_credit_notes')){
            $ncState=dteNcReconciliationReady($db)?"CASE WHEN n.source='openfactura' THEN 'issued' ELSE 'declared' END":"'declared'";
            $add("SELECT 'credit_external' AS origin,n.id,o.id AS target_id,61 AS document_type,o.sale_id,n.folio,o.recipient_rut,n.total_clp,n.issue_on AS record_on,n.created_at,".$ncState." AS emission_status,'not_checked' AS sii_status,s.status AS sale_status,o.folio AS reference_folio FROM dte_external_credit_notes n JOIN dte_original_documents o ON o.business_id=n.business_id AND o.id=n.original_id JOIN sales s ON s.business_id=o.business_id AND s.id=o.sale_id WHERE n.business_id=? AND o.environment='production'");
        }
        if($has('dte_debit_note_drafts')){
            $join=$has('dte_nd_attempts')?' LEFT JOIN dte_nd_attempts a ON a.business_id=n.business_id AND a.draft_id=n.id'.dteAttemptActiveSql($db,'nd','a'):'';
            $reconciled=$join&&$has('dte_nd_reconciliations');
            if($reconciled)$join.=" LEFT JOIN dte_nd_reconciliations rc ON rc.business_id=a.business_id AND rc.attempt_id=a.id";
            $folio=$join?'a.folio':'NULL';$state=$join?"COALESCE(a.status,CASE WHEN n.active_slot IS NULL THEN 'discarded' ELSE 'pending' END)":"CASE WHEN n.active_slot IS NULL THEN 'discarded' ELSE 'pending' END";
            if($reconciled)$state="CASE WHEN rc.id IS NOT NULL THEN 'issued' ELSE ".$state." END";
            $add("SELECT 'debit_draft' AS origin,n.id,o.id AS target_id,56 AS document_type,o.sale_id,".$folio." AS folio,o.recipient_rut,n.total_clp,DATE(n.created_at) AS record_on,n.created_at,".$state." AS emission_status,'not_checked' AS sii_status,s.status AS sale_status,o.folio AS reference_folio FROM dte_debit_note_drafts n JOIN dte_original_documents o ON o.business_id=n.business_id AND o.id=n.original_id JOIN sales s ON s.business_id=o.business_id AND s.id=o.sale_id".$join." WHERE n.business_id=? AND o.environment='production'");
        }
    }
    if($has('dte_dispatch_guide_drafts')&&$has('quote_dispatches')){
        $join=$has('dte_guide_attempts')?' LEFT JOIN dte_guide_attempts a ON a.business_id=g.business_id AND a.draft_id=g.id'.dteAttemptActiveSql($db,'guide','a'):'';
        $reconciled=$join&&$has('dte_guide_reconciliations');
        if($reconciled)$join.=" LEFT JOIN dte_guide_reconciliations rc ON rc.business_id=a.business_id AND rc.attempt_id=a.id";
        $folio=$join?'a.folio':'NULL';$state=$join?"COALESCE(a.status,CASE WHEN g.active_slot IS NULL THEN 'discarded' ELSE 'pending' END)":"CASE WHEN g.active_slot IS NULL THEN 'discarded' ELSE 'pending' END";
        if($reconciled)$state="CASE WHEN rc.id IS NOT NULL THEN 'issued' ELSE ".$state." END";
        $add("SELECT 'guide_draft' AS origin,g.id,d.id AS target_id,52 AS document_type,d.sale_id,".$folio." AS folio,s.client_rut_snapshot AS recipient_rut,d.total_clp,DATE(g.created_at) AS record_on,g.created_at,".$state." AS emission_status,'not_checked' AS sii_status,s.status AS sale_status,NULL AS reference_folio FROM dte_dispatch_guide_drafts g JOIN quote_dispatches d ON d.business_id=g.business_id AND d.id=g.dispatch_id JOIN sales s ON s.business_id=d.business_id AND s.id=d.sale_id".$join." WHERE g.business_id=?");
    }
    $missing=array_values(array_diff($names,array_keys($present)));
    if(!$parts)return ['rows'=>[],'more'=>false,'missing'=>$missing];
    $where=[];$groups=['invoice'=>'33,34','receipt'=>'39,41','credit'=>'61','debit'=>'56','guide'=>'52'];
    if(isset($groups[$f['kind']]))$where[]='document_type IN ('.$groups[$f['kind']].')';
    if($f['state']!=='all'){$where[]='emission_status=?';$args[]=$f['state'];}
    foreach(['folio'=>'folio','sale_id'=>'sale_id','rut'=>'recipient_rut','from'=>'record_on','to'=>'record_on'] as $key=>$column){
        if($f[$key]===null)continue;
        $where[]=$column.($key==='from'?'>=':($key==='to'?'<=':'=')).'?';$args[]=$f[$key];
    }
    if($productId!==null){$where[]='EXISTS (SELECT 1 FROM sale_items life_item JOIN sales life_sale ON life_sale.id=life_item.sale_id WHERE life_sale.business_id=? AND life_item.sale_id=registry.sale_id AND life_item.product_id=?)';$args[]=$biz;$args[]=$productId;}
    $offset=((int)$f['page']-1)*25;
    $sql='SELECT * FROM ('.implode(' UNION ALL ',$parts).') registry'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY created_at DESC,origin ASC,id DESC LIMIT 26 OFFSET '.$offset;
    $st=$db->prepare($sql);$st->execute($args);$rows=$st->fetchAll();$st->closeCursor();
    return ['rows'=>array_slice($rows,0,25),'more'=>count($rows)>25,'missing'=>$missing];
}
// Revisión operativa local: ausencia de original no demuestra que falte un DTE en SII.
function dteSalesReviewFilters(array $q):array{
    if(array_diff(array_keys($q),['sale_id','from','to','page']))fail('Filtro de ventas por revisar inválido.',422);
    $f=dteRegistryFilters($q);
    foreach(['from','to'] as $k)if($f[$k]!==null&&($f[$k]<'2000-01-01'||$f[$k]>'2099-12-31'))fail('Fecha fuera del rango permitido.',422);
    return ['sale_id'=>$f['sale_id'],'from'=>$f['from'],'to'=>$f['to'],'page'=>(int)$f['page']];
}
function dteSalesReviewUtcDay(string $day,bool $next=false):string{
    $zone=new DateTimeZone('America/Santiago');
    if($next)$day=(new DateTimeImmutable($day.' 12:00:00',$zone))->modify('+1 day')->format('Y-m-d');
    return (new DateTimeImmutable($day.' 00:00:00',$zone))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}
function dteSalesReviewQuery(int $biz,array $f):array{
    $sql="SELECT s.id AS sale_id,s.created_at,s.total_clp,s.client_name_snapshot,s.client_rut_snapshot,s.payment_method,
        EXISTS(SELECT 1 FROM credit_accounts c WHERE c.business_id=s.business_id AND c.sale_id=s.id) AS has_credit,
        EXISTS(SELECT 1 FROM dte_documents d WHERE d.business_id=s.business_id AND d.active_sale_id=s.id AND d.status='draft') AS has_draft,
        EXISTS(SELECT 1 FROM dte_commercial_attempts a WHERE a.business_id=s.business_id AND a.sale_id=s.id) AS has_attempt,
        (SELECT e.document_route FROM dte_card_sale_evidence e WHERE e.business_id=s.business_id AND e.sale_id=s.id ORDER BY e.id DESC LIMIT 1) AS card_route
        FROM sales s WHERE s.business_id=? AND s.status='completed'
        AND NOT EXISTS(SELECT 1 FROM dte_original_documents o WHERE o.business_id=s.business_id AND o.sale_id=s.id AND o.environment='production')";
    $params=[$biz];
    if($f['sale_id']!==null){$sql.=' AND s.id=?';$params[]=$f['sale_id'];}
    if($f['from']!==null){$sql.=' AND s.created_at>=?';$params[]=dteSalesReviewUtcDay($f['from']);}
    if($f['to']!==null){$sql.=' AND s.created_at<?';$params[]=dteSalesReviewUtcDay($f['to'],true);}
    return [$sql.' ORDER BY s.created_at DESC,s.id DESC LIMIT 26 OFFSET '.(($f['page']-1)*25),$params];
}
function dteSalesReviewState(array $row):string{
    if((int)$row['has_attempt']!==0)return 'attempt_history';
    if($row['payment_method']==='tarjeta'){
        if(in_array($row['card_route'],['external','voucher'],true))return 'card_external';
        if($row['card_route']!=='tito')return 'card_review';
    }
    return (int)$row['has_draft']!==0?'draft':'no_draft';
}
function dteSalesReviewRead(PDO $db,int $biz,array $f):array{
    $required=['sales','credit_accounts','dte_documents','dte_original_documents','dte_commercial_attempts','dte_card_sale_evidence'];
    $st=$db->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('.implode(',',array_fill(0,count($required),'?')).')');
    $st->execute($required);$missing=array_values(array_diff($required,$st->fetchAll(PDO::FETCH_COLUMN)));$st->closeCursor();
    if($missing)return ['available'=>false,'missing'=>$missing,'rows'=>[],'more'=>false,'page'=>$f['page']];
    [$sql,$params]=dteSalesReviewQuery($biz,$f);$st=$db->prepare($sql);$st->execute($params);$raw=$st->fetchAll();$st->closeCursor();
    $rows=[];foreach(array_slice($raw,0,25) as $row){
        $rows[]=['sale_id'=>(string)$row['sale_id'],'sale_on'=>(new DateTimeImmutable($row['created_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('America/Santiago'))->format('Y-m-d'),'total_clp'=>(int)$row['total_clp'],'customer'=>$row['client_name_snapshot'],'rut'=>$row['client_rut_snapshot'],'payment_method'=>$row['payment_method'],'has_credit'=>(bool)$row['has_credit'],'review_state'=>dteSalesReviewState($row),'card_route'=>$row['card_route']];
    }
    return ['available'=>true,'missing'=>[],'rows'=>$rows,'more'=>count($raw)>25,'page'=>$f['page']];
}
function registerDteRegistryRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/sales-review',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$f=dteSalesReviewFilters($request->getQueryParams());
        return respond($response->withHeader('Cache-Control','private, no-store'),dteSalesReviewRead(db(),(int)$a['business_id'],$f));
    });
    $group->get('/dte/registry',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$f=dteRegistryFilters($request->getQueryParams());
        return respond($response,['environment'=>'commercial','production_emission_enabled'=>false]+dteRegistryRead(db(),(int)$a['business_id'],$f));
    });
}
