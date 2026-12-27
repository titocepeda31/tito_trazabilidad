# #144: actual HTTP and concurrent requests, disposable CI fixture only.
receivable_reference_qa(){
  test "${GITHUB_ACTIONS:-}" = true
  test "$(sql -e 'SELECT DATABASE()')" = tito_qa
  local one two winner winner_body winner_path first second before after account_a account_b a_before b_before pid_a pid_b payment_id baseline token other cashier
  token=$(login admin-a@example.invalid);other=$(login admin-b@example.invalid);cashier=$(login cashier-a@example.invalid)
  # Existing QA01 fixture has three independent accounts, two companies, and two PHP servers.
  curl -fsS "$base/health" | jq -e '.ok'
  curl -fsS "$base2/health" | jq -e '.ok'
  account_a=301; account_b=304
  a_before=$(get_qa "$token" "/credit/accounts/$account_a" | jq -er '.account.balance_clp|tonumber')
  b_before=$(get_qa "$token" "/credit/accounts/$account_b" | jq -er '.account.balance_clp|tonumber')
  test "$a_before" -ge 100
  test "$b_before" -ge 100
  one=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,amount_clp:10,method:"transferencia",reference:" QA-144-RACE "}')
  two=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,amount_clp:10,method:"transferencia",reference:"qa-144-race"}')
  receivable_invariant(){ sql -e "SELECT CONCAT((SELECT COUNT(*) FROM sales),'/',(SELECT COUNT(*) FROM cash_movements),'/',(SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements),'/',(SELECT SUM(stock_qty) FROM products))"; }
  baseline=$(receivable_invariant)
  before=$(get_qa "$token" '/reports/financial-summary?period=all_time' | jq -ec '.summary')
  expect_status 422 "$token" "/credit/accounts/$account_a/payments" "$(jq -c 'del(.reference)' <<< "$one")"
  expect_status 422 "$token" "/credit/accounts/$account_a/payments" "$(jq -c '.reference="  "' <<< "$one")"
  expect_status 422 "$token" "/credit/accounts/$account_a/payments" "$(jq -c '.reference="invalid ref"' <<< "$one")"
  expect_status 409 "$token" "/credit/accounts/$account_a/payments" "$(jq -c '.reference="QA-DEP-001"' <<< "$one")"
  expect_status 409 "$token" "/credit/accounts/$account_a/payments" "$(jq -c '.reference="QA-MIX-TRANSFER"' <<< "$one")"
  expect_status 409 "$token" "/credit/accounts/$account_a/payments" "$(jq -c '.reference="QA-ADV-01"' <<< "$one")"
  expect_status 409 "$token" "/credit/accounts/$account_a/payments" "$(jq -c '.reference="QA-DIRECT-TRANSFER"' <<< "$one")"
  expect_status 404 "$other" "/credit/accounts/$account_a/payments" "$one"
  expect_status 403 "$cashier" "/credit/accounts/$account_a/payments" "$one"
  test "$(receivable_invariant)" = "$baseline"
  test "$(get_qa "$token" '/reports/financial-summary?period=all_time' | jq -ec '.summary')" = "$before"
  # Same normalized reference, distinct request IDs and accounts, concurrent PHP workers.
  curl --max-time 30 -sS -o "$qa_tmp/receivable-a.json" -w '%{http_code}\n' -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d "$one" "$base/credit/accounts/$account_a/payments" > "$qa_tmp/receivable-a.status" &
  pid_a=$!
  curl --max-time 30 -sS -o "$qa_tmp/receivable-b.json" -w '%{http_code}\n' -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d "$two" "$base2/credit/accounts/$account_b/payments" > "$qa_tmp/receivable-b.status" &
  pid_b=$!
  wait "$pid_a";wait "$pid_b"
  test "$(sort "$qa_tmp/receivable-a.status" "$qa_tmp/receivable-b.status" | paste -sd,)" = '201,409'
  if [[ "$(cat "$qa_tmp/receivable-a.status")" = 201 ]]; then
    winner=$account_a;winner_body=$one;payment_id=$(jq -er '.payment_id' "$qa_tmp/receivable-a.json")
  else
    winner=$account_b;winner_body=$two;payment_id=$(jq -er '.payment_id' "$qa_tmp/receivable-b.json")
  fi
  winner_path="/credit/accounts/$winner/payments"
  test "$(sql -e "SELECT COUNT(*) FROM credit_payments WHERE business_id=1 AND method='transferencia' AND UPPER(TRIM(reference))='QA-144-RACE'")" = 1
  test "$(sql -e "SELECT COUNT(*) FROM credit_payments WHERE id=$payment_id AND account_id=$winner AND amount_clp=10 AND created_by=11")" = 1
  first=$(get_qa "$token" "/credit/accounts/$account_a" | jq -er '.account.balance_clp|tonumber')
  second=$(get_qa "$token" "/credit/accounts/$account_b" | jq -er '.account.balance_clp|tonumber')
  if [[ "$winner" = "$account_a" ]]; then test "$first" = "$((a_before-10))";test "$second" = "$b_before";else test "$first" = "$a_before";test "$second" = "$((b_before-10))";fi
  get_qa "$token" "/credit/accounts/$winner" | jq -e --argjson id "$payment_id" 'any(.payments[];(.id|tonumber)==$id and (.amount_clp|tonumber)==10 and .method=="transferencia" and (.received_by_email|length)>0)'
  after=$(get_qa "$token" '/reports/financial-summary?period=all_time' | jq -ec '.summary')
  jq -ne --argjson b "$before" --argjson a "$after" '$a.credit_payments_clp==$b.credit_payments_clp+10 and $a.net_collections_declared_clp==$b.net_collections_declared_clp+10 and $a.gross_active_sales_clp==$b.gross_active_sales_clp and $a.net_sales_clp==$b.net_sales_clp'
  test "$(receivable_invariant)" = "$baseline"
  expect_status 200 "$token" "$winner_path" "$winner_body"
  jq -e --argjson id "$payment_id" '.already_recorded and .payment_id==$id' "$qa_tmp/response.json"
  expect_status 409 "$token" "$winner_path" "$(jq -c '.amount_clp=11' <<< "$winner_body")"
  expect_status 409 "$token" "$winner_path" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$winner_body")"
  test "$(get_qa "$token" '/reports/financial-summary?period=all_time' | jq -ec '.summary')" = "$after"
  # Same reference is valid in a different company, with an independent account.
  expect_status 201 "$other" /credit/accounts/401/payments "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$two")"
  test "$(sql -e "SELECT COUNT(*) FROM credit_payments WHERE business_id=2 AND UPPER(TRIM(reference))='QA-144-RACE'")" = 1
  test "$(get_qa "$token" '/reports/financial-summary?period=all_time' | jq -ec '.summary')" = "$after"
  # Non-bank payment remains optional; no physical cash movement for method 'otro'.
  expect_status 201 "$token" "$winner_path" "$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,amount_clp:10,method:"otro"}')"
  test "$(receivable_invariant)" = "$baseline"
  echo 'REFERENCIA144 PASS: missing/invalid/duplicate, simultaneous cross-account requests, one payment, client/operator, financial summary, exact replay, company isolation and non-transfer optional'
}
receivable_reference_qa
