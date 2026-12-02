<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/receipt_xml.php';
function checkXml(bool $v):void{if(!$v)throw new RuntimeException('Prueba XML fallida');}
function rejectXml(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('XML inseguro o incorrecto aceptado');}
$raw='<DTE xmlns="http://www.sii.cl/SiiDte"><Documento><Encabezado><IdDoc><TipoDTE>33</TipoDTE><Folio>900001</Folio><FchEmis>2026-12-02</FchEmis></IdDoc><Emisor><RUTEmisor>11111111-1</RUTEmisor><RznSoc>PROVEEDOR DEMO</RznSoc></Emisor><Receptor><RUTRecep>22222222-2</RUTRecep></Receptor><Totales><MntNeto>1000</MntNeto><IVA>190</IVA><MntTotal>1190</MntTotal></Totales></Encabezado><Detalle><NroLinDet>1</NroLinDet><CdgItem><TpoCodigo>INT1</TpoCodigo><VlrCodigo>COC-004</VlrCodigo></CdgItem><NmbItem>Cocina</NmbItem><QtyItem>2</QtyItem><UnmdItem>UN</UnmdItem><PrcItem>500</PrcItem><MontoItem>1000</MontoItem></Detalle></Documento></DTE>';
$d=receiptXmlParse(receiptXmlDecode(base64_encode($raw)));
checkXml($d['blockers']===[]&&$d['items'][0]['unit_cost_clp']===500&&$d['total']===1190);
receiptXmlValidateItems($d,[['quantity'=>2,'unit_cost_clp'=>500]]);
rejectXml(fn()=>receiptXmlValidateItems($d,[['quantity'=>1,'unit_cost_clp'=>500]]));
rejectXml(fn()=>receiptXmlDecode(base64_encode('<!DOCTYPE DTE [<!ENTITY x SYSTEM "file:///etc/passwd">]>'.$raw)));
rejectXml(fn()=>receiptXmlParse(str_replace('<TipoDTE>33','<TipoDTE>61',$raw)));
checkXml(receiptXmlParse(str_replace('<MntTotal>1190','<MntTotal>1191',$raw))['blockers']!==[]);
checkXml(receiptXmlParse(str_replace('</Documento>','<Referencia><TpoDocRef>52</TpoDocRef></Referencia></Documento>',$raw))['blockers']!==[]);
checkXml(receiptXmlUnit('UN')==='unidad'&&receiptXmlUnit('caja')===null);
$p=[['id'=>1,'sku'=>'COC-004','barcode'=>null,'name'=>'Cocina']];
checkXml(receiptXmlCandidates($d['items'][0],$p,[])===['candidates'=>[1],'suggested_id'=>null]);
checkXml(receiptXmlCandidates($d['items'][0],$p,[['code_type'=>'INT1','code_value'=>'COC-004','product_id'=>1]])['suggested_id']===1);
checkXml(receiptXmlSupplierState([])==='missing');
checkXml(receiptXmlSupplierState([['is_active'=>1]])==='active');
checkXml(receiptXmlSupplierState([['is_active'=>0]])==='inactive');
checkXml(receiptXmlSupplierState([['is_active'=>1],['is_active'=>0]])==='ambiguous');
echo "OK recepción XML\n";
