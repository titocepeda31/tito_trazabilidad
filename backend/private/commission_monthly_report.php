<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// Read-only provisional report. The original sale snapshot remains immutable.
function titoCommissionMonthWindow(string $month,?DateTimeImmutable $now=null):array{
    $tz=new DateTimeZone('America/Santiago');$utc=new DateTimeZone('UTC');
    $now=$now?$now->setTimezone($tz):new DateTimeImmutable('now',$tz);
    if(!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$month)||$month>$now->format('Y-m'))fail('Selecciona un mes válido, no futuro.',422);
    $start=new DateTimeImmutable($month.'-01 00:00:00',$tz);$end=$start->modify('+1 month');
    return ['month'=>$month,'from'=>$start->setTimezone($utc)->format('Y-m-d H:i:s'),'to'=>$end->setTimezone($utc)->format('Y-m-d H:i:s')];
}
function titoCommissionReportFields():array{
    return ['sales_count','sales_base_clp','gross_clp','unconfigured_count','void_count','void_base_clp','void_clp','unconfigured_void_count','return_count','return_base_clp','return_clp','unconfigured_return_count','after_voids_clp','after_adjustments_clp'];
}
function titoCommissionReportTotals(array $rows):array{
    $total=array_fill_keys(titoCommissionReportFields(),0);
    foreach($rows as $row)foreach($total as $key=>$value)$total[$key]+=(int)($row[$key]??0);
    return $total;
}
// Exact half-up proportional share without overflowing a 64-bit product.
function titoCommissionShare(int $commission,int $part,int $base):int{
    if($base<=0||$part<=0)return 0;
    if($part>=$base)return $commission;
    $q=0;$r=0;$xq=intdiv($commission,$base);$xr=$commission%$base;
    for($n=$part;$n>0;){
        if($n%2===1){$q+=$xq;$r+=$xr;if($r>=$base){$q++;$r-=$base;}}
        $n=intdiv($n,2);if(!$n)break;
        $xq*=2;$xr*=2;if($xr>=$base){$xq++;$xr-=$base;}
    }
    return $q+($r*2>=$base?1:0);
}
function titoCommissionSaleMonth(array $sale,array $window):array{
    $out=array_fill_keys(titoCommissionReportFields(),0);
    $base=(int)$sale['base_total_clp'];$commission=(int)$sale['commission_clp'];
    $unknown=$sale['commission_clp']===null;
    $from=$window['from'];$to=$window['to'];
    $void=$sale['void_date'];
    $sold=$sale['created_at']>=$from&&$sale['created_at']<$to;
    $voidNow=$void!==null&&$void>=$from&&$void<$to;
    $voidBefore=$void!==null&&$void<$from;
    $before=$voidBefore?$base:min($base,(int)$sale['prior_returns']);
    $after=min($base,$before+(int)$sale['month_returns']);
    $priorShare=titoCommissionShare($commission,$before,$base);
    $afterShare=titoCommissionShare($commission,$after,$base);
    if($sold){$out['sales_count']=1;$out['sales_base_clp']=$base;$out['gross_clp']=$commission;$out['unconfigured_count']=(int)$unknown;}
    $out['return_count']=(int)$sale['month_return_count'];
    $out['return_base_clp']=$after-$before;
    $out['return_clp']=$afterShare-$priorShare;
    $out['unconfigured_return_count']=$unknown?$out['return_count']:0;
    if($voidNow){$out['void_count']=1;$out['void_base_clp']=$base-$after;$out['void_clp']=$commission-$afterShare;$out['unconfigured_void_count']=(int)$unknown;}
    $out['after_voids_clp']=$out['gross_clp']-$out['void_clp'];
    $out['after_adjustments_clp']=$out['after_voids_clp']-$out['return_clp'];
    return $out;
}
function titoCommissionReport(PDO $db,int $biz,array $window):array{
    $s=$db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('sale_commission_snapshots','advance_reversal_executions','return_operation_requests')");
    $tables=$s->fetchAll(PDO::FETCH_COLUMN);$s->closeCursor();
    if(!in_array('sale_commission_snapshots',$tables,true))fail('El reporte de comisiones aún no está disponible.',503);
    $from=$window['from'];$to=$window['to'];
    // QA reversals insert customer_returns but explicitly do not book a commission.
    // Their request ID, company and sale are immutable shared provenance.
    $qaGuard=in_array('advance_reversal_executions',$tables,true)
        ?" AND NOT EXISTS (SELECT 1 FROM advance_reversal_executions e WHERE e.business_id=r.business_id AND e.sale_id=r.sale_id AND e.request_id=r.request_id)":"";
    // A refund generated as part of an authorized void belongs to the void,
    // not to the ordinary returns column. The void contributes only the residue.
    $voidGuard=in_array('return_operation_requests',$tables,true)
        ?" AND NOT EXISTS (SELECT 1 FROM return_operation_requests v WHERE v.business_id=r.business_id AND v.sale_id=r.sale_id AND v.result_return_id=r.id AND v.operation_kind='void' AND v.status='completed')":"";
    $sql="WITH events AS (
      SELECT r.sale_id,r.amount_clp,r.created_at,'return' AS kind
      FROM customer_returns r WHERE r.business_id=? AND r.resolution='refund' AND r.created_at<?".$qaGuard.$voidGuard."
      UNION ALL
      SELECT a.sale_id,j.amount_clp,j.created_at,j.kind
      FROM credit_adjustments j JOIN credit_accounts a ON a.id=j.account_id AND a.business_id=j.business_id
      WHERE j.business_id=? AND (j.created_at<? OR j.kind='void')
    ), adjustments AS (
      SELECT sale_id,
        SUM(CASE WHEN kind='return' AND created_at<? THEN amount_clp ELSE 0 END) AS prior_returns,
        SUM(CASE WHEN kind='return' AND created_at>=? THEN amount_clp ELSE 0 END) AS month_returns,
        SUM(CASE WHEN kind='return' AND created_at>=? THEN 1 ELSE 0 END) AS month_return_count,
        MIN(CASE WHEN kind='void' THEN created_at ELSE NULL END) AS credit_void_date
      FROM events GROUP BY sale_id
    ), candidates AS (
      SELECT s.id,s.created_at,s.status,c.seller_id,COALESCE(u.email,c.seller_email) AS seller_email,
        c.base_total_clp,c.commission_clp,COALESCE(a.prior_returns,0) AS prior_returns,
        COALESCE(a.month_returns,0) AS month_returns,COALESCE(a.month_return_count,0) AS month_return_count,
        CASE WHEN s.status='voided' THEN COALESCE(a.credit_void_date,s.voided_at) ELSE NULL END AS void_date
      FROM sales s LEFT JOIN sale_commission_snapshots c ON c.sale_id=s.id AND c.business_id=s.business_id
      LEFT JOIN users u ON u.id=c.seller_id AND u.business_id=c.business_id
      LEFT JOIN adjustments a ON a.sale_id=s.id
      WHERE s.business_id=?
    )
    SELECT * FROM candidates WHERE (created_at>=? AND created_at<?) OR month_return_count>0
       OR (void_date>=? AND void_date<?) OR (status='voided' AND void_date IS NULL)";
    $s=$db->prepare($sql);$s->execute([$biz,$to,$biz,$to,$from,$from,$from,$biz,$from,$to,$from,$to]);
    $rows=[];$missing=0;$missingVoid=0;$unrecordedVoid=0;$missingReturns=0;
    while($sale=$s->fetch(PDO::FETCH_ASSOC)){
        $sold=$sale['created_at']>=$from&&$sale['created_at']<$to;
        $void=$sale['status']==='voided'&&$sale['void_date']!==null&&$sale['void_date']>=$from&&$sale['void_date']<$to;
        if($sale['status']==='voided'&&$sale['void_date']===null&&$sale['seller_id']!==null)$missingVoid++;
        if($sale['seller_id']===null){$missing+=(int)$sold;$unrecordedVoid+=(int)$void;$missingReturns+=(int)$sale['month_return_count'];continue;}
        if(!$sold&&!$void&&!(int)$sale['month_return_count'])continue;
        $id=(int)$sale['seller_id'];
        if(!isset($rows[$id]))$rows[$id]=['seller_id'=>$id,'seller_email'=>$sale['seller_email']]+array_fill_keys(titoCommissionReportFields(),0);
        foreach(titoCommissionSaleMonth($sale,$window) as $key=>$value)$rows[$id][$key]+=$value;
    }
    $s->closeCursor();$rows=array_values($rows);
    usort($rows,static fn(array $a,array $b):int=>strcasecmp($a['seller_email'],$b['seller_email'])?:($a['seller_id']<=>$b['seller_id']));
    return ['month'=>$window['month'],'rows'=>$rows,'totals'=>titoCommissionReportTotals($rows),'sales_without_snapshot'=>$missing,'voids_without_date'=>$missingVoid,'voids_without_snapshot'=>$unrecordedVoid,'returns_without_snapshot'=>$missingReturns,'partial_returns_included'=>true,'provisional'=>true];
}
function registerCommissionMonthlyReportRoutes(RouteCollectorProxy $group):void{
    $group->get('/commissions/monthly',static function(Request $request,Response $response):Response{
        $admin=adminOnly($request);$month=$request->getQueryParams()['month']??null;
        if(!is_string($month))fail('Selecciona el mes del reporte.',422);
        $db=db();$window=titoCommissionMonthWindow($month);
        try{$db->beginTransaction();$report=titoCommissionReport($db,(int)$admin['business_id'],$window);$db->commit();return respond($response,$report);}
        catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
