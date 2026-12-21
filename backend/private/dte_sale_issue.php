<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

// Read-only entry point for DTE preparation directly from an already recorded sale.
function registerDteSaleIssueRoutes(RouteCollectorProxy $group):void{
    $group->get('/sales/{id:[0-9]+}/dte-mixed-review',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$id=(int)$args['id'];$db=db();
        // Use a transaction so the payment lines and historical policy are read consistently.
        $db->beginTransaction();try{
            originLockCompany($db,$biz);
            $s=dteOne($db,'SELECT s.id,s.status,s.total_clp,s.created_at,s.payment_method,c.id AS credit_account_id FROM sales s LEFT JOIN credit_accounts c ON c.business_id=s.business_id AND c.sale_id=s.id WHERE s.business_id=? AND s.id=?',[$biz,$id]);
            if(!$s)fail('Venta no encontrada.',404);
            $review=dteMixedPaymentReview($db,$biz,$s);
            if(!$review)fail('La venta no registra componentes de pago mixto.',409);
            if(!dteOriginalReady($db))fail('Instala SQL 052 antes de revisar documentos.',503);
            $original=dteOriginalSummary($db,$biz,$id);
            $draft=dteOne($db,"SELECT id,document_type FROM dte_documents WHERE business_id=? AND active_sale_id=? AND status='draft'",[$biz,$id]);
            $db->rollBack();
            return respond($response->withHeader('Cache-Control','no-store'),['review'=>$review,'existing_original'=>$original?['id'=>(int)$original['id'],'document_type'=>(int)$original['document_type'],'folio'=>$original['folio']]:null,'existing_draft'=>$draft,'transmission_enabled'=>false]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
    $group->get('/sales/{id:[0-9]+}/dte-preparation',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$sale=(int)$args['id'];$db=db();
        $s=dteOne($db,'SELECT s.id,s.status,s.total_clp,s.created_at,s.payment_method,s.client_name_snapshot,s.client_rut_snapshot,c.id AS credit_account_id FROM sales s LEFT JOIN credit_accounts c ON c.business_id=s.business_id AND c.sale_id=s.id WHERE s.business_id=? AND s.id=?',[$biz,$sale]);
        if(!$s)fail('Venta no encontrada.',404);
        $mixed=dteMixedPaymentReview($db,$biz,$s);
        if($mixed&&!$mixed['internal_draft_allowed'])fail('Venta con pagos mixtos: revisión tributaria específica pendiente; consulta el desglose interno de pagos.',409);
        $config=dteConfig($db,$biz);
        if(!dteOriginalReady($db))fail('Instala SQL 052 antes de preparar documentos.',503);
        $original=dteOriginalSummary($db,$biz,$sale);
        $draft=dteOne($db,"SELECT id,document_type FROM dte_documents WHERE business_id=? AND active_sale_id=? AND status='draft'",[$biz,$sale]);
        $card=null;
        if($s['payment_method']==='tarjeta'){
            if(!dteCardPolicyReady($db))fail('Instala SQL 049 y configura pagos con tarjeta.',503);
            $card=dteCardEvidence($db,$biz,$sale);
        }
        return respond($response->withHeader('Cache-Control','no-store'),[
            'sale'=>$s,'config_id'=>$config?(int)$config['id']:null,
            'original'=>$original?['id'=>(int)$original['id'],'document_type'=>(int)$original['document_type'],'folio'=>$original['folio']]:null,
            'draft'=>$draft?['id'=>(int)$draft['id'],'document_type'=>(int)$draft['document_type']]:null,
            'card'=>$card?['document_route'=>$card['document_route'],'document_type'=>(int)$card['document_type'],'external_folio'=>$card['external_folio']??null]:null,
            'emission_attempt'=>dteCommercialAttempt($db,$biz,$sale),
            'guide'=>dteGuideInvoiceState($db,$biz,$sale),
            'emission_registry_ready'=>dteCommercialAttemptsReady($db),
            'production_emission_enabled'=>$mixed?false:dteCommercialEmissionEnabled($biz)
        ]+($mixed?['mixed_review'=>$mixed]:[]));
    });
}
