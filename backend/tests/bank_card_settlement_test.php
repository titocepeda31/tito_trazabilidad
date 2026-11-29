<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/bank_card_settlements.php';
$s=fn($n,$over=[])=>array_replace(['method'=>'tarjeta','direction'=>'in','source_status'=>'completed','date'=>'2026-11-10','match_id'=>null,'amount_clp'=>$n],$over);
$check=fn($rows,$fee,$net)=>bankCardAmounts($rows,$fee,$net,'2026-11-11');
$r=$check([$s(300000),$s(200000)],12500,487500);
if($r!==['gross'=>500000,'fee'=>12500,'net'=>487500])throw new RuntimeException('Totales incorrectos.');
foreach([
 [[$s(300000)],0,300000],
 [[$s(300000),$s(200000)],12500,487501],
 [[$s(300000),$s(200000,['match_id'=>1])],0,500000],
 [[$s(300000),$s(200000,['source_status'=>'voided'])],0,500000],
 [[$s(300000),$s(200000,['method'=>'transferencia'])],0,500000],
 [[$s(300000),$s(200000,['date'=>'2026-11-12'])],0,500000],
 [[$s(300000),$s(200000)],500000,0]
] as [$rows,$fee,$net]){
 $rejected=false;try{$check($rows,$fee,$net);}catch(Throwable $e){$rejected=true;}
 if(!$rejected)throw new RuntimeException('Caso inválido aceptado.');
}
echo "OK: liquidaciones agrupadas\n";
