# Isolated DB and HTTP harness only; run after the other commercial regressions.
financial_movements_qa(){
  test "${GITHUB_ACTIONS:-}" = true
  php tests/qa/financial-movements-policy.php
  local operator scope p snapshot detail count cursor q
  operator=$(login quote-operator@example.invalid)
  fm_get(){ local want=$1 bearer=$2 path=$3 got; got=$(curl -sS -o "$qa_tmp/financial144.json" -w '%{http_code}' -H "Authorization: Bearer $bearer" "$base$path"); if [[ "$got" != "$want" ]]; then cat "$qa_tmp/financial144.json";echo "FIN144 $path expected $want got $got";return 1;fi; }
  fm_get 403 "$operator" '/reports/financial-movements'
  fm_get 422 "$token" '/reports/financial-movements?period=invalid'
  fm_get 422 "$token" '/reports/financial-movements?page=0'
  fm_get 422 "$token" '/reports/financial-movements?q%5B%5D=invalid'
  fm_get 200 "$token" '/reports/financial-movements?q=QA121-BOUNDARY'
  jq -e '.scope=="today" and .totals.count==2 and .totals.sales_clp==30 and .totals.cash_clp==30' "$qa_tmp/financial144.json"
  fm_get 200 "$token" '/reports/financial-movements?period=all_time&q=QA121-BOUNDARY'
  jq -e '.totals.count==6 and .totals.sales_clp==90 and .totals.cash_clp==90' "$qa_tmp/financial144.json"
  fm_get 200 "$other" '/reports/financial-movements?period=all_time&q=QA121-BOUNDARY'
  jq -e '.totals.count==0 and (.movements|length)==0' "$qa_tmp/financial144.json"
  fm_get 200 "$token" '/reports/financial-movements?period=all_time&q=QA121-PAGE&kind=sale'
  jq -e '.totals.count==105 and .totals.sales_clp==1050 and (.movements|length)==50 and .has_next' "$qa_tmp/financial144.json"
  local first
  first=$(jq -c '[.movements[].source_id]' "$qa_tmp/financial144.json")
  fm_get 200 "$token" '/reports/financial-movements?period=all_time&q=QA121-PAGE&kind=sale&page=2'
  jq -e --argjson first "$first" '(.movements|length)==50 and all(.movements[];.source_id as $id|($first|index($id))==null)' "$qa_tmp/financial144.json"
  fm_get 200 "$token" '/reports/financial-movements?period=all_time&q=QA121-PAGE&kind=sale&page=3'
  jq -e '(.movements|length)==5 and (.has_next|not)' "$qa_tmp/financial144.json"
  fm_get 200 "$token" '/reports/financial-movements?period=all_time&q=QA121-PAGE&kind=immediate&method=efectivo'
  jq -e '.totals.count==105 and .totals.sales_clp==0 and .totals.cash_clp==1050' "$qa_tmp/financial144.json"

  # Summary and table use the same accounting bases. Compare the full query, not just a page.
  for scope in today week month all_time; do
    fm_get 200 "$token" "/reports/financial-summary?period=$scope"
    snapshot=$(jq -c '.summary' "$qa_tmp/financial144.json")
    fm_get 200 "$token" "/reports/financial-movements?period=$scope"
    jq -e --argjson s "$snapshot" '
      .scope==$s.scope and
      .window_start_local==($s.window_start_local//null) and .window_end_local==($s.window_end_local//null) and
      ([.totals.sales_clp,0]|max)==$s.net_sales_clp and .totals.cash_clp==$s.net_collections_declared_clp and
      .totals.credit_payments_clp==$s.credit_payments_clp and .totals.bank_transfer_received_clp==$s.bank_transfer_received_clp
    ' "$qa_tmp/financial144.json"
  done
  # A real credit payment from existing QA operations must carry the client and sale identity.
  q=$(sql -e "SELECT p.id FROM credit_payments p WHERE p.business_id=1 AND p.advance_quote_id IS NULL AND NOT EXISTS(SELECT 1 FROM bank_transfer_allocations l WHERE l.business_id=p.business_id AND l.payment_id=p.id) ORDER BY p.id DESC LIMIT 1")
  test -n "$q"
  local credit_sale
  credit_sale=$(sql -e "SELECT c.sale_id FROM credit_payments p JOIN credit_accounts c ON c.id=p.account_id AND c.business_id=p.business_id WHERE p.id=$q")
  fm_get 200 "$token" "/reports/financial-movements?period=all_time&kind=credit_payment&q=$credit_sale"
  jq -e --argjson id "$q" 'any(.movements[];.source_id==$id and .client_name!=null and .operator!=null and .sales_delta_clp==0 and .cash_delta_clp==.amount_clp)' "$qa_tmp/financial144.json"
  # Bank deposits count once; applications never show as another credit receipt.
  fm_get 200 "$token" '/reports/financial-movements?period=all_time&kind=bank_transfer'
  count=$(sql -e "SELECT COUNT(*) FROM bank_transfer_receipts WHERE business_id=1")
  jq -e --argjson count "$count" '.totals.count==$count and all(.movements[];.calendar_date!=null and .event_epoch==null and .cash_delta_clp==.amount_clp)' "$qa_tmp/financial144.json"
  echo 'FIN144 PASS: dates, search, pagination, role/tenant, real client and operator, bank deposits, reconciliation to indicators'
}
financial_movements_qa
