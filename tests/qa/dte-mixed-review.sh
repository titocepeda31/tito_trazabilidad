# DTE mixed internal review: synthetic sales only; no provider or official DTE.
test "${GITHUB_ACTIONS:-}" = true
dtemix_path="/sales/$mix_bank_id/dte-mixed-review"
get_qa "$token" "$dtemix_path" | jq -e '.review.mode=="cash_sale" and .review.total_clp==2000 and .review.initial_received_clp==2000 and .review.initial_financed_clp==0 and .review.cash_clp==800 and .review.internal_draft_allowed and (.review.issues|length)==0 and (.review.lines|length)==2 and (.transmission_enabled|not)'
test "$(httpget "$other" "$dtemix_path")" = 404
test "$(httpget "$cashier" "$dtemix_path")" = 403
test "$(httpget "$token" "/sales/$saleid/dte-mixed-review")" = 409
get_qa "$token" "/sales/$mixid/dte-mixed-review" | jq -e '.review.total_clp==2000 and (.review.internal_draft_allowed|not) and (.review.issues|index("card_component_evidence_pending"))!=null and (.transmission_enabled|not)'
expect_status 409 "$token" /dte/documents "$(jq -nc --arg rid "$(qa_uuid)" --argjson s "$mixid" --argjson c "$cid" '{request_id:$rid,sale_id:$s,config_id:$c,document_type:39}')"
get_qa "$token" "/sales/$mix_bank_id/dte-preparation" | jq -e '.mixed_review.internal_draft_allowed and (.production_emission_enabled|not)'
# Registered synthetic receiver identity (sale captured before fixture profile was populated).
sql -e "UPDATE sales SET client_rut_snapshot='22222222-2' WHERE id=$mix_bank_id AND business_id=1; UPDATE habitual_clients SET billing_email='qa-buyer@example.invalid' WHERE business_id=1 AND id=101"
prestock=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
precash=$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE business_id=1")
mix_draft=$(jq -nc --arg rid "$(qa_uuid)" --argjson s "$mix_bank_id" --argjson c "$cid" '{request_id:$rid,sale_id:$s,config_id:$c,document_type:39}')
expect_status 403 "$cashier" /dte/documents "$mix_draft"
expect_status 201 "$token" /dte/documents "$mix_draft"
mix_doc=$(jq -er '.document_id' "$qa_tmp/response.json")
expect_status 200 "$token" /dte/documents "$mix_draft"
expect_status 409 "$token" /dte/documents "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$mix_draft")"
get_qa "$token" "/dte/documents/$mix_doc" | jq -e '.document.status=="draft" and .document.snapshot.official_folio==null and .document.snapshot.payment.commercial_method=="mixto" and .document.snapshot.payment.mixed_review.initial_received_clp==2000 and (.document.snapshot.payment.mixed_review.transmission_enabled|not) and (.document.snapshot.payment.mixed_review.lines|map(.amount_clp)|add)==2000'
test "$(httpget "$other" "/dte/documents/$mix_doc")" = 404
get_qa "$token" "$dtemix_path" | jq -e --argjson id "$mix_doc" '(.existing_draft.id|tonumber)==$id'
# Synthetic product tax classification, local calculation only; provider path must fail even after review.
tax_latest=$(sql -e "SELECT COALESCE(MAX(id),0) FROM product_tax_versions WHERE business_id=1 AND product_id=901")
expect_status 201 "$token" /dte/tax/products "$(jq -nc --arg rid "$(qa_uuid)" --arg day "$day" --argjson latest "$tax_latest" '{request_id:$rid,products:[{product_id:901,expected_version_id:(if $latest==0 then null else $latest end)}],treatment:"vat19",effective_on:$day,evidence_reference:"QA synthetic tax review"}')"
tax_review=$(post "/dte/documents/$mix_doc/tax/preview" '{}')
jq -e '.calculation.status=="reconciled" and .calculation.commercial_total_clp==2000 and (.calculation.net_clp+.calculation.vat_clp)==2000' <<< "$tax_review"
expect_status 201 "$token" "/dte/documents/$mix_doc/tax/review" "$(jq -nc --arg rid "$(qa_uuid)" --arg hash "$(jq -er '.preview_hash' <<< "$tax_review")" '{request_id:$rid,preview_hash:$hash,evidence_reference:"QA only",confirmed:true}')"
expect_status 409 "$token" "/dte/documents/$mix_doc/provider-preview" '{}'
jq -e '.error|contains("exclusivamente interno")' "$qa_tmp/response.json"
expect_status 503 "$token" "/dte/documents/$mix_doc/emit" "$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,payload_sha256:("0"*64),confirmed:true}')"
# Stored fingerprint rejects a corrupted component before review. Restore synthetic fixture after assertion.
sql -e "UPDATE sale_payment_lines SET amount_clp=amount_clp-1 WHERE business_id=1 AND sale_id=$mix_bank_id AND method='transferencia'"
expect_status 409 "$token" "/dte/documents/$mix_doc/tax/preview" '{}'
sql -e "UPDATE sale_payment_lines SET amount_clp=amount_clp+1 WHERE business_id=1 AND sale_id=$mix_bank_id AND method='transferencia'"
expect_status 200 "$token" "/dte/documents/$mix_doc/discard" '{"reason":"QA change internal document type"}'
expect_status 201 "$token" /dte/documents "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .document_type=33' <<< "$mix_draft")"
mix_inv=$(jq -er '.document_id' "$qa_tmp/response.json")
get_qa "$token" "/dte/documents/$mix_inv" | jq -e '.document.snapshot.document_type==33 and .document.snapshot.official_folio==null and .document.snapshot.commercial_total_clp==2000 and .document.snapshot.payment.mixed_review.internal_draft_allowed'
test "$(sql -e "SELECT COUNT(*) FROM dte_documents WHERE business_id=1 AND sale_id=$mix_bank_id AND status='draft'")" = 1
test "$(sql -e "SELECT COUNT(*) FROM dte_original_documents WHERE business_id=1 AND sale_id=$mix_bank_id")" = 0
test "$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")" = "$prestock"
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE business_id=1")" = "$precash"
echo 'DTE mixed review: cash/transfer internal receipt and invoice, local tax reconciliation, immutable breakdown, permissions, duplicate and provider/official emission blocks passed'

# Mixed credit pie review is read-only and reports financed amount at origin, never current debt.
sql -e "UPDATE products SET stock_qty=stock_qty+3 WHERE id=901 AND business_id=1"
kill "$api_pid" "$api_pid_2"
wait "$api_pid" || true
wait "$api_pid_2" || true
sed -i 's/function mixedPaymentOperationalEnabled():bool{return false;}/function mixedPaymentOperationalEnabled():bool{return true;}/' backend/private/mixed_payments.php
grep -Fq 'function mixedPaymentOperationalEnabled():bool{return true;}' backend/private/mixed_payments.php
php -S 127.0.0.1:8765 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
api_pid=$!
php -S 127.0.0.1:8766 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
api_pid_2=$!
for i in {1..30}; do if curl -fsS "$base/health" >/dev/null && curl -fsS "$base2/health" >/dev/null; then break; fi; sleep 1; done
dte_pie=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .installment_plan.initial_payment_method="mixto" | .installment_plan.initial_payments=[{method:"efectivo",amount_clp:200},{method:"transferencia",amount_clp:400,reference:"QA-DTE-PIE"}]' <<< "$plan")
expect_status 201 "$token" /credit/sales "$dte_pie"
dte_pie_sale=$(jq -er '.sale_id' "$qa_tmp/response.json")
dte_pie_account=$(jq -er '.account_id' "$qa_tmp/response.json")
cp "$qa_tmp/mixed_payments.php" backend/private/mixed_payments.php
grep -Fq 'function mixedPaymentOperationalEnabled():bool{return false;}' backend/private/mixed_payments.php
get_qa "$token" "/sales/$dte_pie_sale/dte-mixed-review" | jq -e '.review.mode=="credit_initial_payment" and .review.total_clp==3000 and .review.initial_received_clp==600 and .review.initial_financed_clp==2400 and .review.cash_clp==200 and (.review.lines|length)==2 and (.review.internal_draft_allowed|not) and (.review.issues|index("credit_with_initial_payments_requires_review"))!=null'
expect_status 409 "$token" /dte/documents "$(jq -nc --arg rid "$(qa_uuid)" --argjson s "$dte_pie_sale" --argjson c "$cid" '{request_id:$rid,sale_id:$s,config_id:$c,document_type:33}')"
test "$(httpget "$other" "/sales/$dte_pie_sale/dte-mixed-review")" = 404
# A subsequent cobro changes balance, not the initial evidence.
expect_status 201 "$token" "/credit/accounts/$dte_pie_account/payments" "$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,amount_clp:100,method:"efectivo"}')"
get_qa "$token" "/credit/accounts/$dte_pie_account" | jq -e '(.account.balance_clp|tonumber)==2300'
get_qa "$token" "/sales/$dte_pie_sale/dte-mixed-review" | jq -e '.review.initial_received_clp==600 and .review.initial_financed_clp==2400 and (.transmission_enabled|not)'
test "$(sql -e "SELECT COUNT(*) FROM dte_documents WHERE business_id=1 AND sale_id=$dte_pie_sale")" = 0
echo 'DTE mixed credit review: initial breakdown retained after payment, no draft or transmission, tenant isolation passed'
