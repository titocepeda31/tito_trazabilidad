<?php
declare(strict_types=1);
require_once __DIR__.'/../private/monthly_collections.php';
$tz=new DateTimeZone('America/Santiago');
$from=(new DateTimeImmutable('2026-12-01 00:00:00',$tz))->getTimestamp();
$to=(new DateTimeImmutable('2027-01-01 00:00:00',$tz))->getTimestamp();
if(titoMonthlyTransferDates($from,$to)!==['2026-12-01','2026-12-31'])throw new RuntimeException('Corte mensual bancario incorrecto.');
$to=(new DateTimeImmutable('2026-12-16 21:24:00',$tz))->getTimestamp();
if(titoMonthlyTransferDates($from,$to)!==['2026-12-01','2026-12-16'])throw new RuntimeException('Mes provisional excluye día vigente.');
echo "OK fecha bancaria mensual\n";
