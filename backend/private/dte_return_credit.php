<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function registerDteReturnCreditRoutes(RouteCollectorProxy $group):void{
    $group->get('/dte/return-credit/{kind:customer_return|credit_adjustment}/{id:[0-9]+}',static function(Request $request,Response $response,array $args):Response{
        $u=adminOnly($request);$biz=(int)$u['business_id'];$id=(int)$args['id'];$kind=$args['kind'];$db=db();
        if(!dteNcReady($db)||!dteNcDiscardReady($db)||!dteExternalNcReady($db)||!dteVerificationReady($db))fail('Instala SQL 052–056 antes de preparar notas de crédito.',503);
        if($kind==='customer_return'){
            $source=dteOne($db,"SELECT id,sale_id,amount_clp,reason,resolution,refund_status FROM customer_returns WHERE business_id=? AND id=?",[$biz,$id]);
            $eligible=$source&&$source['resolution']==='refund'&&(int)$source['amount_clp']>0;
        }else{
            $source=dteOne($db,"SELECT a.id,c.sale_id,a.amount_clp,a.reason,a.kind FROM credit_adjustments a JOIN credit_accounts c ON c.business_id=a.business_id AND c.id=a.account_id WHERE a.business_id=? AND a.id=?",[$biz,$id]);
            $eligible=$source&&in_array($source['kind'],['return','void'],true)&&(int)$source['amount_clp']>0;
        }
        if(!$source)fail('Operación comercial no encontrada.',404);
        $sale=(int)$source['sale_id'];$original=dteOriginalSummary($db,$biz,$sale);
        $attempt=function_exists('dteCommercialAttempt')?dteCommercialAttempt($db,$biz,$sale):null;
        $testOriginal=null;$testNote=null;
        if($kind==='customer_return'&&$eligible&&!$original&&!$attempt&&dteSaleTestReady($db)){
            foreach(dteSaleTestRows($db,$biz,$sale) as $row){
                if(in_array((int)$row['document_type'],[33,39],true))$testOriginal=$row;
                elseif((int)$row['document_type']===61){
                    $saved=dteSaleTestAttempt($db,$biz,(int)$row['id']);
                    $snap=json_decode($saved['snapshot_json'],true,64,JSON_THROW_ON_ERROR);
                    $testNote=$row+['matches_return'=>($snap['source_kind']??null)==='customer_return'&&(int)($snap['source_id']??0)===$id];
                }
            }
        }
        return respond($response->withHeader('Cache-Control','no-store'),[
            'source_kind'=>$kind,'source_id'=>$id,'source'=>$source,'sale_id'=>$sale,'eligible'=>(bool)$eligible,
            'original'=>$original?['id'=>(int)$original['id'],'document_type'=>(int)$original['document_type'],'folio'=>$original['folio'],'issue_on'=>$original['issue_on']]:null,
            'attempt'=>$attempt?['status'=>$attempt['status'],'folio'=>$attempt['folio']]:null,
            'test_original'=>$testOriginal,'test_note'=>$testNote,'test_enabled'=>dteSaleTestEnabled($biz),
            'production_emission_enabled'=>false
        ]);
    });
}
