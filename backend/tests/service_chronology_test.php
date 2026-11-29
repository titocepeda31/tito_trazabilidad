<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/service_cases.php';
if(serviceLocalSaleDay('2026-11-29 01:30:00')!=='2026-11-28')throw new RuntimeException('Conversión de fecha comercial incorrecta.');
serviceValidateChronology('2026-11-20','2026-11-21','2026-11-29','2026-11-29');
serviceValidateChronology('2026-11-29','2026-11-29','2026-11-29','2026-11-29');
foreach([['2026-11-20','2026-11-19','2026-11-21','2026-11-29'],['2026-11-20','2026-11-22','2026-11-21','2026-11-29'],['2026-11-20','2026-11-22','2026-11-30','2026-11-29']] as $v){
    $blocked=false;try{serviceValidateChronology(...$v);}catch(HttpError $e){$blocked=true;}
    if(!$blocked)throw new RuntimeException('Cronología inconsistente aceptada.');
}
echo "OK cronología de garantía y reparación\n";
