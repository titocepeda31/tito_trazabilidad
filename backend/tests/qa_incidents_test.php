<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/qa_incidents.php';
$b=['request_id'=>'test','module_code'=>'sales','title'=>'Prueba','priority'=>'high','description'=>'Detalle','steps'=>'Paso 1','expected_result'=>'A','observed_result'=>'B'];
$v=qaIncidentInput($b);
if(count($v)!==8||$v[0]!=='sales'||$v[7]!==null)throw new RuntimeException('Incidencia inválida');
foreach([['priority'=>'invalid'],['module_code'=>'foreign'],['title'=>' '],['business_id'=>99],['steps'=>str_repeat('a',3001)]] as $x){$blocked=false;try{qaIncidentInput(array_replace($b,$x));}catch(HttpError $e){$blocked=$e->status===422;}if(!$blocked)throw new RuntimeException('Entrada inválida aceptada');}
foreach([['open','in_progress'],['in_progress','resolved'],['resolved','verified'],['verified','open']] as [$a,$b])if(!qaIncidentTransition($a,$b))throw new RuntimeException('Transición válida rechazada');
foreach([['open','verified'],['open','resolved'],['verified','resolved'],['unknown','open']] as [$a,$b])if(qaIncidentTransition($a,$b))throw new RuntimeException('Transición inválida aceptada');
echo "OK incidencias QA\n";
