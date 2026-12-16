<?php
declare(strict_types=1);
require_once __DIR__.'/../private/bootstrap.php';
require_once __DIR__.'/../private/mixed_refunds.php';
function totalReturnReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Devolución total inválida aceptada.');}
$p=[['amount_clp'=>100000],['amount_clp'=>400000]];
$l=[['id'=>1,'quantity'=>2],['id'=>2,'quantity'=>1]];
$w=[1=>'2.000',2=>'1.000'];
mixedFullReturnCheck($p,$l,[],$w,500000,500000);
totalReturnReject(fn()=>mixedFullReturnCheck($p,$l,[],$w,500000,499999));
totalReturnReject(fn()=>mixedFullReturnCheck($p,$l,[1=>['qty'=>1]],$w,500000,500000));
totalReturnReject(fn()=>mixedFullReturnCheck($p,$l,[],[1=>'1.000',2=>'1.000'],500000,500000));
totalReturnReject(fn()=>mixedFullReturnCheck($p,$l,[],[1=>'2.000'],500000,500000));
totalReturnReject(fn()=>mixedFullReturnCheck([['amount_clp'=>500000]],$l,[],$w,500000,500000));
echo "OK devolución total mixta\n";
