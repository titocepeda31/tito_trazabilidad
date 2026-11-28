<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function quoteSaleCommercialTable(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sale_commercial_snapshots'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function quoteSaleCommercialReady(PDO $db):bool{
    if(!quoteSaleCommercialTable($db)||!quoteCommercialReady($db))return false;
    $s=$db->query("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME IN ('tito_uf_catalog_block_sale_item','tito_uf_quote_block_settlement','tito_uf_sale_require_snapshot','tito_uf_quote_require_sale_snapshot','tito_uf_sale_require_commercial_snapshot')");
    $names=$s->fetchAll(PDO::FETCH_COLUMN);$s->closeCursor();
    return (in_array('tito_uf_sale_require_snapshot',$names,true)||in_array('tito_uf_sale_require_commercial_snapshot',$names,true))&&in_array('tito_uf_quote_require_sale_snapshot',$names,true)&&!in_array('tito_uf_catalog_block_sale_item',$names,true)&&!in_array('tito_uf_quote_block_settlement',$names,true);
}
function quoteSaleCommercialCalculate(array $v,string $day,?array $rate):array{
    $unit=$v['operation_unit'];if(!in_array($unit,['CLP','UF'],true))fail('Unidad histórica inválida.',409);
    if($unit==='UF'&&!$rate)fail('No existe UF registrada para hoy. Sincroniza CLP y UF antes de vender.',409);
    $lines=[];$total=0;
    foreach($v['lines'] as $line){
        $price=$unit==='CLP'?integerPrice((int)$line['unit_price_clp']):titoDraftUFReference((string)$line['unit_price_uf'],(string)$rate['clp_per_uf']);
        $qty=titoCurrencyScaled((string)$line['quantity'],3,10);
        $sub=$unit==='CLP'?(int)$line['subtotal_clp']:titoCommercialSubtotal($price,$qty,1000000000000);
        if($sub<0||$total>1000000000000-$sub)fail('Total demasiado grande.',422);
        $total+=$sub;
        $lines[]=['product_id'=>(int)$line['product_id'],'quantity'=>$line['quantity'],'sale_unit'=>$line['sale_unit'],'agreed_unit_uf'=>$line['unit_price_uf'],'agreed_subtotal_uf'=>$line['subtotal_uf'],'quoted_unit_clp'=>(int)$line['unit_price_clp'],'quoted_subtotal_clp'=>(int)$line['subtotal_clp'],'unit_price_clp'=>$price,'subtotal_clp'=>$sub];
        if(isset($line['discount_basis_points'])){
            $list=$unit==='CLP'?(int)$line['list_price_clp']:titoDraftUFReference((string)$line['list_price_uf'],(string)$rate['clp_per_uf']);
            if($list<$price)fail('Precio de lista histórico inconsistente.',409);
            $last=count($lines)-1;
            $lines[$last]+=['quoted_list_price_clp'=>(int)$line['list_price_clp'],'list_price_clp'=>$list,'list_price_uf'=>$line['list_price_uf'],'discount_basis_points'=>$line['discount_basis_points'],'discount_reason'=>$line['discount_reason']];
        }
    }
    if(!$lines||($unit==='CLP'&&$total!==(int)$v['total_clp']))fail('Importes históricos inconsistentes.',409);
    return ['quote_version_id'=>(int)$v['version_id'],'operation_unit'=>$unit,'settlement_date'=>$day,'uf_rate_id'=>$rate?(int)$rate['id']:null,'clp_per_uf'=>$rate?(string)$rate['clp_per_uf']:null,'quoted_total_clp'=>(int)$v['total_clp'],'quoted_total_uf'=>$v['total_uf'],'total_clp'=>$total,'lines'=>$lines];
}
function quoteSaleCommercialPreview(PDO $db,int $biz,array $q,array $v):array{
    if(!quoteSaleCommercialReady($db))fail('Instala completamente el SQL 042.',503);
    if($q['status']!=='accepted'||$q['valid_until']<quoteToday())fail('Se requiere cotización aceptada y vigente.',409);
    if($q['client_id']===null)fail('Selecciona un cliente registrado.',422);
    $cash=quoteAdvanceSummary($db,$biz,(int)$q['id']);$advance=$cash['available_clp'];
    $day=quoteToday();
    // No se requiere tasa diaria para una obligación fija en CLP.
    $rate=$v['operation_unit']==='UF'?titoCurrencyRate($db,$biz,$day):null;
    $result=quoteSaleCommercialCalculate($v,$day,$rate);
    $result['quote_id']=(int)$q['id'];$result['quote_revision']=(int)$q['revision'];
    if($advance>0){
        if($v['operation_unit']==='UF'){
            $book=quoteAdvanceUFBook($db,$biz,(int)$q['id'],$v,$cash);
            $result['uf_advance_review']=quoteAdvanceUFSettlementReview($book,$result['total_clp']);
        }else{if($advance>$result['total_clp'])fail('El anticipo supera el total de venta. Devuelve el excedente antes de liquidar.',409);$result['advance_available_clp']=$advance;$result['balance_after_advance_clp']=$result['total_clp']-$advance;}
    }
    return $result;
}
function quoteSaleCommercialRows(array $items,array $settlement):array{
    $by=[];foreach($settlement['lines'] as $l)$by[$l['product_id']]=$l;
    if(count($by)!==count($items))fail('Productos de cotización inconsistentes.',409);
    foreach($items as &$i){
        $l=$by[(int)$i['product_id']]??null;
        if(!$l||$l['sale_unit']!==$i['sale_unit']||(string)$l['quantity']!==(string)$i['quantity']||(int)$i['unit_price_clp']!==$l['quoted_unit_clp']||(int)$i['subtotal_clp']!==$l['quoted_subtotal_clp'])fail('La cotización no coincide con su versión comercial.',409);
        if(isset($l['discount_basis_points'])&&((int)$i['list_price_clp']!==$l['quoted_list_price_clp']||($i['discount_reason']??null)!==$l['discount_reason']))fail('Descuento histórico inconsistente.',409);
        $i['unit_price_clp']=$l['unit_price_clp'];$i['list_price_clp']=$l['list_price_clp']??$l['unit_price_clp'];$i['subtotal_clp']=$l['subtotal_clp'];$i['discount_reason']=$l['discount_reason']??null;
    }unset($i);return $items;
}
function quoteSaleCommercialStore(PDO $db,int $biz,int $sid,int $qid,int $uid,array $v):void{
    $s=$db->prepare('INSERT INTO sale_commercial_snapshots(business_id,sale_id,quote_id,quote_version_id,operation_unit,settlement_date,uf_rate_id,clp_per_uf,total_clp,agreed_total_uf,snapshot_json,actor_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
    $s->execute([$biz,$sid,$qid,$v['quote_version_id'],$v['operation_unit'],$v['settlement_date'],$v['uf_rate_id'],$v['clp_per_uf'],$v['total_clp'],$v['quoted_total_uf'],json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$uid]);
}
function quoteSaleCommercialSaved(PDO $db,int $biz,int $qid):?array{
    if(!quoteSaleCommercialTable($db))return null;
    $v=dteOne($db,'SELECT sale_id,snapshot_json FROM sale_commercial_snapshots WHERE business_id=? AND quote_id=?',[$biz,$qid]);
    return $v?json_decode($v['snapshot_json'],true,64,JSON_THROW_ON_ERROR)+['sale_id'=>(int)$v['sale_id']]:null;
}
function registerQuoteSaleCommercialRoutes(RouteCollectorProxy $group):void{
    $group->get('/quotes/{id:[0-9]+}/settlement-preview',static function(Request $request,Response $response,array $args):Response{
        $a=adminOnly($request);$biz=(int)$a['business_id'];$qid=(int)$args['id'];$db=db();
        $db->beginTransaction();try{
            originLockCompany($db,$biz);$q=quoteLock($db,$biz,$qid);$v=quoteCommercialCurrent($db,$biz,$qid);
            if(!$v)fail('Cotización sin versión comercial.',422);
            $settlement=quoteSaleCommercialPreview($db,$biz,$q,$v);
            $db->rollBack();return respond($response,['settlement'=>$settlement,'expected'=>quoteCommercialHash($settlement)]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
