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
// Los puntos base permiten porcentajes con dos decimales, sin operaciones flotantes.
function directCommercialDiscounts(mixed $raw,array $actor,bool $proposal=false):array{
    if(!is_array($raw)||!array_is_list($raw)||count($raw)>50)fail('Descuentos comerciales inválidos.',422);
    if($raw&&($actor['role']??'')!=='admin'&&!($proposal&&($actor['role']??'')==='cashier'))fail('El descuento comercial requiere autorización.',403);
    $out=[];
    foreach($raw as $d){
        if(!is_array($d)||array_diff(array_keys($d),['product_id','basis_points','reason']))fail('Descuento comercial inválido.',422);
        $pid=originId($d['product_id']??null,'product_id');$bps=$d['basis_points']??null;$reason=$d['reason']??null;
        if(!$pid||isset($out[$pid])||!is_int($bps)||$bps<1||$bps>9999||!is_string($reason)||trim($reason)===''||mb_strlen(trim($reason))>120)fail('Indica producto, descuento entre 0,01 y 99,99% y motivo.',422);
        $out[$pid]=['basis_points'=>$bps,'reason'=>trim($reason)];
    }
    return $out;
}
function directCommercialDiscountedAmount(int $amount,int $bps):int{
    // Descomposición para no desbordar enteros al multiplicar importes UF.
    $factor=10000-$bps;
    return intdiv($amount,10000)*$factor+titoCommercialRound(($amount%10000)*$factor,10000);
}
function directCommercialCompute(PDO $db,int $biz,array $items,string $unit,array $discounts=[]):array{
    if(!directCommercialReady($db))fail('Instala SQL 043 y 043b antes de vender en UF.',503);
    if(!array_is_list($items)||count($items)<1||count($items)>50)fail('Ingresa entre 1 y 50 productos.',422);
    $input=[];foreach($items as $i){
        if(!is_array($i)||array_diff(array_keys($i),['product_id','quantity']))fail('Línea comercial inválida.',422);
        $input[]=$i;
    }
    $v=quoteCommercialCompute($db,$biz,$input,$unit,quoteToday());
    return directCommercialFinalize($v,$discounts);
}
function directCommercialFinalize(array $v,array $discounts=[]):array{
    $unit=$v['operation_unit'];$lines=$v['lines'];$total=0;
    foreach($lines as &$l){
        // En UF se fija la unidad comercial a seis decimales y se liquida al peso.
        if($unit==='UF'){
            $l['unit_price_clp']=titoDraftUFReference((string)$l['unit_price_uf'],(string)$v['clp_per_uf']);
            $l['subtotal_clp']=titoCommercialSubtotal($l['unit_price_clp'],titoCurrencyScaled((string)$l['quantity'],3,10),1000000000000);
        }
        $pid=(int)$l['product_id'];
        if(isset($discounts[$pid])){
            $d=$discounts[$pid];unset($discounts[$pid]);$bps=$d['basis_points'];
            $listClp=$l['unit_price_clp'];$listUf=$l['unit_price_uf'];
            $listSub=$l['subtotal_clp'];
            if($unit==='UF'){
                $micros=titoCurrencyScaled((string)$listUf,6,10);
                $next=directCommercialDiscountedAmount($micros,$bps);
                if($next<=0||$next>=$micros)fail('El descuento no produce un importe UF positivo inferior al precio de lista.',422);
                $l['unit_price_uf']=titoDraftDecimal($next,6);
                $l['unit_price_clp']=titoDraftUFReference($l['unit_price_uf'],(string)$v['clp_per_uf']);
            }else{
                $l['unit_price_clp']=directCommercialDiscountedAmount($listClp,$bps);
                $l['unit_price_uf']=titoCommercialAmount('CLP',(string)$l['unit_price_clp'],(string)$v['clp_per_uf'])['uf'];
            }
            if($l['unit_price_clp']<=0||$l['unit_price_clp']>=$listClp)fail('El descuento debe reducir el precio efectivo al menos un peso, sin dejarlo en cero.',422);
            $qty=titoCurrencyScaled((string)$l['quantity'],3,10);
            $l['subtotal_clp']=titoCommercialSubtotal($l['unit_price_clp'],$qty,1000000000000);
            $l['subtotal_uf']=titoDraftDecimal(titoCommercialSubtotal(titoCurrencyScaled((string)$l['unit_price_uf'],6,10),$qty,PHP_INT_MAX),6);
            if($l['subtotal_clp']>=$listSub)fail('El descuento no reduce el subtotal efectivo.',422);
            $l+=['list_price_clp'=>$listClp,'list_price_uf'=>$listUf,'list_subtotal_clp'=>$listSub,'discount_basis_points'=>$bps,'discount_reason'=>$d['reason']];
        }
        if($total>1000000000000-$l['subtotal_clp'])fail('Venta demasiado grande.',422);
        $total+=$l['subtotal_clp'];
    }unset($l);
    if($discounts)fail('Descuento de un producto que no está en el carrito.',422);
    $out=['source'=>'direct','operation_unit'=>$unit,'settlement_date'=>$v['reference_date'],'uf_rate_id'=>$v['uf_rate_id'],'clp_per_uf'=>$v['clp_per_uf'],'total_uf'=>$v['total_uf'],'total_clp'=>$total,'lines'=>$lines];
    $hasDiscount=false;foreach($lines as $l)if(isset($l['discount_basis_points']))$hasDiscount=true;
    if(!$hasDiscount)return $out;
    $listTotal=0;$ufTotal=0;
    foreach($lines as $l){
        $list=$l['list_subtotal_clp']??$l['subtotal_clp'];
        if($listTotal>1000000000000-$list)fail('Total de lista demasiado grande.',422);
        $listTotal+=$list;
        $u=(int)str_replace('.','',(string)$l['subtotal_uf']);
        if($u<0||$ufTotal>PHP_INT_MAX-$u)fail('Total UF demasiado grande.',422);
        $ufTotal+=$u;
    }
    if($hasDiscount){$out['total_uf']=titoDraftDecimal($ufTotal,6);$out['list_total_clp']=$listTotal;$out['discount_total_clp']=$listTotal-$total;}
    return $out;
}
function directCommercialStore(PDO $db,int $biz,int $sid,int $uid,array $v):void{
    $s=$db->prepare('INSERT INTO sale_commercial_snapshots(business_id,sale_id,quote_id,quote_version_id,operation_unit,settlement_date,uf_rate_id,clp_per_uf,total_clp,agreed_total_uf,snapshot_json,actor_id) VALUES(?,?,NULL,NULL,?,?,?,?,?,?,?,?)');
    $s->execute([$biz,$sid,$v['operation_unit'],$v['settlement_date'],$v['uf_rate_id'],$v['clp_per_uf'],$v['total_clp'],$v['total_uf'],json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),$uid]);
}
function registerDirectCommercialRoutes(RouteCollectorProxy $group):void{
    $group->get('/sales/commercial-settings',static function(Request $request,Response $response):Response{
        $a=$request->getAttribute('currentUser');$biz=(int)$a['business_id'];$db=db();
        return respond($response,['enabled'=>directCommercialReady($db),'settings'=>titoCurrencySettings($db,$biz),'commercial_discount_allowed'=>in_array($a['role']??'',['admin','cashier'],true),'indexed_credit_enabled'=>creditUFOperationalEnabled($db)]);
    });
    $group->post('/sales/commercial-preview',static function(Request $request,Response $response):Response{
        $a=$request->getAttribute('currentUser');$biz=(int)$a['business_id'];$b=requestBody($request);
        if(!is_string($b['operation_unit']??null)||!is_array($b['items']??null)||array_diff(array_keys($b),['operation_unit','items','discounts']))fail('Solicitud comercial inválida.',422);
        $db=db();$db->beginTransaction();try{
            originLockCompany($db,$biz);$v=directCommercialCompute($db,$biz,$b['items'],$b['operation_unit'],directCommercialDiscounts($b['discounts']??[],$a,true));
            $db->rollBack();return respond($response,['commercial'=>$v,'expected'=>quoteCommercialHash($v)]);
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    });
}
