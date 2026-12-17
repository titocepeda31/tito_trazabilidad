<?php
declare(strict_types=1);
require __DIR__.'/../private/dashboard_operations.php';
function checkOperations(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$base=['id'=>1,'sale_id'=>100,'status'=>'active','balance_clp'=>50000,'due_date'=>'2026-12-14','client_name'=>'Cliente A','created_by_email'=>'admin@example.invalid'];
$rows=[$base,array_replace($base,['id'=>2,'sale_id'=>101,'due_date'=>'2026-12-15']),array_replace($base,['id'=>3,'due_date'=>'2026-12-23']),array_replace($base,['id'=>4,'status'=>'voided']),array_replace($base,['id'=>5,'balance_clp'=>0]),array_replace($base,['id'=>6,'due_date'=>null]),array_replace($base,['id'=>7,'credit_mode'=>'UF_INDEXED','balance_clp'=>null,'uf_balance'=>['remaining_micros'=>500000,'remaining_uf'=>'0.5']])];
$r=dashboardOperationCreditRows($rows,'2026-12-15','2026-12-22');
checkOperations($r['total']===3&&array_column($r['rows'],'id')===[1,7,2],'Only open due accounts, sorted by date');
checkOperations($r['rows'][1]['amount_clp']===null&&$r['rows'][1]['amount_uf']==='0.5','Unknown UF value not zero');
checkOperations($r['rows'][0]['status']==='overdue'&&$r['rows'][2]['status']==='upcoming','Today is not overdue');
$many=[];for($i=1;$i<=15;$i++)$many[]=array_replace($base,['id'=>$i]);
$r=dashboardOperationCreditRows($many,'2026-12-15','2026-12-22');
checkOperations($r['total']===15&&count($r['rows'])===10,'Limit is not total');
echo "Dashboard operations tests passed\n";
