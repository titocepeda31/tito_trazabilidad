<?php
declare(strict_types=1);
require __DIR__.'/../private/dashboard_profit.php';
function checkProfit(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$line=['quantity'=>2,'subtotal_clp'=>119000,'series_count'=>2,'known_cost_count'=>2,'cost_clp'=>70000];
$original=['net_clp'=>100000,'exempt_clp'=>0,'vat_clp'=>19000,'total_clp'=>119000];
$sale=['total_clp'=>119000,'lines'=>[$line],'original'=>$original];
$r=dashboardProfitSummarize([$sale]);
checkProfit($r['complete']&&$r['gross_profit_clp']===30000&&$r['margin_pct']===30.0,'Utilidad sobre costo neto');
$r=dashboardProfitSummarize([array_replace($sale,['original'=>null])]);
checkProfit(!$r['complete']&&$r['estimated_tax_sales']===1&&$r['gross_profit_clp']===30000,'Estimacion tributaria visible');
$r=dashboardProfitSummarize([$sale,array_replace($sale,['lines'=>[array_replace($line,['known_cost_count'=>1])]]),array_replace($sale,['needs_review'=>true])]);
checkProfit(!$r['complete']&&$r['covered_sales']===1&&$r['missing_cost_sales']===1&&$r['review_sales']===1&&$r['gross_profit_clp']===30000,'Cobertura parcial, sin costos cero');
$r=dashboardProfitSummarize([array_replace($sale,['lines'=>[array_replace($line,['cost_clp'=>150000])]])]);
checkProfit($r['gross_profit_clp']===-50000,'Conserva perdida');
$r=dashboardProfitSummarize([array_replace($sale,['lines'=>[]])]);
checkProfit($r['gross_profit_clp']===null&&$r['covered_sales']===0,'Sin base suficiente no hay resultado');
$r=dashboardProfitSummarize([array_replace($sale,['total_clp'=>100000,'lines'=>[array_replace($line,['subtotal_clp'=>100000])],'original'=>['net_clp'=>0,'exempt_clp'=>100000,'vat_clp'=>0,'total_clp'=>100000]])]);
checkProfit($r['estimated_tax_sales']===0&&$r['gross_profit_clp']===30000,'Exento conciliado');
echo "Dashboard profit tests passed\n";
