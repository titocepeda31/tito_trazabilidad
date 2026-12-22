<?php
declare(strict_types=1);
require __DIR__.'/../../../backend/private/bank_transfers.php';
function check(bool $ok,string $label):void { if(!$ok) throw new RuntimeException($label); echo "PASS $label\n"; }
$db=new PDO('mysql:host=127.0.0.1;port='.(int)$argv[1].';dbname=maderas7_ttrazabilidad','qa_reader','qa_fixture_only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
check(bankTransferReady($db),'SQL100 readiness');
putenv('TITO_BANK_TRANSFERS_ENABLED_1');
putenv('TITO_BANK_TRANSFERS_ENABLED_2');
check(!bankTransferOperationalEnabled(1)&&!bankTransferOperationalEnabled(2),'company gates closed by default');
putenv('TITO_BANK_TRANSFERS_ENABLED_1=1');
check(bankTransferOperationalEnabled(1)&&!bankTransferOperationalEnabled(2)&&!bankTransferOperationalEnabled(0),'explicit company-only opt-in');
foreach(['0','true',' 1',''] as $invalid){
    putenv('TITO_BANK_TRANSFERS_ENABLED_1='.$invalid);
    check(!bankTransferOperationalEnabled(1),'invalid or disabled flag fails closed');
}
putenv('TITO_BANK_TRANSFERS_ENABLED_1');
check(!bankTransferOperationalEnabled(1),'company gate disabled again');
check(bankTransferApplied($db,1,1)===500000,'actual applied amount');
check(bankTransferApplied($db,2,1)===0,'tenant scoped reader');
check(bankTransferAccountHasActiveAllocations($db,1,1),'active allocation');
$plan=bankTransferAllocationPlan(550000,bankTransferApplied($db,1,1),[['account_id'=>3,'amount_clp'=>50000]],[3=>150000]);
check($plan['remaining_clp']===0,'remaining allocation plan');
try { bankTransferAllocationPlan(550000,500000,[['account_id'=>3,'amount_clp'=>50001]],[3=>150000]); throw new RuntimeException('overpayment accepted'); } catch(InvalidArgumentException $e){echo "PASS overpayment rejected\n";}
$db->beginTransaction();
$db->exec("UPDATE bank_transfer_allocations SET reversed_at=CURRENT_TIMESTAMP,reversed_by=11 WHERE payment_id=1");
check(bankTransferApplied($db,1,1)===200000,'reversed payment excluded');
check(!bankTransferAccountHasActiveAllocations($db,1,1),'reversed allocation inactive');
check((int)$db->query("SELECT SUM(p.amount_clp) FROM credit_payments p WHERE p.business_id=1".bankTransferActivePaymentClause($db))->fetchColumn()===350000,'ledger reader excludes reversed payment');
$db->rollBack();
check(bankTransferApplied($db,1,1)===500000,'rollback restores active amount');

function fail(string $message,int $status):never { throw new RuntimeException($message,$status); }
$summary=bankTransferCompanySummary($db,1);
check($summary===['received_clp'=>550000,'applied_clp'=>500000,'remaining_clp'=>50000,'pending_count'=>1],'company financial summary');
check(bankTransferCompanySummary($db,2)===['received_clp'=>0,'applied_clp'=>0,'remaining_clp'=>0,'pending_count'=>0],'other company financial summary');
try { bankTransferAssertOperational($db,1); throw new LogicException('write gate bypassed'); } catch(RuntimeException $e){check($e->getCode()===409,'write gate rejects operations');}
$db->beginTransaction();
try { bankTransferGuardLegacyAdjustment($db,1,1); throw new LogicException('legacy adjustment guard bypassed'); } catch(RuntimeException $e){check($e->getCode()===409,'legacy adjustment blocked for active allocation');} finally {$db->rollBack();}
$db->beginTransaction();
$db->exec("UPDATE bank_transfer_allocations SET reversed_at=CURRENT_TIMESTAMP,reversed_by=11 WHERE payment_id=1");
check(bankTransferCompanySummary($db,1)['remaining_clp']===350000,'reversal restores available deposit');
$db->rollBack();
