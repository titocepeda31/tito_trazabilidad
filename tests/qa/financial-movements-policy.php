<?php
declare(strict_types=1);
require __DIR__.'/../../backend/private/financial_movements.php';
function fail(string $message,int $status):never{throw new RuntimeException($message,$status);}
function fcheck(bool $v):void{if(!$v)throw new RuntimeException('Financial movements policy regression');}
$f=titoFinancialMovementFilters([]);
fcheck($f['period']==='today'&&$f['page']===1);
foreach([['period'=>'bad'],['page'=>'0'],['q'=>['bad']],['kind'=>'bad'],['method'=>'bad'],['scope'=>'all_time']] as $bad){
    try{titoFinancialMovementFilters($bad);throw new LogicException('Invalid filter accepted');}
    catch(RuntimeException $e){fcheck($e->getCode()===422);}
}
foreach([
    ['2026-12-26T02:59:59Z','2026-12-25 03:00:00','2026-12-26 03:00:00'],
    ['2026-12-26T03:00:00Z','2026-12-26 03:00:00','2026-12-27 03:00:00'],
    ['2026-07-15T15:00:00Z','2026-07-15 04:00:00','2026-07-16 04:00:00']
] as [$now,$a,$b]){
    [$start,$end]=titoFinancialWindow('today',new DateTimeImmutable($now));
    fcheck(gmdate('Y-m-d H:i:s',$start->getTimestamp())===$a&&gmdate('Y-m-d H:i:s',$end->getTimestamp())===$b);
}
fcheck(titoFinancialWindow('all_time')===null);
// Exercise actual DST transitions from the IANA zone, without assuming future Chilean law.
$tz=new DateTimeZone('America/Santiago');
foreach($tz->getTransitions(strtotime('2026-01-01 UTC'),strtotime('2027-01-01 UTC')) as $t){
    $local=(new DateTimeImmutable('@'.$t['ts']))->setTimezone($tz);
    [$start,$end]=titoFinancialWindow('today',$local);
    fcheck($start<=$local&&$local<$end);
    fcheck($end->format('Y-m-d')===$start->modify('+1 day')->format('Y-m-d'));
    fcheck($end->format('H:i')==='00:00'||$end->format('H:i')==='01:00');
    [$following]=titoFinancialWindow('today',$end);
    fcheck($following==$end);
}
echo "FIN144 policy PASS\n";
