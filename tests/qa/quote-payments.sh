# #123, disposable MariaDB only; reuse quote-history creation fixture and POS gates.
quote_payments_qa(){
 test "${GITHUB_ACTIONS:-}" = true
 q123_restart(){ kill "$api_pid" "$api_pid_2";wait "$api_pid" || true;wait "$api_pid_2" || true;qa_dte_restart; }
 local simple_body simple_rid qa_author qa_operator quote_id quote_body revision q1 q2 body rid approval sold account before stock_before cash_before snapshot case_id
 qa_author=$(login quote-author@example.invalid);qa_operator=$(login quote-operator@example.invalid)
 sql -e 'UPDATE habitual_clients SET credit_enabled=1,credit_limit_clp=10000000 WHERE business_id=1 AND id=101; UPDATE products SET stock_qty=stock_qty+50,price_clp=1000 WHERE business_id=1 AND id=901'
 post /staff/permissions/17 '{"can_approve_discounts":true,"can_sell_credit":true}' | jq -e '.ok'
 q123_invariant(){ sql -e "SELECT CONCAT((SELECT COUNT(*) FROM sales),'/',(SELECT COUNT(*) FROM sale_commission_snapshots),'/',(SELECT COUNT(*) FROM cash_movements),'/',(SELECT COUNT(*) FROM credit_payments),'/',(SELECT COUNT(*) FROM sale_payment_lines),'/',(SELECT stock_qty FROM products WHERE id=901),'/',(SELECT qty FROM warehouse_stocks WHERE business_id=1 AND warehouse_id=901 AND product_id=901),'/',(SELECT COUNT(*) FROM quote_advance_movements))"; }
 q123_commission(){ test "$(sql -e "SELECT COUNT(*) FROM sale_commission_snapshots WHERE business_id=1 AND sale_id=$1 AND seller_id=16 AND commission_clp=25")" = 1;test "$(sql -e "SELECT COUNT(*) FROM sales s JOIN cash_sessions c ON c.id=s.cash_session_id AND c.business_id=s.business_id WHERE s.id=$1 AND s.sold_by=$2 AND c.cashier_id=$2")" = 1; }
 # Existing standard cash conversion must keep working.
 quote_new;q1=$quote_id;body='{"warehouse_id":901,"payment_method":"efectivo","serial_items":[]}'
 expect_status 201 "$qa_operator" "/quotes/$q1/convert" "$body";sold=$(jq -er '.sale_id' "$qa_tmp/response.json");q123_commission "$sold" 17
 before=$(q123_invariant);expect_status 200 "$qa_operator" "/quotes/$q1/convert" "$body";test "$(q123_invariant)" = "$before"
 # Closed mixed gate stays closed; no company flag is activated by application code.
 quote_new;q1=$quote_id
 body='{"warehouse_id":901,"payment_method":"mixto","serial_items":[],"payments":[{"method":"efectivo","amount_clp":400},{"method":"transferencia","amount_clp":600,"reference":"QA123-MIX-A"}],"financed_clp":0}'
 before=$(q123_invariant);expect_status 409 "$qa_operator" "/quotes/$q1/convert" "$body";test "$(q123_invariant)" = "$before"
 # Disposable server configuration only; same pre-existing cash+transfer pilot as POS.
 export TITO_MIXED_CASH_TRANSFER_QA_1=1
 q123_restart
 expect_status 422 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.payments[0].amount_clp=401' <<< "$body")"
 expect_status 422 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.payments[1].reference=null' <<< "$body")"
 expect_status 409 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.payments[1].method="debito"' <<< "$body")"
 expect_status 422 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.financed_clp=100' <<< "$body")"
 expect_status 422 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.payments=[{method:"transferencia",amount_clp:400,reference:"QA123-REPEAT"},{method:"transferencia",amount_clp:600,reference:"qa123-repeat"}]' <<< "$body")"
 test "$(q123_invariant)" = "$before"
 stock_before=$(sql -e 'SELECT stock_qty FROM products WHERE id=901');cash_before=$(sql -e 'SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements')
 expect_status 201 "$qa_operator" "/quotes/$q1/convert" "$body";sold=$(jq -er '.sale_id' "$qa_tmp/response.json");q123_commission "$sold" 17
 test "$(sql -e "SELECT COUNT(*) FROM sale_payment_lines WHERE sale_id=$sold AND business_id=1")" = 2
 test "$(sql -e "SELECT SUM(amount_clp) FROM sale_payment_lines WHERE sale_id=$sold AND business_id=1")" = 1000
 test "$(sql -e "SELECT stock_qty=$stock_before-1 FROM products WHERE id=901")" = 1
 test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$cash_before+400 FROM cash_movements")" = 1
 before=$(q123_invariant);expect_status 200 "$qa_operator" "/quotes/$q1/convert" "$body";test "$(q123_invariant)" = "$before"
 expect_status 409 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.payments[0].amount_clp=500|.payments[1].amount_clp=500' <<< "$body")"
 quote_new;q2=$quote_id;expect_status 409 "$qa_operator" "/quotes/$q2/convert" "$body";test "$(q123_invariant)" = "$before"
 echo 'QUOTE123 cash and restricted mixed payment validation/replay passed'
 # Credit: individual authorization is mandatory, bound to quote/revision, operator and turn.
 quote_new;q1=$quote_id;rid=$(qa_uuid)
 body=$(jq -nc --arg rid "$rid" --arg date "$(TZ=America/Santiago date -d '+30 days' +%F)" '{warehouse_id:901,payment_method:"credito",serial_items:[],credit_request_id:$rid,due_date:$date,initial_payment_clp:400,initial_payment_method:"efectivo",installments:[{due_on:$date,amount_clp:600}]}')
 before=$(q123_invariant)
 expect_status 403 "$qa_operator" "/quotes/$q1/convert" "$body"
 expect_status 422 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.installments[0].amount_clp=599' <<< "$body")"
 expect_status 422 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.initial_payment_method="mixto"' <<< "$body")"
 expect_status 200 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.approval_action="request"' <<< "$body")";approval=$(jq -er '.approval.id' "$qa_tmp/response.json")
 expect_status 200 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.approval_action="request"' <<< "$body")";test "$(jq -er '.approval.id' "$qa_tmp/response.json")" = "$approval"
 test "$(q123_invariant)" = "$before"
 expect_status 403 "$qa_operator" "/credit/approvals/$approval/decision" '{"decision":"approved"}'
 expect_status 404 "$other" "/credit/approvals/$approval/decision" '{"decision":"approved"}'
 expect_status 200 "$token" "/credit/approvals/$approval/decision" '{"decision":"approved"}'
 expect_status 409 "$qa_operator" "/quotes/$q1/convert" "$(jq -c '.initial_payment_clp=500|.installments[0].amount_clp=500' <<< "$body")"
 sql -e "UPDATE quotes SET revision=revision+1 WHERE business_id=1 AND id=$q1"
 expect_status 409 "$qa_operator" "/quotes/$q1/convert" "$body"
 sql -e "UPDATE quotes SET revision=revision-1 WHERE business_id=1 AND id=$q1"
 quote_new;q2=$quote_id;expect_status 409 "$qa_operator" "/quotes/$q2/convert" "$body"
 post /staff/permissions/17 '{"can_approve_discounts":true,"can_sell_credit":false}' | jq -e '.ok'
 expect_status 403 "$qa_operator" "/quotes/$q1/convert" "$body"
 post /staff/permissions/17 '{"can_approve_discounts":true,"can_sell_credit":true}' | jq -e '.ok'
 test "$(q123_invariant)" = "$before"
 stock_before=$(sql -e 'SELECT stock_qty FROM products WHERE id=901');cash_before=$(sql -e 'SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements')
 # Two PHP servers: one operation, one pie, one commission, one stock decrement.
 curl -sS -H "Authorization: Bearer $qa_operator" -H 'Content-Type: application/json' -d "$body" "$base/quotes/$q1/convert" > "$qa_tmp/q123-race-a.json" & local pa=$!
 curl -sS -H "Authorization: Bearer $qa_operator" -H 'Content-Type: application/json' -d "$body" "$base2/quotes/$q1/convert" > "$qa_tmp/q123-race-b.json" & local pb=$!
 wait "$pa";wait "$pb"
 sold=$(jq -er '.sale_id' "$qa_tmp/q123-race-a.json");test "$(jq -er '.sale_id' "$qa_tmp/q123-race-b.json")" = "$sold";q123_commission "$sold" 17
 account=$(sql -e "SELECT id FROM credit_accounts WHERE sale_id=$sold AND business_id=1")
 test "$(sql -e "SELECT COUNT(*) FROM credit_payments WHERE business_id=1 AND account_id=$account AND amount_clp=400")" = 1
 sql -e "SELECT installments_json FROM credit_installment_plans WHERE business_id=1 AND account_id=$account" | jq -e 'length==1 and .[0].amount_clp==600'
 test "$(sql -e "SELECT stock_qty=$stock_before-1 FROM products WHERE id=901")" = 1
 test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$cash_before+400 FROM cash_movements")" = 1
 test "$(sql -e "SELECT COUNT(*) FROM credit_sale_approvals WHERE id=$approval AND status='completed' AND used_sale_id=$sold")" = 1
 before=$(q123_invariant);expect_status 200 "$qa_operator" "/quotes/$q1/convert" "$body";test "$(q123_invariant)" = "$before"
 # Legacy one-medium abono without a calendar must still be disclosed exactly in approval.
 quote_new;q2=$quote_id;simple_rid=$(qa_uuid)
 simple_body=$(jq -c --arg rid "$simple_rid" 'del(.installments)|.credit_request_id=$rid|.approval_action="request"' <<< "$body")
 expect_status 200 "$qa_operator" "/quotes/$q2/convert" "$simple_body"
 jq -e '.approval.snapshot.initial_payment_clp==400 and .approval.snapshot.financed_clp==600 and .approval.snapshot.plan.initial_payment_method=="efectivo" and (.approval.snapshot.plan.installments|length)==0' "$qa_tmp/response.json"
 expect_status 200 "$qa_operator" "/credit/approvals/mine/$simple_rid/cancel" '{}'
 test "$(q123_invariant)" = "$before"
 # Admin uses existing one-medium pie, transfer reference collision guarded across mixed/credit.
 quote_new;q1=$quote_id
 body=$(jq -c 'del(.credit_request_id)|.initial_payment_method="transferencia"|.initial_payment_reference="QA123-MIX-A"' <<< "$body")
 expect_status 409 "$token" "/quotes/$q1/convert" "$body";test "$(q123_invariant)" = "$before"
 body=$(jq -c '.initial_payment_reference="QA123-CREDIT-A"' <<< "$body")
 expect_status 201 "$token" "/quotes/$q1/convert" "$body";sold=$(jq -er '.sale_id' "$qa_tmp/response.json");q123_commission "$sold" 11
 before=$(q123_invariant);quote_new;q2=$quote_id;expect_status 409 "$token" "/quotes/$q2/convert" "$body";test "$(q123_invariant)" = "$before"
 unset TITO_MIXED_CASH_TRANSFER_QA_1
 q123_restart
 echo 'QUOTE123 PASS: existing cash conversion, gated cash-transfer mixed, single-medium pie/credit installments and individual approvals, wrong sums/duplicate references/isolation/revocation/races, original author commission, operator cash, stock and replay invariants'
}
quote_payments_qa
