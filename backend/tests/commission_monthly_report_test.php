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
$w=['from'=>'2026-12-01 03:00:00','to'=>'2027-01-01 03:00:00'];
$sale=['created_at'=>'2026-11-01 04:00:00','base_total_clp'=>1000000,'commission_clp'=>50000,'void_date'=>null,'prior_returns'=>0,'month_returns'=>200000,'month_return_count'=>1];
$check=static function(array $actual,array $expected):void{foreach($expected as $k=>$v)if($actual[$k]!==$v)throw new RuntimeException("$k: expected $v, got ".$actual[$k]);};
$check(titoCommissionSaleMonth($sale,$w),['sales_count'=>0,'return_clp'=>10000,'after_adjustments_clp'=>-10000]);
$check(titoCommissionSaleMonth(array_replace($sale,['prior_returns'=>200000,'month_returns'=>400000,'void_date'=>'2026-12-22 15:00:00']),$w),['return_clp'=>20000,'void_clp'=>20000,'after_adjustments_clp'=>-40000]);
$check(titoCommissionSaleMonth(array_replace($sale,['created_at'=>'2026-12-01 03:00:00','month_returns'=>1000000]),$w),['gross_clp'=>50000,'return_clp'=>50000,'after_adjustments_clp'=>0]);
$check(titoCommissionSaleMonth(array_replace($sale,['month_returns'=>0,'month_return_count'=>0,'void_date'=>'2026-12-22 15:00:00']),$w),['void_clp'=>50000,'after_adjustments_clp'=>-50000]);
$check(titoCommissionSaleMonth(array_replace($sale,['commission_clp'=>null]),$w),['unconfigured_return_count'=>1,'return_clp'=>0]);
$check(titoCommissionSaleMonth(array_replace($sale,['commission_clp'=>0]),$w),['unconfigured_return_count'=>0,'return_clp'=>0]);
$check(titoCommissionSaleMonth(array_replace($sale,['prior_returns'=>900000,'month_returns'=>200000]),$w),['return_clp'=>5000,'return_base_clp'=>100000]);
$check(titoCommissionSaleMonth(array_replace($sale,['void_date'=>'2026-11-22 15:00:00']),$w),['return_clp'=>0,'void_clp'=>0]);
if(titoCommissionShare(2,1,3)!==1||titoCommissionShare(2,2,3)!==1||titoCommissionShare(2,3,3)!==2||titoCommissionShare(1000000000000,999999999999,1000000000000)!==999999999999)throw new RuntimeException('Redondeo acumulado incorrecto');
echo "OK devoluciones, cambio de mes, anulación residual, tasa nula/0%, redondeo exacto\n";
