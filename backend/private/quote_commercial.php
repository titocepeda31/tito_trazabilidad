<?php
declare(strict_types=1);
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Routing\RouteCollectorProxy;

function quoteCommercialTable(PDO $db):bool{
    $s=$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='quote_commercial_versions'");
    $ok=(int)$s->fetchColumn()===1;$s->closeCursor();return $ok;
}
function quoteCommercialReady(PDO $db):bool{
    if(!quoteCommercialTable($db)||!titoCommercialReady($db))return false;
    $s=$db->query("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND TRIGGER_NAME IN ('tito_uf_catalog_block_quote_item','tito_uf_quote_require_snapshot','tito_uf_quote_block_settlement','tito_uf_quote_require_sale_snapshot')");
    $names=$s->fetchAll(PDO::FETCH_COLUMN);$s->closeCursor();
    return !in_array('tito_uf_catalog_block_quote_item',$names,true)&&in_array('tito_uf_quote_require_snapshot',$names,true)&&(in_array('tito_uf_quote_block_settlement',$names,true)||in_array('tito_uf_quote_require_sale_snapshot',$names,true));
}
function quoteCommercialCurrent(PDO $db,int $biz,int $qid):?array{
    if(!quoteCommercialTable($db))return null;
    $v=dteOne($db,'SELECT id,revision,snapshot_json FROM quote_commercial_versions WHERE business_id=? AND quote_id=? ORDER BY id DESC LIMIT 1',[$biz,$qid]);
    return $v?json_decode($v['snapshot_json'],true,64,JSON_THROW_ON_ERROR)+['version_id'=>(int)$v['id'],'revision'=>(int)$v['revision']]:null;
}
function quoteCommercialBlockSettlement(PDO $db,int $biz,int $qid):void{
    if(quoteCommercialCurrent($db,$biz,$qid))fail('Los anticipos y reservas de cotizaciones CLP/UF aún no están habilitados.',409);
}
function quoteCommercialLegacyGuard(PDO $db,int $biz,int $pid):void{
    $v=titoCommercialLatest($db,$biz,$pid);
    if(($v['price_unit']??'CLP')==='UF')fail('Este producto requiere una cotización comercial CLP/UF.',409);
}
function quoteCommercialCompute(PDO $db,int $biz,array $items,string $unit,string $day):array{
    if(!quoteCommercialReady($db))fail('Instala SQL 041 antes de cotizar en UF.',503);
    titoCommercialAllowed($db,$biz,$unit);
    // Esta fase fija el valor de referencia del día de preparación. No usa tasa futura ni otra fecha.
    if($day!==quoteToday())fail('La fecha de referencia cambió. Vuelve a revisar los precios de hoy.',409);
    $rate=titoCurrencyRate($db,$biz,$day);if(!$rate)fail('Sin UF registrada para hoy. Sincroniza CLP y UF antes de cotizar.',409);
    $r=(string)$rate['clp_per_uf'];
    if(!array_is_list($items)||count($items)<1||count($items)>50)fail('Ingresa entre 1 y 50 productos.',422);
    $wanted=[];foreach($items as $i){
        if(!is_array($i)||array_diff(array_keys($i),['product_id','quantity','unit_price_clp','discount_reason']))fail('Línea comercial inválida.',422);
        if(($i['unit_price_clp']??null)!==null||($i['discount_reason']??null)!==null)fail('Los descuentos en cotizaciones mixtas aún no están habilitados.',422);
        $pid=originId($i['product_id']??null,'product_id');if(!$pid||isset($wanted[$pid]))fail('Producto inválido o repetido.',422);$wanted[$pid]=$i;
    }
    ksort($wanted,SORT_NUMERIC);
    $st=$db->prepare('SELECT id,name,price_clp,sale_unit FROM products WHERE business_id=? AND id=? AND is_active=1 FOR UPDATE');
    $lines=[];$totalClp=0;$totalUf=0;
    foreach($wanted as $pid=>$i){
        $st->execute([$biz,$pid]);$p=$st->fetch();$st->closeCursor();if(!$p)fail('Producto no disponible.',409);
        $q=decimalQuantity($i['quantity']??null,false,measureFraction($p['sale_unit']));if((float)$q<=0)fail('Cantidad inválida.',422);
        $v=titoCommercialLatest($db,$biz,$pid);
        if($v&&$v['price_unit']==='CLP'&&(int)$v['reference_clp']!==(int)$p['price_clp'])$v=null;
        $originalUnit=$v['price_unit']??'CLP';$final=$originalUnit==='UF'?(string)$v['final_amount']:(string)(int)$p['price_clp'];
        $conv=titoCommercialAmount($originalUnit,$final,$r);$qm=titoCurrencyScaled($q,3,10);
        $subClp=titoCommercialSubtotal($conv['clp'],$qm,1000000000000);
        $subUf=titoCommercialSubtotal((int)str_replace('.','',$conv['uf']),$qm,PHP_INT_MAX);
        if($totalClp>1000000000000-$subClp||$totalUf>PHP_INT_MAX-$subUf)fail('Total demasiado grande.',422);
        $totalClp+=$subClp;$totalUf+=$subUf;
        $lines[]=['product_id'=>$pid,'product_name_snapshot'=>$p['name'],'sale_unit'=>$p['sale_unit'],'quantity'=>$q,'original_unit'=>$originalUnit,'original_final_amount'=>$final,'price_version_id'=>$v?(int)$v['id']:null,'unit_price_clp'=>$conv['clp'],'unit_price_uf'=>$conv['uf'],'subtotal_clp'=>$subClp,'subtotal_uf'=>titoDraftDecimal($subUf,6)];
    }
    return ['operation_unit'=>$unit,'reference_date'=>$day,'uf_rate_id'=>(int)$rate['id'],'clp_per_uf'=>$r,'total_clp'=>$totalClp,'total_uf'=>titoDraftDecimal($totalUf,6),'lines'=>$lines,'settlement_enabled'=>false];
}
function quoteCommercialHash(array $v):string{return hash('sha256',json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));}
function quoteCommercialDiscounted(array $v,array $discounts):array{
    if(!$discounts)return $v;
    $computed=directCommercialFinalize($v,$discounts);
    $v['lines']=$computed['lines'];$v['total_clp']=$computed['total_clp'];$v['total_uf']=$computed['total_uf'];
    $v['list_total_clp']=$computed['list_total_clp'];$v['discount_total_clp']=$computed['discount_total_clp'];
    return $v;
}
function quoteCommercialValidate(PDO $db,int $biz,array $items,mixed $raw,array $actor):array{
    if(!is_array($raw)||array_diff(array_keys($raw),['operation_unit','reference_date','expected','discounts'])||!is_string($raw['operation_unit']??null)||!is_string($raw['reference_date']??null)||!is_string($raw['expected']??null))fail('Revisa la cotización comercial antes de guardar.',422);
    $v=quoteCommercialDiscounted(quoteCommercialCompute($db,$biz,$items,$raw['operation_unit'],$raw['reference_date']),directCommercialDiscounts($raw['discounts']??[],$actor));
    if(!hash_equals(quoteCommercialHash($v),$raw['expected']))fail('Cambió la tasa o los precios. Revisa nuevamente la cotización.',409);
    return $v;
}
function quoteCommercialStore(PDO $db,int $biz,int $qid,int $rev,int $uid,array $v):void{
    $s=$db->prepare('INSERT INTO quote_commercial_versions(business_id,quote_id,revision,operation_unit,reference_date,uf_rate_id,clp_per_uf,total_clp,total_uf,snapshot_json,actor_id) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
    $s->execute([$biz,$qid,$rev,$v['operation_unit'],$v['reference_date'],$v['uf_rate_id'],$v['clp_per_uf'],$v['total_clp'],$v['total_uf'],json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$uid]);
}
function quoteCommercialLegacyRows(array $v):array{
    $rows=[];foreach($v['lines'] as $i)$rows[]=['product_id'=>$i['product_id'],'product_name_snapshot'=>$i['product_name_snapshot'],'sale_unit'=>$i['sale_unit'],'quantity'=>$i['quantity'],'list_price_clp'=>$i['list_price_clp']??$i['unit_price_clp'],'unit_price_clp'=>$i['unit_price_clp'],'discount_reason'=>$i['discount_reason']??null,'subtotal_clp'=>$i['subtotal_clp']];
    return $rows;
}
function quoteCommercialList(PDO $db,int $biz,array $rows):array{
    if(!$rows||!quoteCommercialTable($db))return $rows;
    $ids=array_map(static fn($q)=>(int)$q['id'],$rows);
    $s=$db->prepare('SELECT v.quote_id,v.operation_unit,v.total_uf,v.reference_date FROM quote_commercial_versions v JOIN (SELECT quote_id,MAX(id) id FROM quote_commercial_versions WHERE business_id=? AND quote_id IN ('.implode(',',array_fill(0,count($ids),'?')).') GROUP BY quote_id) latest ON latest.id=v.id WHERE v.business_id=?');
    $s->execute([$biz,...$ids,$biz]);$by=[];foreach($s->fetchAll() as $v)$by[(int)$v['quote_id']]=$v;$s->closeCursor();
    foreach($rows as &$q)$q['commercial']=$by[(int)$q['id']]??null;unset($q);return $rows;
}
function registerQuoteCommercialRoutes(RouteCollectorProxy $group):void{
    $group->post('/quotes/commercial-preview',static function(Request $request,Response $response):Response{
        $a=quoteCreationActor($request);$biz=(int)$a['business_id'];$b=requestBody($request);
        if(!is_array($b['items']??null)||!is_string($b['operation_unit']??null))fail('Cotización comercial inválida.',422);
        $db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);
            $v=quoteCommercialDiscounted(quoteCommercialCompute($db,$biz,$b['items'],$b['operation_unit'],quoteToday()),directCommercialDiscounts($b['discounts']??[],$a));
            $db->rollBack();return respond($response,['commercial'=>$v,'expected'=>quoteCommercialHash($v)]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
