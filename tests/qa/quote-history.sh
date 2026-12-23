# Scoped regressions #118/#119 / RT002.2. Disposable schema and fictitious users only.
quote_history_qa(){
  test "${GITHUB_ACTIONS:-}" = true
  test "$(sql -e 'SELECT DATABASE()')" = tito_qa
  local qa_author qa_operator id drawer_id open_body quote_body id_a id_b id_c body sold session operator_token snapshot_before stock_before cash_before records_before cursor
  sql -e "INSERT INTO users(id,business_id,email,password_hash,role,sales_warehouse_id) SELECT 16,1,'quote-author@example.invalid',password_hash,'cashier',901 FROM users WHERE id=12; INSERT INTO users(id,business_id,email,password_hash,role,sales_warehouse_id) SELECT 17,1,'quote-operator@example.invalid',password_hash,'cashier',901 FROM users WHERE id=12; UPDATE products SET stock_qty=stock_qty+50,price_clp=1000 WHERE id=901 AND business_id=1; INSERT INTO warehouse_stocks(business_id,warehouse_id,product_id,qty) VALUES(1,901,901,50) ON DUPLICATE KEY UPDATE qty=qty+50;"
  qa_author=$(login quote-author@example.invalid); qa_operator=$(login quote-operator@example.invalid)
  post /users/16/commission '{"commission_bps":250,"expected_version_id":null,"reason":"QA quote author rate"}' | jq -e '.changed'
  for id in 16 17; do
    drawer_id=$(post /cash/drawers "$(jq -nc --argjson u "$id" '{warehouse_id:901,code:("QA-QUOTE-"+($u|tostring)),name:"QA quote drawer",cashier_id:$u,default_opening_clp:0,reason:"QA quote fixture"}')" | jq -er '.drawer_id')
    if [[ "$id" = 16 ]]; then operator_token=$qa_author; else operator_token=$qa_operator; fi
    # Open after first exercising absence of an active cash session below.
    if [[ "$id" = 16 ]]; then
      open_body=$(jq -nc --arg rid "$(qa_uuid)" --argjson d "$drawer_id" '{request_id:$rid,drawer_id:$d,opening_clp:0,confirmed_receipt:true}')
      expect_status 201 "$operator_token" /cash/sessions/open "$open_body"
    else quote_operator_drawer=$drawer_id; fi
  done
  quote_new(){
    local price=${1:-1000}
    quote_body=$(jq -nc --arg rid "$(qa_uuid)" --arg date "$(TZ=America/Santiago date -d '+7 days' +%F)" --argjson price "$price" '{request_id:$rid,client_id:101,valid_until:$date,items:[{product_id:901,quantity:1,unit_price_clp:$price,discount_reason:(if $price<1000 then "QA agreed discount" else null end)}]}')
    if [[ "$price" = 1000 ]]; then expect_status 201 "$qa_author" /quotes "$(jq -c 'del(.items[0].unit_price_clp,.items[0].discount_reason)' <<< "$quote_body")"; else expect_status 201 "$token" /quotes "$quote_body"; fi
    quote_id=$(jq -er '.quote_id' "$qa_tmp/response.json")
    for status in sent accepted; do
      revision=$(sql -e "SELECT revision FROM quotes WHERE id=$quote_id")
      expect_status 200 "$token" "/quotes/$quote_id/status" "$(jq -nc --arg rid "$(qa_uuid)" --arg status "$status" --argjson rev "$revision" '{request_id:$rid,revision:$rev,status:$status}')"
    done
  }
  quote_new; id_a=$quote_id
  get_qa "$qa_operator" /quotes | jq -e --argjson q "$id_a" 'any(.quotes[]; (.id|tonumber)==$q)'
  get_qa "$qa_operator" "/quotes/$id_a" | jq -e '.quote.created_by_email=="quote-author@example.invalid" and (.items|length)==1'
  test "$(httpget "$other" "/quotes/$id_a")" = 404
  body='{"warehouse_id":901,"payment_method":"efectivo","serial_items":[]}'
  quote_invariant(){ sql -e "SELECT CONCAT((SELECT COUNT(*) FROM sales),'/',(SELECT COUNT(*) FROM sale_commission_snapshots),'/',(SELECT COUNT(*) FROM cash_movements),'/',(SELECT stock_qty FROM products WHERE id=901),'/',(SELECT qty FROM warehouse_stocks WHERE warehouse_id=901 AND product_id=901))"; }
  snapshot_before=$(quote_invariant)
  expect_status 409 "$qa_operator" "/quotes/$id_a/convert" "$body"
  test "$(quote_invariant)" = "$snapshot_before"
  test "$(sql -e "SELECT status FROM quotes WHERE id=$id_a")" = accepted
  expect_status 404 "$other" "/quotes/$id_a/convert" "$body"
  expect_status 403 "$seller" "/quotes/$id_a/convert" "$body"
  expect_status 403 "$qa_author" "/quotes/$id_a/status" '{}'
  expect_status 403 "$qa_author" "/quotes/$id_a/edit" '{}'
  expect_status 403 "$qa_author" "/quotes/$id_a/reserve" '{}'
  expect_status 403 "$qa_author" "/quotes/$id_a/convert" "$(jq -c '.payment_method="credito"|.due_date="2099-01-01"' <<< "$body")"
  expect_status 403 "$qa_author" "/quotes/$id_a/convert" "$(jq -c '.warehouse_id=902' <<< "$body")"
  test "$(quote_invariant)" = "$snapshot_before"
  expect_status 201 "$qa_operator" /cash/sessions/open "$(jq -nc --arg rid "$(qa_uuid)" --argjson d "$quote_operator_drawer" '{request_id:$rid,drawer_id:$d,opening_clp:0,confirmed_receipt:true}')"
  quote_new; id_b=$quote_id
  quote_new; id_c=$quote_id
  for id in "$id_a" "$id_b" "$id_c"; do
    if [[ "$id" = "$id_a" ]]; then operator_token=$qa_operator; operator_id=17; elif [[ "$id" = "$id_b" ]]; then operator_token=$token; operator_id=11; else operator_token=$qa_author; operator_id=16; fi
    session=$(sql -e "SELECT id FROM cash_sessions WHERE business_id=1 AND cashier_id=$operator_id AND status='open'")
    test -n "$session"
    stock_before=$(sql -e 'SELECT stock_qty FROM products WHERE id=901')
    cash_before=$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE cash_session_id=$session")
    expect_status 201 "$operator_token" "/quotes/$id/convert" "$body"
    sold=$(jq -er '.sale_id' "$qa_tmp/response.json")
    test "$(sql -e "SELECT COUNT(*) FROM sales WHERE id=$sold AND business_id=1 AND sold_by=$operator_id AND cash_session_id=$session")" = 1
    test "$(sql -e "SELECT COUNT(*) FROM sale_commission_snapshots WHERE sale_id=$sold AND business_id=1 AND seller_id=16 AND quote_id=$id AND rate_bps=250 AND commission_clp=25")" = 1
    test "$(sql -e "SELECT stock_qty=$stock_before-1 FROM products WHERE id=901")" = 1
    test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$cash_before+1000 FROM cash_movements WHERE cash_session_id=$session")" = 1
    snapshot_before=$(quote_invariant)
    expect_status 200 "$operator_token" "/quotes/$id/convert" "$body"
    jq -e --argjson id "$sold" '.already_recorded and .sale_id==$id' "$qa_tmp/response.json"
    expect_status 409 "$operator_token" "/quotes/$id/convert" "$(jq -c '.payment_method="tarjeta"' <<< "$body")"
    test "$(quote_invariant)" = "$snapshot_before"
  done
  quote_new 900; id=$quote_id; snapshot_before=$(quote_invariant)
  expect_status 403 "$qa_operator" "/quotes/$id/convert" "$body"
  test "$(quote_invariant)" = "$snapshot_before"
  post /staff/permissions/17 '{"can_approve_discounts":true,"can_sell_credit":false}' | jq -e '.ok'
  expect_status 201 "$qa_operator" "/quotes/$id/convert" "$body"
  quote_new; id=$quote_id
  stock_before=$(sql -e 'SELECT stock_qty FROM products WHERE id=901'); sql -e 'UPDATE products SET stock_qty=0 WHERE id=901'
  snapshot_before=$(quote_invariant)
  expect_status 409 "$qa_operator" "/quotes/$id/convert" "$body"
  test "$(quote_invariant)" = "$snapshot_before"
  sql -e "UPDATE products SET stock_qty=$stock_before WHERE id=901"
  # Simultaneous requests to two PHP processes must produce one sale/commission.
  curl -sS -o "$qa_tmp/quote-race-1.json" -w '%{http_code}' -H "Authorization: Bearer $qa_operator" -H 'Content-Type: application/json' -d "$body" "$base/quotes/$id/convert" > "$qa_tmp/quote-race-1.status" & local p1=$!
  curl -sS -o "$qa_tmp/quote-race-2.json" -w '%{http_code}' -H "Authorization: Bearer $qa_operator" -H 'Content-Type: application/json' -d "$body" "$base2/quotes/$id/convert" > "$qa_tmp/quote-race-2.status" & local p2=$!
  wait "$p1"; wait "$p2"
  test "$(cat "$qa_tmp/quote-race-1.status" "$qa_tmp/quote-race-2.status" | fold -w3 | sort | tr '\n' ' ')" = '200 201 '
  sold=$(jq -er '.sale_id' "$qa_tmp/quote-race-1.json");test "$(jq -er '.sale_id' "$qa_tmp/quote-race-2.json")" = "$sold"
  test "$(sql -e "SELECT COUNT(*) FROM sale_commission_snapshots WHERE sale_id=$sold AND seller_id=16")" = 1
  test "$(sql -e "SELECT stock_qty=$stock_before-1 FROM products WHERE id=901")" = 1
  test "$(sql -e "SELECT COUNT(*) FROM cash_movements WHERE sale_id=$sold AND amount_delta_clp=1000")" = 1
  # Server-side search reaches old quotes past the 100-row page. No business data used.
  sql -e "INSERT INTO quotes(business_id,created_by,request_id,payload_hash,customer_name,valid_until,status,total_clp) SELECT 1,16,UUID(),REPEAT('0',64),'QA page history','2099-01-01','draft',0 FROM information_schema.COLUMNS LIMIT 102"
  get_qa "$qa_operator" /quotes | jq -e '(.quotes|length)==100 and .next_before!=null'
  cursor=$(get_qa "$qa_operator" /quotes | jq -er '.next_before')
  get_qa "$qa_operator" "/quotes?before=$cursor" | jq -e --argjson q "$id_a" 'any(.quotes[];(.id|tonumber)==$q)'
  get_qa "$qa_operator" '/quotes?q=QA%20page%20history&status=draft' | jq -e '(.quotes|length)==100 and all(.quotes[];.customer_name=="QA page history" and .status=="draft")'
  get_qa "$qa_operator" '/quotes?status=converted' | jq -e --argjson q "$id_a" 'any(.quotes[];(.id|tonumber)==$q) and all(.quotes[];.status=="converted")'
  get_qa "$other" '/quotes?q=QA%20page%20history' | jq -e '(.quotes|length)==0'
  echo 'QUOTE118/119 approved: shared tenant history/search/pages, closed cash rollback/resume, permissions, A/B/admin author commissions, replay and stock/cash integrity'
}
quote_history_qa
