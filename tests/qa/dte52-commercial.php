<?php
declare(strict_types=1);
// Only the disposable database restored by check-schema.sh. Never run on hosting.
if(getenv('GITHUB_ACTIONS')!=='true')throw new RuntimeException('CI only');
require __DIR__.'/../../backend/vendor/autoload.php';
ob_start();require __DIR__.'/../../backend/tests/dte_guide_transport_schema_test.php';ob_end_clean();
foreach(['dte_tax','quotes','serials','reservations','warehouses','cash_register','warranties','receipt_xml','advance_fulfillment','advance_reservations','advance_reversals','advance_warranties','advance_dispatches','dte_attempt_history','dte_guide_recovery','dte_commercial_emission'] as $m)require_once __DIR__.'/../../backend/private/'.$m.'.php';
$db=db();if($db->query('SELECT DATABASE()')->fetchColumn()!=='tito_qa')throw new RuntimeException('Disposable QA database required');
function gc(bool $ok,string $why):void{if(!$ok)throw new RuntimeException($why);}
function gr(callable $fn,int $code=409):void{try{$fn();}catch(HttpError $e){gc($e->status===$code,'Unexpected rejection '.$e->getMessage());return;}throw new RuntimeException('Expected guide rejection');}
function insertQa(PDO $db,string $table,array $values):int{
    $keys=array_keys($values);$db->prepare('INSERT INTO '.$table.'('.implode(',',$keys).') VALUES('.implode(',',array_fill(0,count($keys),'?')).')')->execute(array_values($values));return (int)$db->lastInsertId();
}
function invariants(PDO $db):array{return $db->query('SELECT (SELECT COUNT(*) FROM sales) AS sales,(SELECT COUNT(*) FROM sale_items) AS items,(SELECT COUNT(*) FROM stock_movements) AS movements,(SELECT stock_qty FROM products WHERE id=901) AS stock,(SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements) AS cash')->fetch();}
$day=quoteToday();$uid=11;$biz=1;$sale=(int)($argv[1]??0);
$row=dteOne($db,'SELECT * FROM sales WHERE business_id=1 AND id=?',[$sale]);gc($row!==null,'Existing recorded QA sale required');
$line=dteOne($db,'SELECT * FROM sale_items WHERE sale_id=?',[$sale]);$client=dteOne($db,'SELECT * FROM habitual_clients WHERE business_id=1 AND id=?',[$row['client_id']]);
$quote=insertQa($db,'quotes',['business_id'=>1,'created_by'=>$uid,'request_id'=>dteSandboxUuid(),'payload_hash'=>str_repeat('a',64),'customer_name'=>$client['name'],'valid_until'=>$day,'client_id'=>$client['id'],'total_clp'=>$row['total_clp']]);
$res=insertQa($db,'serial_reservations',['business_id'=>1,'warehouse_id'=>901,'client_id'=>$client['id'],'client_name'=>$client['name'],'created_by'=>$uid,'request_id'=>dteSandboxUuid(),'payload_hash'=>str_repeat('b',64),'sale_id'=>$sale,'quote_id'=>$quote,'status'=>'dispatched']);
$dispatch=insertQa($db,'quote_dispatches',['business_id'=>1,'quote_id'=>$quote,'reservation_id'=>$res,'sale_id'=>$sale,'actor_id'=>$uid,'request_id'=>dteSandboxUuid(),'payload_hash'=>str_repeat('c',64),'total_clp'=>$row['total_clp']]);
$before=invariants($db);$db->beginTransaction();$src=dteGuideSource($db,1,$dispatch);$db->rollBack();
gc($src['sale_id']===$sale&&$src['warehouse_id']===901&&$src['recipient']['client_id']===(int)$row['client_id'],'Dispatch/client/warehouse linkage');
gc($src['lines'][0]['sale_item_id']===(int)$line['id']&&$src['lines'][0]['quantity']===$line['quantity'],'Exact recorded delivery lines');
gr(fn()=>dteGuideSource($db,2,$dispatch),404);
// Real generators; historical provider result seeded as a FIXTURE, never an emission.
$snapshot['sale_id']=$sale;$snapshot['lines']=[['sale_item_id'=>(int)$line['id'],'serial_numbers'=>[]]];
$snapshot['recipient']=['rut'=>$client['rut'],'name'=>$client['name'],'business_activity'=>$client['business_activity'],'billing_email'=>'qa@example.invalid','address'=>$client['address'],'commune'=>$client['commune']];
$taxLines=[['sale_item_id'=>(int)$line['id'],'product_id'=>901,'product_name'=>$src['lines'][0]['product_name'],'quantity'=>$line['quantity'],'commercial_clp'=>(int)$line['subtotal_clp'],'treatment'=>'vat19']];
$calc=dteTaxCalculate($taxLines,'gross',33,(int)$row['total_clp']);$detail=dteTaxDetail($taxLines,$calc);
$review=['sale_on'=>$day,'document_type'=>33,'calculation'=>$calc,'line_calculation'=>$detail,'lines'=>$detail['lines']];
$proposal['source']=$src;$proposal['transport']['departure_on']=$day;
$log=['arrival_on'=>$day,'departure_time'=>'10:15','trailer_plate'=>'','lines'=>[['unit'=>'UN','description'=>'Producto QA']]];
$payload=dteGuideProviderPayload($snapshot,$review,$proposal,$log,$day);
$config=(int)$db->query('SELECT id FROM dte_config_versions WHERE business_id=1 ORDER BY id DESC LIMIT 1')->fetchColumn();
$reviewId=(int)$db->query('SELECT id FROM dte_tax_reviews WHERE business_id=1 ORDER BY id DESC LIMIT 1')->fetchColumn();
$draftSnapshot=['source'=>$src];$draftJson=dteSandboxJson($draftSnapshot);
$draftId=insertQa($db,'dte_dispatch_guide_drafts',['business_id'=>1,'dispatch_id'=>$dispatch,'sale_id'=>$sale,'config_id'=>$config,'snapshot_json'=>$draftJson,'snapshot_sha256'=>hash('sha256',$draftJson),'actor_id'=>$uid,'request_id'=>dteSandboxUuid(),'payload_hash'=>str_repeat('d',64)]);
$raw=dteSandboxJson($payload);$attempt=insertQa($db,'dte_guide_attempts',['business_id'=>1,'dispatch_id'=>$dispatch,'draft_id'=>$draftId,'review_id'=>$reviewId,'actor_id'=>$uid,'request_id'=>dteSandboxUuid(),'idempotency_key'=>dteSandboxUuid(),'payload_json'=>$raw,'payload_sha256'=>hash('sha256',$raw),'logistics_json'=>dteSandboxJson($log),'issuer_rut'=>$payload['dte']['Encabezado']['Emisor']['RUTEmisor'],'issue_on'=>$day,'status'=>'uncertain','provider_code'=>'OF-08']);
gr(fn()=>dteGuideAttemptGuard($db,1,$dispatch));
gr(fn()=>dteInvoicePayloadForSale($db,1,$snapshot,$review,$day));
foreach([[0,null],[503,null],[400,'{"error":{"code":"OF-08"}}']] as [$http,$body])gc(in_array(dteCommercialEmissionResult($http,$body)['status'],['uncertain','rejected_review'],true),'Validation or uncertainty never triggers a retry');
// Confirmed without reconciled XML still must not feed an invoice.
$db->prepare("UPDATE dte_guide_attempts SET status='provider_confirmed',folio=990052 WHERE id=?")->execute([$attempt]);
gr(fn()=>dteInvoicePayloadForSale($db,1,$snapshot,$review,$day));
$xml='<DTE><Documento><Encabezado><IdDoc><TipoDTE>52</TipoDTE><Folio>990052</Folio></IdDoc></Encabezado></Documento></DTE>';
// This is a historical reconciliation fixture, NOT a signed or schema-certified XML.
insertQa($db,'dte_guide_reconciliations',['business_id'=>1,'attempt_id'=>$attempt,'actor_id'=>$uid,'xml_sha256'=>hash('sha256',$xml),'xml_bytes'=>$xml,'byte_size'=>strlen($xml)]);
$invoice=dteInvoicePayloadForSale($db,1,$snapshot,$review,$day);
gc($invoice['payload']['dte']['Referencia'][0]===['NroLinRef'=>1,'TpoDocRef'=>'52','FolioRef'=>'990052','FchRef'=>$day],'Invoice reference from reconciled guide');
gc(invariants($db)===$before,'Guide and later invoice preparation must not touch commercial inventory/cash');
$bad=$snapshot;$bad['lines'][0]['serial_numbers']=[['unit_id'=>999,'serial_number'=>'FOREIGN']];gr(fn()=>dteInvoicePayloadForSale($db,1,$bad,$review,$day));
$changed=$payload;$changed['dte']['Encabezado']['Receptor']['RUTRecep']='11111111-1';$badRaw=dteSandboxJson($changed);
$db->prepare('UPDATE dte_guide_attempts SET payload_json=?,payload_sha256=? WHERE id=?')->execute([$badRaw,hash('sha256',$badRaw),$attempt]);
gr(fn()=>dteInvoicePayloadForSale($db,1,$snapshot,$review,$day));
$db->prepare('UPDATE dte_guide_attempts SET payload_json=?,payload_sha256=? WHERE id=?')->execute([$raw,hash('sha256',$raw),$attempt]);
gc(invariants($db)===$before,'Invalid guide evidence preserves commercial operation');
gc(!dteGuideEmissionEnabled(1)&&!dteCommercialEmissionEnabled(1)&&!advanceDispatchEnabled(),'All official and advance-dispatch gates remain closed');
echo "DTE52 COMMERCIAL: dispatch/client/warehouse/lines, foreign company, uncertain/duplicate guards, later invoice reference and zero repeated inventory/cash PASSED\n";
