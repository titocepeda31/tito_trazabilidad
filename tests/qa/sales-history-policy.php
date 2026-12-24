<?php
require __DIR__.'/../../backend/private/sales_history.php';
function shcheck($v){if(!$v)throw new RuntimeException('Chile window regression');}
// Summer offset -03: midnight Chile = 03:00 UTC, previous UTC day is still yesterday.
$w=saleHistoryWindow('today',new DateTimeImmutable('2026-12-24T02:59:59Z'));
shcheck(gmdate('c',$w[0])==='2026-12-23T03:00:00+00:00');
shcheck(gmdate('c',$w[1])==='2026-12-24T03:00:00+00:00');
$w=saleHistoryWindow('today',new DateTimeImmutable('2026-12-24T03:00:00Z'));shcheck(gmdate('Y-m-d H:i:s',$w[0])==='2026-12-24 03:00:00');
$w=saleHistoryWindow('today',new DateTimeImmutable('2026-07-15T15:00:00Z'));shcheck(gmdate('H:i:s',$w[0])==='04:00:00');
shcheck(saleHistoryWindow('all')===null);
$w=saleHistoryWindow('week',new DateTimeImmutable('2026-12-23T12:00:00Z'));shcheck(gmdate('Y-m-d',$w[0])==='2026-12-21');
$w=saleHistoryWindow('month',new DateTimeImmutable('2026-12-23T12:00:00Z'));shcheck(gmdate('Y-m-d',$w[0])==='2026-12-01');
echo "SALES121 Chile summer/winter/midnight/week/month policy PASS\n";

function fail(string $message,int $status):never{throw new RuntimeException($message,$status);}
try{saleHistoryWindow('yesterday');throw new LogicException('Invalid period accepted');}catch(RuntimeException $e){shcheck($e->getCode()===422);}
