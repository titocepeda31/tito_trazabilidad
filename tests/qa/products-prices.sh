# #159: disposable fixture only, after commercial regressions.
products_prices_qa(){
 test "${GITHUB_ACTIONS:-}" = true
 local pid other_pid operator before_stock before_movements history_sales history_quotes
 # The shared fixture names the second warehouse QA-W2; the legacy adjustment endpoint requires bodega.
 sql -e "UPDATE warehouses SET code='bodega' WHERE business_id=1 AND id=902"
 operator=$(login quote-operator@example.invalid)
 pp_get(){ local want=$1 bearer=$2 path=$3 got;got=$(curl -sS -o "$qa_tmp/products159.json" -w '%{http_code}' -H "Authorization: Bearer $bearer" "$base$path");if [[ "$got" != "$want" ]];then cat "$qa_tmp/products159.json";echo "PRODUCTS159 $path expected $want got $got";return 1;fi; }
 expect_status 201 "$token" /products '{"name":"QA159 producto sin stock","sku":"QA159-ZERO","price_clp":2800,"stock_qty":0,"sale_unit":"unidad"}'
 pid=$(jq -er '.product_id' "$qa_tmp/response.json")
 expect_status 201 "$other" /products '{"name":"QA159 otra empresa","sku":"QA159-ZERO","price_clp":9000,"stock_qty":0,"sale_unit":"unidad"}'
 other_pid=$(jq -er '.product_id' "$qa_tmp/response.json")
 for code in local bodega;do expect_status 201 "$token" /stock/adjust-by-location "$(jq -nc --arg rid "$(qa_uuid)" --arg code "$code" --argjson id "$pid" '{request_id:$rid,product_id:$id,warehouse_code:$code,delta_qty:3,reason:"QA159 fixture dos bodegas"}')";done
 before_stock=$(sql -e "SELECT GROUP_CONCAT(CONCAT(warehouse_id,':',qty) ORDER BY warehouse_id) FROM warehouse_stocks WHERE business_id=1 AND product_id=$pid")
 before_movements=$(sql -e "SELECT COUNT(*) FROM stock_movements WHERE business_id=1 AND product_id=$pid")
 history_sales=$(sql -e "SELECT COALESCE(SUM(total_clp),0) FROM sales WHERE business_id=1")
 history_quotes=$(sql -e "SELECT COALESCE(SUM(total_clp),0) FROM quotes WHERE business_id=1")
 expect_status 403 "$operator" "/products/$pid/update" '{"price_clp":3500}'
 expect_status 404 "$other" "/products/$pid/update" '{"price_clp":3500}'
 expect_status 200 "$token" "/products/$pid/update" '{"price_clp":3500}'
 pp_get 200 "$token" "/inventory/changes?product_id=$pid"
 jq -e --argjson id "$pid" '.changes|length==1 and all(.product_id==$id and .before.price_clp==2800 and .after.price_clp==3500 and (.actor_email|length>0))' "$qa_tmp/products159.json"
 pp_get 200 "$other" "/inventory/changes?product_id=$pid"
 jq -e '.changes==[]' "$qa_tmp/products159.json"
 pp_get 403 "$operator" "/inventory/changes?product_id=$pid"
 pp_get 422 "$token" '/inventory/changes?product_id=-1'
 pp_get 200 "$token" "/products/$pid/commercial-price-history"
 pp_get 200 "$token" "/inventory/products/$pid/life?tab=movements"
 pp_get 404 "$other" "/inventory/products/$pid/life?tab=movements"
 test "$(sql -e "SELECT price_clp=3500 AND stock_qty=6 FROM products WHERE business_id=1 AND id=$pid")" = 1
 test "$(sql -e "SELECT GROUP_CONCAT(CONCAT(warehouse_id,':',qty) ORDER BY warehouse_id) FROM warehouse_stocks WHERE business_id=1 AND product_id=$pid")" = "$before_stock"
 test "$(sql -e "SELECT COUNT(*) FROM stock_movements WHERE business_id=1 AND product_id=$pid")" = "$before_movements"
 test "$(sql -e "SELECT COALESCE(SUM(total_clp),0) FROM sales WHERE business_id=1")" = "$history_sales"
 test "$(sql -e "SELECT COALESCE(SUM(total_clp),0) FROM quotes WHERE business_id=1")" = "$history_quotes"
 # Same request with an unchanged legacy CLP price produces no duplicate audit row.
 expect_status 200 "$token" "/products/$pid/update" '{"price_clp":3500}'
 test "$(sql -e "SELECT COUNT(*) FROM product_changes WHERE business_id=1 AND product_id=$pid")" = 1
 # Acquisition cost is independent from the sale price; replay must not add stock twice.
 local receipt rid
 receipt=$(jq -nc --arg rid "$(qa_uuid)" --arg date "$(TZ=America/Santiago date +%F)" --argjson id "$pid" '{request_id:$rid,supplier_name:"QA159 proveedor ficticio",document_type:"sin_documento",received_at:$date,items:[{product_id:$id,quantity:2,unit_cost_clp:900}]}')
 expect_status 201 "$token" /receipts "$receipt"
 rid=$(jq -er '.receipt_id' "$qa_tmp/response.json")
 expect_status 200 "$token" /receipts "$receipt"
 test "$(jq -er '.receipt_id' "$qa_tmp/response.json")" = "$rid"
 test "$(sql -e "SELECT price_clp=3500 AND stock_qty=8 FROM products WHERE id=$pid AND business_id=1")" = 1
 test "$(sql -e "SELECT COUNT(*)=1 AND MIN(unit_cost_clp)=900 FROM goods_receipt_items WHERE receipt_id=$rid AND product_id=$pid")" = 1
 pp_get 200 "$token" "/inventory/products/$pid/life?tab=receipts"
 jq -e --argjson id "$rid" 'any(.rows[];.receipt_id==$id and (.unit_cost_clp|tonumber)==900)' "$qa_tmp/products159.json"
 # #117/#159 integration: a new explicit receipt changes stock, not the audited sale price.
 local explicit_receipt explicit_rid
 explicit_receipt=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .items[0].tax_treatment="vat_nonrecoverable"' <<< "$receipt")
 expect_status 201 "$token" /receipts "$explicit_receipt"
 explicit_rid=$(jq -er '.receipt_id' "$qa_tmp/response.json")
 expect_status 200 "$token" /receipts "$explicit_receipt"
 test "$(jq -er '.receipt_id' "$qa_tmp/response.json")" = "$explicit_rid"
 test "$(sql -e "SELECT price_clp=3500 AND stock_qty=10 FROM products WHERE id=$pid AND business_id=1")" = 1
 test "$(sql -e "SELECT COUNT(*) FROM product_changes WHERE business_id=1 AND product_id=$pid")" = 1
 test "$(sql -e "SELECT COUNT(*) FROM receipt_cost_snapshots WHERE business_id=1 AND receipt_id=$explicit_rid")" = 1
 pp_get 200 "$token" "/inventory/products/$pid/life?tab=receipts"
 jq -e --argjson old "$rid" --argjson new "$explicit_rid" 'any(.rows[];.receipt_id==$old and .cost_breakdown==null) and any(.rows[];.receipt_id==$new and .cost_breakdown.unit_base_clp==900 and .cost_breakdown.base_clp==1800 and .cost_breakdown.vat_clp==342 and .cost_breakdown.gross_clp==2142 and .cost_breakdown.effective_cost_clp==2142 and .cost_breakdown.catalog_price_clp==3500)' "$qa_tmp/products159.json"
 pp_get 200 "$token" "/inventory/changes?product_id=$pid"
 jq -e '.changes|length==1 and .[0].after.price_clp==3500' "$qa_tmp/products159.json"
 # Explicit admin-only opt-in, latest per-unit effective cost, no other tenant.
 pp_get 200 "$token" '/products?after_id=0&include_costs=1'
 jq -e --argjson id "$pid" --argjson rid "$explicit_rid" 'any(.products[];.id==$id and .latest_acquisition.receipt_id==$rid and .latest_acquisition.unit_base_clp==900 and .latest_acquisition.unit_effective_clp==1071)' "$qa_tmp/products159.json"
 pp_get 200 "$other" '/products?after_id=0&include_costs=1'
 jq -e --argjson id "$pid" --argjson other "$other_pid" 'all(.products[];.id!=$id) and any(.products[];.id==$other and .latest_acquisition==null)' "$qa_tmp/products159.json"
 pp_get 403 "$operator" '/products?after_id=0&include_costs=1'
 pp_get 200 "$operator" '/products?after_id=0'
 jq -e 'all(.products[];has("latest_acquisition")|not)' "$qa_tmp/products159.json"
 # A later unclassified receipt must not show an earlier confirmed cost.
 local unknown_receipt unknown_rid
 unknown_receipt=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$receipt")
 expect_status 201 "$token" /receipts "$unknown_receipt"
 unknown_rid=$(jq -er '.receipt_id' "$qa_tmp/response.json")
 pp_get 200 "$token" '/products?after_id=0&include_costs=1'
 jq -e --argjson id "$pid" --argjson rid "$unknown_rid" 'any(.products[];.id==$id and .latest_acquisition.receipt_id==$rid and .latest_acquisition.unit_effective_clp==null)' "$qa_tmp/products159.json"
 echo '#117/#159: explicit cost snapshot, historical lookup, unchanged catalog/audit and replay passed'
 # More than the legacy1000 limit, all zero stock: cursor must include every active product.
 python3 - <<'PY' | sql
print('INSERT INTO products(business_id,name,sku,price_clp,stock_qty,sale_unit) VALUES '+','.join("(1,'QA159 bulk %s','QA159-B%s',100,0,'unidad')"%(i,i) for i in range(1005))+';')
PY
 local cursor=0 count=0 next
 while :;do
  pp_get 200 "$token" "/products?after_id=$cursor"
  jq -e --argjson foreign "$other_pid" 'all(.products[];.id!=$foreign)' "$qa_tmp/products159.json"
  count=$((count+$(jq '.products|length' "$qa_tmp/products159.json")))
  next=$(jq -r '.next_after_id' "$qa_tmp/products159.json");[[ "$next" != null ]]||break
  test "$next" -gt "$cursor";cursor=$next
 done
 test "$count" = "$(sql -e 'SELECT COUNT(*) FROM products WHERE business_id=1 AND is_active=1')"
 pp_get 200 "$token" /products
 test "$(jq '.products|length' "$qa_tmp/products159.json")" = 1000
 pp_get 422 "$token" '/products?after_id=-1'
 echo '#159: catalog pagination/zero stock, tenant/permissions, price audit, two warehouses, historical sales/quotes and unchanged stock passed'
}
products_prices_qa
