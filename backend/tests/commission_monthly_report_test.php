<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/commission_monthly_report.php';
$now=new DateTimeImmutable('2026-12-10T22:00:00-03:00');
$w=titoCommissionMonthWindow('2026-12',$now);
if($w['from']!=='2026-12-01 03:00:00'||$w['to']!=='2027-01-01 03:00:00')throw new RuntimeException('Ventana Chile incorrecta');
$w=titoCommissionMonthWindow('2026-07',$now);
if($w['from']!=='2026-07-01 04:00:00'||$w['to']!=='2026-08-01 04:00:00')throw new RuntimeException('Ventana invierno incorrecta');
foreach(['2027-01','2026-13','2026-1','invalid'] as $m){$ok=false;try{titoCommissionMonthWindow($m,$now);}catch(HttpError $e){$ok=$e->status===422;}if(!$ok)throw new RuntimeException('Mes inválido aceptado');}
$a=['sales_count'=>2,'sales_base_clp'=>100000,'gross_clp'=>5000,'unconfigured_count'=>1,'void_count'=>1,'void_base_clp'=>20000,'void_clp'=>1000,'unconfigured_void_count'=>0,'after_voids_clp'=>4000];
$b=['sales_count'=>0,'sales_base_clp'=>0,'gross_clp'=>0,'unconfigured_count'=>0,'void_count'=>1,'void_base_clp'=>200000,'void_clp'=>10000,'unconfigured_void_count'=>0,'after_voids_clp'=>-10000];
$t=titoCommissionReportTotals([$a,$b]);if($t['after_voids_clp']!==-6000||$t['void_count']!==2||$t['gross_clp']!==5000||$t['unconfigured_count']!==1)throw new RuntimeException('Totales incorrectos');
echo "OK ventanas Chile y agregación, consultas reales pendientes\n";
