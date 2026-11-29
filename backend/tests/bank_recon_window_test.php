<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/monthly_collections.php';
require __DIR__.'/../private/bank_reconciliation.php';
$now=new DateTimeImmutable('2027-01-15 12:00:00',new DateTimeZone('America/Santiago'));
$w=titoMonthlyWindow('2027-01',$now);
$p=bankReconSourceWindow($w,true);
if($p['from_day']!=='2026-12-01'||$p['to']!==$w['to']||$p['next_month_day']!==$w['next_month_day'])throw new RuntimeException('Ventana cruzada inválida.');
if(bankReconSourceWindow($w,false)!==$w)throw new RuntimeException('Ventana original alterada.');
$w=titoMonthlyWindow('2026-11',$now);$p=bankReconSourceWindow($w,true);
if($p['from_day']!=='2026-10-01'||(new DateTimeImmutable('@'.$p['from']))->setTimezone(new DateTimeZone('America/Santiago'))->format('Y-m-d H:i:s')!=='2026-10-01 00:00:00')throw new RuntimeException('Fecha local inválida.');
echo "OK: ventanas de conciliación\n";
