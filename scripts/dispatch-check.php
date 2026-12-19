<?php
// Isolated fixture, never run against a configured application or client database.
declare(strict_types=1);
namespace Psr\Http\Message { interface ServerRequestInterface {} }
namespace {
require __DIR__.'/../backend/private/warehouses.php';
require __DIR__.'/../backend/private/warranties.php';
require __DIR__.'/../backend/private/advance_warranties.php';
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

function receiptXmlReady(PDO $db):bool{return false;}
function move($db,$biz,$pid,$sale,$uid,$type,$delta,$balance,$description):void{
    expect(in_array($sale,[101,102],true)&&[$biz,$pid,$uid,$type]===[1,10,11,'sale'],'Unexpected movement');
    $db->prepare('INSERT INTO fixture_moves(sale_id,delta,balance) VALUES(?,?,?)')->execute([$sale,$delta,$balance]);
}
$request=new class implements \Psr\Http\Message\ServerRequestInterface {};
$send=static function(int $key,int $qty,?int $pending=null)use($db,$request){
    $input=advanceDispatchInput(['request_id'=>sprintf('12345678-1234-4234-8123-%012d',$key),'warehouse_id'=>1,'items'=>[['product_id'=>10,'quantity'=>(string)$qty,'expected_pending_milli'=>$pending??($key===1?3000:2000)]]]);
    return advancePersistDispatch($db,['business_id'=>1,'id'=>11],2,$input,$request);
};
$check=static function(int $stock,int $count)use($db){
    $one=static fn($sql)=>(int)$db->query($sql)->fetchColumn();
    expect($one('SELECT stock_qty FROM products WHERE id=10')===$stock,'Global stock');
    expect($one('SELECT qty FROM warehouse_stocks WHERE warehouse_id=1 AND product_id=10')===$stock,'Local stock');
    expect($one('SELECT dispatched_quantity FROM serial_reservation_items WHERE reservation_id=2')===3-$stock,'Reservation balance');
    expect($one("SELECT COUNT(*) FROM serial_reservations WHERE id=2 AND status='dispatched'")===(int)($stock===0),'Closing state');
    expect($one('SELECT COUNT(*) FROM fixture_moves')===$count,'Movement count');
    expect($one('SELECT COUNT(*) FROM advance_dispatches WHERE test_invoice_attempt_id=99')===$count,'Dispatch count');
    expect($one('SELECT COUNT(*) FROM sale_warranty_coverages')===3*$count,'Coverage count');
};
try{$send(1,1);throw new RuntimeException('Missing terms accepted');}
catch(RuntimeException $e){if(!str_contains($e->getMessage(),'Condiciones originales'))throw $e;}
$check(3,0);
foreach(['manufacturer','satisfaction'] as $kind){
    $db->prepare("INSERT INTO advance_warranty_terms VALUES(1,101,1011,?,1,0,NULL,NULL,'receipt','','','not_required','2020-01-01')")->execute([$kind]);
}
$a=$send(1,1);
expect(!$a['already_recorded']&&(float)$a['items'][0]['pending_after']===2.0,'Partial delivery');
$check(2,1);
expectConflict(fn()=>$send(1,2),'Changed retry');
expectConflict(fn()=>$send(2,3,3000),'Overdelivery');
$check(2,1);
expectConflict(fn()=>$send(3,1,3000),'Stale partial delivery');
$b=$send(2,2);
expect((int)$b['dispatch']['completes_commitment']===1,'Final delivery');
$check(0,2);
foreach([1=>$a,2=>$b] as $key=>$original){
    $retry=$send($key,$key);
    expect($retry['already_recorded']&&$retry['dispatch']['id']===$original['dispatch']['id'],'Replay after closure');
}
$check(0,2);
echo "PASS partial dispatch, rollback, closure and retry\n";

$db->exec("INSERT INTO advance_warranty_terms SELECT 1,102,1021,kind,policy_id,offered,duration_value,duration_unit,start_event,terms,manufacturer_name,activation_status,sold_on FROM advance_warranty_terms WHERE sale_id=101");
$db->exec("UPDATE serial_reservations SET status='pending' WHERE id=4");
$db->exec("INSERT INTO serial_product_controls(product_id,business_id) VALUES(10,1)");
$db->exec("INSERT INTO serial_units(id,business_id,product_id,warehouse_id,status,serial_number) VALUES(801,1,10,1,'in_stock','TEST-A'),(802,1,10,1,'in_stock','TEST-B')");
$db->exec("UPDATE products SET stock_qty=2 WHERE id=10");
$serial=static function(int $key,string $number,int $pending)use($db,$request){
    $input=advanceDispatchInput(['request_id'=>sprintf('12345678-1234-4234-9123-%012d',$key),'warehouse_id'=>1,'items'=>[['product_id'=>10,'quantity'=>'1','expected_pending_milli'=>$pending,'serial_numbers'=>[$number]]]]);
    return advancePersistDispatch($db,['business_id'=>1,'id'=>11],4,$input,$request);
};
$serial(1,'TEST-A',2000);
expectConflict(fn()=>$serial(2,'TEST-A',1000),'Previously delivered unit');
expect($serial(1,'TEST-A',2000)['already_recorded'],'Retry serialized delivery');
$final=$serial(2,'TEST-B',1000);
expect((int)$final['dispatch']['completes_commitment']===1,'Serialized closure');
expect((int)$db->query('SELECT COUNT(*) FROM serial_unit_events')->fetchColumn()===2,'One event per serial');
expect((int)$db->query('SELECT COUNT(*) FROM sale_warranty_coverages WHERE sale_id=102 AND unit_id IN (801,802)')->fetchColumn()===6,'Serial warranties');
serialReconcile($db,1,10,0);
echo "PASS serialized dispatch and unit warranties\n";
}
