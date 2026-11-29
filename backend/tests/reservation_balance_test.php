<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/reservations.php';
if(reservationRemainingTotal([['quantity'=>'2.500'],['quantity'=>'1.250'],['quantity'=>'0.000']])!==3.75)throw new RuntimeException('Saldo reservado incorrecto.');
if(reservationRemainingTotal([])!==0.0)throw new RuntimeException('Reserva vacía incorrecta.');
foreach([[['quantity'=>'3'],['quantity'=>'-1']],[['quantity'=>null]],[['quantity'=>'nan']],[['quantity'=>'1000000001']]] as $rows){
    $blocked=false;
    try{reservationRemainingTotal($rows);}catch(HttpError $e){$blocked=true;}
    if(!$blocked)throw new RuntimeException('Saldo inconsistente aceptado.');
}
echo "OK saldos de reserva\n";
