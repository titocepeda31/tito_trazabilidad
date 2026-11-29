<?php
declare(strict_types=1);
require __DIR__.'/../private/dte_tax.php';
function fingerprintCheck(bool $v):void{if(!$v)throw new RuntimeException('DTE fingerprint regression');}
$s=['sale_id'=>1,'sale_date'=>'2026-11-28 12:00:00','issuer'=>[],'recipient'=>null,'payment'=>[],'commercial_total_clp'=>1190,'price_basis'=>'gross','lines'=>[['sale_item_id'=>2,'product_id'=>3,'quantity'=>'1.000','unit_price_clp'=>1190,'subtotal_clp'=>1190,'product_name'=>'Equipo','sku'=>'A','serial_numbers'=>[['unit_id'=>4,'product_id'=>3,'serial_number'=>'TEST-A','warehouse_id'=>5,'status'=>'sold','current_warehouse_id'=>5,'reversal_kind'=>null]]]]];
$other=$s;$other['lines'][0]['serial_numbers'][0]['current_warehouse_id']=6;
fingerprintCheck(dteTaxFingerprint($s)===dteTaxFingerprint($other));
$other['lines'][0]['serial_numbers'][0]['serial_number']='TEST-B';
fingerprintCheck(dteTaxFingerprint($s)!==dteTaxFingerprint($other));
$other=$s;$other['lines'][0]['serial_numbers'][0]['reversal_kind']='return';
fingerprintCheck(dteTaxFingerprint($s)!==dteTaxFingerprint($other));
$other=$s;$other['lines'][0]['sku']='B';
fingerprintCheck(dteTaxFingerprint($s)!==dteTaxFingerprint($other));
echo "OK DTE historical fingerprint\n";
