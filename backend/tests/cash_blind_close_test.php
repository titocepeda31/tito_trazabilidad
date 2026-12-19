<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/cash_register.php';

$session=[
    'id'=>'10','business_id'=>'1','warehouse_id'=>'2','drawer_id'=>'3','cashier_id'=>'4',
    'status'=>'open','opening_clp'=>'50000','drawer_name'=>'Caja 1','warehouse_name'=>'Norte',
    'closing_counted_clp'=>'145000','closing_expected_clp'=>'150000','closing_difference_clp'=>'-5000',
    'closing_reason'=>'Observación','current_expected_clp'=>150000,'cash_sales_clp'=>100000,
    'credit_received_cash_clp'=>0,'withdrawals_clp'=>0,'sales_by_method'=>[['total'=>100000]],
    'credit_payments_by_method'=>[],'customer_refunds_by_method'=>[],'credit_refunds_by_method'=>[],
    'future_sensitive_field'=>123
];
$cashier=['role'=>'cashier','id'=>4];
$admin=['role'=>'admin','id'=>5];
$adminOwner=['role'=>'admin','id'=>4];
$other=['role'=>'seller','id'=>4];
$allowedOpen=['id','business_id','warehouse_id','drawer_id','cashier_id','status','opening_clp','drawer_name','warehouse_name'];
$closed=array_replace($session,['status'=>'closed']);
$allowedClosed=array_merge($allowedOpen,['closing_counted_clp','closing_reason']);

function checkCashFields(array $result,array $expected,string $context): void {
    $keys=array_keys($result);
    sort($keys);sort($expected);
    if($keys!==$expected)throw new RuntimeException('Campos incorrectos: '.$context);
}
foreach([$cashier,$admin,$adminOwner,$other] as $user){
    if(titoCashCanViewReconciliation($session,$user))throw new RuntimeException('Rendición abierta visible.');
    checkCashFields(titoCashPublicSession($session,$user),$allowedOpen,'turno abierto');
}
foreach([$cashier,$other] as $user){
    if(titoCashCanViewReconciliation($closed,$user))throw new RuntimeException('Rendición visible a usuario no administrador.');
    $public=titoCashPublicSession($closed,$user);
    checkCashFields($public,$allowedClosed,'turno cerrado no administrador');
    if($public['closing_counted_clp']!=='145000')throw new RuntimeException('Conteo registrado no visible.');
}
foreach([$admin,$adminOwner] as $user){
    foreach([-5000,0,5000] as $difference){
        $row=array_replace($closed,['closing_difference_clp'=>(string)$difference,'closing_counted_clp'=>(string)(150000+$difference)]);
        if(!titoCashCanViewReconciliation($row,$user)||titoCashPublicSession($row,$user)!==$row)
            throw new RuntimeException('Rendición cerrada no disponible al administrador.');
    }
}
echo "OK cierre ciego: campos por rol y estado, faltante, cuadratura y sobrante\n";
