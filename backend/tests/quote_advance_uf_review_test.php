<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/product_price_drafts.php';
require __DIR__.'/../private/commercial_prices.php';
require __DIR__.'/../private/quote_advance_uf.php';

function ufReviewCheck(bool $ok,string $name):void{if(!$ok)throw new RuntimeException($name);}
$book=['total_uf'=>'100.000000','paid_uf'=>'30.000000','remaining_uf'=>'70.000000','available_clp'=>1210000,'remaining_clp'=>2940000,'rate'=>['id'=>3,'clp_per_uf'=>'42000.00'],'date'=>'2026-11-28','refundable'=>[
 ['id'=>1,'movement_date'=>'2026-11-26','amount_clp'=>800000,'amount_uf'=>'20.000000','clp_per_uf'=>'40000.00'],
 ['id'=>2,'movement_date'=>'2026-11-27','amount_clp'=>410000,'amount_uf'=>'10.000000','clp_per_uf'=>'41000.00']
]];
$r=quoteAdvanceUFSettlementReview($book,4200000);
ufReviewCheck($r['preview_only']===true,'Solo revisión');
ufReviewCheck($r['effective_total_clp']===4150000&&$r['remaining_clp']===2940000,'Conciliación histórica');
ufReviewCheck($r['difference_clp']===-50000&&$r['paid_clp']===1210000,'Diferencia no es ingreso de caja');
ufReviewCheck($r['receipts'][0]['amount_clp']===800000&&$r['receipts'][1]['clp_per_uf']==='41000.00','Referencias inmutables');
$book['paid_uf']='100.000000';$book['remaining_uf']='0.000000';$book['remaining_clp']=0;$book['available_clp']=4100000;
$r=quoteAdvanceUFSettlementReview($book,4200000);
ufReviewCheck($r['remaining_clp']===0&&$r['effective_total_clp']===4100000,'Pago total anticipado');
echo "UF advance review tests OK\n";
