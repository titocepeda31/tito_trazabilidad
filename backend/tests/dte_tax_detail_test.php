<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/dte_tax.php';
function detailCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Detalle DTE no coincide');}
function detailLine(int $n,string $t='vat19'):array{return ['commercial_clp'=>$n,'treatment'=>$t];}
$lines=[detailLine(1190000),detailLine(238000),detailLine(100000,'exempt'),detailLine(50000,'non_taxable')];
$a=dteTaxCalculate($lines,'gross',33,1578000);$d=dteTaxDetail($lines,$a);
detailCheck($d['complete']&&$d['issues']===[]&&$d['totals']['net_clp']===1200000&&$d['totals']['vat_clp']===228000);
detailCheck($d['totals']['exempt_clp']===100000&&$d['totals']['non_taxable_clp']===50000&&$d['totals']['total_clp']===1578000);
detailCheck($d['lines'][0]['tax_detail']['vat_clp']===190000&&!$d['provider_ready']);
$lines=[detailLine(3),detailLine(3)];$a=dteTaxCalculate($lines,'gross',33,6);$d=dteTaxDetail($lines,$a);
detailCheck($d['difference']['net_clp']===1&&$d['difference']['vat_clp']===-1&&count($d['issues'])===1);
$lines=[detailLine(1000,'unknown')];$d=dteTaxDetail($lines,dteTaxCalculate($lines,'gross',33,1000));
detailCheck(!$d['complete']&&$d['totals']['total_clp']===null&&$d['lines'][0]['tax_detail']['total_clp']===null);
$lines=[detailLine(100000)];$d=dteTaxDetail($lines,dteTaxCalculate($lines,'net',33,100000));
detailCheck($d['difference']['commercial_clp']===19000&&$d['issues']!==[]);
$lines=[detailLine(100000,'exempt')];$d=dteTaxDetail($lines,dteTaxCalculate($lines,'gross',34,100000));
detailCheck($d['totals']['net_clp']===0&&$d['totals']['vat_clp']===0&&$d['totals']['total_clp']===100000&&$d['issues']===[]);
echo "OK: detalle tributario interno\n";
