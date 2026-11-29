<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/dte_tax.php';
require __DIR__.'/../private/dte_credit_notes.php';
function ncCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Propuesta NC incorrecta');}
function ncReject(callable $fn):void{$ok=false;try{$fn();}catch(HttpError $e){$ok=true;}ncCheck($ok);}
$o=['declared'=>['document_type'=>33,'folio'=>10,'issue_on'=>'2026-11-28','issuer_rut'=>'11111111-1','recipient_rut'=>'22222222-2','net_clp'=>1000000,'vat_clp'=>190000,'exempt_clp'=>0,'total_clp'=>1190000],'lines'=>[['sale_item_id'=>1,'product_id'=>2,'product_name'=>'Freidora','sku'=>'A','quantity'=>'2.000','treatment'=>'vat19','tax_detail'=>['net_clp'=>1000000,'vat_clp'=>190000,'exempt_clp'=>0,'non_taxable_clp'=>0,'total_clp'=>1190000]]]];
$s=['source_kind'=>'customer_return','source_id'=>4,'reason'=>'Devolución','created_at'=>'2026-11-28','amount_clp'=>595000,'lines'=>[['sale_item_id'=>1,'product_id'=>2,'quantity'=>'1.000','amount_clp'=>595000,'restocked'=>1]]];
$p=dteNcBuild($o,$s,[]);ncCheck($p['reference_code']===3&&$p['totals']['vat_clp']===95000&&$p['remaining_after_proposals_clp']===595000&&!$p['emission_enabled']);
$s['source_id']=5;$p2=dteNcBuild($o,$s,[$p]);ncCheck($p2['reference_code']===3&&$p2['remaining_after_proposals_clp']===0);
ncReject(fn()=>dteNcBuild($o,$s,[$p,$p2]));
$full=$s;$full['amount_clp']=1190000;$full['lines'][0]['quantity']='2.000';$full['lines'][0]['amount_clp']=1190000;
ncCheck(dteNcBuild($o,$full,[])['reference_code']===1);
ncReject(fn()=>dteNcBuild($o,$full,[$p]));
ncReject(fn()=>dteNcShare(10,1,3));
ncCheck(dteNcShare(1000000000000,10000000000000,10000000000000)===1000000000000);
echo "OK: propuestas NC\n";
