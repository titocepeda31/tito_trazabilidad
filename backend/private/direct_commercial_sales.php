<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function directCommercialReady(PDO $db):bool{
    if(!quoteSaleCommercialReady($db))return false;
    $s=$db->query("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME IN ('tito_uf_sale_require_snapshot','tito_uf_sale_require_commercial_snapshot')");
    $names=$s->fetchAll(PDO::FETCH_COLUMN);$s->closeCursor();
    if(!in_array('tito_uf_sale_require_commercial_snapshot',$names,true)||in_array('tito_uf_sale_require_snapshot',$names,true))return false;
    $s=$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_commercial_snapshots' AND COLUMN_NAME IN ('quote_id','quote_version_id') AND IS_NULLABLE='YES'");
    $ok=(int)$s->fetchColumn()===2;$s->closeCursor();return $ok;
}
function directCommercialCompute(PDO $db,int $biz,array $items,string $unit):array{
    if(!directCommercialReady($db))fail('Instala SQL 043 y 043b antes de vender en UF.',503);
    if(!array_is_list($items)||count($items)<1||count($items)>50)fail('Ingresa entre 1 y 50 productos.',422);
    $input=[];foreach($items as $i){
        if(!is_array($i)||array_diff(array_keys($i),['product_id','quantity']))fail('Línea comercial inválida.',422);
        $input[]=$i;
    }
    $v=quoteCommercialCompute($db,$biz,$input,$unit,quoteToday());
    return directCommercialFinalize($v);
}
function directCommercialFinalize(array $v):array{
    $unit=$v['operation_unit'];$lines=$v['lines'];$total=0;
    foreach($lines as &$l){
        // En UF se fija la unidad comercial a seis decimales y se liquida al peso.
        if($unit==='UF'){
            $l['unit_price_clp']=titoDraftUFReference((string)$l['unit_price_uf'],(string)$v['clp_per_uf']);
            $l['subtotal_clp']=titoCommercialSubtotal($l['unit_price_clp'],titoCurrencyScaled((string)$l['quantity'],3,10),1000000000000);
        }
        if($total>1000000000000-$l['subtotal_clp'])fail('Venta demasiado grande.',422);
        $total+=$l['subtotal_clp'];
    }unset($l);
    return ['source'=>'direct','operation_unit'=>$unit,'settlement_date'=>$v['reference_date'],'uf_rate_id'=>$v['uf_rate_id'],'clp_per_uf'=>$v['clp_per_uf'],'total_uf'=>$v['total_uf'],'total_clp'=>$total,'lines'=>$lines];
}
function directCommercialStore(PDO $db,int $biz,int $sid,int $uid,array $v):void{
    $s=$db->prepare('INSERT INTO sale_commercial_snapshots(business_id,sale_id,quote_id,quote_version_id,operation_unit,settlement_date,uf_rate_id,clp_per_uf,total_clp,agreed_total_uf,snapshot_json,actor_id) VALUES(?,?,NULL,NULL,?,?,?,?,?,?,?,?)');
    $s->execute([$biz,$sid,$v['operation_unit'],$v['settlement_date'],$v['uf_rate_id'],$v['clp_per_uf'],$v['total_clp'],$v['total_uf'],json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$uid]);
}
function registerDirectCommercialRoutes(RouteCollectorProxy $group):void{
    $group->get('/sales/commercial-settings',static function(Request $request,Response $response):Response{
        $a=$request->getAttribute('currentUser');$biz=(int)$a['business_id'];$db=db();
        return respond($response,['enabled'=>directCommercialReady($db),'settings'=>titoCurrencySettings($db,$biz)]);
    });
    $group->post('/sales/commercial-preview',static function(Request $request,Response $response):Response{
        $a=$request->getAttribute('currentUser');$biz=(int)$a['business_id'];$b=requestBody($request);
        if(!is_string($b['operation_unit']??null)||!is_array($b['items']??null)||array_diff(array_keys($b),['operation_unit','items']))fail('Solicitud comercial inválida.',422);
        $db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);$v=directCommercialCompute($db,$biz,$b['items'],$b['operation_unit']);
            $db->rollBack();return respond($response,['commercial'=>$v,'expected'=>quoteCommercialHash($v)]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
