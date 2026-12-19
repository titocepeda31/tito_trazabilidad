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
    expect([$biz,$pid,$sale,$uid,$type]===[1,10,101,11,'sale'],'Unexpected movement');
    $db->prepare('INSERT INTO fixture_moves(delta,balance) VALUES(?,?)')->execute([$delta,$balance]);
}
$request=new class implements \Psr\Http\Message\ServerRequestInterface {};
$send=static function(int $key,int $qty)use($db,$request){
    $input=advanceDispatchInput(['request_id'=>sprintf('12345678-1234-4234-8123-%012d',$key),'warehouse_id'=>1,'items'=>[['product_id'=>10,'quantity'=>(string)$qty]]]);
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
expectConflict(fn()=>$send(2,3),'Overdelivery');
$check(2,1);
$b=$send(2,2);
expect((int)$b['dispatch']['completes_commitment']===1,'Final delivery');
$check(0,2);
foreach([1=>$a,2=>$b] as $key=>$original){
    $retry=$send($key,$key);
    expect($retry['already_recorded']&&$retry['dispatch']['id']===$original['dispatch']['id'],'Replay after closure');
}
$check(0,2);
echo "PASS partial dispatch, rollback, closure and retry\n";
}
