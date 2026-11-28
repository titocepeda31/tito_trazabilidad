<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/product_price_drafts.php';
require __DIR__.'/../private/commercial_prices.php';
require __DIR__.'/../private/direct_commercial_sales.php';
function directCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$v=['operation_unit'=>'UF','reference_date'=>'2026-11-28','uf_rate_id'=>1,'clp_per_uf'=>'41426.11','total_uf'=>'15.844878','lines'=>[
 ['product_id'=>1,'quantity'=>'1.000','original_unit'=>'UF','original_final_amount'=>'15.000000','unit_price_uf'=>'15.000000','unit_price_clp'=>621392,'subtotal_clp'=>621392],
 ['product_id'=>2,'quantity'=>'1.000','original_unit'=>'CLP','original_final_amount'=>'35000','unit_price_uf'=>'0.844878','unit_price_clp'=>35000,'subtotal_clp'=>35000]
]];
$r=directCommercialFinalize($v);
directCheck($r['total_clp']===656392&&$r['total_uf']==='15.844878','Carrito mixto UF');
directCheck($r['source']==='direct'&&$r['uf_rate_id']===1&&$r['settlement_date']==='2026-11-28','Snapshot');
$v['operation_unit']='CLP';$r=directCommercialFinalize($v);directCheck($r['total_clp']===656392,'Carrito mixto CLP');
$v['operation_unit']='UF';$v['lines'][0]['quantity']='1.500';$v['lines'][0]['unit_price_uf']='0.100000';$v['lines'][1]['unit_price_uf']='0.000000';$v['total_uf']='0.150000';$r=directCommercialFinalize($v);
directCheck($r['lines'][0]['unit_price_clp']===4143&&$r['lines'][0]['subtotal_clp']===6215&&$r['total_clp']===6215,'Redondeo unitario y cantidad fraccionaria');
echo "Direct commercial tests OK\n";
