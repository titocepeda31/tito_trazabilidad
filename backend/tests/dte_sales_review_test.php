<?php
declare(strict_types=1);
require __DIR__.'/../private/dte_registry.php';
function fail(string $message,int $status):never{throw new InvalidArgumentException($message,$status);}
function reviewAssert(bool $ok):void{if(!$ok)throw new RuntimeException('Revisión de ventas DTE incorrecta');}
$f=dteSalesReviewFilters([]);reviewAssert($f['page']===1&&$f['sale_id']===null&&$f['from']===null&&$f['to']===null);
$f=dteSalesReviewFilters(['sale_id'=>'42','from'=>'2026-12-16','to'=>'2026-12-17','page'=>'2']);
[$sql,$args]=dteSalesReviewQuery(8,$f);
reviewAssert($args===[8,'42','2026-12-16 03:00:00','2026-12-18 03:00:00']);
reviewAssert(str_contains($sql,"s.business_id=? AND s.status='completed'")&&str_contains($sql,"o.business_id=s.business_id AND o.sale_id=s.id AND o.environment='production'")&&str_contains($sql,"LIMIT 26 OFFSET 25"));
foreach(['c','d','a','e'] as $alias)reviewAssert(str_contains($sql,$alias.'.business_id=s.business_id'));
foreach([['page'=>'0'],['page'=>'10001'],['sale_id'=>'1 OR 1=1'],['sale_id'=>[]],['from'=>'2026-02-30'],['to'=>'2100-01-01'],['from'=>'2026-12-18','to'=>'2026-12-17'],['state'=>'pending'],['business_id'=>'2']] as $bad){
    try{dteSalesReviewFilters($bad);throw new RuntimeException('Filtro inválido aceptado');}
    catch(InvalidArgumentException $e){reviewAssert($e->getCode()===422);}
}
$base=['has_attempt'=>0,'has_draft'=>0,'payment_method'=>'efectivo','card_route'=>null];
reviewAssert(dteSalesReviewState($base)==='no_draft');
reviewAssert(dteSalesReviewState(array_replace($base,['has_draft'=>'1']))==='draft');
reviewAssert(dteSalesReviewState(array_replace($base,['payment_method'=>'tarjeta']))==='card_review');
foreach(['external','voucher'] as $r)reviewAssert(dteSalesReviewState(array_replace($base,['payment_method'=>'tarjeta','card_route'=>$r,'has_draft'=>1]))==='card_external');
reviewAssert(dteSalesReviewState(array_replace($base,['payment_method'=>'tarjeta','card_route'=>'tito','has_draft'=>1]))==='draft');
reviewAssert(dteSalesReviewState(array_replace($base,['payment_method'=>'tarjeta','card_route'=>'voucher','has_attempt'=>'1']))==='attempt_history');
echo "OK bandeja de revisión de ventas DTE (filtros, ventana Chile y estados locales)\n";
