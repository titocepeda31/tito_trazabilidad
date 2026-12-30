<?php
declare(strict_types=1);
require_once __DIR__.'/credit_sale_documents.php';

/** Read-only history. Calendar limits are built in Chile, SQL compares UTC epochs. */
function saleHistoryWindow(string $period,?DateTimeImmutable $now=null): ?array {
    if($period==='all')return null;
    if(!in_array($period,['today','week','month'],true))fail('Período inválido.',422);
    $day=($now??new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('America/Santiago'));
    $start=match($period){'today'=>$day->setTime(0,0),'week'=>$day->modify('monday this week')->setTime(0,0),'month'=>$day->modify('first day of this month')->setTime(0,0)};
    return [$start->getTimestamp(),$start->modify(match($period){'today'=>'+1 day','week'=>'+7 days','month'=>'+1 month'})->getTimestamp()];
}
function saleLastCurrentId(PDO $db,array $u): ?int {
    $s=$db->prepare("SELECT s.id FROM sales s JOIN cash_sessions c ON c.id=s.cash_session_id AND c.business_id=s.business_id AND c.cashier_id=s.sold_by WHERE s.business_id=? AND s.sold_by=? AND c.status='open' ORDER BY s.id DESC LIMIT 1");
    $s->execute([(int)$u['business_id'],(int)$u['id']]);$id=$s->fetchColumn();$s->closeCursor();return $id===false?null:(int)$id;
}
/** Administrative history only. Filters apply to the original sale, not its later collections. */
function saleHistoryScopeFilters(PDO $db,array $q):array {
    $sql='';$params=[];
    foreach(['warehouse_id','sold_by','cash_session_id'] as $key){
        $v=$q[$key]??'';
        if($v==='')continue;
        if(!is_string($v)&&!is_int($v))fail('Filtro inválido.',422);
        $id=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($id===false)fail('Filtro inválido.',422);
        $sql.=" AND s.$key=?";$params[]=$id;
    }
    $method=$q['method']??'';
    if($method!==''){
        if(!in_array($method,['efectivo','transferencia','debito','tarjeta_credito','cheque','otro'],true))fail('Medio inválido.',422);
        $source=saleHistoryCreditSource($db);
        $sql.=" AND ((NOT EXISTS(SELECT 1 FROM credit_accounts a WHERE a.business_id=s.business_id AND a.sale_id=s.id) AND ((NOT EXISTS(SELECT 1 FROM sale_payment_lines l WHERE l.business_id=s.business_id AND l.sale_id=s.id) AND s.payment_method=?) OR EXISTS(SELECT 1 FROM sale_payment_lines l WHERE l.business_id=s.business_id AND l.sale_id=s.id AND l.method=?))) OR EXISTS(SELECT 1 FROM {$source['from']} WHERE a.business_id=s.business_id AND a.sale_id=s.id AND {$source['method']}=?{$source['active']}))";
        array_push($params,$method,$method,$method);
    }
    return [$sql,$params];
}
function saleHistoryCreditSource(PDO $db):array {
    $instrument=creditInstrumentSql($db,'payment');
    $method=$instrument['method'];
    if(creditChequeCollectionReady($db))$method="CASE WHEN EXISTS(SELECT 1 FROM credit_cheque_collections cc WHERE cc.business_id=p.business_id AND cc.payment_id=p.id AND cc.account_id=p.account_id) THEN 'cheque' ELSE $method END";
    $kind="CASE WHEN p.advance_quote_id IS NOT NULL THEN 'advance_application'";
    if(bankTransferReady($db))$kind.=" WHEN EXISTS(SELECT 1 FROM bank_transfer_allocations l WHERE l.business_id=p.business_id AND l.payment_id=p.id AND l.account_id=p.account_id AND l.reversed_at IS NULL) THEN 'bank_application'";
    $kind.=" ELSE 'payment' END";
    return ['from'=>$instrument['from'].' JOIN credit_accounts a ON a.id=p.account_id AND a.business_id=p.business_id','method'=>$method,'kind'=>$kind,'active'=>bankTransferActivePaymentClause($db)];
}
function saleHistoryCreditSummary(PDO $db,int $biz,array $ids):array {
    if(!$ids)return [];
    $source=saleHistoryCreditSource($db);$marks=implode(',',array_fill(0,count($ids),'?'));
    $st=$db->prepare("SELECT a.sale_id,{$source['method']} AS method,{$source['kind']} AS kind,SUM(p.amount_clp) AS amount_clp FROM {$source['from']} WHERE a.business_id=? AND a.sale_id IN ($marks){$source['active']} GROUP BY a.sale_id,{$source['method']},{$source['kind']} ORDER BY a.sale_id,kind,method");
    $st->execute([$biz,...$ids]);$out=[];foreach($st->fetchAll() as $row)$out[(int)$row['sale_id']][]=$row;$st->closeCursor();return $out;
}
function saleHistoryCreditDetail(PDO $db,int $biz,int $id):array {
    $source=saleHistoryCreditSource($db);
    $st=$db->prepare("SELECT p.id,p.amount_clp,p.created_at,p.cash_session_id,p.created_by,u.email AS received_by_email,{$source['method']} AS method,{$source['kind']} AS kind FROM {$source['from']} LEFT JOIN users u ON u.id=p.created_by AND u.business_id=p.business_id WHERE a.business_id=? AND a.sale_id=?{$source['active']} ORDER BY p.id DESC LIMIT 201");
    $st->execute([$biz,$id]);$rows=$st->fetchAll();$st->closeCursor();$more=count($rows)>200;if($more)array_pop($rows);
    return ['credit_payments'=>$rows,'credit_payments_more'=>$more];
}
function saleHistoryFilterOptions(PDO $db,int $biz):array {
    $st=$db->prepare('SELECT DISTINCT w.id,w.name FROM sales s JOIN warehouses w ON w.id=s.warehouse_id AND w.business_id=s.business_id WHERE s.business_id=? ORDER BY w.name,w.id');
    $st->execute([$biz]);$warehouses=$st->fetchAll();$st->closeCursor();
    $st=$db->prepare('SELECT DISTINCT u.id,u.email FROM sales s JOIN users u ON u.id=s.sold_by AND u.business_id=s.business_id WHERE s.business_id=? ORDER BY u.email,u.id');
    $st->execute([$biz]);$cashiers=$st->fetchAll();$st->closeCursor();
    return ['warehouses'=>$warehouses,'cashiers'=>$cashiers];
}
function saleHistoryEnrich(PDO $db,int $biz,array $rows):array {
    if(!$rows)return [];
    $ids=array_map('intval',array_column($rows,'id'));$marks=implode(',',array_fill(0,count($ids),'?'));
    $s=$db->prepare(titoCreditAccountListSql($db)." WHERE a.business_id=? AND a.sale_id IN ($marks)");$s->execute([$biz,...$ids]);$credits=creditUFEnrichAccounts($db,$biz,$s->fetchAll());$s->closeCursor();$creditMap=array_column($credits,null,'sale_id');
    $paymentSummary=saleHistoryCreditSummary($db,$biz,array_keys($creditMap));
    foreach($rows as &$r){
        $id=(int)$r['id'];$r['sale_id']=$id;$r['credit']=$creditMap[$id]??null;
        $r['payment_lines']=mixedPaymentLines($db,$biz,$id);
        $r['credit_payment_summary']=$paymentSummary[$id]??[];
        $s=$db->prepare('SELECT si.id,si.quantity,COALESCE((SELECT SUM(ri.quantity) FROM customer_return_items ri JOIN customer_returns cr ON cr.id=ri.return_id WHERE cr.business_id=? AND cr.sale_id=? AND ri.sale_item_id=si.id),0)+COALESCE((SELECT SUM(ai.quantity) FROM credit_adjustment_items ai JOIN credit_adjustments ca ON ca.id=ai.adjustment_id JOIN credit_accounts ac ON ac.id=ca.account_id AND ac.business_id=ca.business_id WHERE ca.business_id=? AND ac.sale_id=? AND ca.kind=\'return\' AND ai.sale_item_id=si.id),0) AS returned_qty FROM sale_items si WHERE si.sale_id=?');
        $s->execute([$biz,$id,$biz,$id,$id]);$items=$s->fetchAll();$s->closeCursor();
        $some=false;$full=(bool)$items;foreach($items as $i){$some=$some||(float)$i['returned_qty']>0;$full=$full&&(float)$i['returned_qty']>=(float)$i['quantity'];}
        $r['commercial_status']=$r['status']==='voided'?'voided':($full?'returned_total':($some?'returned_partial':'completed'));
        $r['payment_mode']=$r['payment_lines']?'mixed':($r['credit']?'credit':'immediate');
        // NC references coexist with the original; do not count documents as sales/payments.
        $s=$db->prepare("SELECT document_type,folio,status,'development' AS environment FROM dte_sale_test_attempts WHERE business_id=? AND sale_id=? AND document_type=61 AND status='provider_confirmed' ORDER BY id");$s->execute([$biz,$id]);$r['credit_notes']=$s->fetchAll();$s->closeCursor();
        $s=$db->prepare("SELECT 61 AS document_type,n.folio,'external_registered' AS status,'production' AS environment FROM dte_external_credit_notes n JOIN dte_original_documents o ON o.id=n.original_id AND o.business_id=n.business_id WHERE n.business_id=? AND o.sale_id=? UNION ALL SELECT 61,n.folio,n.status,'production' FROM dte_nc_attempts n JOIN dte_original_documents o ON o.id=n.original_id AND o.business_id=n.business_id WHERE n.business_id=? AND o.sale_id=? AND n.status='provider_confirmed' AND NOT EXISTS(SELECT 1 FROM dte_external_credit_notes e WHERE e.business_id=n.business_id AND e.original_id=n.original_id AND e.folio=n.folio)");$s->execute([$biz,$id,$biz,$id]);$r['credit_notes']=array_merge($r['credit_notes'],$s->fetchAll());$s->closeCursor();
    }unset($r);
    return creditSaleDocumentReferences($db,$biz,$rows);
}
