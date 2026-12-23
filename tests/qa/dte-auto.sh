# Disposable CI only: existing schema + actual HTTP transactions, provider fully stubbed.
test "${GITHUB_ACTIONS:-}" = true
test "$(sql -e 'SELECT DATABASE()')" = tito_qa
kill "$api_pid" "$api_pid_2"; wait "$api_pid" || true; wait "$api_pid_2" || true
export TITO_OPENFACTURA_DEV_FIXTURE_1='{"test_only":true,"issuer":{"rut":"11111111-1","activity_code":"475201","name":"PRUEBA QA A","activity":"Comercio QA","address":"QA Calle 1","commune":"Talca","branch_code":"1"},"recipient":{"rut":"22222222-2","name":"PRUEBA QA B","activity":"Comercio QA","address":"QA Calle 2","commune":"Talca","contact":"QA"}}'
cp backend/private/dte_sandbox.php "$qa_tmp/dte_sandbox.php"
cp backend/private/dte_lab.php "$qa_tmp/dte_lab.php"
export QA_DTE_SEND_LOG="$qa_tmp/dte-auto-sends" QA_DTE_SEND_MODE="$qa_tmp/dte-auto-mode"
: > "$QA_DTE_SEND_LOG"
echo success > "$QA_DTE_SEND_MODE"
python3 - <<'PY'
from pathlib import Path
def prepend(path, signature, body):
    p=Path(path)
    s=p.read_text()
    assert s.count(signature)==1
    p.write_text(s.replace(signature,signature+'\n'+body+'\n',1))
prepend('backend/private/dte_sandbox.php','function dteSandboxSend(string $key,string $idempotency,string $body):array{',"""    if($key!=='QA-LOCAL-MOCK')throw new RuntimeException('QA mock only');
    $p=json_decode($body,true,64,JSON_THROW_ON_ERROR);$type=$p['dte']['Encabezado']['IdDoc']['TipoDTE'];
    if(!in_array($type,[33,39,61],true))throw new RuntimeException('QA mock type');
    file_put_contents(getenv('QA_DTE_SEND_LOG'),$type.PHP_EOL,FILE_APPEND|LOCK_EX);
    $mode=trim((string)file_get_contents(getenv('QA_DTE_SEND_MODE')));
    if($mode==='timeout')throw new RuntimeException('Simulated timeout');
    if($mode==='error')return dteSandboxResult(503,null);
    usleep(500000);
    return dteSandboxResult(201,json_encode(['TOKEN'=>'QA-LOCAL-MOCK','FOLIO'=>910000+count(file(getenv('QA_DTE_SEND_LOG'),FILE_IGNORE_NEW_LINES))],JSON_THROW_ON_ERROR));""")
prepend('backend/private/dte_lab.php','function dteLabKey(int $biz,string $issuer):string{',"""    if($biz!==1||$issuer!=='11111111-1')throw new RuntimeException('QA mock identity');
    return 'QA-LOCAL-MOCK';""")
prepend('backend/private/dte_lab.php','function dteLabFetch(array $a,string $kind,string $key):string{',"""    if($key!=='QA-LOCAL-MOCK'||!in_array($kind,['xml','pdf'],true))throw new RuntimeException('QA mock files only');
    if($kind==='pdf')return '%PDF-1.4 QA MOCK %%EOF';
    $p=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$p['dte']['Encabezado'];$h['IdDoc']['Folio']=(int)$a['folio'];
    $doc=new DOMDocument('1.0','UTF-8');$root=$doc->appendChild($doc->createElement('DTE'));$document=$root->appendChild($doc->createElement('Documento'));
    $append=static function($parent,$name,$value)use(&$append,$doc){$n=$parent->appendChild($doc->createElement($name));if(is_array($value)){foreach($value as $k=>$v)$append($n,$k,$v);}else{$n->appendChild($doc->createTextNode((string)$value));}};
    $append($document,'Encabezado',$h);foreach($p['dte']['Detalle'] as $item)$append($document,'Detalle',$item);foreach($p['dte']['Referencia']??[] as $ref)$append($document,'Referencia',$ref);
    return $doc->saveXML();""")
PY
export TITO_OPENFACTURA_DEV_EMIT_1=1 TITO_OPENFACTURA_DEV_SALES_1=1
qa_dte_restart
# Leave global payment/operational guards unchanged. Add synthetic stock through its trigger.
sql -e "UPDATE products SET stock_qty=stock_qty+20,price_clp=1190 WHERE id=901 AND business_id=1"
auto_sales=()
for n in 1 2 3 4 5 6; do
  b=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,payment_method:"efectivo",warehouse_id:901,customer_mode:"registered",client_id:101,items:[{product_id:901,quantity:2}]}')
  expect_status 201 "$token" /sales "$b"
  sid=$(jq -er '.sale_id' "$qa_tmp/response.json");auto_sales+=("$sid")
  expect_status 200 "$token" /sales "$b"
  test "$(jq -er '.sale_id' "$qa_tmp/response.json")" = "$sid"
done
auto_request(){ jq -nc --arg rid "$(qa_uuid)" --argjson type "$1" '{document_type:$type,request_id:$rid,confirmed_test_only:true}'; }
auto_invariant(){ sql -e "SELECT CONCAT((SELECT COUNT(*) FROM sales),'/',(SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements),'/',(SELECT stock_qty FROM products WHERE id=901),'/',(SELECT COUNT(*) FROM customer_returns),'/',(SELECT COUNT(*) FROM sale_refund_lines),'/',(SELECT COALESCE(SUM(amount_clp),0) FROM customer_returns))"; }
auto_before=$(auto_invariant)
# Auth + tenant isolation + strict consent and closed official routes.
expect_status 403 "$cashier" "/sales/${auto_sales[0]}/dte-test/auto" "$(auto_request 39)"
expect_status 404 "$other" "/sales/${auto_sales[0]}/dte-test/auto" "$(auto_request 39)"
expect_status 422 "$token" "/sales/${auto_sales[0]}/dte-test/auto" "$(auto_request 52)"
expect_status 422 "$token" "/sales/${auto_sales[0]}/dte-test/auto" "$(auto_request 61)"
expect_status 422 "$token" "/sales/${auto_sales[0]}/dte-test/auto" "$(auto_request 39 | jq '.confirmed_test_only=false')"
expect_status 422 "$token" "/sales/${auto_sales[0]}/dte-test/auto" "$(auto_request 39 | jq '.environment="production"')"
# Receipt: no separate preview/hash/second confirmation.
expect_status 201 "$token" "/sales/${auto_sales[0]}/dte-test/auto" "$(auto_request 39)"
auto_receipt=$(jq -er '.attempt_id' "$qa_tmp/response.json")
jq -e '.status=="provider_confirmed" and .folio>0 and (.production_enabled|not)' "$qa_tmp/response.json"
# Two PHP workers, same invoice source. Exactly one provider call and one durable row.
auto_invoice_body=$(auto_request 33)
path="/sales/${auto_sales[1]}/dte-test/auto"
race "$base" auto1 "$auto_invoice_body" & ar1=$!
race "$base2" auto2 "$auto_invoice_body" & ar2=$!
wait "$ar1";wait "$ar2"
test "$(cat "$qa_tmp/race-auto1.status")" = 201
test "$(cat "$qa_tmp/race-auto2.status")" = 201
test "$(sql -e "SELECT COUNT(*) FROM dte_sale_test_attempts WHERE business_id=1 AND sale_id=${auto_sales[1]}")" = 1
test "$(wc -l < "$QA_DTE_SEND_LOG")" = 2
test "$(auto_invariant)" = "$auto_before"
# Partial and full returns use persisted source lines and amounts, no second refund/stock move.
for i in 0 1; do
  sid=${auto_sales[$i]};q=$((i+1));li=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$sid")
  inv=$(sql -e "SELECT id FROM dte_sale_test_attempts WHERE business_id=1 AND sale_id=$sid AND document_type IN (33,39)")
  expect_status 200 "$token" "/dte/sale-test/$inv/files/xml" '{}'
  rb=$(jq -nc --arg rid "$(qa_uuid)" --argjson li "$li" --argjson q "$q" '{request_id:$rid,return_kind:"commercial",item_condition:"resellable",resolution:"refund",reason:"QA automatic recorded return",inspection_confirmed:true,items:[{sale_item_id:$li,quantity:$q}]}')
  expect_status 201 "$token" "/sales/$sid/returns" "$rb"
  reid=$(jq -er '.return_id' "$qa_tmp/response.json");amt=$(jq -er '.amount_clp' "$qa_tmp/response.json")
  expect_status 200 "$token" "/sales/$sid/returns" "$rb"
  before_note=$(auto_invariant)
  nb=$(auto_request 61 | jq --argjson id "$reid" '.+{return_id:$id}')
  expect_status 201 "$token" "/sales/$sid/dte-test/auto" "$nb"
  nid=$(jq -er '.attempt_id' "$qa_tmp/response.json")
  expect_status 201 "$token" "/sales/$sid/dte-test/auto" "$nb"
  jq -e '.reused and .status=="provider_confirmed"' "$qa_tmp/response.json"
  test "$(sql -e "SELECT JSON_EXTRACT(snapshot_json,'$.totals.total_clp') FROM dte_sale_test_attempts WHERE id=$nid")" = "$amt"
  test "$(sql -e "SELECT JSON_EXTRACT(snapshot_json,'$.reference_code') FROM dte_sale_test_attempts WHERE id=$nid")" = "$((i==0?3:1))"
  test "$(auto_invariant)" = "$before_note"
  test "$(sql -e "SELECT refund_status FROM customer_returns WHERE id=$reid")" = pending
  # One note per original remains a hard restriction, no automatic second partial.
  expect_status 409 "$token" "/sales/$sid/dte-test/auto" "$(auto_request 61 | jq '.return_id=999999')"
done
test "$(wc -l < "$QA_DTE_SEND_LOG")" = 4
# Non-eligible source, foreign source, arbitrary quantities; no provider calls.
expect_status 409 "$token" "/sales/${auto_sales[2]}/dte-test/auto" "$(auto_request 61 | jq '.return_id=999999')"
expect_status 422 "$token" "/sales/${auto_sales[2]}/dte-test/auto" "$(auto_request 61 | jq '.+{return_id:999999,quantities:[]}')"
# A recorded exchange has no fiscal refund source; reject it without touching commerce.
sid=${auto_sales[4]}
expect_status 201 "$token" "/sales/$sid/dte-test/auto" "$(auto_request 33)"
inv=$(jq -er '.attempt_id' "$qa_tmp/response.json")
expect_status 200 "$token" "/dte/sale-test/$inv/files/xml" '{}'
li=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$sid")
rb=$(jq -nc --arg rid "$(qa_uuid)" --argjson li "$li" '{request_id:$rid,return_kind:"commercial",item_condition:"resellable",resolution:"exchange",reason:"QA non fiscal exchange",inspection_confirmed:true,items:[{sale_item_id:$li,quantity:1}]}')
expect_status 201 "$token" "/sales/$sid/returns" "$rb"
exchange_id=$(jq -er '.return_id' "$qa_tmp/response.json")
before_block=$(auto_invariant)
expect_status 404 "$token" "/sales/$sid/dte-test/auto" "$(auto_request 61 | jq --argjson id "$exchange_id" '.return_id=$id')"
test "$(auto_invariant)" = "$before_block"
test "$(wc -l < "$QA_DTE_SEND_LOG")" = 5
# Failures are uncertain after reservation. Repetition reads existing row, never transmits.
for m in error timeout; do
  i=2;if [[ "$m" = timeout ]];then i=3;fi
  echo "$m" > "$QA_DTE_SEND_MODE"
  before_error=$(auto_invariant)
  eb=$(auto_request 33)
  expect_status 201 "$token" "/sales/${auto_sales[$i]}/dte-test/auto" "$eb"
  jq -e '.status=="uncertain" and .folio==null' "$qa_tmp/response.json"
  expect_status 201 "$token" "/sales/${auto_sales[$i]}/dte-test/auto" "$eb"
  jq -e '.reused and .status=="uncertain"' "$qa_tmp/response.json"
  test "$(auto_invariant)" = "$before_error"
  test "$(sql -e "SELECT COUNT(*) FROM sales WHERE business_id=1 AND id=${auto_sales[$i]} AND status='completed'")" = 1
  # Remove only this synthetic reserved/error test so the next independent case is testable.
  sql -e "DELETE FROM dte_sale_test_attempts WHERE business_id=1 AND sale_id=${auto_sales[$i]} AND status='uncertain'"
done
test "$(wc -l < "$QA_DTE_SEND_LOG")" = 7
seller_get(){
  local expected="$1" auth="$2" path="$3" actual
  actual=$(curl --max-time 30 -sS -o "$qa_tmp/response.json" -w '%{http_code}' -H "Authorization: Bearer $auth" "$base$path")
  test "$actual" = "$expected" || { cat "$qa_tmp/response.json"; return 1; }
}
# Cashier scope: synthetic commercial sales, assigned to the fixture cashier before emission.
echo success > "$QA_DTE_SEND_MODE"
for typ in 39 33; do
  b=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,payment_method:"efectivo",warehouse_id:901,customer_mode:"registered",client_id:101,items:[{product_id:901,quantity:1}]}')
  expect_status 201 "$token" /sales "$b"
  own=$(jq -er '.sale_id' "$qa_tmp/response.json")
  sql -e "UPDATE sales SET sold_by=12 WHERE business_id=1 AND id=$own"
  stable=$(auto_invariant);sends=$(wc -l < "$QA_DTE_SEND_LOG")
  rb=$(auto_request "$typ")
  expect_status 201 "$cashier" "/sales/$own/dte-test/auto" "$rb"
  attempt=$(jq -er '.attempt_id' "$qa_tmp/response.json")
  jq -e '.status=="provider_confirmed" and .production_enabled==false' "$qa_tmp/response.json"
  expect_status 201 "$cashier" "/sales/$own/dte-test/auto" "$rb"
  jq -e '.reused==true' "$qa_tmp/response.json"
  test "$(wc -l < "$QA_DTE_SEND_LOG")" = "$((sends+1))"
  seller_get 200 "$cashier" "/sales/$own/dte-test"
  jq -e '.attempts|length==1' "$qa_tmp/response.json"
  expect_status 200 "$cashier" "/dte/sale-test/$attempt/files/xml" '{}'
  expect_status 200 "$cashier" "/dte/sale-test/$attempt/files/pdf" '{}'
  expect_status 404 "$other" "/dte/sale-test/$attempt/files/xml" '{}'
  expect_status 403 "$cashier" "/sales/$own/dte-test/auto" "$(auto_request 61 | jq '.return_id=999999')"
  expect_status 403 "$cashier" "/sales/$own/dte-test/preview" '{"document_type":33}'
  expect_status 403 "$cashier" "/sales/$own/dte-test/emit" "$rb"
  test "$(auto_invariant)" = "$stable"
done
seller_get 403 "$cashier" "/sales/${auto_sales[0]}/dte-test"
expect_status 403 "$cashier" "/dte/sale-test/$auto_receipt/files/xml" '{}'
echo 'SELLER DTE: own receipt/invoice and XML, tenant/other seller denial, no NC/manual permissions, repeated request single send and commercial invariants PASSED'

# Official emission remains false, including with development configuration enabled.
php -r "require 'backend/private/bootstrap.php';require 'backend/private/dte_commercial_emission.php';if(dteCommercialEmissionEnabled(1)!==false)exit(1);"
test "$(sql -e 'SELECT COUNT(*) FROM dte_original_documents WHERE business_id=1 AND sale_id IN ('$(IFS=,; echo "${auto_sales[*]}")')')" = 0
echo 'DTE AUTO MOCK: receipt/invoice, full/partial returns, strict inputs, permissions, isolation, concurrent source idempotency, provider error/timeout, commercial conservation and official guard PASSED'
