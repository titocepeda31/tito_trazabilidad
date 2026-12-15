<?php
declare(strict_types=1);
require __DIR__.'/../private/quotes.php';
function checkReopen(bool $ok,string $label):void {if(!$ok)throw new RuntimeException($label);}
foreach(['sent','accepted','rejected'] as $status){
    checkReopen(quoteMayReopen($status,false,false,false,false),'Eligible '.$status);
    for($i=0;$i<4;$i++){
        $flags=[false,false,false,false];$flags[$i]=true;
        checkReopen(!quoteMayReopen($status,...$flags),'Commercial history blocks '.$status.' '.$i);
    }
}
foreach(['draft','reserved','converted','partial_closed','expired','reservation_expired','unknown'] as $status){
    checkReopen(!quoteMayReopen($status,false,false,false,false),'Invalid status '.$status);
}
echo "Quote reopening policy tests passed\n";
