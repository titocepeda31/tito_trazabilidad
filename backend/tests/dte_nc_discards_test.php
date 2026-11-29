<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/dte_nc_discards.php';
require __DIR__.'/../private/dte_external_credit_notes.php';
function discardCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Descarte incorrecto');}
function discardReject(callable $f):void{$ok=false;try{$f();}catch(HttpError $e){$ok=true;}discardCheck($ok);}
$a=['id'=>1,'source_kind'=>'customer_return','source_id'=>5,'total_clp'=>595000,'snapshot_sha256'=>str_repeat('a',64),'active_slot'=>1,'discard'=>null];
$b=array_replace($a,['active_slot'=>null,'discard'=>['draft_sha256'=>$a['snapshot_sha256']]]);
$c=array_replace($a,['id'=>2]);
discardCheck(dteNcActiveHistory([$b,$c])===[$c]);
discardCheck(dteExternalNcBalances(1190000,dteNcActiveHistory([$b]),[])['available_clp']===1190000);
discardReject(fn()=>dteNcActiveHistory([$a,$c]));
discardReject(fn()=>dteNcActiveHistory([array_replace($b,['discard'=>null])]));
discardReject(fn()=>dteExternalNcBalances(1190000,dteNcActiveHistory([$b]),[['draft_id'=>1,'total_clp'=>595000]]));
echo "OK descarte y reserva NC\n";
