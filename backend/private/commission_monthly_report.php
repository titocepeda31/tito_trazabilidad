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
function titoCommissionReportTotals(array $rows):array{
    $keys=['sales_count','sales_base_clp','gross_clp','unconfigured_count','void_count','void_base_clp','void_clp','unconfigured_void_count','after_voids_clp'];
    $total=array_fill_keys($keys,0);
    foreach($rows as $row)foreach($keys as $key)$total[$key]+=(int)$row[$key];
    return $total;
}
function titoCommissionReport(PDO $db,int $biz,array $window):array{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_commission_snapshots'");
    $ready=(int)$s->fetchColumn()===1;$s->closeCursor();if(!$ready)fail('El reporte de comisiones aún no está disponible.',503);
    $from=$window['from'];$to=$window['to'];
    // No join to DTE or payment events: a void contributes only once, via the sale.
    // Accrual uses sale creation date; provisional reversal uses actual void date.
    $sql="SELECT x.seller_id,COALESCE(u.email,MAX(x.seller_email)) AS seller_email,
      SUM(x.sales_count) sales_count,SUM(x.sales_base_clp) sales_base_clp,SUM(x.gross_clp) gross_clp,SUM(x.unconfigured_count) unconfigured_count,
      SUM(x.void_count) void_count,SUM(x.void_base_clp) void_base_clp,SUM(x.void_clp) void_clp,SUM(x.unconfigured_void_count) unconfigured_void_count
      FROM (
      SELECT c.seller_id,c.seller_email,1 sales_count,c.base_total_clp sales_base_clp,COALESCE(c.commission_clp,0) gross_clp,(c.commission_clp IS NULL) unconfigured_count,
        0 void_count,0 void_base_clp,0 void_clp,0 unconfigured_void_count
      FROM sale_commission_snapshots c JOIN sales s ON s.id=c.sale_id AND s.business_id=c.business_id
      WHERE c.business_id=? AND s.created_at>=? AND s.created_at<?
      UNION ALL
      SELECT c.seller_id,c.seller_email,0,0,0,0,1,c.base_total_clp,COALESCE(c.commission_clp,0),(c.commission_clp IS NULL)
      FROM sale_commission_snapshots c JOIN sales s ON s.id=c.sale_id AND s.business_id=c.business_id
      WHERE c.business_id=? AND s.status='voided' AND s.voided_at>=? AND s.voided_at<?
      ) x LEFT JOIN users u ON u.id=x.seller_id AND u.business_id=?
      GROUP BY x.seller_id,u.email ORDER BY seller_email,x.seller_id";
    $s=$db->prepare($sql);$s->execute([$biz,$from,$to,$biz,$from,$to,$biz]);$rows=$s->fetchAll();$s->closeCursor();
    foreach($rows as &$row){foreach(['seller_id','sales_count','sales_base_clp','gross_clp','unconfigured_count','void_count','void_base_clp','void_clp','unconfigured_void_count'] as $key)$row[$key]=(int)$row[$key];$row['after_voids_clp']=$row['gross_clp']-$row['void_clp'];}unset($row);
    $count=static function(string $sql,array $params)use($db):int{$s=$db->prepare($sql);$s->execute($params);$n=(int)$s->fetchColumn();$s->closeCursor();return $n;};
    $missing=$count("SELECT COUNT(*) FROM sales s LEFT JOIN sale_commission_snapshots c ON c.sale_id=s.id AND c.business_id=s.business_id WHERE s.business_id=? AND s.created_at>=? AND s.created_at<? AND c.sale_id IS NULL",[$biz,$from,$to]);
    $missingVoid=$count("SELECT COUNT(*) FROM sales s JOIN sale_commission_snapshots c ON c.sale_id=s.id AND c.business_id=s.business_id WHERE s.business_id=? AND s.status='voided' AND s.voided_at IS NULL",[$biz]);
    $unrecordedVoid=$count("SELECT COUNT(*) FROM sales s LEFT JOIN sale_commission_snapshots c ON c.sale_id=s.id AND c.business_id=s.business_id WHERE s.business_id=? AND s.status='voided' AND s.voided_at>=? AND s.voided_at<? AND c.sale_id IS NULL",[$biz,$from,$to]);
    // Partial returns are intentionally not calculated until policy is approved.
    return ['month'=>$window['month'],'rows'=>$rows,'totals'=>titoCommissionReportTotals($rows),'sales_without_snapshot'=>$missing,'voids_without_date'=>$missingVoid,'voids_without_snapshot'=>$unrecordedVoid,'partial_returns_included'=>false,'provisional'=>true];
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
