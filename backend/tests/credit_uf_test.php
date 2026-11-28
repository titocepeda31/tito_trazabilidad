<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/product_price_drafts.php';
require __DIR__.'/../private/commercial_prices.php';
require __DIR__.'/../private/quote_advance_uf.php';
require __DIR__.'/../private/credit_uf.php';
function ck(bool $ok,string $name):void{if(!$ok)throw new RuntimeException($name);}
function reject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Expected rejection');}
$r1=['id'=>1,'rate_on'=>'2026-11-26','clp_per_uf'=>'40000.00'];$r2=['id'=>2,'rate_on'=>'2026-11-27','clp_per_uf'=>'41000.00'];$r3=['id'=>3,'rate_on'=>'2026-11-28','clp_per_uf'=>'42000.00'];
$p1=['date'=>$r1['rate_on'],'amount_clp'=>800000,'rate'=>$r1];$p2=['date'=>$r2['rate_on'],'amount_clp'=>410000,'rate'=>$r2];$p3=['date'=>$r3['rate_on'],'amount_clp'=>2940000,'rate'=>$r3];
$f=fn($p)=>creditUFProject('100.000000',$p,$r3,4000000,'2026-11-26');
$v=$f([$p1,$p2]);ck($v['paid_uf']==='30.000000'&&$v['remaining_uf']==='70.000000','UF amortizadas');
ck($v['remaining_clp_today']===2940000&&$v['received_clp']===1210000&&$v['projected_total_clp']===4150000,'Historial y proyección');
ck($v['difference_from_origin_clp']===150000,'Diferencia informativa');
$v=$f([$p1,$p2,$p3]);ck($v['remaining_uf']==='0.000000'&&$v['remaining_clp_today']===0,'Cierre exacto');
ck($v['payments'][0]['amount_clp']===800000&&$v['payments'][0]['clp_per_uf']==='40000.00','Historial inmutable');
reject(fn()=>$f([$p2,$p1]));
reject(fn()=>$f([$p1,$p2,array_replace($p3,['amount_clp'=>2940001])]));
reject(fn()=>$f([$p1,$p2,$p3,$p3]));
reject(fn()=>$f([array_replace($p1,['date'=>'2026-11-25'])]));
ck($f([])['remaining_clp_today']===4200000,'Sin pagos');
echo "Credit UF simulation: 10 cases OK\n";
