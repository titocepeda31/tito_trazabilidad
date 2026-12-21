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
  test "$(sql -e "SELECT COUNT(*) FROM dte_documents WHERE business_id=1 AND sale_id=$mixed_sale AND status='draft'")" = 0
  test "$(sql -e "SELECT COUNT(*) FROM dte_original_documents WHERE business_id=1 AND sale_id=$mixed_sale")" = 0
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

# Credit mixed pie: adjust outstanding debt first, then refund each original payment.
credit_line=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$pie_sale AND product_id=901")
credit_stock=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
credit_local_stock=$(sql -e "SELECT qty FROM warehouse_stocks WHERE warehouse_id=901 AND product_id=901")
credit_cash=$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE cash_session_id=$asid")
credit_report=$(get_qa "$token" /reports/financial-summary)
credit_return=$(jq -nc --arg rid "$(qa_uuid)" --argjson line "$credit_line" '{request_id:$rid,return_kind:"commercial",reason:"QA mixed credit return",inspection_confirmed:true,items:[{sale_item_id:$line,quantity:1}]}')
credit_path="/credit/accounts/$pie_id"
credit_distribution=$(get_qa "$token" "$credit_path/adjustments")
jq -e '.refund_distribution.mixed and .refund_distribution.ready and (.refund_distribution.payments|map(.available_clp)|add)==600' <<< "$credit_distribution"
cash_pay=$(jq -er '.refund_distribution.payments[]|select(.instrument=="efectivo")|.payment_id' <<< "$credit_distribution")
bank_pay=$(jq -er '.refund_distribution.payments[]|select(.instrument=="transferencia")|.payment_id' <<< "$credit_distribution")
crefund=$(jq -nc --arg rid "$(qa_uuid)" --argjson id "$cash_pay" '{request_id:$rid,payment_id:$id,amount_clp:200,method:"efectivo"}')
expect_status 409 "$token" "$credit_path/refunds" "$crefund"
expect_status 403 "$cashier" "$credit_path/returns" "$credit_return"
expect_status 404 "$other" "$credit_path/returns" "$credit_return"
expect_status 409 "$token" "$credit_path/returns" "$(jq -c '.items[0].quantity=4' <<< "$credit_return")"
test "$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")" = "$credit_stock"
expect_status 201 "$token" "$credit_path/returns" "$credit_return"
jq -e '.amount_clp==1000 and .balance_clp==1400 and .refund_due_clp==0' "$qa_tmp/response.json"
expect_status 200 "$token" "$credit_path/returns" "$credit_return"
get_qa "$token" "$credit_path" | jq -e '(.account.balance_clp|tonumber)==1400 and (.account.installment_plan.rows|map(.balance_clp)|add)==1400'
test "$(sql -e "SELECT stock_qty=$credit_stock+1 FROM products WHERE id=901 AND business_id=1")" = 1
expect_status 409 "$token" "$credit_path/void" "$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,reason:"QA after partial return",inspection_confirmed:true}')"
expect_status 201 "$token" "$credit_path/returns" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .items[0].quantity=2' <<< "$credit_return")"
jq -e '.amount_clp==2000 and .balance_clp==0 and .refund_due_clp==600' "$qa_tmp/response.json"
expect_status 409 "$token" "$credit_path/returns" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$credit_return")"
test "$(sql -e "SELECT stock_qty=$credit_stock+3 FROM products WHERE id=901 AND business_id=1")" = 1
test "$(sql -e "SELECT qty=$credit_local_stock+3 FROM warehouse_stocks WHERE warehouse_id=901 AND product_id=901")" = 1
test "$(sql -e "SELECT COUNT(*) FROM credit_adjustments WHERE account_id=$pie_id AND business_id=1")" = 2
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE cash_session_id=$asid")" = "$credit_cash"
# Refund money only after confirmed returns, never above original component.
expect_status 403 "$cashier" "$credit_path/refunds" "$crefund"
expect_status 404 "$other" "$credit_path/refunds" "$crefund"
expect_status 422 "$token" "$credit_path/refunds" "$(jq -c 'del(.payment_id)' <<< "$crefund")"
expect_status 409 "$token" "$credit_path/refunds" "$(jq -c '.amount_clp=201' <<< "$crefund")"
expect_status 409 "$token" "$credit_path/refunds" "$(jq -c '.method="transferencia" | .reference="QA-WRONG-METHOD"' <<< "$crefund")"
brefund=$(jq -nc --arg rid "$(qa_uuid)" --argjson id "$bank_pay" '{request_id:$rid,payment_id:$id,amount_clp:400,method:"transferencia"}')
expect_status 422 "$token" "$credit_path/refunds" "$brefund"
test "$(sql -e "SELECT COUNT(*) FROM credit_refunds WHERE account_id=$pie_id")" = 0
expect_status 201 "$token" "$credit_path/refunds" "$crefund"
jq -e '.refund_due_clp==400 and .refunded_clp==200' "$qa_tmp/response.json"
expect_status 200 "$token" "$credit_path/refunds" "$crefund"
expect_status 409 "$token" "$credit_path/refunds" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .amount_clp=1' <<< "$crefund")"
brefund=$(jq -c '.reference="QA-MIXED-PIE-REFUND"' <<< "$brefund")
expect_status 201 "$token" "$credit_path/refunds" "$brefund"
jq -e '.refund_due_clp==0 and .balance_clp==0 and .refunded_clp==600' "$qa_tmp/response.json"
expect_status 200 "$token" "$credit_path/refunds" "$brefund"
expect_status 409 "$token" "$credit_path/refunds" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .amount_clp=1' <<< "$brefund")"
test "$(sql -e "SELECT COUNT(*) FROM credit_refund_payment_links WHERE account_id=$pie_id AND business_id=1")" = 2
test "$(sql -e "SELECT SUM(amount_clp) FROM credit_refunds WHERE account_id=$pie_id AND business_id=1")" = 600
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$credit_cash-200 FROM cash_movements WHERE cash_session_id=$asid")" = 1
get_qa "$token" "$credit_path/adjustments" | jq -e '(.refund_distribution.payments|map(.available_clp)|add)==0'
get_qa "$token" /reports/financial-summary | jq -e --argjson prior "$credit_report" '.summary.receivables_clp==($prior.summary.receivables_clp-2400) and .summary.refunds_confirmed_clp==($prior.summary.refunds_confirmed_clp+600) and .summary.net_collections_declared_clp==($prior.summary.net_collections_declared_clp-600) and .summary.net_sales_clp==($prior.summary.net_sales_clp-3000)'
echo 'RT011 mixed credit partial returns: debt reduction, original instrument caps, refund, stock, cash, tenant and financial totals passed'

# Independent mixed-credit void: new synthetic account, guard enabled only in CI.
test "${GITHUB_ACTIONS:-}" = true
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
void_stock=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
void_cash=$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE cash_session_id=$asid")
void_pie=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .installment_plan.initial_payments[1].reference="QA-VOID-MIX-PIE"' <<< "$pie")
expect_status 201 "$token" /credit/sales "$void_pie"
void_id=$(jq -er '.account_id' "$qa_tmp/response.json")
void_sale=$(jq -er '.sale_id' "$qa_tmp/response.json")
cp "$qa_tmp/mixed_payments.php" backend/private/mixed_payments.php
grep -Fq 'function mixedPaymentOperationalEnabled():bool{return false;}' backend/private/mixed_payments.php
void_path="/credit/accounts/$void_id"
void_body=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,reason:"QA mixed credit full reversal",inspection_confirmed:true}')
expect_status 403 "$cashier" "$void_path/void" "$void_body"
expect_status 404 "$other" "$void_path/void" "$void_body"
expect_status 422 "$token" "$void_path/void" "$(jq -c '.inspection_confirmed=false' <<< "$void_body")"
expect_status 201 "$token" "$void_path/void" "$void_body"
jq -e '.voided and .balance_clp==0 and .refund_due_clp==600' "$qa_tmp/response.json"
expect_status 200 "$token" "$void_path/void" "$void_body"
expect_status 409 "$token" "$void_path/void" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$void_body")"
test "$(sql -e "SELECT COUNT(*) FROM credit_accounts WHERE id=$void_id AND status='voided'")" = 1
test "$(sql -e "SELECT COUNT(*) FROM sales WHERE id=$void_sale AND status='voided'")" = 1
test "$(sql -e "SELECT stock_qty=$void_stock FROM products WHERE id=901 AND business_id=1")" = 1
test "$(sql -e "SELECT COUNT(*) FROM credit_adjustments WHERE account_id=$void_id AND kind='void'")" = 1
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$void_cash+200 FROM cash_movements WHERE cash_session_id=$asid")" = 1
get_qa "$token" "$void_path" | jq -e '(.account.balance_clp|tonumber)==0 and (.account.refund_due_clp|tonumber)==600 and (.account.installment_plan.rows|map(.status)|all(.=="voided"))'
void_distribution=$(get_qa "$token" "$void_path/adjustments")
for instrument in efectivo transferencia; do
  vp=$(jq -c --arg method "$instrument" '.refund_distribution.payments[]|select(.instrument==$method)' <<< "$void_distribution")
  void_refund=$(jq -nc --arg rid "$(qa_uuid)" --argjson p "$vp" '{request_id:$rid,payment_id:$p.payment_id,amount_clp:$p.available_clp,method:$p.instrument,reference:(if $p.instrument=="efectivo" then null else "QA-VOID-REFUND" end)}')
  expect_status 201 "$token" "$void_path/refunds" "$void_refund"
  expect_status 200 "$token" "$void_path/refunds" "$void_refund"
done
get_qa "$token" "$void_path" | jq -e '(.account.balance_clp|tonumber)==0 and (.account.refund_due_clp|tonumber)==0 and (.account.refunded_clp|tonumber)==600'
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE cash_session_id=$asid")" = "$void_cash"
test "$(sql -e "SELECT COUNT(*) FROM credit_refund_payment_links WHERE account_id=$void_id")" = 2
echo 'RT011 mixed credit full void and refund: account, sale, installments, stock, cash, permissions and replay passed'

# QA01 UF quote advances: synthetic rates, exact historical reversals, guarded conversion.
expect_status 200 "$token" /currency/settings '{"default_unit":"CLP","allow_both":true}'
uf_rate1=$(post /currency/uf "$(jq -nc --arg day "$day" '{date:$day,clp_per_uf:"40000.00",source_reference:"QA synthetic rate only"}')" | jq -er '.rate.id')
uf_quote=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$quote")
uf_prev=$(post /quotes/commercial-preview "$(jq -c '{items,operation_unit:"UF"}' <<< "$uf_quote")")
jq -e '.commercial.total_clp==2000 and (.commercial.total_uf|tonumber)==0.05' <<< "$uf_prev"
uf_quote=$(jq -c --argjson p "$uf_prev" '.commercial={operation_unit:"UF",reference_date:$p.commercial.reference_date,expected:$p.expected}' <<< "$uf_quote")
uf_id=$(post /quotes "$uf_quote" | jq -er '.quote_id')
qa_accept "$uf_id"
uf_path="/quotes/$uf_id/advances"
uf_income=$(jq -nc --arg rid "$(qa_uuid)" --argjson rate "$uf_rate1" '{request_id:$rid,kind:"receipt",amount_clp:400,method:"transferencia",reference:"QA-UF-001",reason:"QA synthetic UF advance",uf_rate_id:$rate}')
uf_before=$(sql -e "SELECT COUNT(*) FROM quote_advance_movements WHERE quote_id=$uf_id AND business_id=1")
expect_status 409 "$token" "$uf_path" "$(jq -c 'del(.uf_rate_id)' <<< "$uf_income")"
expect_status 422 "$token" "$uf_path" "$(jq -c 'del(.reference)' <<< "$uf_income")"
expect_status 409 "$token" "$uf_path" "$(jq -c '.reference="QA-ADV-01"' <<< "$uf_income")"
expect_status 422 "$token" "$uf_path" "$(jq -c '.amount_clp=2001' <<< "$uf_income")"
expect_status 403 "$cashier" "$uf_path" "$uf_income"
expect_status 404 "$other" "$uf_path" "$uf_income"
test "$(sql -e "SELECT COUNT(*) FROM quote_advance_movements WHERE quote_id=$uf_id AND business_id=1")" = "$uf_before"
expect_status 201 "$token" "$uf_path" "$uf_income"
uf_m1=$(jq -er '.movement_id' "$qa_tmp/response.json")
expect_status 200 "$token" "$uf_path" "$uf_income"
get_qa "$token" "/quotes/$uf_id" | jq -e '.advances.uf | (.paid_uf|tonumber)==0.01 and (.remaining_uf|tonumber)==0.04 and .available_clp==400 and .remaining_clp==1600'
test "$(sql -e "SELECT COUNT(*) FROM quote_advance_uf_snapshots WHERE movement_id=$uf_m1 AND uf_rate_id=$uf_rate1 AND amount_uf=0.01")" = 1
uf_rate2=$(post /currency/uf "$(jq -nc --arg day "$day" '{date:$day,clp_per_uf:"50000.00",source_reference:"QA synthetic corrected daily rate"}')" | jq -er '.rate.id')
get_qa "$token" "/quotes/$uf_id" | jq -e '.advances.uf | (.paid_uf|tonumber)==0.01 and .available_clp==400 and .remaining_clp==2000'
uf_income2=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .amount_clp=500 | .reference="QA-UF-002"' <<< "$uf_income")
expect_status 409 "$token" "$uf_path" "$uf_income2"
uf_income2=$(jq -c --argjson rate "$uf_rate2" '.uf_rate_id=$rate' <<< "$uf_income2")
expect_status 201 "$token" "$uf_path" "$uf_income2"
uf_m2=$(jq -er '.movement_id' "$qa_tmp/response.json")
get_qa "$token" "/quotes/$uf_id" | jq -e '.advances.uf | (.paid_uf|tonumber)==0.02 and (.remaining_uf|tonumber)==0.03 and .available_clp==900 and .remaining_clp==1500'
uf_review=$(get_qa "$token" "/quotes/$uf_id/settlement-preview")
jq -e '.settlement.uf_advance_review | .preview_only and .paid_clp==900 and .remaining_clp==1500 and .effective_total_clp==2400 and .today_reference_clp==2500 and .difference_clp==-100' <<< "$uf_review"
uf_sales_before=$(sql -e "SELECT COUNT(*) FROM sales WHERE business_id=1")
uf_stock_before=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
expect_status 409 "$token" "/quotes/$uf_id/convert" "$(jq -nc --arg e "$(jq -er '.expected' <<< "$uf_review")" '{payment_method:"efectivo",warehouse_id:901,commercial_expected:$e}')"
jq -e '.error|contains("liquidación UF")' "$qa_tmp/response.json"
test "$(sql -e "SELECT COUNT(*) FROM sales WHERE business_id=1")" = "$uf_sales_before"
test "$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")" = "$uf_stock_before"
uf_refund=$(jq -nc --arg rid "$(qa_uuid)" --argjson mid "$uf_m1" '{request_id:$rid,kind:"refund",amount_clp:400,method:"transferencia",reference:"QA-UF-REFUND-01",reason:"QA original UF receipt reversal",reverses_movement_id:$mid}')
expect_status 422 "$token" "$uf_path" "$(jq -c '.amount_clp=399' <<< "$uf_refund")"
expect_status 422 "$token" "$uf_path" "$(jq -c --argjson r "$uf_rate2" '.uf_rate_id=$r' <<< "$uf_refund")"
expect_status 201 "$token" "$uf_path" "$uf_refund"
uf_r1=$(jq -er '.movement_id' "$qa_tmp/response.json")
expect_status 200 "$token" "$uf_path" "$uf_refund"
expect_status 409 "$token" "$uf_path" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$uf_refund")"
test "$(sql -e "SELECT COUNT(*) FROM quote_advance_uf_snapshots WHERE movement_id=$uf_r1 AND reverses_movement_id=$uf_m1 AND uf_rate_id=$uf_rate1 AND amount_uf=0.01")" = 1
get_qa "$token" "/quotes/$uf_id" | jq -e '.advances.uf | (.paid_uf|tonumber)==0.01 and (.remaining_uf|tonumber)==0.04 and .available_clp==500 and .remaining_clp==2000'
expect_status 201 "$token" "$uf_path" "$(jq -c --arg rid "$(qa_uuid)" --argjson mid "$uf_m2" '.request_id=$rid | .amount_clp=500 | .reference="QA-UF-REFUND-02" | .reverses_movement_id=$mid' <<< "$uf_refund")"
get_qa "$token" "/quotes/$uf_id" | jq -e '.advances.uf | (.paid_uf|tonumber)==0 and (.remaining_uf|tonumber)==0.05 and .available_clp==0 and .remaining_clp==2500'
test "$(sql -e "SELECT COUNT(*) FROM quote_advance_uf_snapshots WHERE quote_id=$uf_id AND business_id=1")" = 4
echo 'QA01 UF advances: historical and corrected rate, mandatory unique transfer reference, replay, historical refunds, settlement preview and conversion guard passed'
