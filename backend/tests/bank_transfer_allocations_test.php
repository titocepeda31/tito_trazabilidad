<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bank_transfer_allocations.php';
function transferReject(callable $fn):void{
    try{$fn();}catch(InvalidArgumentException $e){return;}
    throw new RuntimeException('Aplicación inválida aceptada.');
}
$p=bankTransferAllocationPlan(1000000,0,[['account_id'=>2,'amount_clp'=>350000],['account_id'=>1,'amount_clp'=>450000]],[1=>450000,2=>500000]);
if($p['applied_clp']!==800000||$p['remaining_clp']!==200000||$p['allocations'][0]['account_id']!==1)throw new RuntimeException('Distribución incorrecta.');
$p=bankTransferAllocationPlan(1000000,800000,[['account_id'=>3,'amount_clp'=>200000]],[3=>250000]);
if($p['remaining_clp']!==0)throw new RuntimeException('Saldo incorrecto.');
transferReject(fn()=>bankTransferAllocationPlan(100,90,[['account_id'=>1,'amount_clp'=>11]],[1=>20]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>1,'amount_clp'=>11]],[1=>10]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>1,'amount_clp'=>10],['account_id'=>1,'amount_clp'=>10]],[1=>100]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>2,'amount_clp'=>10]],[1=>100]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>1,'amount_clp'=>0]],[1=>100]));
transferReject(fn()=>bankTransferAllocationPlan(100,0,[['account_id'=>1,'amount_clp'=>'10']],[1=>100]));
echo "OK RT-014: límites y distribución\n";

require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/habitual_credit.php';
require_once __DIR__.'/../private/bank_transfers.php';
function transferHttpReject(callable $fn):void{try{$fn();}catch(HttpError $e){return;}throw new RuntimeException('Solicitud inválida aceptada.');}
$b=['bank_entry_id'=>12,'client_id'=>1,'bank_account_key'=>'banco-01','bank_reference'=>'000a1','amount_clp'=>100,'received_on'=>'2026-12-16','bank_confirmed'=>true];
$p=bankTransferReceiptParse($b);
if($p['bank_reference']!=='000A1'||$p['bank_account_key']!=='BANCO-01')throw new RuntimeException('Identidad bancaria incorrecta.');
transferHttpReject(fn()=>bankTransferReceiptParse(array_replace($b,['bank_confirmed'=>false])));
transferHttpReject(fn()=>bankTransferReceiptParse(array_replace($b,['bank_entry_id'=>0])));
transferHttpReject(fn()=>bankTransferReceiptParse(array_replace($b,['bank_reference'=>''])));
transferHttpReject(fn()=>bankTransferReceiptParse(array_replace($b,['received_on'=>'2026-02-30'])));
transferHttpReject(fn()=>bankTransferItems([['account_id'=>1,'amount_clp'=>5],['account_id'=>1,'amount_clp'=>5]]));
$a=bankTransferItems([['account_id'=>2,'amount_clp'=>5],['account_id'=>1,'amount_clp'=>10]]);
$c=bankTransferItems(array_reverse($a));
if(bankTransferHash($a)!==bankTransferHash($c))throw new RuntimeException('Orden no canónico.');
putenv('TITO_BANK_TRANSFERS_ENABLED_999999');
putenv('TITO_BANK_TRANSFERS_ENABLED_999998');
if(bankTransferOperationalEnabled(999999))throw new RuntimeException('Activación prematura.');
putenv('TITO_BANK_TRANSFERS_ENABLED_999999=1');
if(!bankTransferOperationalEnabled(999999)||bankTransferOperationalEnabled(999998))throw new RuntimeException('Habilitación fuera de empresa.');
putenv('TITO_BANK_TRANSFERS_ENABLED_999999');
echo "OK RT-014: validación de registro y bloqueo operativo\n";

require_once __DIR__.'/../private/discount_approvals.php';
$sale=['request_id'=>'12345678-1234-4234-8234-123456789abc','payment_method'=>'transferencia','items'=>[['product_id'=>1,'quantity'=>1]],'bank_reference'=>'ref-001'];
$fp=titoSaleDiscountFingerprint($sale);
if($fp!==titoSaleDiscountFingerprint(array_replace($sale,['bank_reference'=>'REF-001'])))throw new RuntimeException('Referencia no normalizada en autorización.');
if($fp===titoSaleDiscountFingerprint(array_replace($sale,['bank_reference'=>'REF-002'])))throw new RuntimeException('La autorización admite cambiar referencia bancaria.');
transferHttpReject(fn()=>titoSaleDiscountFingerprint(array_replace($sale,['payment_method'=>'efectivo'])));
transferHttpReject(fn()=>bankTransferDirectReference(['bank_reference'=>'A B'],'transferencia'));
putenv('TITO_BANK_ACCOUNT_ALIASES_999999={"Banco principal":"CTA-01","Cuenta local":"CTA-01","Otra cuenta":"CTA-02"}');
if(bankTransferAccountKey(999999,' banco principal ')!=='CTA-01'||bankTransferAccountKey(999999,'Cuenta local')!=='CTA-01'||bankTransferAccountKey(999999,'Otra cuenta')!=='CTA-02'||bankTransferAccountKey(999999,'Sin identificar')!==null)throw new RuntimeException('Alias de cuenta bancaria incorrecto.');
putenv('TITO_BANK_ACCOUNT_ALIASES_999999');
echo "OK RT-014: referencia vinculada a autorización y alias de cuenta\n";

// Exigir número de operación sin activar operaciones múltiples.
foreach([null,'','  ','a b',str_repeat('A',121)] as $bad)transferHttpReject(fn()=>bankTransferRequiredReference($bad));
if(bankTransferRequiredReference('  ab-001  ')!=='AB-001'||bankTransferRequiredReference('0')!=='0'||titoCreditString(['reference'=>'0'],'reference',120)!=='0')throw new RuntimeException('Referencia válida alterada.');
if(bankTransferOperationalEnabled(999999))throw new RuntimeException('Activación prematura.');
