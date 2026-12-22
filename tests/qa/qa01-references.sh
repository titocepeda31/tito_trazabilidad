# Sourced by check-schema.sh, only inside the disposable CI fixture.
test "${GITHUB_ACTIONS:-}" = true
qa_uuid() { cat /proc/sys/kernel/random/uuid; }
qa_accept() {
  local q="$1" revision
  revision=$(get_qa "$token" "/quotes/$q" | jq -er '.quote.revision|tonumber')
  post "/quotes/$q/status" "$(jq -nc --arg rid "$(qa_uuid)" --argjson rev "$revision" '{request_id:$rid,revision:$rev,status:"sent"}')" | jq -e '.ok'
  revision=$(get_qa "$token" "/quotes/$q" | jq -er '.quote.revision|tonumber')
  post "/quotes/$q/status" "$(jq -nc --arg rid "$(qa_uuid)" --argjson rev "$revision" '{request_id:$rid,revision:$rev,status:"accepted",note:"QA simulated acceptance"}')" | jq -e '.ok'
}
# Additional mixed transfer scenario on CI-only enabled checkout.
sql -e "UPDATE products SET stock_qty=stock_qty+6 WHERE id=901 AND business_id=1"
mixed_bank=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .payments[1].method="transferencia" | .payments[1].reference="QA-DEP-001"' <<< "$mixed")
stock_before=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
expect_status 409 "$cashier" /sales "$mixed_bank"
test "$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")" = "$stock_before"
mixed_bank=$(jq -c '.payments[1].reference="QA-MIX-TRANSFER"' <<< "$mixed_bank")
expect_status 201 "$cashier" /sales "$mixed_bank"
mix_bank_id=$(jq -er '.sale_id' "$qa_tmp/response.json")
expect_status 200 "$cashier" /sales "$mixed_bank"
test "$(sql -e "SELECT COUNT(*) FROM sale_payment_lines WHERE sale_id=$mix_bank_id AND method='transferencia' AND reference='QA-MIX-TRANSFER' AND amount_clp=1200")" = 1
test "$(sql -e "SELECT SUM(amount_clp) FROM sale_payment_lines WHERE sale_id=$mix_bank_id")" = 2000
echo 'RT011 mixed cash and bank transfer: duplicate rejected, valid sale and replay passed'
# Disable the company gates and restore the mixed-payment guard before individual payments.
kill "$api_pid" "$api_pid_2"
wait "$api_pid" || true
wait "$api_pid_2" || true
unset TITO_BANK_TRANSFERS_ENABLED_1 TITO_BANK_TRANSFERS_ENABLED_2
cp "$qa_tmp/mixed_payments.php" backend/private/mixed_payments.php
php -S 127.0.0.1:8765 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
api_pid=$!
php -S 127.0.0.1:8766 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
api_pid_2=$!
for i in {1..30}; do
  if curl -fsS "$base/health" >/dev/null && curl -fsS "$base2/health" >/dev/null; then break; fi
  sleep 1
done
get_qa "$token" /credit/bank-transfers | jq -e '.enabled == false'
get_qa "$other" /credit/bank-transfers | jq -e '.enabled == false'
get_qa "$token" "/credit/bank-transfers/$id" | jq -e '.transfer.applied_clp==450000 and .transfer.remaining_clp==100000'
expect_status 409 "$token" /credit/bank-transfers "$receipt"
expect_status 409 "$token" "/credit/bank-transfers/$id/allocations" "$allocation"
expect_status 409 "$token" "/credit/bank-transfers/$id/allocations/$line/reverse" "$reverse"
get_qa "$token" "/credit/bank-transfers/$id" | jq -e '.transfer.applied_clp==450000 and .transfer.remaining_clp==100000'
echo 'RT014 disabled again: history visible, all write routes denied, balances preserved'
expect_status 200 "$cashier" /sales/mixed-payment-preview "$preview"
jq -e '.sale_enabled==false' "$qa_tmp/response.json"

qa_accept "$qid"
q2=$(post /quotes "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$quote")" | jq -er '.quote_id')
qa_accept "$q2"
advance=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,kind:"receipt",amount_clp:100,method:"transferencia",reason:"QA reference"}')
count_before=$(sql -e "SELECT COUNT(*) FROM quote_advance_movements WHERE business_id=1")
expect_status 422 "$token" "/quotes/$qid/advances" "$advance"
expect_status 422 "$token" "/quotes/$qid/advances" "$(jq -c '.reference="  "' <<< "$advance")"
expect_status 422 "$token" "/quotes/$qid/advances" "$(jq -c '.reference="invalid ref"' <<< "$advance")"
test "$(sql -e "SELECT COUNT(*) FROM quote_advance_movements WHERE business_id=1")" = "$count_before"
advance=$(jq -c '.reference="QA-ADV-01"' <<< "$advance")
expect_status 201 "$token" "/quotes/$qid/advances" "$advance"
adv_id=$(jq -er '.movement_id' "$qa_tmp/response.json")
expect_status 200 "$token" "/quotes/$qid/advances" "$advance"
jq -e --argjson id "$adv_id" '.already_recorded and .movement_id==$id' "$qa_tmp/response.json"
dupe=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .reference=" qa-adv-01 "' <<< "$advance")
expect_status 409 "$token" "/quotes/$qid/advances" "$dupe"
expect_status 409 "$token" "/quotes/$q2/advances" "$dupe"
expect_status 404 "$other" "/quotes/$qid/advances" "$advance"
expect_status 403 "$cashier" "/quotes/$qid/advances" "$advance"
expect_status 409 "$token" "/quotes/$q2/advances" "$(jq -c '.reference="QA-DEP-001"' <<< "$dupe")"
expect_status 201 "$token" "/quotes/$q2/advances" "$(jq -c '.reference="0"' <<< "$dupe")"
expect_status 409 "$token" "/quotes/$qid/advances" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .reference="0"' <<< "$dupe")"
echo 'QA01 quote advance: required reference, normalization, zero, replay, tenant and RT014 duplicate passed'

payment=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,amount_clp:100,method:"transferencia"}')
expect_status 422 "$token" /credit/accounts/304/payments "$payment"
expect_status 409 "$token" /credit/accounts/304/payments "$(jq -c '.reference="qa-adv-01"' <<< "$payment")"
payment=$(jq -c '.reference="QA-CREDIT-01"' <<< "$payment")
expect_status 201 "$token" /credit/accounts/304/payments "$payment"
expect_status 200 "$token" /credit/accounts/304/payments "$payment"
expect_status 409 "$token" "/quotes/$qid/advances" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .reference="QA-CREDIT-01"' <<< "$advance")"
# Tenant B needs its own legitimate sales location, drawer and open turn.
sql -e "UPDATE warehouses SET code='local',is_sales_location=1 WHERE id=903 AND business_id=2; UPDATE users SET sales_warehouse_id=903 WHERE id=21 AND business_id=2"
expect_status 201 "$other" /cash/drawers '{"warehouse_id":903,"code":"QA-B-DRAWER","name":"QA B Drawer","cashier_id":21,"default_opening_clp":10000,"reason":"QA tenant B funds"}'
bdrawer=$(jq -er '.drawer_id' "$qa_tmp/response.json")
expect_status 201 "$other" /cash/sessions/open "$(jq -nc --arg rid "$(qa_uuid)" --argjson d "$bdrawer" '{request_id:$rid,drawer_id:$d,opening_clp:10000,confirmed_receipt:true}')"
expect_status 201 "$other" /credit/accounts/401/payments "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .reference="QA-ADV-01"' <<< "$payment")"
echo 'QA01 credit payment: required reference, cross-origin duplicate and tenant-scoped reference passed'

entry=$(jq -nc --arg rid "$(qa_uuid)" --arg day "$day" '{request_id:$rid,account_label:"QA-BANCO-A",bank_reference:"QA-WRONG-ADV",booked_on:$day,direction:"in",amount_clp:100}')
wrong_id=$(post /reports/bank-reconciliation/entries "$entry" | jq -er '.entry_id')
right_id=$(post /reports/bank-reconciliation/entries "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .bank_reference="QA-ADV-01"' <<< "$entry")" | jq -er '.entry_id')
match_adv=$(jq -nc --arg rid "$(qa_uuid)" --arg month "$month" --argjson id "$adv_id" --argjson bid "$wrong_id" '{request_id:$rid,month:$month,source_kind:"advance_receipt",source_id:$id,bank_entry_id:$bid,fee_clp:0,reason:"QA test reference"}')
expect_status 409 "$token" "$matchpath" "$match_adv"
jq -e '.error|contains("referencia")' "$qa_tmp/response.json"
expect_status 201 "$token" "$matchpath" "$(jq -c --argjson bid "$right_id" '.bank_entry_id=$bid' <<< "$match_adv")"
test "$(sql -e "SELECT COUNT(*) FROM bank_reconciliation_matches WHERE business_id=1 AND bank_entry_id=$right_id AND active_slot=1")" = 1
test "$(sql -e "SELECT COUNT(*) FROM bank_reconciliation_matches WHERE business_id=1 AND bank_entry_id=$wrong_id AND active_slot=1")" = 0
echo 'QA01 reconciliation rejects mismatched reference and accepts matching entry'

race_a=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .reference="QA-RACE-ADV"' <<< "$advance")
race_b=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .reference="qa-race-adv"' <<< "$advance")
curl --max-time 30 -sS -o "$qa_tmp/qa01-a.json" -w '%{http_code}\n' -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d "$race_a" "$base/quotes/$qid/advances" > "$qa_tmp/qa01-a.status" &
race_pid_a=$!
curl --max-time 30 -sS -o "$qa_tmp/qa01-b.json" -w '%{http_code}\n' -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d "$race_b" "$base2/quotes/$q2/advances" > "$qa_tmp/qa01-b.status" &
race_pid_b=$!
wait "$race_pid_a"; wait "$race_pid_b"
test "$(sort "$qa_tmp/qa01-a.status" "$qa_tmp/qa01-b.status" | paste -sd,)" = '201,409'
test "$(sql -e "SELECT COUNT(*) FROM quote_advance_movements WHERE business_id=1 AND UPPER(TRIM(reference))='QA-RACE-ADV'")" = 1
test "$(sql -e "SELECT COUNT(*) FROM quote_advance_movements WHERE business_id=1")" = "$((count_before+3))"
get_qa "$token" "/quotes/$qid" | jq -e '.advances.received_clp >= 100'
echo 'QA01 concurrent normalized references: one write, one rejection, no duplicate balance'

# Direct POS transfer: reject missing/used reference, then accept a fresh one.
direct=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .payment_method="transferencia" | .items[0].quantity=1' <<< "$sale")
stock_before=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
expect_status 422 "$cashier" /sales "$direct"
expect_status 409 "$cashier" /sales "$(jq -c '.bank_reference="QA-ADV-01"' <<< "$direct")"
expect_status 409 "$cashier" /sales "$(jq -c '.bank_reference="QA-MIX-TRANSFER"' <<< "$direct")"
test "$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")" = "$stock_before"
direct=$(jq -c '.bank_reference="QA-DIRECT-TRANSFER"' <<< "$direct")
expect_status 201 "$cashier" /sales "$direct"
direct_id=$(jq -er '.sale_id' "$qa_tmp/response.json")
expect_status 200 "$cashier" /sales "$direct"
test "$(sql -e "SELECT COUNT(*) FROM bank_transfer_sale_references WHERE business_id=1 AND sale_id=$direct_id AND bank_reference='QA-DIRECT-TRANSFER'")" = 1
expect_status 409 "$token" /credit/accounts/304/payments "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .reference="QA-DIRECT-TRANSFER"' <<< "$payment")"
echo 'QA01 direct POS transfer: mandatory reference, cross-origin duplication, rollback and replay passed'
