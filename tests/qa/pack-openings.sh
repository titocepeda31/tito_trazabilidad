# #183: invoked only in disposable MariaDB QA. No hosting credentials.
sql < database/115_pack_openings.sql
sql < database/115_pack_openings.sql
get_qa "$token" /warehouses | jq -e '.pack_opening_available==true'
get_qa "$other" /warehouses | jq -e '.pack_opening_available==false'
expect_status 409 "$other" /pack-links '{"box_product_id":18301,"unit_product_id":18302,"units_per_box":6}'
expect_status 403 "$cashier" /pack-links '{"box_product_id":18301,"unit_product_id":18302,"units_per_box":6}'
sql -e "INSERT INTO products(id,business_id,name,sku,price_clp,sale_unit,stock_qty) VALUES (18301,1,'Caja QA183','QA183-BOX',5000,'unidad',0),(18302,1,'Unidad QA183','QA183-UNIT',1000,'unidad',0),(18303,1,'Caja serial QA183','QA183-S',1000,'unidad',0),(18304,1,'Unidad reservada QA183','QA183-R',1000,'unidad',0); INSERT INTO serial_product_controls(product_id,business_id,enabled_by) VALUES(18303,1,11);"
link183='{"box_product_id":18301,"unit_product_id":18302,"units_per_box":6}'
expect_status 422 "$token" /pack-links '{"box_product_id":18301,"unit_product_id":18301,"units_per_box":6}'
expect_status 409 "$token" /pack-links '{"box_product_id":18303,"unit_product_id":18302,"units_per_box":6}'
expect_status 201 "$token" /pack-links "$link183"
pack183=$(jq -er '.link_id' "$qa_tmp/response.json")
expect_status 200 "$token" /pack-links "$link183"
expect_status 409 "$token" /pack-links '{"box_product_id":18301,"unit_product_id":18302,"units_per_box":12}'
expect_status 409 "$token" /pack-links '{"box_product_id":18302,"unit_product_id":18304,"units_per_box":6}'
receipt183=$(jq -nc --arg date "$(TZ=America/Santiago date +%F)" '{request_id:"18300000-0000-4000-8000-000000000001",supplier_id:11701,warehouse_id:901,document_type:"factura",document_number:"183001",received_at:$date,items:[{product_id:18301,quantity:3,unit_cost_clp:4000,tax_treatment:"exempt"}]}')
expect_status 201 "$token" /receipts "$receipt183"
r183=$(jq -er '.receipt_id' "$qa_tmp/response.json")
l183=$(sql -e "SELECT id FROM goods_receipt_items WHERE receipt_id=$r183 AND product_id=18301")
plan183=$(jq -nc --argjson link "$pack183" --argjson line "$l183" '{link_id:$link,warehouse_id:901,receipt_line_id:$line,boxes:1}')
expect_status 422 "$token" /pack-openings/preview "$(jq '.boxes=0.5' <<< "$plan183")"
expect_status 409 "$token" /pack-openings/preview "$(jq '.boxes=4' <<< "$plan183")"
expect_status 409 "$token" /pack-openings/preview "$(jq '.warehouse_id=902' <<< "$plan183")"
expect_status 200 "$token" /pack-openings/preview "$plan183"
jq -e '.preview.changes[0].location_after==2 and .preview.changes[1].location_after==6 and .preview.cost.total_clp.numerator==4000 and .preview.cost.unit_clp.numerator==2000 and .preview.cost.unit_clp.denominator==3' "$qa_tmp/response.json"
open183=$(jq -nc --argjson p "$plan183" --arg hash "$(jq -r '.preview_hash' "$qa_tmp/response.json")" '$p+{request_id:"18300000-0000-4000-8000-000000000002",preview_hash:$hash,confirm_receipt_origin:true}')
expect_status 422 "$token" /pack-openings "$(jq '.confirm_receipt_origin=false' <<< "$open183")"
before183=$(sql -e 'SELECT CONCAT((SELECT COUNT(*) FROM sales),":",(SELECT COUNT(*) FROM cash_movements),":",(SELECT COUNT(*) FROM goods_receipts))')
expect_status 201 "$token" /pack-openings "$open183"
expect_status 200 "$token" /pack-openings "$open183"
expect_status 409 "$token" /pack-openings "$(jq '.boxes=2' <<< "$open183")"
test "$(sql -e 'SELECT CONCAT((SELECT COUNT(*) FROM sales),":",(SELECT COUNT(*) FROM cash_movements),":",(SELECT COUNT(*) FROM goods_receipts))')" = "$before183"
test "$(sql -e "SELECT COUNT(*) FROM stock_movements WHERE product_id IN (18301,18302) AND reason LIKE 'Apertura interna #%'")" = 2
test "$(sql -e 'SELECT SUM(CASE WHEN id=18301 THEN stock_qty*6 ELSE stock_qty END) FROM products WHERE id IN (18301,18302)')" = 18.000
expect_status 409 "$token" /pack-openings "$(jq '.request_id="18300000-0000-4000-8000-000000000003"' <<< "$open183")"
# Rollback of BOTH movements when the target update fails after source debit.
expect_status 200 "$token" /pack-openings/preview "$plan183"
rollback183=$(jq -nc --argjson p "$plan183" --arg hash "$(jq -r '.preview_hash' "$qa_tmp/response.json")" '$p+{request_id:"18300000-0000-4000-8000-000000000004",preview_hash:$hash,confirm_receipt_origin:true}')
sql -e "CREATE TRIGGER qa183_fail BEFORE UPDATE ON products FOR EACH ROW SET NEW.stock_qty=IF(NEW.id=18302,NULL,NEW.stock_qty)"
expect_status 503 "$token" /pack-openings "$rollback183"
sql -e 'DROP TRIGGER qa183_fail'
test "$(sql -e 'SELECT stock_qty FROM products WHERE id=18301')" = 2.000
test "$(sql -e 'SELECT stock_qty FROM products WHERE id=18302')" = 6.000
test "$(sql -e 'SELECT COUNT(*) FROM pack_openings WHERE business_id=1')" = 1
# Retry exact operation after rollback; two independent HTTP workers, exactly once.
base183b=http://127.0.0.1:8766/tito-trazabilidad-api
curl -sS -o "$qa_tmp/open183a.json" -w '%{http_code}' -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d "$rollback183" "$base/pack-openings" > "$qa_tmp/open183a.status" & race183a=$!
curl -sS -o "$qa_tmp/open183b.json" -w '%{http_code}' -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d "$rollback183" "$base183b/pack-openings" > "$qa_tmp/open183b.status" & race183b=$!
wait "$race183a";wait "$race183b"
test "$(cat "$qa_tmp/open183a.status" "$qa_tmp/open183b.status" | fold -w3 | sort | tr '\n' ' ')" = '200 201 '
test "$(sql -e 'SELECT COUNT(*) FROM pack_openings WHERE business_id=1')" = 2
# Reservation guard for the last unopened box.
sql -e "INSERT INTO serial_reservations(id,business_id,warehouse_id,client_id,client_name,created_by,request_id,payload_hash,status,note) VALUES(18301,1,901,101,'QA183',11,'18300000-0000-4000-8000-000000000005',REPEAT('a',64),'pending','QA183'); INSERT INTO serial_reservation_items(reservation_id,business_id,product_id,quantity) VALUES(18301,1,18301,1);"
expect_status 409 "$token" /pack-openings/preview "$plan183"
sql -e "UPDATE serial_reservations SET status='cancelled' WHERE id=18301"
# A second location must retain local unchanged; use the existing transfer API.
transfer183=$(jq -nc '{request_id:"18300000-0000-4000-8000-000000000006",source_warehouse_id:901,target_warehouse_id:902,note:"QA183",items:[{product_id:18301,quantity:1}]}')
expect_status 201 "$token" /warehouse-transfers "$transfer183"
# Cost provenance must match location: no inference after a transfer.
expect_status 409 "$token" /pack-openings/preview "$(jq '.warehouse_id=902' <<< "$plan183")"
# Receive a verified-cost box directly in the other location, then open it there.
expect_status 201 "$token" /receipts "$(jq '.request_id="18300000-0000-4000-8000-000000000007" | .document_number="183007" | .warehouse_id=902 | .items[0].quantity=1' <<< "$receipt183")"
r183b=$(jq -er '.receipt_id' "$qa_tmp/response.json");l183b=$(sql -e "SELECT id FROM goods_receipt_items WHERE receipt_id=$r183b")
plan183b=$(jq --argjson l "$l183b" '.warehouse_id=902 | .receipt_line_id=$l' <<< "$plan183")
expect_status 200 "$token" /pack-openings/preview "$plan183b"
open183b=$(jq -nc --argjson p "$plan183b" --arg hash "$(jq -r '.preview_hash' "$qa_tmp/response.json")" '$p+{request_id:"18300000-0000-4000-8000-000000000008",preview_hash:$hash,confirm_receipt_origin:true}')
expect_status 201 "$token" /pack-openings "$open183b"
expect_status 409 "$token" /pack-openings/preview "$plan183b" # cost source exhausted despite physical stock
test "$(sql -e 'SELECT qty FROM warehouse_stocks WHERE product_id=18302 AND warehouse_id=901')" = 12.000
test "$(sql -e 'SELECT qty FROM warehouse_stocks WHERE product_id=18302 AND warehouse_id=902')" = 6.000
# Sell two loose units through the ordinary POS, leaving ten in local; price independent.
sale183='{"request_id":"18300000-0000-4000-8000-000000000009","payment_method":"efectivo","warehouse_id":901,"customer_mode":"registered","client_id":101,"items":[{"product_id":18302,"quantity":2}]}'
expect_status 201 "$cashier" /sales "$sale183"
test "$(sql -e 'SELECT qty FROM warehouse_stocks WHERE product_id=18302 AND warehouse_id=901')" = 10.000
test "$(sql -e 'SELECT stock_qty=16 AND price_clp=1000 FROM products WHERE id=18302')" = 1
test "$(sql -e 'SELECT stock_qty=1 AND price_clp=5000 FROM products WHERE id=18301')" = 1
get_qa "$token" /pack-openings | jq -e '(.history|length)==3 and all(.history[];.opening.actor_id==11 and (.opening.changes|all(has("stock_movement_id"))))'
# Historic/unknown-cost receipt must never infer the most recent purchase cost.
expect_status 201 "$token" /receipts "$(jq '.request_id="18300000-0000-4000-8000-000000000010" | .document_number="183010" | .items[0].quantity=1 | .items[0]|=del(.tax_treatment)' <<< "$receipt183")"
legacy183=$(jq -er '.receipt_id' "$qa_tmp/response.json");legacyline183=$(sql -e "SELECT id FROM goods_receipt_items WHERE receipt_id=$legacy183")
expect_status 409 "$token" /pack-openings/preview "$(jq --argjson l "$legacyline183" '.receipt_line_id=$l' <<< "$plan183")"
echo '#183: atomic opening, costs, replay/race, rollback, location, reservations and ordinary sale passed'
