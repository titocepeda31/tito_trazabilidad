# #183 phase1, disposable harness only. No network outside the synthetic API.
measurement_units_qa() (
 set -euo pipefail
 local operator uid drawer opening product kg meter unit payload sale sid line qty sale_total before pid count
 local file="$qa_tmp/units183.json"
 token=$(login admin-a@example.invalid);other=$(login admin-b@example.invalid)
 get_units(){ curl -fsS -H "Authorization: Bearer $1" "$base/products/units"; }
 get_units "$token" | jq -e 'any(.units[];.code=="metro")'
 get_units "$other" | jq -e 'all(.units[];.code!="metro")'
 expect_status 409 "$other" /products '{"name":"QA183 disabled","sku":"QA183-OFF","price_clp":1000,"stock_qty":0,"sale_unit":"metro"}'
 sql -e "INSERT INTO users (business_id,email,password_hash,role,sales_warehouse_id) SELECT 1,'measure183@example.invalid',password_hash,'cashier',901 FROM users WHERE id=12; UPDATE warehouses SET is_active=1,code='local',is_sales_location=1 WHERE id=901 AND business_id=1"
 uid=$(sql -e "SELECT id FROM users WHERE email='measure183@example.invalid'")
 operator=$(login measure183@example.invalid)
 expect_status 201 "$token" /cash/drawers "$(jq -nc --argjson user "$uid" '{warehouse_id:901,code:"QA183",name:"QA183 units",cashier_id:$user,default_opening_clp:0,reason:"QA183 isolated fractional sale"}')"
 drawer=$(jq -er '.drawer_id' "$qa_tmp/response.json")
 opening=$(jq -nc --arg rid "$(qa_uuid)" --argjson d "$drawer" '{request_id:$rid,drawer_id:$d,opening_clp:0,confirmed_receipt:true}')
 expect_status 201 "$operator" /cash/sessions/open "$opening"
 for unit in kg litro metro unidad;do
  expect_status 201 "$token" /products "$(jq -nc --arg unit "$unit" '{name:("QA183 "+$unit),sku:("QA183-"+$unit),price_clp:1001,stock_qty:0,sale_unit:$unit}')"
  product=$(jq -er '.product_id' "$qa_tmp/response.json")
  expect_status 201 "$token" /receipts "$(jq -nc --arg rid "$(qa_uuid)" --argjson id "$product" --arg day "$(TZ=America/Santiago date +%F)" '{request_id:$rid,received_at:$day,supplier_name:"Synthetic measure supplier",warehouse_id:901,items:[{product_id:$id,quantity:10,unit_cost_clp:500}]}')"
  qty=1.25;[[ "$unit" = metro ]]&&qty=2.5;[[ "$unit" = unidad ]]&&qty=2
  payload=$(jq -nc --arg rid "$(qa_uuid)" --argjson id "$product" --argjson q "$qty" '{request_id:$rid,payment_method:"efectivo",warehouse_id:901,customer_mode:"registered",client_id:101,items:[{product_id:$id,quantity:$q}]}')
  expect_status 201 "$operator" /sales "$payload"
  sale=$(jq -er '.sale_id' "$qa_tmp/response.json");sale_total=$(jq -er '.total_clp' "$qa_tmp/response.json")
  test "$sale_total" = "$(sql -e "SELECT ROUND($qty*1001,0)")"
  test "$(sql -e "SELECT stock_qty=10-$qty FROM products WHERE id=$product")" = 1
  count=$(sql -e "SELECT COUNT(*) FROM stock_movements WHERE product_id=$product")
  expect_status 200 "$operator" /sales "$payload"
  test "$(sql -e "SELECT COUNT(*) FROM stock_movements WHERE product_id=$product")" = "$count"
  expect_status 422 "$token" "/products/$product/update" '{"sale_unit":"litro"}'
  if sql -e "UPDATE products SET sale_unit=IF(sale_unit='unidad','kg','unidad') WHERE id=$product" >/dev/null 2>&1;then echo 'Unit history guard bypassed';exit 1;fi
  test "$(sql -e "SELECT sale_unit='$unit' FROM products WHERE id=$product")" = 1
  line=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$sale AND product_id=$product")
  expect_status 201 "$token" "/sales/$sale/returns" "$(jq -nc --arg rid "$(qa_uuid)" --argjson id "$line" '{request_id:$rid,return_kind:"commercial",item_condition:"resellable",resolution:"refund",reason:"QA183 partial measure return",inspection_confirmed:true,items:[{sale_item_id:$id,quantity:1}]}')"
  test "$(sql -e "SELECT stock_qty=11-$qty FROM products WHERE id=$product")" = 1
  expect_status 409 "$token" "/serials/products/$product/enable" '{}'
  payload=$(jq -nc --arg rid "$(qa_uuid)" --argjson id "$product" '{request_id:$rid,payment_method:"efectivo",warehouse_id:901,customer_mode:"registered",client_id:101,items:[{product_id:$id,quantity:999}]}')
  expect_status 409 "$operator" /sales "$payload"
 done
 echo 'UNITS183: kg/liter/metre/whole sales, CLP rounding, receipts, partial returns, replay, stock shortage, serial guard, tenant gating and immutable unit passed'
)
measurement_units_qa
