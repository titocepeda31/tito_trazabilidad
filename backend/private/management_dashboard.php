<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
require_once __DIR__.'/dashboard_profit.php';
require_once __DIR__.'/dashboard_operations.php';
require_once __DIR__.'/credit_alerts.php';

require_once __DIR__.'/product_families.php';

function dashboardRows(PDO $db,string $sql,array $params):array {
    $s=$db->prepare($sql);$s->execute($params);$rows=$s->fetchAll();$s->closeCursor();return $rows;
}
function dashboardOne(PDO $db,string $sql,array $params):array {
    return dashboardRows($db,$sql,$params)[0]??[];
}
function dashboardCount(PDO $db,string $sql,array $params):int {
    return (int)(dashboardOne($db,$sql,$params)['n']??0);
}
function dashboardDateRange(string $period,DateTimeImmutable $now):array {
    if($period==='all_time')return [null,null];
    $start=match($period){'today'=>$now->setTime(0,0),'week'=>$now->modify('monday this week')->setTime(0,0),'month'=>$now->modify('first day of this month')->setTime(0,0)};
    $end=$start->modify(match($period){'today'=>'+1 day','week'=>'+7 days','month'=>'+1 month'});
    $utc=new DateTimeZone('UTC');return [$start->setTimezone($utc)->format('Y-m-d H:i:s'),$end->setTimezone($utc)->format('Y-m-d H:i:s')];
}
function dashboardStock(PDO $db,int $biz,string $today):array {
    // Sale-eligible locations only. Reserve by product and warehouse, never subtract globally.
    $lines=reservationPendingLinesSql($db);
    $totals=reservationLocationTotalsSql($lines);
    $balance="SELECT p.id,p.name,p.sku,p.sale_unit,w.id AS warehouse_id,w.name AS warehouse_name,COALESCE(ws.qty,0) AS stock,COALESCE(r.reserved,0) AS committed,LEAST(GREATEST(COALESCE(ws.qty,0),0),COALESCE(r.reserved,0)) AS reserved,COALESCE(r.ordinary_reserved,0) AS ordinary_reserved
      FROM products p CROSS JOIN warehouses w
      LEFT JOIN warehouse_stocks ws ON ws.business_id=p.business_id AND ws.product_id=p.id AND ws.warehouse_id=w.id
      LEFT JOIN ($totals) r ON r.product_id=p.id AND r.warehouse_id=w.id
      WHERE p.business_id=? AND p.is_active=1 AND w.business_id=p.business_id AND w.is_active=1 AND w.is_sales_location=1";
    $args=[$biz,$today,$biz];
    $byUnit=dashboardRows($db,"SELECT b.sale_unit,SUM(b.stock) AS stock,SUM(b.reserved) AS reserved,SUM(GREATEST(b.committed-b.stock,0)) AS uncovered,SUM(GREATEST(b.stock-b.committed,0)) AS available,SUM(CASE WHEN b.ordinary_reserved>b.stock OR b.stock<0 THEN 1 ELSE 0 END) AS inconsistent_locations FROM ($balance) b GROUP BY b.sale_unit ORDER BY b.sale_unit",$args);
    $low="SELECT b.id,b.name,b.sku,b.sale_unit,SUM(b.stock) AS stock,SUM(b.reserved) AS reserved,SUM(GREATEST(b.committed-b.stock,0)) AS uncovered,SUM(GREATEST(b.stock-b.committed,0)) AS available FROM ($balance) b GROUP BY b.id,b.name,b.sku,b.sale_unit HAVING SUM(GREATEST(b.stock-b.committed,0))<=5";
    $lowCount=dashboardCount($db,"SELECT COUNT(*) AS n FROM ($low) t",$args);
    $lowRows=dashboardRows($db,$low.' ORDER BY available ASC,b.name,b.id LIMIT 8',$args);
    $blocked=dashboardCount($db,"SELECT COUNT(*) AS n FROM ($lines) i
        LEFT JOIN products p ON p.id=i.product_id AND p.business_id=i.business_id
        LEFT JOIN warehouses w ON w.id=i.warehouse_id AND w.business_id=i.business_id
        WHERE i.pending>0 AND (p.id IS NULL OR p.is_active<>1 OR w.id IS NULL OR w.is_active<>1 OR w.is_sales_location<>1)",[$biz,$today]);
    $serial=dashboardRows($db,"SELECT x.status,COUNT(*) AS n FROM serial_units x WHERE x.business_id=? GROUP BY x.status ORDER BY x.status",[$biz]);
    $reservations=dashboardOne($db,"SELECT COUNT(DISTINCT CASE WHEN pending>0 THEN reservation_id END) AS active,
        (SELECT COUNT(*) FROM serial_reservations WHERE business_id=? AND status='pending'
         AND (sale_id IS NULL OR quote_id IS NOT NULL) AND expires_on<?) AS expired
        FROM ($lines) current_lines",[$biz,$today,$biz,$today]);
    return ['by_unit'=>$byUnit,'low_stock_count'=>$lowCount,'low_stock'=>$lowRows,'blocked_reservation_lines'=>$blocked,'serial_states'=>$serial,'reservations'=>$reservations,'active_products'=>dashboardCount($db,'SELECT COUNT(*) AS n FROM products WHERE business_id=? AND is_active=1',[$biz]),'sales_locations'=>dashboardCount($db,'SELECT COUNT(*) AS n FROM warehouses WHERE business_id=? AND is_active=1 AND is_sales_location=1',[$biz])];
}
function dashboardPostSale(PDO $db,int $biz):array {
    $cases=dashboardRows($db,'SELECT status,COUNT(*) AS n FROM service_cases WHERE business_id=? GROUP BY status',[$biz]);
    // Original coverages: serial sale still physically assigned, no reversal or free replacement.
    // Non-serialized coverage is a line, not a unit; partial returns still require review.
    $original=dashboardRows($db,"SELECT c.activation_status,COUNT(*) AS n FROM sale_warranty_coverages c JOIN sales s ON s.id=c.sale_id AND s.business_id=c.business_id LEFT JOIN serial_units x ON x.id=c.unit_id AND x.business_id=c.business_id WHERE c.business_id=? AND c.kind='manufacturer' AND s.status='completed' AND (c.offered IS NULL OR c.offered=1) AND (c.unit_id IS NULL OR (x.status='sold' AND NOT EXISTS(SELECT 1 FROM serial_sale_reversals rv WHERE rv.business_id=c.business_id AND rv.unit_id=c.unit_id AND rv.sale_id=c.sale_id) AND NOT EXISTS(SELECT 1 FROM serial_sale_units later WHERE later.business_id=c.business_id AND later.unit_id=c.unit_id AND later.sale_id>c.sale_id) AND NOT EXISTS(SELECT 1 FROM warranty_free_exchanges f WHERE f.business_id=c.business_id AND f.sale_id=c.sale_id AND f.root_unit_id=c.unit_id))) GROUP BY c.activation_status",[$biz]);
    $active="FROM warranty_free_exchanges e JOIN serial_units x ON x.id=e.replacement_unit_id AND x.business_id=e.business_id JOIN sales s ON s.id=e.sale_id AND s.business_id=e.business_id WHERE e.business_id=? AND x.status='replacement_delivered' AND s.status='completed' AND NOT EXISTS(SELECT 1 FROM warranty_free_exchanges n WHERE n.business_id=e.business_id AND n.sale_id=e.sale_id AND n.root_unit_id=e.root_unit_id AND n.returned_unit_id=e.replacement_unit_id)";
    $replacements=dashboardRows($db,"SELECT COALESCE((SELECT r.activation_status FROM replacement_coverage_events r WHERE r.business_id=e.business_id AND r.exchange_id=e.id AND r.kind='manufacturer' ORDER BY r.id DESC LIMIT 1),'unknown') AS activation_status,COUNT(*) AS n $active GROUP BY activation_status",[$biz]);
    $review=dashboardCount($db,"SELECT COUNT(*) AS n $active AND (SELECT COUNT(*) FROM replacement_coverage_events r WHERE r.business_id=e.business_id AND r.exchange_id=e.id AND r.decision<>'pending' AND NOT EXISTS(SELECT 1 FROM replacement_coverage_events later WHERE later.business_id=r.business_id AND later.exchange_id=r.exchange_id AND later.kind=r.kind AND later.id>r.id))<3",[$biz]);
    return ['case_states'=>$cases,'original_activation'=>$original,'replacement_activation'=>$replacements,'replacement_review_pending'=>$review];
}
function registerDashboardRoutes(RouteCollectorProxy $group):void {
    registerFamilyRoutes($group);
    // Resumen estrictamente personal: no entrega importes, inventario ni saldos de caja.
    $group->get('/reports/cashier-home',static function(Request $request,Response $response):Response{
        $u=$request->getAttribute('currentUser');
        if(!is_array($u)||($u['role']??null)!=='cashier'||!array_key_exists('custom_role',$u)||$u['custom_role']!==null)fail('Sin permiso para el inicio de caja.',403);
        if($request->getQueryParams())fail('Consulta inválida.',422);
        $db=db();$biz=(int)$u['business_id'];$uid=(int)$u['id'];
        $now=new DateTimeImmutable('now',new DateTimeZone('America/Santiago'));
        [$start,$end]=saleHistoryWindow('today',$now);
        $sales=dashboardCount($db,"SELECT COUNT(*) AS n FROM sales WHERE business_id=? AND sold_by=? AND status='completed' AND UNIX_TIMESTAMP(created_at)>=? AND UNIX_TIMESTAMP(created_at)<?",[$biz,$uid,$start,$end]);
        $cashState=null;$drawerName=null;
        if(titoCashReady($db)){
            $turn=dashboardOne($db,"SELECT d.name AS drawer_name FROM cash_sessions c JOIN cash_drawers d ON d.id=c.drawer_id AND d.business_id=c.business_id WHERE c.business_id=? AND c.cashier_id=? AND c.status='open' ORDER BY c.id DESC LIMIT 1",[$biz,$uid]);
            $cashState=$turn?'open':'closed';$drawerName=$turn['drawer_name']??null;
        }
        $returns=returnAuthReady($db)?dashboardCount($db,"SELECT COUNT(*) AS n FROM return_operation_requests WHERE business_id=? AND requested_by=? AND operation_kind='return' AND status='pending'",[$biz,$uid]):null;
        return respond($response,['today'=>$now->format('Y-m-d'),'cash_state'=>$cashState,'drawer_name'=>$drawerName,'sales_today'=>$sales,'pending_returns'=>$returns]);
    });
    $group->get('/credit/alerts',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$p=$request->getQueryParams();$status=$p['status']??'all';
        $page=filter_var($p['page']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>1000000]]);
        $size=filter_var($p['per_page']??20,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
        if(array_diff(array_keys($p),['status','page','per_page'])||!in_array($status,['all','overdue','today','upcoming','undated'],true)||$page===false||$size===false)fail('Filtro de alertas inválido.',422);
        $db=db();$now=new DateTimeImmutable('now',new DateTimeZone('America/Santiago'));$today=$now->format('Y-m-d');$through=$now->modify('+7 days')->format('Y-m-d');
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');$db->beginTransaction();
        try{$result=creditAlertPage(creditAlertRows(creditPortfolioRows($db,$biz),$today,$through),$status,$page,$size);$db->commit();return respond($response,$result+['today'=>$today,'through'=>$through,'generated_at'=>$now->format(DateTimeInterface::ATOM)]);}
        catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/reports/management-operations',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];
        if($request->getQueryParams())fail('Consulta inválida.',422);
        $db=db();$now=new DateTimeImmutable('now',new DateTimeZone('America/Santiago'));
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');$db->beginTransaction();
        try{$result=dashboardOperations($db,$biz,$now);$db->commit();return respond($response,$result);}
        catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/reports/management-dashboard',static function(Request $request,Response $response):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$p=$request->getQueryParams();$period=$p['period']??'month';
        if(array_diff(array_keys($p),['period'])||!in_array($period,['today','week','month','all_time'],true))fail('Período inválido.',422);
        $db=db();$now=new DateTimeImmutable('now',new DateTimeZone('America/Santiago'));$today=$now->format('Y-m-d');[$start,$end]=dashboardDateRange($period,$now);
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');$db->beginTransaction();
        try{
            $financial=$period==='all_time'?titoCreditFinancialSummary($db,$biz):titoCreditFinancialPeriod($db,$biz,$period,$now);
            // Align all filters with the exact window returned by the financial helper (including midnight).
            if($period!=='all_time'){$utc=new DateTimeZone('UTC');$start=(new DateTimeImmutable($financial['window_start_local']))->setTimezone($utc)->format('Y-m-d H:i:s');$end=(new DateTimeImmutable($financial['window_end_local']))->setTimezone($utc)->format('Y-m-d H:i:s');}
            $where=$start===null?'':' AND created_at>=? AND created_at<?';$args=$start===null?[$biz]:[$biz,$start,$end];
            $sales=dashboardRows($db,'SELECT status,COUNT(*) AS n FROM sales WHERE business_id=?'.$where.' GROUP BY status',$args);
            $quotesCreated=dashboardCount($db,'SELECT COUNT(*) AS n FROM quotes WHERE business_id=?'.$where,$args);
            // Pipeline is a current snapshot; amount is original quote total, not balance to dispatch.
            $pipeline=dashboardRows($db,"SELECT CASE WHEN q.status IN ('sent','accepted') AND q.valid_until<? THEN 'expired' WHEN q.status='reserved' AND EXISTS(SELECT 1 FROM serial_reservations r WHERE r.business_id=q.business_id AND r.quote_id=q.id AND r.status='pending' AND r.expires_on<?) THEN 'reservation_expired' ELSE q.status END AS effective_status,COUNT(*) AS n,COALESCE(SUM(q.total_clp),0) AS original_total_clp FROM quotes q WHERE q.business_id=? GROUP BY effective_status ORDER BY effective_status",[$today,$today,$biz]);
            $overdueTasks=dashboardCount($db,"SELECT COUNT(*) AS n FROM quote_followups WHERE business_id=? AND status='pending' AND kind='task' AND due_on<?",[$biz,$today]);
            $due=['accounts_open'=>0,'accounts_overdue'=>0,'overdue_clp'=>0,'accounts_collected'=>0,'collected_accounts_clp'=>0];
            foreach(creditPortfolioRows($db,$biz) as $account){
                if($account['balance_clp']===null)fail('Falta UF de hoy para calcular cartera vencida.',409);
                $balance=(int)$account['balance_clp'];$open=$balance>0||($account['credit_mode']==='UF_INDEXED'&&(int)$account['uf_balance']['remaining_micros']>0);
                if($open){$due['accounts_open']++;if($account['due_date']!==null&&$account['due_date']<$today){$due['accounts_overdue']++;$due['overdue_clp']+=(int)($account['installment_plan']['overdue_clp']??$balance);}}
                elseif($account['status']==='active'&&(int)$account['paid_clp']>0&&($account['credit_mode']==='UF_INDEXED'||(int)$account['net_total_clp']>0)){
                    $due['accounts_collected']++;
                    $paid=max(0,(int)$account['paid_clp']-(int)$account['refunded_clp']);
                    $due['collected_accounts_clp']+=$account['credit_mode']==='UF_INDEXED'?$paid:min($paid,(int)$account['net_total_clp']);
                }
            }
            $trend=[];$utc=new DateTimeZone('UTC');
            for($i=6;$i>=0;$i--){$day=$now->setTime(0,0)->modify('-'.$i.' days');$next=$day->modify('+1 day');$r=dashboardOne($db,"SELECT COUNT(*) AS n,COALESCE(SUM(total_clp),0) AS gross_clp FROM sales WHERE business_id=? AND status='completed' AND created_at>=? AND created_at<?",[$biz,$day->setTimezone($utc)->format('Y-m-d H:i:s'),$next->setTimezone($utc)->format('Y-m-d H:i:s')]);$trend[]=['day'=>$day->format('Y-m-d'),'n'=>(int)$r['n'],'gross_clp'=>(int)$r['gross_clp']];}
            try{$profit=dashboardProfit($db,$biz,$start,$end);}catch(PDOException $e){error_log('RT-009: consulta de utilidad no disponible. SQLSTATE '.$e->getCode());$profit=['available'=>false,'reason'=>'No se pudo consultar la utilidad con el esquema disponible.'];}
            // Gross commercial ranking: original completed sale lines, before returns.
            $rankingWhere="s.business_id=? AND s.status='completed'".($start===null?'':' AND s.created_at>=? AND s.created_at<?');
            $families=familyReady($db)?familyRanking($db,$rankingWhere,$args):null;
            $productRanking=dashboardRows($db,"SELECT i.product_id,p.name,p.sku,p.sale_unit,SUM(i.quantity) AS quantity,SUM(i.subtotal_clp) AS gross_clp,COUNT(DISTINCT s.id) AS sales_count FROM sales s JOIN sale_items i ON i.sale_id=s.id JOIN products p ON p.id=i.product_id AND p.business_id=s.business_id WHERE $rankingWhere GROUP BY i.product_id,p.name,p.sku,p.sale_unit ORDER BY gross_clp DESC,i.product_id LIMIT 20",$args);
            $stock=dashboardStock($db,$biz,$today);$pos=dashboardPostSale($db,$biz);
            $cashOpen=titoCashReady($db)?dashboardCount($db,"SELECT COUNT(*) AS n FROM cash_sessions WHERE business_id=? AND status='open'",[$biz]):null;
            $db->commit();
            return respond($response,['scope'=>$period,'generated_at'=>$now->format(DateTimeInterface::ATOM),'today'=>$today,'financial'=>$financial,'profitability'=>$profit,'family_ranking'=>$families,'product_ranking'=>$productRanking,'sales_states'=>$sales,'quotes_created'=>$quotesCreated,'quote_pipeline'=>$pipeline,'overdue_followups'=>$overdueTasks,'receivables'=>$due,'trend'=>$trend,'stock'=>$stock,'post_sale'=>$pos,'cash_open'=>$cashOpen]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
