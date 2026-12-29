<?php
declare(strict_types=1);
function fail(string $m,int $status=400): never {throw new RuntimeException($m,$status);}
require __DIR__.'/../private/pack_openings.php';
function check(bool $ok): void {if(!$ok)throw new RuntimeException('Pack opening assertion failed');}
function denied(callable $f): void {try{$f();}catch(RuntimeException $e){return;}throw new RuntimeException('Expected rejection');}
check(packOpeningCost(4000,1,1,6)===['total_clp'=>['numerator'=>4000,'denominator'=>1],'unit_clp'=>['numerator'=>2000,'denominator'=>3]]);
check(packOpeningCost(10001,3,2,6)===['total_clp'=>['numerator'=>20002,'denominator'=>3],'unit_clp'=>['numerator'=>10001,'denominator'=>18]]);
check(packOpeningCost(0,1,1,6)['total_clp']===['numerator'=>0,'denominator'=>1]);
foreach([0,-1,0.5,'1',true,INF] as $bad)denied(fn()=>packOpeningInt($bad));
foreach(['1.001',-1,'bad',null,1000000001] as $bad)denied(fn()=>packOpeningWhole($bad));
check(packOpeningWhole('6.000')===6);
denied(fn()=>packOpeningCost(PHP_INT_MAX,3,2,6));
denied(fn()=>packOpeningCost(100,1,2,6));
denied(fn()=>packOpeningCost(100,1000000000,1000000000,1000000));
$b=['link_id'=>1,'warehouse_id'=>901,'receipt_line_id'=>2,'boxes'=>1];
check(packOpeningBody($b,false)===$b);
denied(fn()=>packOpeningBody($b+['price_clp'=>5000],false));
denied(fn()=>packOpeningBody($b+['request_id'=>'bad','preview_hash'=>str_repeat('a',64),'confirm_receipt_origin'=>true],true));
denied(fn()=>packOpeningBody($b+['request_id'=>'18300000-0000-4000-8000-000000000001','preview_hash'=>str_repeat('a',64),'confirm_receipt_origin'=>false],true));
echo "Pack openings: integer quantities, exact cost, overflow and request guards passed\n";
