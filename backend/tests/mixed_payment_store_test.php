<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/habitual_credit.php';
require_once __DIR__.'/../private/mixed_payments.php';
require_once __DIR__.'/../private/cash_register.php';

// Test de contrato del escritor con PDO simulado. No sustituye integración MySQL.
final class MixedPaymentTestPDO extends PDO{
    public array $executed=[];
    public bool $transaction=true;
    public bool $found=true;
    public function __construct(){}
    public function inTransaction():bool{return $this->transaction;}
    public function prepare(string $query,array $options=[]):PDOStatement|false{return new MixedPaymentTestStatement($this,$query);}
}
final class MixedPaymentTestStatement extends PDOStatement{
    public function __construct(private MixedPaymentTestPDO $db,private string $sql){}
    public function execute(?array $params=null):bool{$this->db->executed[]=[$this->sql,$params];return true;}
    public function fetchColumn(int $column=0):mixed{return $this->db->found?42:false;}
    public function closeCursor():bool{return true;}
}
function mixedStoreCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function mixedStoreReject(callable $fn,int $status):void{
    try{$fn();}catch(HttpError $e){mixedStoreCheck($e->status===$status,'Estado esperado');return;}
    throw new RuntimeException('Se aceptó un pago inválido.');
}
$raw=[['method'=>'efectivo','amount_clp'=>60000],['method'=>'efectivo','amount_clp'=>40000],['method'=>'debito','amount_clp'=>150000,'reference'=>'DB-1'],['method'=>'tarjeta_credito','amount_clp'=>250000,'reference'=>'TC-1']];
$plan=mixedPaymentPlan($raw,500000);$db=new MixedPaymentTestPDO();$rid='00000000-0000-4000-8000-000000000001';
mixedPaymentStore($db,7,8,42,9,$rid,500000,$plan);
$lines=array_values(array_filter($db->executed,static fn($e)=>str_contains($e[0],'INSERT INTO sale_payment_lines')));
$cash=array_values(array_filter($db->executed,static fn($e)=>str_contains($e[0],'INSERT INTO cash_movements')));
mixedStoreCheck(count($lines)===4&&$lines[2][1]===[7,42,3,'debito',150000,'DB-1',8],'Cada componente conserva empresa, venta, orden, medio y referencia');
mixedStoreCheck(count($cash)===1&&$cash[0][1]===[7,9,$rid,100000,42,8],'Solo un ingreso por la suma de efectivo');
$db->executed=[];
$planNoCash=mixedPaymentPlan(array_slice($raw,2),400000);
mixedPaymentStore($db,7,8,42,9,$rid,400000,$planNoCash);
mixedStoreCheck(count(array_filter($db->executed,static fn($e)=>str_contains($e[0],'INSERT INTO cash_movements')))===0,'No efectivo no ingresa a la gaveta');
$db->executed=[];
mixedStoreReject(fn()=>mixedPaymentStore($db,7,8,42,9,$rid,500001,$plan),409);
mixedStoreReject(fn()=>mixedPaymentStore($db,7,8,42,null,$rid,500000,$plan),409);
mixedStoreCheck($db->executed===[],'Importe incorrecto o turno ausente no ejecuta escrituras');
$db->transaction=false;$caught=false;
try{mixedPaymentStore($db,7,8,42,9,$rid,500000,$plan);}catch(RuntimeException $e){$caught=true;}
mixedStoreCheck($caught&&$db->executed===[],'Requiere transacción');
mixedStoreCheck(mixedPaymentOperationalEnabled()===false,'Activación deliberadamente bloqueada');
echo "OK contrato transaccional pagos mixtos\n";
