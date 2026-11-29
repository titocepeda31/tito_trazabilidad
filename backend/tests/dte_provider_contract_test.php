<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/dte_sandbox.php';
require __DIR__.'/../private/dte_commercial_emission.php';
require __DIR__.'/../private/dte_lookup.php';
require __DIR__.'/../private/dte_sandbox_files.php';
function contractCheck(bool $ok):void{if(!$ok)throw new RuntimeException('Contrato de respuesta OpenFactura incorrecto.');}
foreach([['TOKEN'=>'original'],['error'=>['token'=>'original']],['TOKEN'=>'original','token'=>'original']] as $v)contractCheck(dteProviderResponseToken($v)==='original');
foreach([['TOKEN'=>'uno','token'=>'dos'],['TOKEN'=>'   '],['TOKEN'=>12]] as $v)contractCheck(dteProviderResponseToken($v)===null);
$raw='{"error":{"code":"OF-06","token":"original"}}';
foreach([dteSandboxResult(400,$raw),dteCommercialEmissionResult(400,$raw)] as $r)contractCheck($r['status']==='uncertain'&&$r['provider_token']==='original');
$raw='{"TOKEN":"uno","token":"dos","error":{"code":"OF-08"}}';
contractCheck(dteCommercialEmissionResult(400,$raw)['status']==='uncertain');
$raw='{"TOKEN":"x","FOLIO":12,"error":null}';
contractCheck(dteCommercialEmissionResult(200,$raw)['status']==='uncertain');
contractCheck(dteLookupStatus(200,'{"status":"Aceptado","folio":"12","error":null}','12')['result']==='unexpected_response');
contractCheck(dteLookupStatus(200,'{"status":"Aceptado con Reparo","folio":"12"}','12')['sii_status']==='accepted_with_observations');
$blocked=false;
try{dteSandboxFileDecode('{"xml":"eA==","error":null}','xml');}catch(HttpError $e){$blocked=true;}
contractCheck($blocked);
echo "OK contrato de respuesta OpenFactura\n";
