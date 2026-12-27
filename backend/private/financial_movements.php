<?php
declare(strict_types=1);
require_once __DIR__.'/credit_sale_documents.php';
require_once __DIR__.'/mixed_refunds.php';
require_once __DIR__.'/credit_cheque_collections.php';

/** Same calendar window for the summary and its movement detail. */
function titoFinancialWindow(string $period, ?DateTimeImmutable $now=null): ?array {
    if ($period==='all_time') return null;
    if (!in_array($period,['today','week','month'],true)) fail('Período financiero inválido.',422);
    $day=($now??new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('America/Santiago'));
    $start=match($period){
        'today'=>$day->setTime(0,0),
        'week'=>$day->modify('monday this week')->setTime(0,0),
        'month'=>$day->modify('first day of this month')->setTime(0,0)
    };
    return [$start,$start->modify(match($period){'today'=>'+1 day','week'=>'+7 days','month'=>'+1 month'})->setTime(0,0)];
}

function titoFinancialMovementFilters(array $query): array {
    if (array_diff(array_keys($query),['period','q','kind','method','page'])) fail('Filtro financiero inválido.',422);
    foreach ($query as $value) if (!is_string($value)) fail('Filtro financiero inválido.',422);
    $period=$query['period']??'today';
    titoFinancialWindow($period);
    $kind=$query['kind']??'all';
    $method=$query['method']??'all';
    $q=trim($query['q']??'');
    $page=$query['page']??'1';
    if (!in_array($kind,['all','sale','voided_sale','sale_return','immediate','credit_payment','bank_transfer','advance','refund'],true) ||
        !in_array($method,['all','efectivo','transferencia','tarjeta','debito','tarjeta_credito','cheque','credito','mixto','otro','sin_identificar'],true) ||
        mb_strlen($q)>120 || !preg_match('/^[1-9][0-9]{0,5}$/D',$page)) fail('Filtro financiero inválido.',422);
    return ['period'=>$period,'kind'=>$kind,'method'=>$method,'q'=>$q,'page'=>(int)$page];
}

/**
 * Read-only union. Commercial amounts and monetary amounts are distinct:
 * every completed sale contributes once to gross; cash receipts are separate.
 * Accepted returns follow the original sale cohort, actual refunds the confirmation date.
 * All branches are explicitly company-scoped; optional tables use existing readiness gates.
 */
function titoFinancialMovementRead(PDO $db,int $biz,array $filter,?DateTimeImmutable $now=null):array {
    $window=titoFinancialWindow($filter['period'],$now);
    $queries=[];$parameters=[];
    $append=static function(string $kind,string $from,string $scope,string $date,string $basis,array $fields,string $where='1=1')use(&$queries,&$parameters,$biz,$window):void{
        $columns=array_replace([
            'kind'=>"'$kind'",'source_id'=>'NULL','sort_epoch'=>$date,'event_epoch'=>$date,'calendar_date'=>'NULL',
            'client_id'=>'NULL','client_name'=>'NULL','client_rut'=>'NULL','sale_id'=>'NULL','quote_id'=>'NULL',
            'related_sale_ids'=>'NULL','method'=>"'sin_identificar'",'reference'=>'NULL','actor_id'=>'NULL',
            'amount_clp'=>'0','sales_delta_clp'=>'0','cash_delta_clp'=>'0','detail'=>'NULL'
        ],$fields);
        $select=implode(',',array_map(static fn($key,$value)=>"$value AS $key",array_keys($columns),array_values($columns)));
        $sql="SELECT $select FROM $from WHERE $scope=? AND ($where)";
        $parameters[]=$biz;
        if($window!==null){
            [$start,$end]=$window;
            [$a,$b]=match($basis){
                'calendar'=>[$start->format('Y-m-d'),$end->format('Y-m-d')],
                'utc'=>[gmdate('Y-m-d H:i:s',$start->getTimestamp()),gmdate('Y-m-d H:i:s',$end->getTimestamp())],
                default=>[$start->getTimestamp(),$end->getTimestamp()]
            };
            // UTC DATETIME uses raw text bounds; bank dates are local calendar dates.
            $bound=$basis==='utc'?'r.refunded_at':($basis==='calendar'?'r.received_on':$date);
            $sql.=" AND $bound>=? AND $bound<?";
            array_push($parameters,$a,$b);
        }
        $queries[]=$sql;
    };
    $transfer=bankTransferReady($db);
    $mixed=mixedPaymentReady($db);
    $mixedRefund=$mixed&&mixedRefundReady($db);
    $cheques=creditChequeCollectionReady($db);
    $saleJoin=" LEFT JOIN credit_accounts ca ON ca.sale_id=s.id AND ca.business_id=s.business_id
        LEFT JOIN serial_sale_snapshots ss ON ss.sale_id=s.id AND ss.business_id=s.business_id
        LEFT JOIN habitual_clients h ON h.id=COALESCE(s.client_id,ca.client_id,ss.client_id) AND h.business_id=s.business_id";
    $sale=[
        'client_id'=>'h.id','client_name'=>"COALESCE(NULLIF(s.client_name_snapshot,''),NULLIF(ss.client_name,''),h.name)",
        'client_rut'=>"COALESCE(NULLIF(s.client_rut_snapshot,''),h.rut)",'sale_id'=>'s.id','actor_id'=>'s.sold_by'
    ];
    $saleMethod=$mixed?"CASE WHEN ca.id IS NOT NULL THEN 'credito' WHEN EXISTS(SELECT 1 FROM sale_payment_lines pl WHERE pl.business_id=s.business_id AND pl.sale_id=s.id) THEN 'mixto' ELSE s.payment_method END":"CASE WHEN ca.id IS NOT NULL THEN 'credito' ELSE s.payment_method END";
    $saleEpoch='UNIX_TIMESTAMP(s.created_at)';
    $append('sale','sales s'.$saleJoin,'s.business_id',$saleEpoch,'epoch',$sale+[
        'source_id'=>'s.id','method'=>$saleMethod,'amount_clp'=>'s.total_clp','sales_delta_clp'=>'CAST(s.total_clp AS SIGNED)'
    ],"s.status='completed'");
    $append('voided_sale','sales s'.$saleJoin,'s.business_id',$saleEpoch,'epoch',$sale+[
        'source_id'=>'s.id','method'=>$saleMethod,'amount_clp'=>'s.total_clp','detail'=>"'Venta anulada; excluida de ventas netas'"
    ],"s.status='voided'");
    $append('sale_return','customer_returns r JOIN sales s ON s.id=r.sale_id AND s.business_id=r.business_id'.$saleJoin,'r.business_id',$saleEpoch,'epoch',array_replace($sale,[
        'source_id'=>'r.id','actor_id'=>'r.created_by','event_epoch'=>'UNIX_TIMESTAMP(r.created_at)','amount_clp'=>'r.amount_clp','sales_delta_clp'=>'-CAST(r.amount_clp AS SIGNED)','detail'=>"'Devolución asociada al período de la venta'"
    ]),"s.status='completed' AND r.resolution='refund'");
    // For credit adjustments a distinct source kind ensures IDs never collide.
    $append('sale_return','credit_adjustments a JOIN credit_accounts c ON c.id=a.account_id AND c.business_id=a.business_id JOIN sales s ON s.id=c.sale_id AND s.business_id=c.business_id'.$saleJoin,'a.business_id',$saleEpoch,'epoch',array_replace($sale,[
        'source_id'=>'-CAST(a.id AS SIGNED)','actor_id'=>'a.created_by','event_epoch'=>'UNIX_TIMESTAMP(a.created_at)','amount_clp'=>'a.amount_clp','sales_delta_clp'=>'-CAST(a.amount_clp AS SIGNED)','detail'=>"'Devolución de crédito asociada a la venta'"
    ]),"s.status='completed' AND a.kind='return'");

    $noMixed=$mixed?" AND NOT EXISTS(SELECT 1 FROM sale_payment_lines pl WHERE pl.business_id=s.business_id AND pl.sale_id=s.id)":'';
    $directRef=$transfer?'(SELECT br.bank_reference FROM bank_transfer_sale_references br WHERE br.business_id=s.business_id AND br.sale_id=s.id)':'NULL';
    $append('immediate','sales s'.$saleJoin,'s.business_id',$saleEpoch,'epoch',$sale+[
        'source_id'=>'s.id','method'=>'s.payment_method','reference'=>$directRef,'amount_clp'=>'s.total_clp','cash_delta_clp'=>'CAST(s.total_clp AS SIGNED)'
    ],"ca.id IS NULL".$noMixed);
    if($mixed){
        $append('immediate','sale_payment_lines p JOIN sales s ON s.id=p.sale_id AND s.business_id=p.business_id'.$saleJoin,'s.business_id',$saleEpoch,'epoch',array_replace($sale,[
            'source_id'=>'-CAST(p.id AS SIGNED)','actor_id'=>'p.created_by','method'=>'p.method','reference'=>'p.reference','amount_clp'=>'p.amount_clp','cash_delta_clp'=>'CAST(p.amount_clp AS SIGNED)'
        ]),"ca.id IS NULL");
    }
    $accountJoin=" JOIN credit_accounts c ON c.id=p.account_id AND c.business_id=p.business_id LEFT JOIN habitual_clients h ON h.id=c.client_id AND h.business_id=c.business_id";
    $account=['client_id'=>'c.client_id','client_name'=>'h.name','client_rut'=>'h.rut','sale_id'=>'c.sale_id','actor_id'=>'p.created_by','reference'=>'p.reference','amount_clp'=>'p.amount_clp'];
    $transferGuard=$transfer?' AND NOT EXISTS(SELECT 1 FROM bank_transfer_allocations l WHERE l.business_id=p.business_id AND l.payment_id=p.id)':'';
    $creditPay=creditInstrumentSql($db,'payment');
    $creditRefund=creditInstrumentSql($db,'refund');
    $instrument=$creditPay['method'];
    $paymentMethod=$cheques?"CASE WHEN EXISTS(SELECT 1 FROM credit_cheque_collections cc WHERE cc.business_id=p.business_id AND cc.payment_id=p.id AND cc.account_id=p.account_id) THEN 'cheque' ELSE $instrument END":$instrument;
    $append('credit_payment',$creditPay['from'].$accountJoin,'p.business_id','UNIX_TIMESTAMP(p.created_at)','epoch',$account+[
        'source_id'=>'p.id','method'=>$paymentMethod,'cash_delta_clp'=>'CAST(p.amount_clp AS SIGNED)'
    ],"p.advance_quote_id IS NULL".$transferGuard);
    if($transfer){
        // The receipt counts once, even when its applications are later reversed.
        // A DATE has no payment time. Noon UTC is only an ordering key, never displayed.
        $append('bank_transfer','bank_transfer_receipts r LEFT JOIN habitual_clients h ON h.id=r.client_id AND h.business_id=r.business_id','r.business_id',"TIMESTAMPDIFF(SECOND,'1970-01-01 00:00:00',CONCAT(r.received_on,' 12:00:00'))",'calendar',[
            'source_id'=>'r.id','event_epoch'=>'NULL','calendar_date'=>'r.received_on','client_id'=>'r.client_id','client_name'=>'h.name','client_rut'=>'h.rut',
            'related_sale_ids'=>"(SELECT GROUP_CONCAT(DISTINCT c.sale_id ORDER BY c.sale_id SEPARATOR ',') FROM bank_transfer_allocations l JOIN credit_accounts c ON c.business_id=l.business_id AND c.id=l.account_id WHERE l.business_id=r.business_id AND l.transfer_id=r.id AND l.reversed_at IS NULL)",
            'method'=>"'transferencia'",'reference'=>'r.bank_reference','actor_id'=>'r.created_by','amount_clp'=>'r.amount_clp','cash_delta_clp'=>'CAST(r.amount_clp AS SIGNED)','detail'=>"'Recepción bancaria; aplicaciones no suman otro cobro'"
        ]);
    }
    $advanceJoin='quote_advance_movements m LEFT JOIN habitual_clients h ON h.id=m.client_id AND h.business_id=m.business_id';
    $advance=['client_id'=>'m.client_id','client_name'=>'h.name','client_rut'=>'h.rut','quote_id'=>'m.quote_id','actor_id'=>'m.actor_id','method'=>'m.method','reference'=>'m.reference','amount_clp'=>'m.amount_clp'];
    $append('advance',$advanceJoin,'m.business_id','UNIX_TIMESTAMP(m.created_at)','epoch',$advance+['source_id'=>'m.id','cash_delta_clp'=>'CAST(m.amount_clp AS SIGNED)'],"m.kind='receipt'");
    $append('refund',$advanceJoin,'m.business_id','UNIX_TIMESTAMP(m.created_at)','epoch',$advance+['source_id'=>'-CAST(m.id AS SIGNED)','cash_delta_clp'=>'-CAST(m.amount_clp AS SIGNED)','detail'=>"'Reembolso de anticipo'"],"m.kind='refund'");
    // Distinct source ID namespaces distinguish refund types.
    $append('refund',$creditRefund['from'].$accountJoin,'p.business_id','UNIX_TIMESTAMP(p.created_at)','epoch',$account+[
        'source_id'=>'p.id','method'=>$creditRefund['method'],'cash_delta_clp'=>'-CAST(p.amount_clp AS SIGNED)','detail'=>"'Reembolso de crédito'"
    ]);
    $refundEpoch="TIMESTAMPDIFF(SECOND,'1970-01-01 00:00:00',r.refunded_at)";
    $refundWhere="r.resolution='refund' AND r.refund_status='confirmed'";
    $refundFields=array_replace($sale,['actor_id'=>'r.refunded_by','amount_clp'=>'r.amount_clp','cash_delta_clp'=>'-CAST(r.amount_clp AS SIGNED)','method'=>'r.refund_method','reference'=>'r.refund_reference','detail'=>"'Reembolso de venta'"]);
    $append('refund','customer_returns r JOIN sales s ON s.id=r.sale_id AND s.business_id=r.business_id'.$saleJoin,'r.business_id',$refundEpoch,'utc',$refundFields+['source_id'=>'r.id','detail'=>"'Reembolso de venta'"],$refundWhere.($mixedRefund?' AND NOT EXISTS(SELECT 1 FROM sale_refund_lines l WHERE l.business_id=r.business_id AND l.return_id=r.id)':''));
    if($mixedRefund){
        $append('refund','sale_refund_lines l JOIN customer_returns r ON r.id=l.return_id AND r.business_id=l.business_id JOIN sale_payment_lines p ON p.id=l.payment_line_id AND p.business_id=l.business_id AND p.sale_id=r.sale_id JOIN sales s ON s.id=r.sale_id AND s.business_id=r.business_id'.$saleJoin,'r.business_id',$refundEpoch,'utc',array_replace($refundFields,[
            'source_id'=>'l.id','actor_id'=>'l.created_by','amount_clp'=>'l.amount_clp','cash_delta_clp'=>'-CAST(l.amount_clp AS SIGNED)','method'=>'p.method','reference'=>'l.reference','detail'=>"'Reembolso de venta mixta'"
        ]),$refundWhere);
    }
    // A stable composite identity separates equal IDs from independent tables.
    // The detail values for refunds distinguish each source; other kinds use signed source IDs.
    $union=implode(' UNION ALL ',$queries);
    $where=[];$searchParams=[];
    $methodExpr="CASE WHEN m.method IN ('efectivo','transferencia','tarjeta','debito','tarjeta_credito','cheque','credito','mixto','otro') THEN m.method ELSE 'sin_identificar' END";
    if($filter['kind']!=='all'){$where[]='m.kind=?';$searchParams[]=$filter['kind'];}
    if($filter['method']!=='all'){$where[]="$methodExpr=?";$searchParams[]=$filter['method'];}
    if($filter['q']!==''){
        $q=$filter['q'];$like='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        $terms=["m.client_name LIKE ? ESCAPE '!'", "m.client_rut LIKE ? ESCAPE '!'", "m.reference LIKE ? ESCAPE '!'"];
        array_push($searchParams,$like,$like,$like);
        $rut=str_replace(['.','-',' '],'',$q);
        if(preg_match('/^[0-9]+[0-9Kk]?$/D',$rut)){
            $terms[]="REPLACE(REPLACE(m.client_rut,'.',''),'-','') LIKE ?";$searchParams[]='%'.$rut.'%';
        }
        $number=ltrim($q,'#');
        if(preg_match('/^[0-9]{1,18}$/D',$number)){
            $terms[]='(m.sale_id=? OR m.quote_id=?)';
            array_push($searchParams,$number,$number);
            if($transfer){$terms[]="(m.kind='bank_transfer' AND EXISTS(SELECT 1 FROM bank_transfer_allocations l JOIN credit_accounts c ON c.business_id=l.business_id AND c.id=l.account_id WHERE l.business_id=? AND l.transfer_id=m.source_id AND l.reversed_at IS NULL AND c.sale_id=?))";array_push($searchParams,$biz,$number);}
            $s=$db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('dte_original_documents','dte_sale_test_attempts')");
            $tables=$s->fetchAll(PDO::FETCH_COLUMN);$s->closeCursor();
            foreach(['dte_original_documents'=>"d.environment='production'",'dte_sale_test_attempts'=>"d.status='provider_confirmed'"] as $table=>$valid){
                if(!in_array($table,$tables,true))continue;
                $linkedDocument=$transfer?" OR (m.kind='bank_transfer' AND EXISTS(SELECT 1 FROM bank_transfer_allocations l JOIN credit_accounts c ON c.business_id=l.business_id AND c.id=l.account_id WHERE l.business_id=d.business_id AND l.transfer_id=m.source_id AND l.reversed_at IS NULL AND c.sale_id=d.sale_id))":'';
                $terms[]="EXISTS(SELECT 1 FROM $table d WHERE d.business_id=? AND (d.sale_id=m.sale_id$linkedDocument) AND d.folio=? AND d.document_type IN (33,34,39,41) AND $valid)";
                array_push($searchParams,$biz,$number);
            }
        }
        $where[]='('.implode(' OR ',$terms).')';
    }
    $from=" FROM ($union) m".($where?' WHERE '.implode(' AND ',$where):'');
    $params=array_merge($parameters,$searchParams);
    $s=$db->prepare("SELECT COUNT(*) AS count,COALESCE(SUM(m.sales_delta_clp),0) AS sales_clp,COALESCE(SUM(m.cash_delta_clp),0) AS cash_clp,
        COALESCE(SUM(CASE WHEN m.kind='credit_payment' THEN m.amount_clp ELSE 0 END),0) AS credit_payments_clp,
        COALESCE(SUM(CASE WHEN m.kind='bank_transfer' THEN m.amount_clp ELSE 0 END),0) AS bank_transfer_received_clp".$from);
    $s->execute($params);$totals=$s->fetch();$s->closeCursor();$totals=array_map('intval',$totals);
    $limit=50;$page=$filter['page'];$offset=($page-1)*$limit;
    $s=$db->prepare("SELECT m.*,$methodExpr AS display_method".$from." ORDER BY m.sort_epoch DESC,m.kind,m.detail,m.source_id DESC LIMIT $limit OFFSET $offset");
    $s->execute($params);$rows=$s->fetchAll();$s->closeCursor();
    $actors=array_values(array_unique(array_filter(array_map('intval',array_column($rows,'actor_id')))));
    $names=[];
    if($actors){
        $marks=implode(',',array_fill(0,count($actors),'?'));
        $s=$db->prepare("SELECT id,email FROM users WHERE business_id=? AND id IN ($marks)");$s->execute([$biz,...$actors]);$names=array_column($s->fetchAll(),'email','id');$s->closeCursor();
    }
    foreach($rows as &$row){
        $row['operator']=$names[(int)$row['actor_id']]??null;
        foreach(['source_id','sort_epoch','event_epoch','amount_clp','sales_delta_clp','cash_delta_clp','sale_id','quote_id','client_id'] as $key) if($row[$key]!==null)$row[$key]=(int)$row[$key];
        unset($row['actor_id']);
    }
    unset($row);
    $rows=creditSaleDocumentReferences($db,$biz,$rows);
    return ['scope'=>$filter['period'],'window_start_local'=>$window?$window[0]->format(DateTimeInterface::ATOM):null,'window_end_local'=>$window?$window[1]->format(DateTimeInterface::ATOM):null,
        'movements'=>$rows,'totals'=>$totals,'page'=>$page,'page_size'=>$limit,'has_next'=>$offset+$limit<$totals['count']];
}
