<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/dte_originals.php';
function originalCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Original no concilia.');}
function originalReject(callable $fn):void{$ok=false;try{$fn();}catch(HttpError $e){$ok=true;}originalCheck($ok);}
$tax=['net_clp'=>1000,'vat_clp'=>190,'exempt_clp'=>0,'non_taxable_clp'=>0,'total_clp'=>1190];
$s=['document_type'=>33,'sale_id'=>1,'issuer'=>['rut'=>'76430498-5'],'recipient'=>['rut'=>'11111111-1'],'payment'=>[],'commercial_total_clp'=>1190,'lines'=>[['sale_item_id'=>10,'product_id'=>2,'product_name'=>'Equipo','sku'=>'A','quantity'=>'1.000','unit_price_clp'=>1190,'subtotal_clp'=>1190,'serial_numbers'=>[]]]];
$r=['document_type'=>33,'sale_on'=>'2026-11-28','calculation'=>['status'=>'reconciled','issues'=>[],'net_clp'=>1000,'exempt_clp'=>0,'vat_clp'=>190,'total_clp'=>1190,'commercial_total_clp'=>1190],'line_calculation'=>['complete'=>true,'issues'=>[]],'lines'=>[['sale_item_id'=>10,'product_id'=>2,'quantity'=>'1.000','commercial_clp'=>1190,'treatment'=>'vat19','policy_id'=>3,'tax_detail'=>$tax]]];
$d=['document_type'=>33,'issue_on'=>'2026-11-28','issuer_rut'=>'76430498-5','recipient_rut'=>'11111111-1','net_clp'=>1000,'exempt_clp'=>0,'vat_clp'=>190,'total_clp'=>1190];
$o=dteOriginalMatch($d,$s,$r,null);originalCheck($o['verification_status']==='pending_verification'&&$o['lines'][0]['sale_item_id']===10);
originalReject(fn()=>dteOriginalMatch(array_replace($d,['total_clp'=>1191]),$s,$r,null));
originalReject(fn()=>dteOriginalMatch(array_replace($d,['issue_on'=>'2026-11-29']),$s,$r,null));
originalReject(fn()=>dteOriginalMatch(array_replace($d,['recipient_rut'=>'22222222-2']),$s,$r,null));
originalReject(fn()=>dteOriginalMatch($d,$s,array_replace($r,['lines'=>[]]),null));
echo "OK original document match\n";
