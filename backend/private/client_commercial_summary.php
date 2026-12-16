<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;
require_once __DIR__.'/client_debt_history.php';

// Same explicit historical identity as the existing client history.
function clientCommercialSaleScope():string {
    return "s.business_id=? AND (s.client_id=? OR (s.client_id IS NULL AND (EXISTS(SELECT 1 FROM serial_sale_snapshots ss WHERE ss.business_id=s.business_id AND ss.sale_id=s.id AND ss.client_id=?) OR EXISTS(SELECT 1 FROM credit_accounts ca WHERE ca.business_id=s.business_id AND ca.sale_id=s.id AND ca.client_id=?))))";
}
function clientCommercialSummaryMetrics(array $quotes,array $sales,?array $documents):array {
    $total=0;$sent=0;$converted=0;$states=[];
    foreach($quotes as $r){
        $state=(string)$r['effective_status'];$count=(int)$r['quantity'];
        $states[$state]=($states[$state]??0)+$count;$total+=$count;
        if($state!=='draft'){$sent+=$count;$converted+=(int)$r['with_sale'];}
    }
    $completed=(int)($sales['completed']??0);
    return ['quotes_total'=>$total,'quote_states'=>$states,'non_draft_quotes'=>$sent,
        'quotes_with_sale'=>$converted,'conversion_pct'=>$sent>0?round(100*$converted/$sent,1):null,
        'sales_completed'=>$completed,'sales_voided'=>(int)($sales['voided']??0),
        'sales_gross_clp'=>(int)($sales['gross_clp']??0),'last_sale_at'=>$sales['last_sale_at']??null,
        'profile'=>$completed>0?'buyer':($total>0?'quote_only':'no_activity'),
        'documents'=>$documents===null?null:[
            'invoices'=>(int)$documents['invoices'],'receipts'=>(int)$documents['receipts'],
            'without_original'=>(int)$documents['without_original'],
            'external_declared'=>(int)$documents['external_declared']
        ]];
}
function clientCommercialSummaryRead(PDO $db,int $biz,int $cid):array {
    $scope=clientCommercialSaleScope();$params=[$biz,$cid,$cid,$cid];$today=quoteToday();
    // All historical quotes, not a single UI page. A partial dispatch counts a quote once.
    $sql="SELECT effective_status,COUNT(*) AS quantity,SUM(with_sale) AS with_sale FROM (
      SELECT CASE WHEN q.status IN ('sent','accepted') AND q.valid_until<? THEN 'expired'
          WHEN q.status='reserved' AND (SELECT r.expires_on FROM serial_reservations r WHERE r.business_id=q.business_id AND r.quote_id=q.id AND r.status='pending' ORDER BY r.id DESC LIMIT 1)<? THEN 'reservation_expired'
          ELSE q.status END AS effective_status,
          EXISTS(SELECT 1 FROM sales s WHERE ".$scope." AND s.status='completed' AND
             (s.id=q.converted_sale_id OR EXISTS(SELECT 1 FROM quote_dispatches d WHERE d.business_id=s.business_id AND d.sale_id=s.id AND d.quote_id=q.id))) AS with_sale
      FROM quotes q WHERE q.business_id=? AND q.client_id=?
    ) summary GROUP BY effective_status";
    $st=$db->prepare($sql);$st->execute([$today,$today,...$params,$biz,$cid]);$quotes=$st->fetchAll();$st->closeCursor();
    $st=$db->prepare("SELECT COUNT(CASE WHEN s.status='completed' THEN 1 END) AS completed,COUNT(CASE WHEN s.status='voided' THEN 1 END) AS voided,COALESCE(SUM(CASE WHEN s.status='completed' THEN s.total_clp ELSE 0 END),0) AS gross_clp,MAX(CASE WHEN s.status='completed' THEN s.created_at ELSE NULL END) AS last_sale_at FROM sales s WHERE ".$scope);
    $st->execute($params);$sales=$st->fetch();$st->closeCursor();
    $docs=null;
    if(dteOriginalReady($db)){
        // Only originals in the commercial registry, not sandbox, drafts or credit notes.
        // Schema 052 guarantees one original per business/sale.
        $st=$db->prepare("SELECT COUNT(CASE WHEN o.document_type IN (33,34) THEN 1 END) AS invoices,COUNT(CASE WHEN o.document_type IN (39,41) THEN 1 END) AS receipts,COUNT(CASE WHEN o.id IS NULL THEN 1 END) AS without_original,COUNT(CASE WHEN o.source='external_manual' THEN 1 END) AS external_declared FROM sales s LEFT JOIN dte_original_documents o ON o.business_id=s.business_id AND o.sale_id=s.id AND o.environment='production' WHERE ".$scope." AND s.status='completed'");
        $st->execute($params);$docs=$st->fetch();$st->closeCursor();
    }
    $summary=clientCommercialSummaryMetrics($quotes,$sales,$docs);
    $summary['credit']=clientDebtMetrics(creditPortfolioRows($db,$biz,$cid),$today);
    return $summary;
}
function registerClientCommercialSummaryRoutes(RouteCollectorProxy $group):void {
    $group->get('/clients/commercial/{id:[0-9]+}/summary',static function(Request $request,Response $response,array $args):Response {
        $a=adminOnly($request);$biz=(int)$a['business_id'];$cid=(int)$args['id'];$db=db();
        if($request->getQueryParams())fail('Filtros no permitidos.',422);
        $st=$db->prepare('SELECT id FROM habitual_clients WHERE business_id=? AND id=?');$st->execute([$biz,$cid]);$found=$st->fetchColumn();$st->closeCursor();
        if(!$found)fail('Cliente no encontrado.',404);
        // A single read transaction keeps the summary's counts mutually consistent.
        $db->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');$db->beginTransaction();
        try{$summary=clientCommercialSummaryRead($db,$biz,$cid);$db->commit();}
        catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        return respond($response->withHeader('Cache-Control','no-store'),['summary'=>$summary]);
    });
}
