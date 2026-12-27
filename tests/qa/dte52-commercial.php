<?php
declare(strict_types=1);
// Only the disposable database restored by check-schema.sh. Never run on hosting.
if(getenv('GITHUB_ACTIONS')!=='true')throw new RuntimeException('CI only');
require __DIR__.'/../../backend/vendor/autoload.php';
ob_start();require __DIR__.'/../../backend/tests/dte_guide_transport_schema_test.php';ob_end_clean();
foreach(['origin_catalog','dte_originals','dte_sale_test','dte_tax','quotes','serials','reservations','warehouses','cash_register','warranties','receipt_xml','advance_fulfillment','advance_reservations','advance_reversals','advance_warranties','advance_dispatches','dte_attempt_history','dte_guide_recovery','dte_commercial_emission'] as $m)require_once __DIR__.'/../../backend/private/'.$m.'.php';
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

// Exercise advance domain using explicit, process-local, isolated QA flags.
// Advance flow is invoice-before-delivery; it is not the guide-before-invoice flow above.
$advanceSale=insertQa($db,'sales',['business_id'=>1,'sold_by'=>$uid,'request_id'=>dteSandboxUuid(),'payment_method'=>'efectivo','total_clp'=>2380,'warehouse_id'=>901,'client_id'=>$client['id'],'client_name_snapshot'=>$client['name'],'client_rut_snapshot'=>$client['rut'],'customer_mode'=>'registered','direct_payload_hash'=>str_repeat('e',64)]);
$advanceLine=insertQa($db,'sale_items',['sale_id'=>$advanceSale,'product_id'=>901,'product_name_snapshot'=>'Producto QA','quantity'=>'2.000','unit_price_clp'=>1190,'subtotal_clp'=>2380]);
$db->beginTransaction();$advanceRes=advanceReserveRecordedSale($db,1,$advanceSale,$uid,dteSandboxUuid());advanceWarrantyRecordTerms($db,1,$advanceSale);$db->commit();
$actor=['id'=>$uid,'business_id'=>1,'role'=>'admin'];$request=(new Slim\Psr7\Factory\ServerRequestFactory())->createServerRequest('POST','http://localhost/qa');
$part=advanceDispatchInput(['request_id'=>dteSandboxUuid(),'warehouse_id'=>901,'items'=>[['product_id'=>901,'quantity'=>'1.000','expected_pending_milli'=>2000]]]);
putenv('TITO_ADVANCE_DISPATCH_QA_'.$biz);
gr(fn()=>advancePersistDispatch($db,$actor,$advanceRes,$part,$request),403);
foreach(['TITO_ADVANCE_DISPATCH_QA_','TITO_ADVANCE_SALES_DEV_','TITO_OPENFACTURA_DEV_EMIT_','TITO_OPENFACTURA_DEV_SALES_'] as $flag)putenv($flag.$biz.'=1');
gc(advanceDispatchActorAllowed($actor),'QA gate for administrator only');
gr(fn()=>advancePersistDispatch($db,array_replace($actor,['role'=>'cashier']),$advanceRes,$part,$request),403);
$stockBefore=(float)$db->query('SELECT stock_qty FROM products WHERE id=901')->fetchColumn();
// No invoice proof -> no physical movement or delivery header.
gr(fn()=>advancePersistDispatch($db,$actor,$advanceRes,$part,$request));
gc((float)$db->query('SELECT stock_qty FROM products WHERE id=901')->fetchColumn()===$stockBefore,'Failed advance delivery preserves stock');
$db->beginTransaction();$built=dteSaleTestBuild($db,1,$advanceSale,33,[]);$db->rollBack();
$body=dteSandboxJson($built['payload']);$snap=dteSandboxJson($built['snapshot']);$issuer=$built['payload']['dte']['Encabezado']['Emisor']['RUTEmisor'];
$xml=dteLabFetch(['payload_json'=>$body,'folio'=>990033],'xml','QA-LOCAL-MOCK');
$invoiceAttempt=insertQa($db,'dte_sale_test_attempts',['business_id'=>1,'actor_id'=>$uid,'sale_id'=>$advanceSale,'source_key'=>'sale:'.$advanceSale,'request_id'=>dteSandboxUuid(),'idempotency_key'=>dteSandboxUuid(),'payload_sha256'=>hash('sha256',$body),'payload_json'=>$body,'snapshot_json'=>$snap,'snapshot_sha256'=>hash('sha256',$snap),'sandbox_rut'=>$issuer,'document_type'=>33,'issue_on'=>$day,'status'=>'provider_confirmed','folio'=>990033,'provider_token'=>'QA-LOCAL-MOCK','xml_bytes'=>$xml,'xml_sha256'=>hash('sha256',$xml)]);
$commercialBefore=invariants($db);
$one=advancePersistDispatch($db,$actor,$advanceRes,$part,$request);
gc(!$one['already_recorded']&&(int)$one['dispatch']['completes_commitment']===0&&$one['items'][0]['pending_after']==='1.000','Partial advance delivery exact pending quantity');
$internal=advanceGuideDraft($one,$proposal['transport']);$internal['reference']=advanceGuideOriginal($db,1,(int)$one['dispatch']['id']);
gc(advanceGuideFiscalReference($internal)['FolioRef']==='990033','Advance guide references pre-existing invoice, never a second invoice');
$db->beginTransaction();$preview=advanceGuideAttachDocument($db,1,$internal);$db->rollBack();
gc($preview['dte_preview']['Encabezado']['IdDoc']['TipoDTE']===52&&$preview['dte_preview']['Encabezado']['Totales']['MntTotal']===1190,'Partial guide preview from original invoice');
gc($preview['dte_preview']['Encabezado']['Transporte']['FchSalida']===$day&&!isset($preview['dte_preview']['Encabezado']['IdDoc']['FchSalida']),'Departure in Transporte');
$again=advancePersistDispatch($db,$actor,$advanceRes,$part,$request);gc($again['already_recorded'],'Partial delivery replay');
$stale=$part;$stale['request_id']=dteSandboxUuid();$partialState=invariants($db);
gr(fn()=>advancePersistDispatch($db,$actor,$advanceRes,$stale,$request),409);
gc(invariants($db)===$partialState,'Stale preview leaves inventory and cash unchanged');
$last=$part;$last['request_id']=dteSandboxUuid();$last['items'][901]['expected_pending_milli']=1000;$two=advancePersistDispatch($db,$actor,$advanceRes,$last,$request);
gc((int)$two['dispatch']['completes_commitment']===1&&$two['items'][0]['pending_after']==='0.000','Final advance delivery closes commitment');
$done=invariants($db);
gc((int)$done['sales']===(int)$commercialBefore['sales']&&(int)$done['items']===(int)$commercialBefore['items']&&$done['cash']===$commercialBefore['cash'],'No second sale/payment during advance delivery');
gc((float)$done['stock']===(float)$commercialBefore['stock']-2&&(int)$done['movements']===(int)$commercialBefore['movements']+2,'Exactly one stock movement per physical partial delivery');
$replay=advancePersistDispatch($db,$actor,$advanceRes,$part,$request);gc($replay['already_recorded']&&invariants($db)===$done,'Replay after completed commitment does not decrement again');
$excess=$last;$excess['request_id']=dteSandboxUuid();gr(fn()=>advancePersistDispatch($db,$actor,$advanceRes,$excess,$request),404);
gc(invariants($db)===$done,'Over-delivery preserves balances');
// Saved proposals do not count until an explicitly gated transactional execution.
function qaReversalPlan(PDO $db,int $sale,array $lines,int $uid):array{
    $db->beginTransaction();
    $ctx=advanceReversalContext($db,1,$sale);
    $input=advanceReversalInput(['request_id'=>dteSandboxUuid(),'reason'=>'QA reversión','lines'=>$lines]);
    $snap=advanceReversalSnapshot($ctx,$input);$hash=advanceReversalDigest($snap);
    $id=insertQa($db,'advance_reversal_plans',['business_id'=>1,'sale_id'=>$sale,'reservation_id'=>$ctx['reservation_id'],'created_by'=>$uid,'request_id'=>$input['request_id'],'payload_sha256'=>advanceReversalDigest($input),'snapshot_json'=>advanceReversalJson($snap),'snapshot_sha256'=>$hash,'reason'=>$input['reason']]);
    $db->commit();return [$id,$hash];
}
$lineReturn=[['sale_item_id'=>$advanceLine,'dispatch_id'=>(int)$one['dispatch']['id'],'return_quantity'=>'1.000']];
[$plan,$hash]=qaReversalPlan($db,$advanceSale,$lineReturn,$uid);
[$stalePlan,$staleHash]=qaReversalPlan($db,$advanceSale,$lineReturn,$uid);
$start=invariants($db);
gr(fn()=>advanceCommercialExecution($db,$actor,$advanceSale,$plan,901,$hash,$request),403);
putenv('TITO_ADVANCE_REVERSALS_QA_1=1');
gr(fn()=>advanceCommercialExecution($db,array_replace($actor,['role'=>'cashier']),$advanceSale,$plan,901,$hash,$request),403);
gr(fn()=>advanceCommercialExecution($db,$actor,$advanceSale,$plan,901,str_repeat('0',64),$request));
gc(invariants($db)===$start,'Rejected reversal preserves inventory and cash');
$r=advanceCommercialExecution($db,$actor,$advanceSale,$plan,901,$hash,$request);
$after=invariants($db);
gc(!$r['already_recorded']&&$r['result']['amount_clp']===1190&&!$r['result']['refund_confirmed']&&!$r['result']['commission_confirmed'],'Return registered, no money or commission');
gc((float)$after['stock']===(float)$start['stock']+1&&(int)$after['movements']===(int)$start['movements']+1&&$after['cash']===$start['cash']&&$after['sales']===$start['sales'],'Physical return exactly once');
gc(advanceCommercialExecution($db,$actor,$advanceSale,$plan,901,$hash,$request)['already_recorded']&&invariants($db)===$after,'Replay has no duplicate effects');
gr(fn()=>advanceCommercialExecution($db,$actor,$advanceSale,$stalePlan,901,$staleHash,$request));
$db->beginTransaction();$ctx=advanceReversalContext($db,1,$advanceSale);
gc($ctx['balances'][$advanceLine]['returned']===1000,'Return balance reconciled with ledger');
$coverage=dteOne($db,'SELECT * FROM sale_warranty_coverages WHERE business_id=? AND sale_id=? AND advance_dispatch_id=? AND kind=?',[1,$advanceSale,(int)$one['dispatch']['id'],'legal']);
$wi=warrantyAdvanceReturnInfo($db,1,$coverage);
gc($wi['returned_quantity']==='1.000'&&$wi['remaining_delivered_quantity']==='0.000'&&$wi['return_review_required'],'Warranty shows returned quantity without rewriting coverage');
$nc=dteSaleTestBuild($db,1,$advanceSale,61,[],$r['result']['return_id']);
gc($nc['snapshot']['totals']['total_clp']===1190&&$nc['snapshot']['reference']['folio']===990033,'QA note references original invoice, correct amount');
gr(fn()=>advanceGuardLegacySaleMutation($db,1,$advanceSale));$db->rollBack();
gc(invariants($db)===$after,'Preparing credit note does not return money or stock');
$cancelSale=insertQa($db,'sales',['business_id'=>1,'sold_by'=>$uid,'request_id'=>dteSandboxUuid(),'payment_method'=>'efectivo','total_clp'=>1190,'warehouse_id'=>901,'client_id'=>$client['id'],'client_name_snapshot'=>$client['name'],'client_rut_snapshot'=>$client['rut'],'customer_mode'=>'registered','direct_payload_hash'=>str_repeat('f',64)]);
$cancelLine=insertQa($db,'sale_items',['sale_id'=>$cancelSale,'product_id'=>901,'product_name_snapshot'=>'Producto QA','quantity'=>'1.000','unit_price_clp'=>1190,'subtotal_clp'=>1190]);
$db->beginTransaction();$cancelRes=advanceReserveRecordedSale($db,1,$cancelSale,$uid,dteSandboxUuid());advanceWarrantyRecordTerms($db,1,$cancelSale);$built=dteSaleTestBuild($db,1,$cancelSale,33,[]);$db->commit();
[$cancelPlan,$cancelHash]=qaReversalPlan($db,$cancelSale,[['sale_item_id'=>$cancelLine,'cancel_quantity'=>'1.000']],$uid);
$start=invariants($db);
gr(fn()=>advanceCommercialExecution($db,$actor,$cancelSale,$cancelPlan,901,$cancelHash,$request));
gc(invariants($db)===$start&&!advanceExecutionHasHistory($db,1,$cancelSale),'Missing invoice rolls back cancellation and return record');
$body=dteSandboxJson($built['payload']);$snap=dteSandboxJson($built['snapshot']);$issuer=$built['payload']['dte']['Encabezado']['Emisor']['RUTEmisor'];$xml=dteLabFetch(['payload_json'=>$body,'folio'=>990034],'xml','QA-LOCAL-MOCK');
insertQa($db,'dte_sale_test_attempts',['business_id'=>1,'actor_id'=>$uid,'sale_id'=>$cancelSale,'source_key'=>'sale:'.$cancelSale,'request_id'=>dteSandboxUuid(),'idempotency_key'=>dteSandboxUuid(),'payload_sha256'=>hash('sha256',$body),'payload_json'=>$body,'snapshot_json'=>$snap,'snapshot_sha256'=>hash('sha256',$snap),'sandbox_rut'=>$issuer,'document_type'=>33,'issue_on'=>$day,'status'=>'provider_confirmed','folio'=>990034,'provider_token'=>'QA-LOCAL-MOCK','xml_bytes'=>$xml,'xml_sha256'=>hash('sha256',$xml)]);
$c=advanceCommercialExecution($db,$actor,$cancelSale,$cancelPlan,901,$cancelHash,$request);
gc($c['result']['commitment_state']==='cancelled'&&invariants($db)===$start,'Cancellation without delivery releases commitment without stock/cash movement');
$db->beginTransaction();$ctx=advanceReversalContext($db,1,$cancelSale);
gc($ctx['balances'][$cancelLine]['cancelled']===1000&&$ctx['balances'][$cancelLine]['delivered']===0,'Cancellation exact ledger');$db->rollBack();
putenv('TITO_ADVANCE_REVERSALS_QA_1');
echo "RT003 REVERSAL QA: role and gate, physical return, duplicate, stale plan, cancellation, missing invoice rollback, original NC and zero cash PASSED\n";
foreach(['TITO_ADVANCE_DISPATCH_QA_','TITO_ADVANCE_SALES_DEV_','TITO_OPENFACTURA_DEV_EMIT_','TITO_OPENFACTURA_DEV_SALES_'] as $flag)putenv($flag.$biz);
gc(!advanceDispatchEnabled($biz),'QA gate disabled after test');
echo "DTE52 ADVANCE DOMAIN: missing invoice rollback, partial/final delivery, original invoice reference, exact stock/cash/movement conservation and replay PASSED (explicit isolated QA only)\n";
