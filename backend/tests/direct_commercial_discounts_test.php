<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/origin_catalog.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/product_price_drafts.php';
require __DIR__.'/../private/commercial_prices.php';
require __DIR__.'/../private/direct_commercial_sales.php';
function discountCheck(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
function discountReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Expected rejection');}
$v=['operation_unit'=>'UF','reference_date'=>'2026-11-28','uf_rate_id'=>1,'clp_per_uf'=>'41426.11','total_uf'=>'15.000000','lines'=>[
 ['product_id'=>1,'quantity'=>'1.000','original_unit'=>'UF','original_final_amount'=>'15.000000','unit_price_uf'=>'15.000000','unit_price_clp'=>621392,'subtotal_clp'=>621392,'subtotal_uf'=>'15.000000']
]];
$d=directCommercialDiscounts([['product_id'=>1,'basis_points'=>1000,'reason'=>'Promoción']],['role'=>'admin']);
$r=directCommercialFinalize($v,$d);
discountCheck($r['total_uf']==='13.500000'&&$r['total_clp']===559252,'UF 10%');
discountCheck($r['list_total_clp']===621392&&$r['discount_total_clp']===62140,'Auditoría de rebaja');
discountCheck($r['lines'][0]['original_final_amount']==='15.000000'&&$r['lines'][0]['discount_reason']==='Promoción','Original y motivo');
$v['operation_unit']='CLP';$r=directCommercialFinalize($v,$d);
discountCheck($r['total_clp']===559253,'CLP 10%');
discountCheck(directCommercialFinalize($v)['total_clp']===621392,'Sin rebaja');
discountReject(fn()=>directCommercialDiscounts([['product_id'=>1,'basis_points'=>1000,'reason'=>'Promoción']],['role'=>'cashier']));
discountReject(fn()=>directCommercialDiscounts([['product_id'=>1,'basis_points'=>10000,'reason'=>'Promoción']],['role'=>'admin']));
discountReject(fn()=>directCommercialDiscounts([['product_id'=>1,'basis_points'=>1000,'reason'=>'']],['role'=>'admin']));
discountReject(fn()=>directCommercialFinalize($v,[2=>['basis_points'=>1000,'reason'=>'Otro']]));
echo "Commercial discount tests OK\n";
