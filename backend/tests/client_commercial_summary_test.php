<?php
declare(strict_types=1);
require __DIR__.'/../private/client_commercial_summary.php';
function checkSummary(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
$empty=clientCommercialSummaryMetrics([],[],null);
checkSummary($empty['profile']==='no_activity'&&$empty['conversion_pct']===null&&$empty['documents']===null,'Empty client and missing registry');
$q=[['effective_status'=>'draft','quantity'=>2,'with_sale'=>0],['effective_status'=>'expired','quantity'=>3,'with_sale'=>0],['effective_status'=>'converted','quantity'=>1,'with_sale'=>1],['effective_status'=>'partial_closed','quantity'=>1,'with_sale'=>1],['effective_status'=>'accepted','quantity'=>1,'with_sale'=>0]];
$r=clientCommercialSummaryMetrics($q,['completed'=>4,'voided'=>1,'gross_clp'=>350000,'last_sale_at'=>'2026-12-14'],['invoices'=>1,'receipts'=>2,'without_original'=>1,'external_declared'=>1]);
checkSummary($r['quotes_total']===8&&$r['non_draft_quotes']===6&&$r['quotes_with_sale']===2&&$r['conversion_pct']===33.3,'Count converted quotes once, exclude draft denominator');
checkSummary($r['profile']==='buyer'&&$r['sales_completed']===4&&$r['sales_voided']===1&&$r['sales_gross_clp']===350000,'Sales metrics');
checkSummary($r['documents']['invoices']===1&&$r['documents']['receipts']===2&&$r['documents']['without_original']===1,'Document types');
$r=clientCommercialSummaryMetrics([['effective_status'=>'draft','quantity'=>1,'with_sale'=>0]],[],null);
checkSummary($r['profile']==='quote_only'&&$r['conversion_pct']===null,'Only quotes');
checkSummary(substr_count(clientCommercialSaleScope(),'?')===4,'Scope parameter contract');
echo "Client commercial summary tests passed\n";
