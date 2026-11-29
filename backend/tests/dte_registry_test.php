<?php
declare(strict_types=1);
require __DIR__.'/../private/dte_registry.php';
function fail(string $message,int $status):never{throw new InvalidArgumentException($message,$status);}
function titoCommercialRut(mixed $value):?string{return $value==='76795561-8'?'76795561-8':null;}
function checkRegistry(bool $ok):void{if(!$ok)throw new RuntimeException('Filtro registro DTE incorrecto');}
$f=dteRegistryFilters([]);
checkRegistry($f['kind']==='all'&&$f['state']==='all'&&$f['page']==='1'&&$f['folio']===null);
$f=dteRegistryFilters(['kind'=>'credit','state'=>'declared','folio'=>'12','sale_id'=>'42','rut'=>'76795561-8','from'=>'2026-11-01','to'=>'2026-11-29','page'=>'2']);
checkRegistry($f['kind']==='credit'&&$f['folio']==='12'&&$f['sale_id']==='42'&&$f['rut']==='76795561-8'&&$f['page']==='2');
foreach([['kind'=>'other'],['state'=>'confirmed'],['page'=>'0'],['page'=>'10001'],['folio'=>'1 OR 1=1'],['sale_id'=>[]],['rut'=>'bad'],['from'=>'2026-02-30'],['from'=>'2026-11-30','to'=>'2026-11-01']] as $bad){
    try{dteRegistryFilters($bad);throw new RuntimeException('Filtro inválido aceptado');}
    catch(InvalidArgumentException $e){checkRegistry($e->getCode()===422);}
}
echo "OK filtros registro DTE\n";
