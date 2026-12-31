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
 expect_get 403 "$qa_operator" /reports/management-dashboard
 expect_get 403 "$token" /reports/cashier-home
 expect_get 422 "$qa_operator" '/reports/cashier-home?user_id=11'
 expect_get 403 "$other" /reports/cashier-home
 expect_get 200 "$qa_operator" /sales/last-current
 latest=$(jq -er '.sale.id' "$qa_tmp/history121.json")
 test "$(sql -e "SELECT COUNT(*) FROM sales s JOIN cash_sessions c ON c.id=s.cash_session_id AND c.business_id=s.business_id WHERE s.id=$latest AND s.business_id=1 AND s.sold_by=17 AND c.cashier_id=17 AND c.status='open'")" = 1
 expect_get 200 "$qa_operator" "/sales/$latest"
 expect_get 200 "$qa_operator" /reports/cashier-home
 jq -e '.cash_state=="open" and (.drawer_name|type)=="string" and (keys|sort)==["cash_state","drawer_name","pending_returns","sales_today","today"]' "$qa_tmp/history121.json"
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
 expect_get 200 "$qa_operator" /reports/cashier-home
 jq -e '.cash_state=="closed" and .drawer_name==null' "$qa_tmp/history121.json"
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
 # #174: original sale filters apply before pagination and totals, never to receipt actors.
 echo "SALE174: scope and company filters"
 local loc credit_sale pay_id pay_turn pay_amount pay_actor
 loc=$(sql -e "SELECT warehouse_id FROM sales WHERE business_id=1 AND id=$latest")
 expect_get 200 "$token" "/sales?period=all&warehouse_id=$loc&sold_by=17&cash_session_id=$turn"
 jq -e --argjson id "$latest" --argjson wh "$loc" --argjson sid "$turn" 'any(.sales[];(.id|tonumber)==$id) and all(.sales[];((.warehouse_id//0)|tonumber)==$wh and (.sold_by|tonumber)==17 and ((.cash_session_id//0)|tonumber)==$sid)' "$qa_tmp/history121.json"
 expect_get 200 "$other" "/sales?period=all&cash_session_id=$turn"
 jq -e '(.sales|length)==0 and (.totals.count|tonumber)==0' "$qa_tmp/history121.json"
 expect_get 403 "$qa_operator" "/sales?period=all&cash_session_id=$turn"
 expect_get 422 "$token" '/sales?warehouse_id=bad'
 expect_get 422 "$token" '/sales?sold_by[]=1'
 expect_get 422 "$token" '/sales?cash_session_id=0'
 expect_get 422 "$token" '/sales?method=invalid'
 echo "SALE174: receipt detail and access"
 # Use an actual cash credit receipt from the disposable commercial fixtures.
 read -r credit_sale pay_id pay_turn pay_amount pay_actor < <(sql -e "SELECT a.sale_id,p.id,p.cash_session_id,p.amount_clp,p.created_by FROM credit_payments p JOIN credit_accounts a ON a.id=p.account_id AND a.business_id=p.business_id JOIN cash_movements m ON m.source_credit_payment_id=p.id AND m.business_id=p.business_id WHERE p.business_id=1 AND p.method='efectivo' AND p.advance_quote_id IS NULL AND p.cash_session_id IS NOT NULL AND m.movement_type='credit_payment' ORDER BY p.id DESC LIMIT 1")
 test -n "$credit_sale"
 expect_get 200 "$token" "/sales/$credit_sale"
 jq -e --argjson id "$pay_id" --argjson sid "$pay_turn" --argjson amount "$pay_amount" --argjson actor "$pay_actor" 'any(.sale.credit_payments[];(.id|tonumber)==$id and ((.cash_session_id//0)|tonumber)==$sid and (.amount_clp|tonumber)==$amount and ((.created_by//0)|tonumber)==$actor and .method=="efectivo")' "$qa_tmp/history121.json"
 expect_get 404 "$other" "/sales/$credit_sale"
 expect_get 200 "$qa_operator" "/sales/$latest"
 jq -e '.sale|has("credit_payments")|not' "$qa_tmp/history121.json"
 echo "SALE174: closed cash receipt origin"
 local pay_status
 pay_status=$(sql -e "SELECT status FROM cash_sessions WHERE business_id=1 AND id=$pay_turn")
 sql -e "UPDATE cash_sessions SET status='closed' WHERE business_id=1 AND id=$pay_turn"
 expect_get 200 "$token" "/cash/sessions/$pay_turn"
 jq -e --argjson id "$pay_id" --argjson sale "$credit_sale" --argjson actor "$pay_actor" 'any(.movements[];((.source_credit_payment_id//0)|tonumber)==$id and ((.credit_sale_id//0)|tonumber)==$sale and (.actor_id|tonumber)==$actor and (.actor_email|length)>0)' "$qa_tmp/history121.json"
 expect_get 404 "$other" "/cash/sessions/$pay_turn"
 sql -e "UPDATE cash_sessions SET status='$pay_status' WHERE business_id=1 AND id=$pay_turn"
 echo "SALE174: receipt instrument filter"
 expect_get 200 "$token" "/sales?period=all&q=$credit_sale&method=efectivo"
 jq -e --argjson id "$credit_sale" 'any(.sales[];(.id|tonumber)==$id and any(.credit_payment_summary[];.method=="efectivo"))' "$qa_tmp/history121.json"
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
 # Personal dashboard: compare exact counts after 105 other-operator fixtures.
 local own_count own_requests own_sale old_date rid1 rid2 rid3 rid4
 own_count=$(sql -e "SELECT COUNT(*) FROM sales WHERE business_id=1 AND sold_by=17 AND status='completed' AND UNIX_TIMESTAMP(created_at)>=$today_start AND UNIX_TIMESTAMP(created_at)<$day_end")
 own_requests=$(sql -e "SELECT COUNT(*) FROM return_operation_requests WHERE business_id=1 AND requested_by=17 AND operation_kind='return' AND status='pending'")
 expect_get 200 "$qa_operator" /reports/cashier-home
 jq -e --argjson sales "$own_count" --argjson pending "$own_requests" '.sales_today==$sales and .pending_returns==$pending and .cash_state=="open" and (keys|sort)==["cash_state","drawer_name","pending_returns","sales_today","today"]' "$qa_tmp/history121.json"
 # Move an existing synthetic completed sale over the Chile day boundary and restore it.
 own_sale=$(sql -e "SELECT id FROM sales WHERE business_id=1 AND sold_by=17 AND status='completed' ORDER BY id DESC LIMIT 1")
 old_date=$(sql -e "SELECT UNIX_TIMESTAMP(created_at) FROM sales WHERE id=$own_sale")
 sql -e "UPDATE sales SET created_at=FROM_UNIXTIME($today_start-1) WHERE business_id=1 AND id=$own_sale"
 own_count=$(sql -e "SELECT COUNT(*) FROM sales WHERE business_id=1 AND sold_by=17 AND status='completed' AND UNIX_TIMESTAMP(created_at)>=$today_start AND UNIX_TIMESTAMP(created_at)<$day_end")
 expect_get 200 "$qa_operator" /reports/cashier-home
 jq -e --argjson sales "$own_count" '.sales_today==$sales' "$qa_tmp/history121.json"
 sql -e "UPDATE sales SET created_at=FROM_UNIXTIME($today_start) WHERE business_id=1 AND id=$own_sale"
 expect_get 200 "$qa_operator" /reports/cashier-home
 jq -e --argjson sales "$((own_count+1))" '.sales_today==$sales' "$qa_tmp/history121.json"
 sql -e "UPDATE sales SET created_at=FROM_UNIXTIME($old_date) WHERE business_id=1 AND id=$own_sale"
 # Only these four synthetic request fixtures are removed, in tito_qa.
 test "$(sql -e 'SELECT DATABASE()')" = tito_qa
 rid1=$(qa_uuid);rid2=$(qa_uuid);rid3=$(qa_uuid);rid4=$(qa_uuid)
 sql -e "INSERT INTO return_operation_requests(business_id,sale_id,requested_by,request_id,operation_kind,payload_json,payload_sha256,status) VALUES(1,$latest,17,'$rid1','return','{}',SHA2('{}',256),'pending'),(1,$latest,17,'$rid2','return','{}',SHA2('{}',256),'rejected'),(1,$latest,17,'$rid3','void','{}',SHA2('{}',256),'pending'),(1,$latest,11,'$rid4','return','{}',SHA2('{}',256),'pending')"
 expect_get 200 "$qa_operator" /reports/cashier-home
 jq -e --argjson pending "$((own_requests+1))" '.pending_returns==$pending' "$qa_tmp/history121.json"
 sql -e "DELETE FROM return_operation_requests WHERE business_id=1 AND request_id IN ('$rid1','$rid2','$rid3','$rid4')"
 echo 'SALES121 PASS: Chile dates, 105-row pagination/totals, seller last open shift only, API denial, tenant isolation, preserved returns/quotes, documents/NC/mixed/credit/return states and read-only invariants'
}
sales_history_qa
