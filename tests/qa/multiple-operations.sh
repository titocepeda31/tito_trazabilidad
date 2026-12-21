# Multiple-operation HTTP regression, synthetic CI only. Sourced after QA01.
test "${GITHUB_ACTIONS:-}" = true
# Full return of the already-created mixed cash/transfer sale.
sale_line=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$mix_bank_id AND product_id=901")
return_stock=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
return_body=$(jq -nc --arg rid "$(qa_uuid)" --argjson line "$sale_line" '{request_id:$rid,return_kind:"commercial",item_condition:"resellable",resolution:"refund",reason:"QA full mixed return",inspection_confirmed:true,full_mixed_return:true,items:[{sale_item_id:$line,quantity:2}]}')
expect_status 403 "$cashier" "/sales/$mix_bank_id/returns" "$return_body"
expect_status 404 "$other" "/sales/$mix_bank_id/returns" "$return_body"
expect_status 409 "$token" "/sales/$mix_bank_id/returns" "$(jq -c '.items[0].quantity=1' <<< "$return_body")"
test "$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")" = "$return_stock"
expect_status 201 "$token" "/sales/$mix_bank_id/returns" "$return_body"
return_id=$(jq -er '.return_id' "$qa_tmp/response.json")
jq -e '.amount_clp==2000 and .refund_status=="pending" and .full_mixed_return' "$qa_tmp/response.json"
expect_status 200 "$token" "/sales/$mix_bank_id/returns" "$return_body"
test "$(sql -e "SELECT COUNT(*) FROM customer_returns WHERE sale_id=$mix_bank_id AND business_id=1")" = 1
test "$(sql -e "SELECT stock_qty=$return_stock+2 FROM products WHERE id=901 AND business_id=1")" = 1
expect_status 409 "$token" "/sales/$mix_bank_id/returns" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$return_body")"
distribution=$(get_qa "$token" "/returns/$return_id/refund-distribution")
jq -e '.mixed and .amount_clp==2000 and (.payments|map(.available_clp)|add)==2000' <<< "$distribution"
refund=$(jq -c '{refund_lines:[.payments[]|{payment_line_id:.id,amount_clp:.available_clp,reference:(if .method=="efectivo" then null else "QA-MIX-REFUND" end)}]}' <<< "$distribution")
cash_before=$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE cash_session_id=$asid")
expect_status 403 "$cashier" "/returns/$return_id/confirm-refund" "$refund"
expect_status 404 "$other" "/returns/$return_id/confirm-refund" "$refund"
expect_status 422 "$token" "/returns/$return_id/confirm-refund" '{"method":"efectivo"}'
expect_status 422 "$token" "/returns/$return_id/confirm-refund" "$(jq -c '.refund_lines |= map(.reference=null)' <<< "$refund")"
expect_status 409 "$token" "/returns/$return_id/confirm-refund" "$(jq -c '.refund_lines[0].amount_clp+=1' <<< "$refund")"
test "$(sql -e "SELECT COUNT(*) FROM sale_refund_lines WHERE return_id=$return_id")" = 0
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE cash_session_id=$asid")" = "$cash_before"
expect_status 200 "$token" "/returns/$return_id/confirm-refund" "$refund"
expect_status 200 "$token" "/returns/$return_id/confirm-refund" "$refund"
jq -e '.already_recorded' "$qa_tmp/response.json"
test "$(sql -e "SELECT COUNT(*) FROM sale_refund_lines WHERE return_id=$return_id AND business_id=1")" = 2
test "$(sql -e "SELECT SUM(amount_clp) FROM sale_refund_lines WHERE return_id=$return_id")" = 2000
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$cash_before-800 FROM cash_movements WHERE cash_session_id=$asid")" = 1
test "$(sql -e "SELECT stock_qty=$return_stock+2 FROM products WHERE id=901 AND business_id=1")" = 1
echo 'RT011 full mixed return and refund: stock, cash-only refund, permissions, invalid allocation and replay passed'

# Mixed initial installment payment. Production guard is tested before temporary enablement.
sql -e "UPDATE products SET stock_qty=stock_qty+3 WHERE id=901 AND business_id=1"
pie=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .installment_plan.initial_payment_method="mixto" | .installment_plan.initial_payments=[{method:"efectivo",amount_clp:200},{method:"transferencia",amount_clp:400,reference:"QA-ADV-01"}]' <<< "$plan")
expect_status 409 "$token" /credit/sales "$pie"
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
pie_stock=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
pie_cash=$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE cash_session_id=$asid")
pie_accounts=$(sql -e "SELECT COUNT(*) FROM credit_accounts WHERE business_id=1")
expect_status 409 "$token" /credit/sales "$pie"
expect_status 422 "$token" /credit/sales "$(jq -c '.installment_plan.initial_payments[1].amount_clp=399' <<< "$pie")"
expect_status 422 "$token" /credit/sales "$(jq -c 'del(.installment_plan.initial_payments[1].reference)' <<< "$pie")"
test "$(sql -e "SELECT COUNT(*) FROM credit_accounts WHERE business_id=1")" = "$pie_accounts"
test "$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")" = "$pie_stock"
pie=$(jq -c '.installment_plan.initial_payments[1].reference="QA-MIXED-PIE"' <<< "$pie")
expect_status 201 "$token" /credit/sales "$pie"
pie_id=$(jq -er '.account_id' "$qa_tmp/response.json")
expect_status 200 "$token" /credit/sales "$pie"
test "$(sql -e "SELECT COUNT(*) FROM credit_initial_payment_lines WHERE account_id=$pie_id AND business_id=1")" = 2
test "$(sql -e "SELECT SUM(amount_clp) FROM credit_payments WHERE account_id=$pie_id AND business_id=1")" = 600
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$pie_cash+200 FROM cash_movements WHERE cash_session_id=$asid")" = 1
get_qa "$token" "/credit/accounts/$pie_id" | jq -e '(.account.balance_clp|tonumber)==2400 and (.account.installment_plan.rows|map(.balance_clp)|add)==2400'
test "$(sql -e "SELECT stock_qty=$pie_stock-3 FROM products WHERE id=901 AND business_id=1")" = 1
cp "$qa_tmp/mixed_payments.php" backend/private/mixed_payments.php
grep -Fq 'function mixedPaymentOperationalEnabled():bool{return false;}' backend/private/mixed_payments.php
echo 'RT011 mixed initial payment: guard, references, rollback, two instruments, cash, balance and replay passed'

# DTE must reject the two mixed modalities through both preparation and draft creation.
pie_sale=$(sql -e "SELECT sale_id FROM credit_accounts WHERE business_id=1 AND id=$pie_id")
for mixed_sale in "$mixid" "$mix_bank_id" "$pie_sale"; do
  test "$(httpget "$token" "/sales/$mixed_sale/dte-preparation")" = 409
  test "$(httpget "$other" "/sales/$mixed_sale/dte-preparation")" = 404
  for doc_type in 33 39; do
    expect_status 409 "$token" /dte/documents "$(jq -nc --arg rid "$(qa_uuid)" --argjson sale "$mixed_sale" --argjson config "$cid" --argjson type "$doc_type" '{request_id:$rid,sale_id:$sale,config_id:$config,document_type:$type}')"
    jq -e '.error|contains("pagos mixtos")' "$qa_tmp/response.json"
  done
  test "$(sql -e "SELECT COUNT(*) FROM dte_documents WHERE business_id=1 AND sale_id=$mixed_sale")" = 0
done
echo 'RT011 DTE preparation and draft guards: cash/debit, cash/transfer and mixed credit pie; no documents issued'
# Two partial refunds on the cash/debit sale; cap each original instrument.
partial_line=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$mixid AND product_id=901")
partial_stock=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
partial_cash=$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE cash_session_id=$asid")
partial=$(jq -nc --arg rid "$(qa_uuid)" --argjson line "$partial_line" '{request_id:$rid,return_kind:"commercial",item_condition:"resellable",resolution:"refund",reason:"QA partial mixed return",inspection_confirmed:true,items:[{sale_item_id:$line,quantity:1}]}')
expect_status 201 "$token" "/sales/$mixid/returns" "$partial"
preturn=$(jq -er '.return_id' "$qa_tmp/response.json")
pq=$(get_qa "$token" "/returns/$preturn/refund-distribution")
pbody=$(jq -c '{refund_lines:[.payments[] | {payment_line_id:.id,amount_clp:(if .method=="efectivo" then 400 else 600 end),reference:(if .method=="efectivo" then null else "QA-PARTIAL-DEBIT-1" end)}]}' <<< "$pq")
expect_status 200 "$token" "/returns/$preturn/confirm-refund" "$pbody"
expect_status 200 "$token" "/returns/$preturn/confirm-refund" "$pbody"
expect_status 201 "$token" "/sales/$mixid/returns" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$partial")"
preturn2=$(jq -er '.return_id' "$qa_tmp/response.json")
get_qa "$token" "/returns/$preturn2/refund-distribution" | jq -e '(.payments|map(.available_clp)|add)==1000'
expect_status 409 "$token" "/returns/$preturn2/confirm-refund" "$(jq -c '.refund_lines[0].amount_clp+=1 | .refund_lines[1].amount_clp-=1' <<< "$pbody")"
test "$(sql -e "SELECT COUNT(*) FROM sale_refund_lines WHERE return_id=$preturn2")" = 0
expect_status 200 "$token" "/returns/$preturn2/confirm-refund" "$(jq -c '.refund_lines |= map(if .reference!=null then .reference="QA-PARTIAL-DEBIT-2" else . end)' <<< "$pbody")"
test "$(sql -e "SELECT stock_qty=$partial_stock+2 FROM products WHERE id=901 AND business_id=1")" = 1
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$partial_cash-800 FROM cash_movements WHERE cash_session_id=$asid")" = 1
test "$(sql -e "SELECT SUM(l.amount_clp) FROM sale_refund_lines l JOIN customer_returns r ON r.id=l.return_id WHERE r.sale_id=$mixid AND r.business_id=1")" = 2000
expect_status 409 "$token" "/sales/$mixid/returns" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$partial")"
echo 'RT011 two partial mixed refunds: capped original instruments, exact cash and stock, replay and over-return rejection passed'
