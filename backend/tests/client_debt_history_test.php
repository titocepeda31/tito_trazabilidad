<?php
declare(strict_types=1);
require_once __DIR__.'/../private/client_debt_history.php';
function debtCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$base=['id'=>1,'status'=>'active','balance_clp'=>600000,'refund_due_clp'=>0,'due_date'=>'2026-12-14'];
$plan=$base+['installment_plan'=>['overdue_clp'=>200000,'rows'=>[
 ['due_on'=>'2026-11-14','balance_clp'=>0],
 ['due_on'=>'2026-12-14','balance_clp'=>200000],
 ['due_on'=>'2027-01-14','balance_clp'=>200000],
 ['due_on'=>'2027-02-14','balance_clp'=>200000],
]]];
$today='2026-12-15';
$todayAccount=array_replace($base,['id'=>2,'balance_clp'=>100000,'due_date'=>$today]);
$closed=array_replace($base,['id'=>3,'balance_clp'=>0,'refund_due_clp'=>50000,'status'=>'voided']);
$s=clientDebtMetrics([$plan,$todayAccount,$closed],$today);
debtCheck($s['debt_clp']===700000&&$s['signed_balance_clp']===-700000,'Deuda negativa sin compensar reembolso');
debtCheck($s['overdue_clp']===200000&&$s['open_accounts']===2&&$s['overdue_accounts']===1,'Mora solo por cuotas vencidas, hoy no vencido');
debtCheck($s['open_installments']===3&&$s['overdue_installments']===1&&$s['refund_due_clp']===50000,'No contar cuota pagada o cuenta anulada como deuda');
$uf=array_replace($base,['id'=>4,'balance_clp'=>null,'credit_mode'=>'UF_INDEXED','uf_balance'=>['remaining_micros'=>500000,'remaining_uf'=>'0.5']]);
$s=clientDebtMetrics([$plan,$uf],$today);
debtCheck($s['signed_balance_clp']===null&&$s['known_debt_clp']===600000&&$s['overdue_clp']===null&&$s['unknown_overdue_uf_accounts']===1,'UF sin tasa no se presenta como cero');
$v=clientDebtSaleView($uf);debtCheck($v['signed_balance_clp']===null&&$v['remaining_uf']==='0.5','Venta UF sin equivalencia');
$v=clientDebtSaleView($plan);debtCheck($v['signed_balance_clp']===-600000&&$v['overdue_clp']===200000,'Saldo de venta y mora');
debtCheck(clientDebtMetrics([],$today)['signed_balance_clp']===0,'Sin deuda');
echo "OK historial deuda cliente\n";
