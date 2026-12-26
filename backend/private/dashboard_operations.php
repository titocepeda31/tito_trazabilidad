<?php
declare(strict_types=1);
require_once __DIR__.'/credit_alerts.php';

// RT-022: current, read-only work queues; counts refer to each source, never a sum of obligations.
function dashboardOperationGroup(PDO $db,string $sql,array $args,string $order):array{
    $total=dashboardCount($db,"SELECT COUNT(*) n FROM ($sql) pending_rows",$args);
    return ['available'=>true,'total'=>$total,'rows'=>dashboardRows($db,$sql." ORDER BY ".$order." LIMIT 10",$args)];
}
function dashboardOperationCreditRows(array $accounts,string $today,string $until):array{
    $alerts=creditAlertRows($accounts,$today,$until);$rows=[];
    foreach($alerts as $r){
        if($r['status']==='undated')continue;
        $id=$r['account_id'];
        if(!isset($rows[$id]))$rows[$id]=['id'=>$id,'sale_id'=>$r['sale_id'],'customer'=>$r['client_name'],'due_on'=>$r['due_on'],'status'=>$r['status']==='overdue'?'overdue':'upcoming','amount_clp'=>0,'amount_uf'=>$r['amount_uf'],'responsible'=>$r['responsible'],'due_items'=>0];
        $row=&$rows[$id];$row['due_items']++;
        $row['amount_clp']=$row['amount_clp']===null||$r['amount_clp']===null?null:$row['amount_clp']+$r['amount_clp'];unset($row);
    }
    $rows=array_values($rows);
    return ['available'=>true,'total'=>count($rows),'rows'=>array_slice($rows,0,10),'alert_summary'=>creditAlertSummary($alerts)];
}
function dashboardOperations(PDO $db,int $biz,DateTimeImmutable $now):array{
    $today=$now->format('Y-m-d');$until=$now->modify('+7 days')->format('Y-m-d');
    $groups=[];
    $queries=[
        'followups'=>fn()=>dashboardOperationGroup($db,
            "SELECT f.id,f.quote_id,COALESCE(q.customer_name,h.name) AS customer,f.due_on,f.status,u.email AS responsible FROM quote_followups f LEFT JOIN quotes q ON q.id=f.quote_id AND q.business_id=f.business_id JOIN habitual_clients h ON h.id=f.client_id AND h.business_id=f.business_id JOIN users u ON u.id=f.assigned_to AND u.business_id=f.business_id WHERE f.business_id=? AND f.kind='task' AND f.status='pending' AND f.due_on<=?",
            [$biz,$until],'due_on ASC,id ASC'),
        'quotes'=>fn()=>dashboardOperationGroup($db,
            "SELECT q.id,q.customer_name AS customer,q.valid_until AS due_on,q.status,u.email AS responsible FROM quotes q JOIN users u ON u.id=q.created_by AND u.business_id=q.business_id WHERE q.business_id=? AND q.status IN ('sent','accepted') AND q.valid_until<=?",
            [$biz,$until],'due_on ASC,id ASC'),
        'deliveries'=>fn()=>dashboardOperationGroup($db,
            "SELECT r.id,r.quote_id,r.client_name AS customer,r.expires_on AS due_on,r.status,w.name AS warehouse,u.email AS responsible FROM serial_reservations r JOIN quotes q ON q.id=r.quote_id AND q.business_id=r.business_id JOIN warehouses w ON w.id=r.warehouse_id AND w.business_id=r.business_id JOIN users u ON u.id=r.created_by AND u.business_id=r.business_id WHERE r.business_id=? AND r.status='pending' AND EXISTS(SELECT 1 FROM serial_reservation_items i WHERE i.business_id=r.business_id AND i.reservation_id=r.id AND i.quantity>i.dispatched_quantity)",
            [$biz],'(due_on IS NULL),due_on ASC,id ASC'),
        'credit'=>fn()=>dashboardOperationCreditRows(creditPortfolioRows($db,$biz),$today,$until),
        'service'=>fn()=>dashboardOperationGroup($db,
            "SELECT c.id,c.sale_id,h.name AS customer,c.status,c.custody,c.created_at,p.name AS product_name,u.email AS responsible FROM service_cases c JOIN serial_units x ON x.id=COALESCE(c.physical_unit_id,c.unit_id) AND x.business_id=c.business_id JOIN products p ON p.id=x.product_id AND p.business_id=c.business_id JOIN habitual_clients h ON h.id=c.client_id AND h.business_id=c.business_id JOIN users u ON u.id=c.created_by AND u.business_id=c.business_id WHERE c.business_id=? AND c.status<>'closed'",
            [$biz],"(status='ready') DESC,created_at ASC,id ASC"),
        'documents'=>fn()=>!dteOriginalReady($db)?['available'=>false,'reason'=>'Registro de documentos originales no disponible.','total'=>null,'rows'=>[]]:dashboardOperationGroup($db,
            "SELECT s.id,s.created_at,s.status,s.total_clp AS amount_clp FROM sales s WHERE s.business_id=? AND s.status='completed' AND NOT EXISTS(SELECT 1 FROM dte_original_documents o WHERE o.business_id=s.business_id AND o.sale_id=s.id AND o.environment='production')",
            [$biz],'created_at DESC,id DESC'),
    ];
    foreach($queries as $key=>$query){
        try{$groups[$key]=$query();}catch(Throwable $e){error_log('RT-022: cola '.$key.' no disponible ('.get_class($e).').');$groups[$key]=['available'=>false,'reason'=>'No se pudo consultar esta fuente.','total'=>null,'rows'=>[]];}
    }
    return ['today'=>$today,'through'=>$until,'groups'=>$groups,'limit_per_group'=>10,'generated_at'=>$now->format(DateTimeInterface::ATOM)];
}
