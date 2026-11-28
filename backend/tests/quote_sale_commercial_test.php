<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/product_price_drafts.php';
require __DIR__.'/../private/commercial_prices.php';
require __DIR__.'/../private/quote_commercial.php';
require __DIR__.'/../private/quote_sale_commercial.php';

function settlementCheck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
function settlementReject(callable $f,string $label):void{
    try{$f();}catch(HttpError $e){return;}throw new RuntimeException($label);
}
$v=['version_id'=>7,'operation_unit'=>'UF','total_clp'=>656392,'total_uf'=>'15.844878','lines'=>[
 ['product_id'=>1,'quantity'=>'1.000','sale_unit'=>'unidad','unit_price_clp'=>621392,'subtotal_clp'=>621392,'unit_price_uf'=>'15.000000','subtotal_uf'=>'15.000000'],
 ['product_id'=>2,'quantity'=>'1.000','sale_unit'=>'unidad','unit_price_clp'=>35000,'subtotal_clp'=>35000,'unit_price_uf'=>'0.844878','subtotal_uf'=>'0.844878']
]];
$r=['id'=>8,'clp_per_uf'=>'41500.00'];
$s=quoteSaleCommercialCalculate($v,'2026-12-01',$r);
settlementCheck($s['total_clp']===657562&&$s['quoted_total_clp']===656392&&$s['quoted_total_uf']==='15.844878','UF conserva importe pactado y convierte cada precio unitario');
settlementCheck($s['uf_rate_id']===8&&$s['settlement_date']==='2026-12-01','Conserva tasa y fecha');
$v['operation_unit']='CLP';
$clp=quoteSaleCommercialCalculate($v,'2026-12-01',null);
settlementCheck($clp['total_clp']===656392&&$clp['uf_rate_id']===null,'CLP fijo sin tasa diaria');
$v['operation_unit']='UF';
settlementReject(fn()=>quoteSaleCommercialCalculate($v,'2026-12-01',null),'UF sin tasa debe rechazarse');
$other=quoteSaleCommercialCalculate($v,'2026-12-01',['id'=>9,'clp_per_uf'=>'41501.00']);
settlementCheck(quoteCommercialHash($other)!==quoteCommercialHash($s),'Cambio de tasa invalida confirmación');
$rows=array_map(static fn($x)=>['product_id'=>$x['product_id'],'sale_unit'=>$x['sale_unit'],'quantity'=>$x['quantity'],'unit_price_clp'=>$x['unit_price_clp'],'subtotal_clp'=>$x['subtotal_clp'],'list_price_clp'=>$x['unit_price_clp'],'discount_reason'=>null],$v['lines']);
$settled=quoteSaleCommercialRows($rows,$s);
settlementCheck($settled[0]['unit_price_clp']===622500&&$settled[1]['unit_price_clp']===35062&&$rows[0]['unit_price_clp']===621392,'No reescribe cotización histórica');
$rows[0]['quantity']='2.000';
settlementReject(fn()=>quoteSaleCommercialRows($rows,$s),'Rechaza cantidades alteradas');
echo "Quote settlement tests OK\n";
