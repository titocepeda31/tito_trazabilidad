<?php
declare(strict_types=1);
require __DIR__.'/../private/advance_fulfillment.php';
require __DIR__.'/../private/advance_reversal_finance.php';
function expect(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function reject(callable $fn):void{try{$fn();}catch(InvalidArgumentException){return;}throw new RuntimeException('Expected rejection');}
for($whole=1;$whole<=40;$whole++)for($part=0;$part<=$whole;$part++)for($amount=0;$amount<=30;$amount++){
    expect(advanceFinanceShare($amount,$part,$whole)===(int)round($amount*$part/$whole,0,PHP_ROUND_HALF_UP),'Rounding');
}
expect(advanceFinanceShare(1000000000000,999999999999,1000000000000)===999999999999,'Large integer multiplication');
expect(advanceFinanceShare(999999999999,1000000000000,1000000000000)===999999999999,'Full amount');
$balances=[1=>['sold'=>3000,'cancelled'=>1000,'returned'=>0],2=>['sold'=>2000,'cancelled'=>0,'returned'=>0]];
$original=[1=>['sold'=>3000,'subtotal_clp'=>'100'],2=>['sold'=>2000,'subtotal_clp'=>200]];
$lines=[['sale_item_id'=>1,'dispatch_id'=>null,'cancel_milli'=>1000,'return_milli'=>0],
        ['sale_item_id'=>1,'dispatch_id'=>5,'cancel_milli'=>0,'return_milli'=>1000],
        ['sale_item_id'=>2,'dispatch_id'=>null,'cancel_milli'=>1000,'return_milli'=>0]];
$r=advanceFinanceEstimate($balances,$original,$lines,300);
expect($r['estimated_gross_clp']===167&&$r['estimated_cancellation_clp']===134&&$r['estimated_return_clp']===33,'Remaining amounts reconcile with original sale');
expect(!$r['refund_confirmed']&&!$r['fiscal_confirmed']&&!$r['commission_confirmed'],'Not an executed refund');
reject(fn()=>advanceFinanceEstimate($balances,$original,$lines,301));
reject(fn()=>advanceFinanceEstimate($balances,$original,[['sale_item_id'=>1,'dispatch_id'=>null,'cancel_milli'=>3000,'return_milli'=>0]],300));
reject(fn()=>advanceFinanceShare(100,4,3));
reject(fn()=>advanceFinanceClp(-1));
echo "PASS reversal financial estimate: rounding, original amounts and conservative flags\n";
