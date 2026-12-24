# #121: read-only QA on the disposable schema, after all existing commercial regressions.
sales_history_qa(){
 test "${GITHUB_ACTIONS:-}" = true
 local latest prior turn before after today_start day_end cursor rows
 local qa_operator
 qa_operator=$(login quote-operator@example.invalid)
 php tests/qa/sales-history-policy.php
 expect_get(){ local want=$1 bearer=$2 path=$3;local got;got=$(curl -sS -o "$qa_tmp/history121.json" -w '%{http_code}' -H "Authorization: Bearer $bearer" "$base$path");if [[ "$got" != "$want" ]]; then cat "$qa_tmp/history121.json";echo "SALES121 $path expected $want got $got";return 1;fi; }
 expect_get 200 "$token" /sales/last-current
 jq -e --argjson id "$(sql -e "SELECT MAX(s.id) FROM sales s JOIN cash_sessions c ON c.id=s.cash_session_id AND c.business_id=s.business_id WHERE s.business_id=1 AND s.sold_by=11 AND c.status='open'")" '(.sale.id|tonumber)==$id' "$qa_tmp/history121.json"
 expect_get 403 "$qa_operator" /sales
 expect_get 403 "$qa_operator" '/sales?period=all'
 expect_get 403 "$qa_operator" /reports/financial-summary
 expect_get 200 "$qa_operator" /sales/last-current
 latest=$(jq -er '.sale.id' "$qa_tmp/history121.json")
 test "$(sql -e "SELECT COUNT(*) FROM sales s JOIN cash_sessions c ON c.id=s.cash_session_id AND c.business_id=s.business_id WHERE s.id=$latest AND s.business_id=1 AND s.sold_by=17 AND c.cashier_id=17 AND c.status='open'")" = 1
 expect_get 200 "$qa_operator" "/sales/$latest"
 prior=$(sql -e "SELECT id FROM sales WHERE sold_by=17 AND business_id=1 AND id<>$latest ORDER BY id LIMIT 1")
 expect_get 404 "$qa_operator" "/sales/$prior"
 expect_get 404 "$other" "/sales/$latest"
 # Returns keep their dedicated authorized lookup despite history removal.
 expect_get 200 "$qa_operator" "/sales/$prior/returns"
 expect_get 200 "$qa_operator" '/quotes?status=converted'
 turn=$(sql -e "SELECT cash_session_id FROM sales WHERE id=$latest")
 # Synthetic timestamp edits are metadata fixtures, never performed on business data.
 sql -e "UPDATE cash_sessions SET status='closed' WHERE business_id=1 AND id=$turn"
 expect_get 200 "$qa_operator" /sales/last-current
 jq -e '.sale==null and (keys|length)==1' "$qa_tmp/history121.json"
 expect_get 404 "$qa_operator" "/sales/$latest"
 sql -e "UPDATE cash_sessions SET status='open' WHERE business_id=1 AND id=$turn"
 before=$(sql -e "SELECT CONCAT((SELECT COALESCE(SUM(stock_qty),0) FROM products),'/',(SELECT COALESCE(SUM(qty),0) FROM warehouse_stocks),'/',(SELECT COUNT(*) FROM cash_movements),'/',(SELECT COUNT(*) FROM customer_returns))")
 today_start=$(php -r "require 'backend/private/sales_history.php';echo saleHistoryWindow('today')[0];")
 day_end=$(php -r "require 'backend/private/sales_history.php';echo saleHistoryWindow('today')[1];")
 sql -e "INSERT INTO sales(business_id,sold_by,request_id,payment_method,total_clp,client_name_snapshot,created_at) SELECT 1,11,UUID(),'efectivo',10,'QA121-PAGE',FROM_UNIXTIME($today_start) FROM information_schema.COLUMNS LIMIT 105; INSERT INTO sales(business_id,sold_by,request_id,payment_method,total_clp,client_name_snapshot,created_at) VALUES(1,11,UUID(),'efectivo',20,'QA121-BOUNDARY',FROM_UNIXTIME($today_start-1)),(1,11,UUID(),'efectivo',30,'QA121-BOUNDARY',FROM_UNIXTIME($today_start)),(1,11,UUID(),'efectivo',40,'QA121-BOUNDARY',FROM_UNIXTIME($day_end));"
 expect_get 200 "$token" '/sales?q=QA121-BOUNDARY'
 jq -e '.period=="today" and (.sales|length)==1 and (.sales[0].total_clp|tonumber)==30 and (.totals.count|tonumber)==1 and (.totals.gross_clp|tonumber)==30' "$qa_tmp/history121.json"
 expect_get 200 "$token" '/sales?period=all&q=QA121-BOUNDARY'
 jq -e '(.sales|length)==3 and (.totals.gross_clp|tonumber)==90' "$qa_tmp/history121.json"
 expect_get 200 "$token" '/sales?period=all&q=QA121-PAGE'
 jq -e '(.sales|length)==100 and (.totals.count|tonumber)==105 and (.totals.gross_clp|tonumber)==1050 and .next_before!=null' "$qa_tmp/history121.json"
 cursor=$(jq -er '.next_before' "$qa_tmp/history121.json")
 expect_get 200 "$token" "/sales?period=all&q=QA121-PAGE&before=$cursor"
 jq -e '(.sales|length)==5 and .next_before==null and (.totals.count|tonumber)==105' "$qa_tmp/history121.json"
 expect_get 200 "$other" '/sales?period=all&q=QA121-PAGE'
 jq -e '(.sales|length)==0 and (.totals.count|tonumber)==0' "$qa_tmp/history121.json"
 expect_get 200 "$token" '/sales?period=all&q=credito'
 jq -e '(.sales|length)>0 and all(.sales[];.credit!=null)' "$qa_tmp/history121.json"
 expect_get 200 "$token" '/sales?period=all&q=mixto'
 jq -e '(.sales|length)>0 and all(.sales[];.payment_mode=="mixed")' "$qa_tmp/history121.json"
 expect_get 422 "$token" '/sales?period=yesterday'
 expect_get 422 "$token" '/sales?before=bad'
 # Existing provider-mock, mixed payment, credit and successive return fixtures remain available.
 local all='[]' page
 cursor=''
 while :; do
  expect_get 200 "$token" "/sales?period=all${cursor:+&before=$cursor}"
  page=$(jq -c '.sales' "$qa_tmp/history121.json");all=$(jq -nc --argjson a "$all" --argjson b "$page" '$a+$b')
  cursor=$(jq -r '.next_before//empty' "$qa_tmp/history121.json");test -n "$cursor" || break
 done
 jq -e 'any(.[];.sale_document.document_type==33) and any(.[];.sale_document.document_type==39) and any(.[];(.credit_notes|length)>0) and any(.[];.payment_mode=="mixed") and any(.[];.payment_mode=="credit") and any(.[];.commercial_status=="voided") and any(.[];.commercial_status=="returned_partial") and any(.[];.commercial_status=="returned_total")' <<< "$all"
 after=$(sql -e "SELECT CONCAT((SELECT COALESCE(SUM(stock_qty),0) FROM products),'/',(SELECT COALESCE(SUM(qty),0) FROM warehouse_stocks),'/',(SELECT COUNT(*) FROM cash_movements),'/',(SELECT COUNT(*) FROM customer_returns))")
 test "$before" = "$after"
 echo 'SALES121 PASS: Chile dates, 105-row pagination/totals, seller last open shift only, API denial, tenant isolation, preserved returns/quotes, documents/NC/mixed/credit/return states and read-only invariants'
}
sales_history_qa
