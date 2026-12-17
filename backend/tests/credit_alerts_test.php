<?php
declare(strict_types=1);
require_once __DIR__.'/../private/dashboard_operations.php';
function alertCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$today='2026-12-15';$through='2026-12-22';
$base=['id'=>1,'sale_id'=>10,'client_id'=>1,'status'=>'active','balance_clp'=>450000,'client_name'=>'Prueba','due_date'=>'2026-12-14','created_by_email'=>'admin@example.invalid'];
$a=$base+['installment_plan'=>['rows'=>[
 ['number'=>1,'due_on'=>'2026-12-01','balance_clp'=>0],
 ['number'=>2,'due_on'=>'2026-12-14','balance_clp'=>50000],
 ['number'=>3,'due_on'=>'2026-12-15','balance_clp'=>100000],
 ['number'=>4,'due_on'=>'2026-12-22','balance_clp'=>100000],
 ['number'=>5,'due_on'=>'2026-12-23','balance_clp'=>200000],
]]];
$b=array_replace($base,['id'=>2,'sale_id'=>20,'due_date'=>null,'balance_clp'=>20000]);
$c=array_replace($base,['id'=>3,'sale_id'=>30,'credit_mode'=>'UF_INDEXED','balance_clp'=>null,'uf_balance'=>['remaining_micros'=>500000,'remaining_uf'=>'0.5']]);
$d=array_replace($base,['id'=>4,'status'=>'voided']);
$e=array_replace($base,['id'=>5,'balance_clp'=>0]);
$rows=creditAlertRows([$a,$b,$c,$d,$e],$today,$through);
alertCheck(count($rows)===5,'Solo vencimientos pendientes en el horizonte y sin fecha');
alertCheck(array_column($rows,'key')===['1:2','3:account','1:3','1:4','2:account'],'Orden y clave estable');
$s=creditAlertSummary($rows);
alertCheck($s['overdue']['count']===2&&$s['overdue']['known_clp']===50000&&$s['overdue']['amount_clp']===null,'UF no valorizada no se cuenta como cero');
alertCheck($s['today']['amount_clp']===100000&&$s['upcoming']['amount_clp']===100000&&$s['undated']['amount_clp']===20000,'Fecha actual, límite inclusive y sin fecha');
$p=creditAlertPage($rows,'overdue',2,1);
alertCheck($p['total']===2&&$p['pages']===2&&$p['rows'][0]['key']==='3:account','Paginación exacta');
alertCheck(creditAlertPage($rows,'today',99,20)['page']===1,'Página ajustada');
$g=dashboardOperationCreditRows([$a,$b,$c,$d,$e],$today,$through);
alertCheck($g['total']===2&&$g['rows'][0]['id']===1&&$g['rows'][0]['amount_clp']===250000&&$g['rows'][0]['due_items']===3,'Dashboard agrupa cuenta sin sumar cuotas futuras');
alertCheck($g['rows'][1]['amount_clp']===null,'UF sin tasa conserva desconocido');
echo "OK alertas de cobranza\n";
