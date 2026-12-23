<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/currency_units.php';
require __DIR__.'/../private/dte_tax.php';
require __DIR__.'/../private/dte_provider_preview.php';
require __DIR__.'/../private/dte_credit_notes.php';
require __DIR__.'/../private/dte_sandbox.php';
require __DIR__.'/../private/dte_sale_test.php';
function checkTestSale(bool $ok):void{if(!$ok)throw new RuntimeException('Prueba DTE venta fallida');}
function rejectTestSale(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Simulación inválida aceptada');}
$day='2026-12-03';
$fixture=['dte'=>['Encabezado'=>['Emisor'=>['RUTEmisor'=>'11111111-1','RznSoc'=>'EMISOR DEMO','GiroEmis'=>'VENTAS','DirOrigen'=>'CALLE DEMO','CmnaOrigen'=>'TALCA','Acteco'=>479100,'CdgSIISucur'=>'123'],'Receptor'=>['RUTRecep'=>'22222222-2','RznSocRecep'=>'RECEPTOR DEMO','GiroRecep'=>'VENTAS','Contacto'=>'PRUEBA','DirRecep'=>'CALLE DEMO','CmnaRecep'=>'TALCA']]]];
$lines=[['sale_item_id'=>1,'product_id'=>1,'product_name'=>'PRUEBA CUCHARA','sku'=>'A','sale_unit'=>'unidad','quantity'=>'2.000','commercial_clp'=>2380,'treatment'=>'vat19']];
$a=dteSaleTestSalePayload($fixture,$lines,33,$day,'efectivo',2380);
$b=dteSaleTestSalePayload($fixture,$lines,39,$day,'efectivo',2380);
checkTestSale($a['payload']['dte']['Detalle'][0]['PrcItem']===1000&&$b['payload']['dte']['Detalle'][0]['PrcItem']===1190);
checkTestSale($a['payload']['dte']['Encabezado']['Totales']['IVA']===380);
$o=['declared'=>['document_type'=>33,'folio'=>12,'issue_on'=>$day,'issuer_rut'=>'11111111-1','recipient_rut'=>'22222222-2','net_clp'=>2000,'vat_clp'=>380,'exempt_clp'=>0,'total_clp'=>2380],'lines'=>$a['snapshot']['lines']];
$source=dteSaleTestSimulatedSource($a['snapshot'],[['sale_item_id'=>1,'quantity'=>'1']],44,$day);
checkTestSale($source['lines'][0]['restocked']===false&&$source['amount_clp']===1190&&$source['source_kind']==='development_simulation');
$n=dteNcBuild($o,$source,[]);$p=dteSaleTestNotePayload($a['snapshot'],$fixture,$n,$day);
checkTestSale($n['reference_code']===3&&$p['dte']['Encabezado']['Totales']['MntTotal']===1190&&$p['dte']['Referencia'][0]['FolioRef']==='12');
$n=dteNcBuild($o,dteSaleTestSimulatedSource($a['snapshot'],[['sale_item_id'=>1,'quantity'=>'2']],44,$day),[]);
checkTestSale($n['reference_code']===1&&$n['totals']['total_clp']===2380);
foreach([[],[['sale_item_id'=>1,'quantity'=>'3']],[['sale_item_id'=>1,'quantity'=>'0.5']],[['sale_item_id'=>2,'quantity'=>'1']],[['sale_item_id'=>1,'quantity'=>'1'],['sale_item_id'=>1,'quantity'=>'1']]] as $q)rejectTestSale(fn()=>dteSaleTestSimulatedSource($a['snapshot'],$q,44,$day));
checkTestSale(dteSaleTestSource(44,33)===dteSaleTestSource(44,39)&&dteSaleTestSource(44,61)!==dteSaleTestSource(44,33));
echo "OK documentos de venta y NC simulada\n";

// Distinct dates and immutable original: each recorded return has its own identity.
$first=dteSaleTestSimulatedSource($a['snapshot'],[['sale_item_id'=>1,'quantity'=>'1']],44,'2026-12-04');
$first['source_kind']='customer_return';$first['source_id']=101;
$firstNote=dteNcBuild($o,$first,[]);
$second=$first;$second['source_id']=102;$second['created_at']='2026-12-10';
$secondNote=dteNcBuild($o,$second,[$firstNote]);
$secondPayload=dteSaleTestNotePayload($a['snapshot'],$fixture,$secondNote,'2026-12-10');
checkTestSale($secondNote['remaining_after_proposals_clp']===0&&$secondNote['reference_code']===3);
checkTestSale($secondPayload['dte']['Encabezado']['IdDoc']['FchEmis']==='2026-12-10'&&$secondPayload['dte']['Referencia'][0]['FchRef']===$day);
checkTestSale(dteSaleTestSource(44,61,101)!==dteSaleTestSource(44,61,102)&&dteSaleTestSource(44,61)==='note:44');
rejectTestSale(fn()=>dteNcBuild($o,$second,[$firstNote,$secondNote]));
echo "OK NC parciales en fechas distintas, saldo acumulado y clave histórica preservada\n";
