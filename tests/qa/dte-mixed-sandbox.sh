# Isolated mixed DTE provider simulation. No network request or real fiscal document.
test "${GITHUB_ACTIONS:-}" = true
test "$(sql -e 'SELECT DATABASE()')" = tito_qa
sbroot="/sales/$mix_bank_id/dte-test"
# The synthetic fixture is not a provider-issued credential or real customer identity.
kill "$api_pid" "$api_pid_2"
wait "$api_pid" || true
wait "$api_pid_2" || true
export TITO_OPENFACTURA_DEV_FIXTURE_1='{"test_only":true,"issuer":{"rut":"11111111-1","activity_code":"475201","name":"PRUEBA QA A","activity":"Comercio QA","address":"QA Calle 1","commune":"Talca","branch_code":"1"},"recipient":{"rut":"22222222-2","name":"PRUEBA QA B","activity":"Comercio QA","address":"QA Calle 2","commune":"Talca","contact":"QA"}}'
unset TITO_OPENFACTURA_DEV_KEY_1
export TITO_OPENFACTURA_DEV_EMIT_1=0 TITO_OPENFACTURA_DEV_SALES_1=0
qa_dte_restart() {
  php -S 127.0.0.1:8765 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
  api_pid=$!
  php -S 127.0.0.1:8766 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
  api_pid_2=$!
  for i in {1..30}; do if curl -fsS "$base/health" >/dev/null && curl -fsS "$base2/health" >/dev/null; then break; fi; sleep 1; done
}
qa_dte_restart
sbpre='{"document_type":33,"quantities":[]}'
expect_status 403 "$cashier" "$sbroot/preview" "$sbpre"
expect_status 404 "$other" "$sbroot/preview" "$sbpre"
expect_status 409 "$token" "$sbroot/preview" '{"document_type":39,"quantities":[]}'
expect_status 409 "$token" "/sales/$mixid/dte-test/preview" "$sbpre"
expect_status 409 "$token" "/sales/$dte_pie_sale/dte-test/preview" "$sbpre"
sbpreview=$(post "$sbroot/preview" "$sbpre")
jq -e '.environment=="development" and (.enabled|not) and (.production_enabled|not) and .payload.dte.Encabezado.IdDoc.FmaPago==1 and (.payload.dte.Encabezado.IdDoc|has("MedioPago")|not) and .payload.dte.Encabezado.Totales.MntTotal==2000 and (.payload.dte.Encabezado.Totales.MntNeto+.payload.dte.Encabezado.Totales.IVA)==2000' <<< "$sbpreview"
sbemit=$(jq -nc --arg rid "$(qa_uuid)" --arg sha "$(jq -er '.sha256' <<< "$sbpreview")" '{document_type:33,quantities:[],request_id:$rid,sha256:$sha,confirmed_test_only:true}')
expect_status 503 "$token" "$sbroot/emit" "$sbemit"
test "$(sql -e "SELECT COUNT(*) FROM dte_sale_test_attempts WHERE business_id=1 AND sale_id=$mix_bank_id")" = 0
echo 'DTE mixed sandbox preview: invoice cash/transfer, excluded receipt/card/credit, permissions and no-send guard passed'
# Stub the three provider-facing functions strictly in the disposable checkout.
kill "$api_pid" "$api_pid_2"
wait "$api_pid" || true
wait "$api_pid_2" || true
cp backend/private/dte_sandbox.php "$qa_tmp/dte_sandbox.php"
cp backend/private/dte_lab.php "$qa_tmp/dte_lab.php"
python3 - <<'PY'
from pathlib import Path
def prepend(path, signature, body):
    p=Path(path)
    s=p.read_text()
    assert s.count(signature)==1
    p.write_text(s.replace(signature,signature+'\n'+body+'\n',1))
prepend('backend/private/dte_sandbox.php','function dteSandboxSend(string $key,string $idempotency,string $body):array{',"""    if($key!=='QA-LOCAL-MOCK')throw new RuntimeException('QA mock only');
    $p=json_decode($body,true,64,JSON_THROW_ON_ERROR);$type=$p['dte']['Encabezado']['IdDoc']['TipoDTE'];
    if(!in_array($type,[33,61],true))throw new RuntimeException('QA mock type');
    return dteSandboxResult(201,json_encode(['TOKEN'=>'QA-LOCAL-MOCK','FOLIO'=>$type===33?900001:900002],JSON_THROW_ON_ERROR));""")
prepend('backend/private/dte_lab.php','function dteLabKey(int $biz,string $issuer):string{',"""    if($biz!==1||$issuer!=='11111111-1')throw new RuntimeException('QA mock identity');
    return 'QA-LOCAL-MOCK';""")
prepend('backend/private/dte_lab.php','function dteLabFetch(array $a,string $kind,string $key):string{',"""    if($key!=='QA-LOCAL-MOCK'||$kind!=='xml')throw new RuntimeException('QA mock XML only');
    $p=json_decode($a['payload_json'],true,64,JSON_THROW_ON_ERROR);$h=$p['dte']['Encabezado'];$h['IdDoc']['Folio']=(int)$a['folio'];
    $doc=new DOMDocument('1.0','UTF-8');$root=$doc->appendChild($doc->createElement('DTE'));$document=$root->appendChild($doc->createElement('Documento'));
    $append=static function($parent,$name,$value)use(&$append,$doc){$n=$parent->appendChild($doc->createElement($name));if(is_array($value)){foreach($value as $k=>$v)$append($n,$k,$v);}else{$n->appendChild($doc->createTextNode((string)$value));}};
    $append($document,'Encabezado',$h);foreach($p['dte']['Detalle'] as $item)$append($document,'Detalle',$item);foreach($p['dte']['Referencia']??[] as $ref)$append($document,'Referencia',$ref);
    return $doc->saveXML();""")
PY
export TITO_OPENFACTURA_DEV_EMIT_1=1 TITO_OPENFACTURA_DEV_SALES_1=1
qa_dte_restart
sb_cash=$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE business_id=1")
sb_stock=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
sb_returns=$(sql -e "SELECT COUNT(*) FROM customer_returns WHERE business_id=1")
expect_status 409 "$token" "$sbroot/emit" "$(jq -c '.sha256=("0"*64)' <<< "$sbemit")"
expect_status 201 "$token" "$sbroot/emit" "$sbemit"
jq -e '.status=="provider_confirmed" and .environment=="development" and (.production_enabled|not)' "$qa_tmp/response.json"
sb_invoice_id=$(jq -er '.attempt_id' "$qa_tmp/response.json")
expect_status 409 "$token" "$sbroot/emit" "$sbemit"
expect_status 404 "$other" "/dte/sale-test/$sb_invoice_id/files/xml" '{}'
expect_status 200 "$token" "/dte/sale-test/$sb_invoice_id/files/xml" '{}'
jq -e '.folio=="900001" and .document_type==33 and (.production_enabled|not)' "$qa_tmp/response.json"
sb_item=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$mix_bank_id AND product_id=901")
sb_nc=$(jq -nc --argjson id "$sb_item" '{document_type:61,quantities:[{sale_item_id:$id,quantity:"2"}]}')
# Same total but changed payment components must invalidate the original snapshot.
sql -e "UPDATE sale_payment_lines SET amount_clp=amount_clp+IF(method='efectivo',1,-1) WHERE business_id=1 AND sale_id=$mix_bank_id"
expect_status 409 "$token" "$sbroot/preview" "$sb_nc"
sql -e "UPDATE sale_payment_lines SET amount_clp=amount_clp-IF(method='efectivo',1,-1) WHERE business_id=1 AND sale_id=$mix_bank_id"
sb_nc_preview=$(post "$sbroot/preview" "$sb_nc")
jq -e '.environment=="development" and (.production_enabled|not) and .payload.dte.Encabezado.IdDoc.TipoDTE==61 and .payload.dte.Referencia[0].TpoDocRef=="33" and .payload.dte.Referencia[0].FolioRef=="900001" and .payload.dte.Encabezado.Totales.MntTotal==2000' <<< "$sb_nc_preview"
sb_nc_emit=$(jq -c --arg rid "$(qa_uuid)" --arg sha "$(jq -er '.sha256' <<< "$sb_nc_preview")" '.+{request_id:$rid,sha256:$sha,confirmed_test_only:true}' <<< "$sb_nc")
expect_status 201 "$token" "$sbroot/emit" "$sb_nc_emit"
sb_nc_id=$(jq -er '.attempt_id' "$qa_tmp/response.json")
expect_status 200 "$token" "/dte/sale-test/$sb_nc_id/files/xml" '{}'
jq -e '.folio=="900002" and .document_type==61' "$qa_tmp/response.json"
test "$(sql -e "SELECT COUNT(*) FROM dte_sale_test_attempts WHERE business_id=1 AND sale_id=$mix_bank_id AND status='provider_confirmed' AND xml_sha256 IS NOT NULL")" = 2
test "$(sql -e "SELECT COUNT(*) FROM dte_original_documents WHERE business_id=1 AND sale_id=$mix_bank_id")" = 0
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE business_id=1")" = "$sb_cash"
test "$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")" = "$sb_stock"
test "$(sql -e "SELECT COUNT(*) FROM customer_returns WHERE business_id=1")" = "$sb_returns"
echo 'DTE mixed MOCK ONLY: invoice, duplicate/stale guards, XML reconciliation, simulated NC, original fingerprint, zero official DTE or stock/cash/return changes passed'
# Remove only the two synthetic test rows to keep independent return regression fixtures intact.
sql -e "DELETE FROM dte_sale_test_attempts WHERE business_id=1 AND id=$sb_nc_id AND provider_token='QA-LOCAL-MOCK'; DELETE FROM dte_sale_test_attempts WHERE business_id=1 AND id=$sb_invoice_id AND provider_token='QA-LOCAL-MOCK'"
kill "$api_pid" "$api_pid_2"
wait "$api_pid" || true
wait "$api_pid_2" || true
cp "$qa_tmp/dte_sandbox.php" backend/private/dte_sandbox.php
cp "$qa_tmp/dte_lab.php" backend/private/dte_lab.php
unset TITO_OPENFACTURA_DEV_FIXTURE_1 TITO_OPENFACTURA_DEV_EMIT_1 TITO_OPENFACTURA_DEV_SALES_1
qa_dte_restart
