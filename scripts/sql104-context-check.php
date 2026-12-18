<?php
// Isolated fixture, never run against a configured application or client database.
declare(strict_types=1);
require __DIR__.'/../backend/private/advance_fulfillment.php';
require __DIR__.'/../backend/private/advance_reversals.php';
require __DIR__.'/../backend/private/advance_dispatches.php';
require __DIR__.'/../backend/private/advance_reservations.php';
require __DIR__.'/../backend/private/reservations.php';
require __DIR__.'/../backend/private/origin_catalog.php';
require __DIR__.'/../backend/private/serials.php';
require __DIR__.'/../backend/private/management_dashboard.php';
function fail(string $message,int $code):never{throw new RuntimeException($message,$code);}
function expect(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function expectConflict(callable $f,string $message):void{
    try{$f();}catch(RuntimeException $e){if($e->getCode()===409)return;throw $e;}
    throw new RuntimeException('Expected conflict: '.$message);
}
$port=filter_var($argv[1]??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]);
if(!$port)throw new RuntimeException('Pass the disposable Docker port.');
$db=new PDO('mysql:host=127.0.0.1;port='.$port.';dbname=maderas7_ttrazabilidad;charset=utf8mb4','rt003_fixture','rt003_fixture_only',[
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false
]);
$db->beginTransaction();
try{
    expect(advanceExecutionSchemaReady($db),'Schema readiness');
    $ctx=advanceReversalContext($db,1,100);
    $a=$ctx['balances'][1001];$b=$ctx['balances'][1002];
    expect($a['sold']===5000&&$a['delivered']===2000&&$a['cancelled']===1000&&$a['returned']===2000,'First product exact ledger');
    expect($b['sold']===3000&&$b['delivered']===2000&&$b['cancelled']===0&&$b['returned']===1000,'Second product exact ledger');
    expect(isset($a['dispatches'][10]['returned_units'][111],$a['dispatches'][10]['returned_units'][112]),'Historical series returned');
    expect(advanceExecutedCancellation($db,1,100,1,10,true)===1000,'Scoped cancellation');
    expect(advanceExecutedCancellation($db,1,101,2,10,true)===0,'Other sale unaffected');
    expect(!advanceExecutionHasHistory($db,2,100),'Other tenant unaffected');
    $projection=advanceProjectionForStock($db,1,10,1,'3.000',true);
    expect($projection['physical']===3000&&$projection['lines'][1]['pending']===2000&&$projection['free']===1000,'Stock projection reflects only cancellation');
    expect(serialReservedQuantity($db,1,10,1)===2.0,'Reserved quantity follows same balance');
    expect(advanceCommitmentState(advanceReversalContext($db,1,101)['balances'])==='dispatched','Fully delivered sale unaffected');

    // Exercise saved cancellation candidate validation on disposable data, then undo it.
    $db->exec('SAVEPOINT cancellation_prototype');
    $input=advanceReversalInput(['request_id'=>'00000000-0000-0000-0004-000000000001','reason'=>'Fixture cancellation','lines'=>[['sale_item_id'=>1001,'cancel_quantity'=>'1.000']]]);
    $snapshot=advanceReversalSnapshot($ctx,$input);
    $q=$db->prepare('INSERT INTO advance_reversal_plans(business_id,sale_id,reservation_id,created_by,request_id,payload_sha256,snapshot_json,snapshot_sha256,reason) VALUES(?,?,?,?,?,?,?,?,?)');
    $q->execute([1,100,1,11,$input['request_id'],advanceReversalDigest($input),advanceReversalJson($snapshot),advanceReversalDigest($snapshot),$input['reason']]);
    $planId=(int)$db->lastInsertId();
    $finance=advanceFinancePreview($db,1,100,$ctx,$snapshot);
    expect($finance['available']&&$finance['estimated_gross_clp']===20&&!$finance['refund_confirmed'],'Original gross estimate for one cancellation');
    $db->exec('UPDATE sales SET total_clp=301 WHERE id=100');
    expect(!advanceFinancePreview($db,1,100,$ctx,$snapshot)['available'],'Inconsistent commercial total blocks estimate');
    $db->exec('UPDATE sales SET total_clp=300 WHERE id=100');
    $candidate=advanceExecutionCandidate($db,1,100,$planId);
    expect($candidate['physical_evidence']===[],'Cancellation has no physical return');
    $movementCount=(int)$db->query('SELECT COUNT(*) FROM stock_movements')->fetchColumn();
    $result=advancePersistCancellationPrototype($db,1,100,$planId,11,'00000000-0000-0000-0005-000000000001');
    expect($result['execution_enabled']===false,'Prototype remains disabled');
    $partial=advanceReversalContext($db,1,100);
    expect($partial['balances'][1001]['cancelled']===2000,'Partial cancellation persisted');
    expect($partial['balances'][1001]['sold']===5000&&$partial['balances'][1001]['delivered']===2000&&$partial['balances'][1001]['returned']===2000,'Cancellation preserves sale and delivery history');
    expect(serialReservedQuantity($db,1,10,1)===1.0,'Partial cancellation releases only pending commitment');
    expectConflict(fn()=>advancePersistCancellationPrototype($db,1,100,$planId,11,'00000000-0000-0000-0005-000000000002'),'Same proposal cannot execute twice');
    $input=advanceReversalInput(['request_id'=>'00000000-0000-0000-0004-000000000002','reason'=>'Fixture final cancellation','lines'=>[['sale_item_id'=>1001,'cancel_quantity'=>'1.000'],['sale_item_id'=>1002,'cancel_quantity'=>'1.000']]]);
    $snapshot=advanceReversalSnapshot($partial,$input);
    $q->execute([1,100,1,11,$input['request_id'],advanceReversalDigest($input),advanceReversalJson($snapshot),advanceReversalDigest($snapshot),$input['reason']]);
    $finalPlan=(int)$db->lastInsertId();
    advancePersistCancellationPrototype($db,1,100,$finalPlan,11,'00000000-0000-0000-0005-000000000003');
    $closed=advanceReversalContext($db,1,100);
    expect(advanceCommitmentState($closed['balances'])==='dispatched','Partial deliveries remain historically dispatched');
    expect(serialReservedQuantity($db,1,10,1)===0.0,'Final cancellation releases product commitment');
    expect((int)$db->query('SELECT COUNT(*) FROM stock_movements')->fetchColumn()===$movementCount,'No stock movements for undelivered cancellation');
    expect((int)$db->query('SELECT COUNT(*) FROM advance_reversal_executions')->fetchColumn()===4,'Two new prototype executions');
    $db->exec('ROLLBACK TO SAVEPOINT cancellation_prototype');
    expect(advanceReversalContext($db,1,100)===$ctx,'Rollback restores original balances and reservation state');
    expect((int)$db->query('SELECT COUNT(*) FROM advance_reversal_executions')->fetchColumn()===2,'Rollback removes prototype ledger entries');

    // Readiness for a still-sold unit: no financial, warranty or stock writes.
    $db->exec('SAVEPOINT serial_readiness');
    $line=['sale_item_id'=>1002,'product_id'=>20,'dispatch_id'=>10,'return_milli'=>1000,'unit_ids'=>[222]];
    $evidence=advanceSerialReturnReadiness($db,1,100,1,$line);
    expect($evidence['serial_numbers']===['B222']&&$evidence['global_after_if_restock']===1000&&$evidence['warehouse_after_if_restock']===1000,'Serial physical evidence');
    expect($evidence['requires_financial_origin']&&$evidence['requires_warranty_disposition']&&!$evidence['execution_enabled'],'Serial execution remains blocked');
    expect((string)$db->query('SELECT stock_qty FROM products WHERE id=20')->fetchColumn()==='0.000','Readiness does not add stock');
    expect((string)$db->query('SELECT status FROM serial_units WHERE id=222')->fetchColumn()==='sold','Readiness does not restore series');
    expectConflict(fn()=>advanceSerialReturnReadiness($db,1,100,1,array_replace($line,['unit_ids'=>[111]])),'Wrong historical product/series');
    expectConflict(fn()=>advanceSerialReturnReadiness($db,1,100,1,array_replace($line,['unit_ids'=>[221]])),'Already returned in SQL104 ledger');
    expectConflict(fn()=>advanceSerialReturnReadiness($db,1,100,1,array_replace($line,['return_milli'=>2000,'unit_ids'=>[221,222]])),'Return exceeds remaining delivery balance');
    expectConflict(fn()=>advanceSerialReturnReadiness($db,1,100,1,array_replace($line,['unit_ids'=>[222,222]])),'Repeated series');
    $db->exec('INSERT INTO warranty_free_exchanges VALUES (1,100,222)');
    expectConflict(fn()=>advanceSerialReturnReadiness($db,1,100,1,$line),'Warranty exchange chain requires separate review');
    $db->exec('ROLLBACK TO SAVEPOINT serial_readiness');

    // Changes below are deliberately rolled back to the original fixture.
    $db->exec("UPDATE advance_reversal_executions SET snapshot_sha256=REPEAT('b',64) WHERE id=1");
    expectConflict(fn()=>advanceReversalContext($db,1,100),'Corrupt execution hash');
    $db->exec("UPDATE advance_reversal_executions SET snapshot_sha256=SHA2(snapshot_json,256) WHERE id=1");
    $db->exec("UPDATE advance_reversal_plans SET reservation_id=2 WHERE id=1");
    expectConflict(fn()=>advanceExecutedCancellation($db,1,100,1,10,true),'Wrong commitment cancellation');
    expectConflict(fn()=>advanceReversalContext($db,1,100),'Wrong commitment history');
    $db->exec("UPDATE advance_reversal_plans SET reservation_id=1 WHERE id=1");
    $db->exec("INSERT INTO advance_reversal_executions(id,business_id,sale_id,plan_id,executed_by,request_id,snapshot_json,snapshot_sha256) VALUES (9,1,100,5,11,'00000000-0000-0000-0003-000000000009','{}',SHA2('{}',256))");
    expectConflict(fn()=>advanceReversalContext($db,1,100),'Header without details');
    $db->rollBack();
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
expect((int)$db->query('SELECT COUNT(*) FROM advance_reversal_executions')->fetchColumn()===2,'Fixture rollback');
echo "PASS PHP SQL 104 context, cancellation projection, isolation, integrity and rollback\n";

$db->beginTransaction();
try {
    $db->exec("INSERT INTO warehouse_stocks VALUES (1,10,1,3)");
    $db->exec("UPDATE serial_reservations SET expires_on='2020-01-01' WHERE id=1");
    $day=reservationToday();
    $totals=reservationLocationTotalsSql(reservationPendingLinesSql($db));
    $rows=dashboardRows($db,$totals,[1,$day]);
    $reserved=array_column($rows,'reserved','product_id');
    $pos=advanceProjectionForStock($db,1,10,1,'3.000',true);
    expect((float)$reserved[10]===2.0 && (float)$reserved[20]===1.0,'Partial cancellation and returns');
    expect($pos['free']===1000 && $pos['lines'][1]['pending']===(int)round($reserved[10]*1000),'Warehouse matches POS');
    $stock=dashboardStock($db,1,$day);
    $unit=$stock['by_unit'][0];
    expect((float)$unit['available']===1.0 && (float)$unit['reserved']===2.0 && (float)$unit['uncovered']===1.0,'Dashboard matches POS');
    expect((int)$stock['reservations']['active']===1 && (int)$stock['reservations']['expired']===0,'Advance stays active');
    expect(dashboardRows($db,$totals,[2,$day])===[],'Company isolation');
    $db->exec("UPDATE products SET is_active=0 WHERE id=10");
    expect(dashboardStock($db,1,$day)['blocked_reservation_lines']===1,'Inactive committed product');
    $db->exec("UPDATE advance_reversal_execution_items SET cancelled_quantity=3 WHERE business_id=1 AND product_id=10 AND cancelled_quantity>0");
    expect(dashboardStock($db,1,$day)['blocked_reservation_lines']===0,'Full cancellation clears alert');
    $db->exec("UPDATE serial_reservations SET sale_id=NULL,expires_on=NULL WHERE id=1");
    $ordinary=array_column(dashboardRows($db,$totals,[1,$day]),'ordinary_reserved','product_id');
    expect((float)$ordinary[10]===3.0,'Ordinary reservation unchanged');
    $db->exec("UPDATE serial_reservations SET expires_on='2020-01-01' WHERE id=1");
    expect(dashboardRows($db,$totals,[1,$day])===[],'Expired ordinary reservation');
} finally { $db->rollBack(); }
echo "PASS POS, dashboard and warehouse commitments\n";
