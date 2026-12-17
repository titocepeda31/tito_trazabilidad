<?php
declare(strict_types=1);
require __DIR__.'/../private/bootstrap.php';
require __DIR__.'/../private/habitual_credit.php';
require __DIR__.'/../private/quotes.php';
require __DIR__.'/../private/dte.php';
require __DIR__.'/../private/dte_provider_preview.php';
require __DIR__.'/../private/dte_originals.php';
require __DIR__.'/../private/dte_commercial_files.php';
require __DIR__.'/../private/dte_commercial_reconciliation.php';
require __DIR__.'/../private/receipt_xml.php';
function xmlAssert(bool $condition):void{if(!$condition)throw new RuntimeException('Prueba factura externa fallida');}
function xmlReject(callable $f):void{try{$f();}catch(HttpError $e){return;}throw new RuntimeException('Factura externa incorrecta aceptada');}
$raw='<DTE xmlns="http://www.sii.cl/SiiDte"><Documento><Encabezado><IdDoc><TipoDTE>33</TipoDTE><Folio>900001</Folio><FchEmis>2025-12-02</FchEmis><FmaPago>1</FmaPago></IdDoc><Emisor><RUTEmisor>11111111-1</RUTEmisor></Emisor><Receptor><RUTRecep>22222222-2</RUTRecep></Receptor><Totales><MntNeto>1000</MntNeto><TasaIVA>19</TasaIVA><IVA>190</IVA><MntTotal>1190</MntTotal></Totales></Encabezado><Detalle><NroLinDet>1</NroLinDet><NmbItem>Cocina</NmbItem><QtyItem>2</QtyItem><PrcItem>500</PrcItem><MontoItem>1000</MontoItem></Detalle></Documento></DTE>';
$d=dteOriginalXmlDeclared(receiptXmlDecode(base64_encode($raw)));
xmlAssert($d['folio']===900001&&$d['total_clp']===1190&&$d['issuer_rut']==='11111111-1');
$s=['document_type'=>33,'sale_id'=>5,'commercial_total_clp'=>1190,'issuer'=>['rut'=>'11111111-1'],'recipient'=>['rut'=>'22222222-2'],'payment'=>['commercial_method'=>'transferencia','credit_account_id'=>null],'lines'=>[['sale_item_id'=>7,'product_id'=>8,'product_name'=>'Cocina','sku'=>'COC-1','quantity'=>'2.000','unit_price_clp'=>595,'subtotal_clp'=>1190,'serial_numbers'=>[]]]];
$r=['document_type'=>33,'sale_on'=>'2025-12-02','calculation'=>['status'=>'reconciled','issues'=>[],'net_clp'=>1000,'exempt_clp'=>0,'vat_clp'=>190,'total_clp'=>1190,'commercial_total_clp'=>1190],'line_calculation'=>['complete'=>true,'issues'=>[]],'lines'=>[['sale_item_id'=>7,'product_id'=>8,'product_name'=>'Cocina','quantity'=>'2.000','commercial_clp'=>1190,'treatment'=>'vat19','policy_id'=>1,'tax_detail'=>['net_clp'=>1000,'vat_clp'=>190,'exempt_clp'=>0,'non_taxable_clp'=>0,'total_clp'=>1190]]]];
$o=dteOriginalXmlMatch($raw,$d,$s,$r);
xmlAssert($o['sale_id']===5&&$o['external_xml']['sha256']===hash('sha256',$raw)&&base64_decode($o['external_xml']['base64'],true)===$raw&&$o['verification_status']==='pending_verification'&&!$o['external_xml']['signature_verified']);
foreach(['<QtyItem>2'=>'<QtyItem>3','<NmbItem>Cocina'=>'<NmbItem>Horno','<FmaPago>1'=>'<FmaPago>2','<PrcItem>500'=>'<PrcItem>501','<MontoItem>1000'=>'<MontoItem>999'] as $before=>$after){$bad=str_replace($before,$after,$raw);xmlReject(fn()=>dteOriginalXmlMatch($bad,dteOriginalXmlDeclared($bad),$s,$r));}
xmlReject(fn()=>dteOriginalXmlDeclared(str_replace('<TasaIVA>19','<TasaIVA>20',$raw)));
xmlReject(fn()=>dteOriginalXmlDeclared(str_replace('<TipoDTE>33','<TipoDTE>61',$raw)));
xmlReject(fn()=>dteOriginalXmlDeclared('<!DOCTYPE DTE [<!ENTITY x "test">]>'.$raw));
$bad=str_replace('22222222-2','11111111-1',$raw);xmlReject(fn()=>dteOriginalXmlMatch($bad,dteOriginalXmlDeclared($bad),$s,$r));
$bad=str_replace('2025-12-02','2025-12-03',$raw);xmlReject(fn()=>dteOriginalXmlMatch($bad,dteOriginalXmlDeclared($bad),$s,$r));

foreach(['<CodImpAdic>24</CodImpAdic>','<OtrMnda><PrcOtrMon>1</PrcOtrMon></OtrMnda>','<SubDscto><TpoDscto>%</TpoDscto><ValorDscto>1</ValorDscto></SubDscto>','<SubRecargo><TpoRecargo>%</TpoRecargo><ValorRecargo>1</ValorRecargo></SubRecargo>'] as $extra){
    $bad=str_replace('</Detalle>',$extra.'</Detalle>',$raw);xmlReject(fn()=>dteOriginalXmlDeclared($bad));
}
xmlReject(fn()=>dteOriginalXmlDeclared(preg_replace('/<Detalle>.*?<\/Detalle>/','',$raw)));
$exempt=str_replace(['<TipoDTE>33</TipoDTE>','<MntNeto>1000</MntNeto><TasaIVA>19</TasaIVA><IVA>190</IVA>','<NmbItem>Cocina</NmbItem>','<PrcItem>500</PrcItem>','<MontoItem>1000</MontoItem>'],['<TipoDTE>34</TipoDTE>','<MntExe>1190</MntExe>','<IndExe>1</IndExe><NmbItem>Cocina</NmbItem>','<PrcItem>595</PrcItem>','<MontoItem>1190</MontoItem>'],$raw);
$es=$s;$es['document_type']=34;
$er=$r;$er['document_type']=34;$er['calculation']['net_clp']=0;$er['calculation']['vat_clp']=0;$er['calculation']['exempt_clp']=1190;
$er['lines'][0]['treatment']='exempt';$er['lines'][0]['tax_detail']=['net_clp'=>0,'vat_clp'=>0,'exempt_clp'=>1190,'non_taxable_clp'=>0,'total_clp'=>1190];
$eo=dteOriginalXmlMatch($exempt,dteOriginalXmlDeclared($exempt),$es,$er);xmlAssert($eo['declared']['document_type']===34&&$eo['declared']['exempt_clp']===1190);
$bad=str_replace('<IndExe>1</IndExe>','',$exempt);xmlReject(fn()=>dteOriginalXmlMatch($bad,dteOriginalXmlDeclared($bad),$es,$er));
$credit=str_replace('<FmaPago>1</FmaPago>','<FmaPago>2</FmaPago><FchVenc>2026-01-02</FchVenc>',$raw);
$cs=$s;$cs['payment']=['commercial_method'=>'otro','credit_account_id'=>42,'due_date'=>'2026-01-02','credit_reference'=>['account_id'=>42,'mode'=>'CLP_FIXED','unpaid_at_preview'=>true,'original_total_clp'=>1190,'due_date'=>'2026-01-02']];
$co=dteOriginalXmlMatch($credit,dteOriginalXmlDeclared($credit),$cs,$r);xmlAssert($co['payment']['credit_account_id']===42);
$bad=str_replace('<FchVenc>2026-01-02</FchVenc>','<FchVenc>2026-01-03</FchVenc>',$credit);xmlReject(fn()=>dteOriginalXmlMatch($bad,dteOriginalXmlDeclared($bad),$cs,$r));

echo "OK factura de venta XML externa\n";
