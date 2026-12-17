<?php
declare(strict_types=1);

// RT-009. Partial coverage only: no current catalog price, last purchase or guessed cost.
function dashboardProfitSummarize(array $sales):array {
    $r=['sales_count'=>count($sales),'covered_sales'=>0,'review_sales'=>0,'missing_cost_sales'=>0,'estimated_tax_sales'=>0,'covered_gross_clp'=>0,'net_revenue_clp'=>0,'cost_clp'=>0,'gross_profit_clp'=>null,'margin_pct'=>null,'complete'=>false];
    foreach($sales as $sale){
        if(!empty($sale['needs_review'])){$r['review_sales']++;continue;}
        $gross=(int)$sale['total_clp'];$sum=0;$cost=0;$ok=!empty($sale['lines']);
        foreach($sale['lines'] as $line){
            $qty=(float)$line['quantity'];$sum+=(int)$line['subtotal_clp'];
            if($qty<=0||floor($qty)!==$qty||(int)$line['series_count']!== (int)$qty||(int)$line['known_cost_count']!==(int)$qty||(int)$line['cost_clp']<=0)$ok=false;
            $cost+=(int)$line['cost_clp'];
        }
        if(!$ok||$sum!==$gross||$gross<0){$r['missing_cost_sales']++;continue;}
        // The original document, if present and reconciled to the commercial total, supplies the declared tax basis.
        $o=$sale['original']??null;
        if($o&&$o['net_clp']!==null&&$o['exempt_clp']!==null&&$o['vat_clp']!==null&&(int)$o['net_clp']>=0&&(int)$o['exempt_clp']>=0&&(int)$o['vat_clp']>=0&&(int)$o['net_clp']+(int)$o['exempt_clp']+(int)$o['vat_clp']===$gross&&(int)$o['total_clp']===$gross){
            $net=(int)$o['net_clp']+(int)$o['exempt_clp'];
        }else{
            // Explicit scenario only; an unknown tax treatment is never presented as verified.
            $net=(int)round($gross/1.19,0,PHP_ROUND_HALF_UP);$r['estimated_tax_sales']++;
        }
        $r['covered_sales']++;$r['covered_gross_clp']+=$gross;$r['net_revenue_clp']+=$net;$r['cost_clp']+=$cost;
    }
    $r['complete']=$r['covered_sales']===$r['sales_count']&&$r['estimated_tax_sales']===0;
    if($r['covered_sales']>0){$r['gross_profit_clp']=$r['net_revenue_clp']-$r['cost_clp'];if($r['net_revenue_clp']>0)$r['margin_pct']=round(100*$r['gross_profit_clp']/$r['net_revenue_clp'],1);}
    return $r;
}

function dashboardProfit(PDO $db,int $biz,?string $start,?string $end):array {
    $args=[$biz];$where="s.business_id=? AND s.status='completed'";
    if($start!==null){$where.=' AND s.created_at>=? AND s.created_at<?';$args[]=$start;$args[]=$end;}
    $count=dashboardCount($db,"SELECT COUNT(*) n FROM sales s WHERE $where",$args);
    if($count===0)return ['available'=>true,...dashboardProfitSummarize([])];
    // XML receipt costs are explicitly net in the existing importer. Manual/opening cost basis is not confirmed.
    if(!receiptXmlReady($db))return ['available'=>false,'sales_count'=>$count,'reason'=>'No está disponible el registro de recepciones XML con costos netos.'];
    $originalReady=dteOriginalReady($db);
    $originalFields=$originalReady?'o.net_clp AS original_net,o.exempt_clp AS original_exempt,o.vat_clp AS original_vat,o.total_clp AS original_total':'NULL AS original_net,NULL AS original_exempt,NULL AS original_vat,NULL AS original_total';
    $originalJoin=$originalReady?" LEFT JOIN dte_original_documents o ON o.business_id=s.business_id AND o.sale_id=s.id AND o.environment='production'":"";
    $known="x.unit_cost_clp>0 AND EXISTS(SELECT 1 FROM receipt_xml_sources rx WHERE rx.business_id=s.business_id AND rx.receipt_id=x.receipt_id)";
    $sql="SELECT s.id AS sale_id,s.total_clp,i.id AS line_id,i.quantity,i.subtotal_clp,
       COUNT(x.id) AS series_count,SUM(CASE WHEN $known THEN 1 ELSE 0 END) AS known_cost_count,
       SUM(CASE WHEN $known THEN x.unit_cost_clp ELSE 0 END) AS cost_clp,
       (EXISTS(SELECT 1 FROM customer_returns cr WHERE cr.business_id=s.business_id AND cr.sale_id=s.id)
        OR EXISTS(SELECT 1 FROM credit_accounts ca JOIN credit_adjustments a ON a.account_id=ca.id AND a.business_id=ca.business_id WHERE ca.business_id=s.business_id AND ca.sale_id=s.id)
        OR EXISTS(SELECT 1 FROM warranty_free_exchanges e WHERE e.business_id=s.business_id AND e.sale_id=s.id)
        OR EXISTS(SELECT 1 FROM serial_sale_reversals rv WHERE rv.business_id=s.business_id AND rv.sale_id=s.id)) AS needs_review,
       $originalFields
       FROM sales s LEFT JOIN sale_items i ON i.sale_id=s.id
       LEFT JOIN serial_sale_units su ON su.sale_item_id=i.id AND su.sale_id=s.id AND su.business_id=s.business_id
       LEFT JOIN serial_units x ON x.id=su.unit_id AND x.business_id=s.business_id AND x.product_id=i.product_id
       $originalJoin WHERE $where
       GROUP BY s.id,s.business_id,s.total_clp,i.id,i.quantity,i.subtotal_clp".($originalReady?",o.net_clp,o.exempt_clp,o.vat_clp,o.total_clp":"")." ORDER BY s.id,i.id LIMIT 10001";
    $rows=dashboardRows($db,$sql,$args);
    if(count($rows)>10000)return ['available'=>false,'sales_count'=>$count,'reason'=>'El período supera 10.000 líneas. Selecciona un período menor para revisar utilidad.'];
    $sales=[];
    foreach($rows as $row){
        $id=(int)$row['sale_id'];
        if(!isset($sales[$id]))$sales[$id]=['total_clp'=>$row['total_clp'],'needs_review'=>(bool)$row['needs_review'],'original'=>['net_clp'=>$row['original_net'],'exempt_clp'=>$row['original_exempt'],'vat_clp'=>$row['original_vat'],'total_clp'=>$row['original_total']],'lines'=>[]];
        if($row['line_id']!==null)$sales[$id]['lines'][]=$row;
    }
    if(count($sales)!==$count)return ['available'=>false,'sales_count'=>$count,'reason'=>'No concilia la cantidad de ventas del período.'];
    return ['available'=>true,...dashboardProfitSummarize(array_values($sales))];
}
