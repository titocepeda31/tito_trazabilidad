# #117: real HTTP and MariaDB with synthetic fixture only. Run from check-schema.sh.
sql < database/111_receipt_cost_snapshots.sql
sql < database/111_receipt_cost_snapshots.sql
test "$(sql -e "SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='tito_qa' AND TABLE_NAME='receipt_cost_snapshots'")" = 2
sql -e "INSERT INTO suppliers(id,business_id,name,tax_country,tax_id,contact_name,email,phone,address,is_active) VALUES(11701,1,'QA117 proveedor','CL','22222222-2','','','','',1); INSERT INTO products(id,business_id,name,sku,price_clp,sale_unit,stock_qty) VALUES(11701,1,'QA117 A','QA117-A',1190,'unidad',0),(11702,1,'QA117 B','QA117-B',888,'kg',0),(11703,1,'QA117 C','QA117-C',777,'unidad',0); INSERT INTO product_commercial_prices(business_id,product_id,price_unit,source_amount,source_basis,tax_treatment,final_amount,reference_clp,uf_rate_id,reference_date,actor_id) VALUES(1,11701,'CLP',1000,'net','vat19',1190,1190,NULL,NULL,11);"
receipt117=$(jq -nc --arg day "$(TZ=America/Santiago date +%F)" '{request_id:"11700000-0000-4000-8000-000000000001",supplier_id:11701,warehouse_id:901,document_type:"factura",document_number:"117001",received_at:$day,items:[{product_id:11703,quantity:1,unit_cost_clp:11,tax_treatment:"exempt"},{product_id:11702,quantity:1.5,unit_cost_clp:3,tax_treatment:"vat_nonrecoverable"},{product_id:11701,quantity:2,unit_cost_clp:100,tax_treatment:"vat_recoverable"}]}')
expect_status 201 "$token" /receipts "$receipt117"
receipt117_id=$(jq -er '.receipt_id' "$qa_tmp/response.json")
expect_status 200 "$token" /receipts "$receipt117"
jq -e --argjson id "$receipt117_id" '.already_recorded and .receipt_id==$id' "$qa_tmp/response.json"
expect_status 409 "$token" /receipts "$(jq -c '.items[0].tax_treatment="vat_unknown"' <<< "$receipt117")"
expect_status 422 "$token" /receipts "$(jq -c '.request_id="11700000-0000-4000-8000-000000000002" | .items[0]|=del(.tax_treatment)' <<< "$receipt117")"
get_qa "$token" "/receipts/$receipt117_id" | jq -e '(.receipt.cost_breakdown | (.base_clp|tonumber)==216 and (.vat_clp|tonumber)==39 and (.gross_clp|tonumber)==255 and (.effective_cost_clp|tonumber)==217) and any(.items[]; (.product_id|tonumber)==11702 and .cost_breakdown.effective_cost_clp==6 and .cost_breakdown.catalog_price_clp==888) and any(.items[]; (.product_id|tonumber)==11701 and .cost_breakdown.sale_net_clp==2000 and .cost_breakdown.reference_margin_clp==1800 and .cost_breakdown.reference_margin_percent==90)'
get_qa "$token" '/receipts/supplier-costs?supplier_id=11701' | jq -e '(.costs|length)==3 and all(.costs[];.cost_breakdown!=null)'
test "$(sql -e "SELECT COUNT(*) FROM products WHERE business_id=1 AND ((id=11701 AND price_clp=1190 AND stock_qty=2) OR (id=11702 AND price_clp=888 AND stock_qty=1.5) OR (id=11703 AND price_clp=777 AND stock_qty=1))")" = 3
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $other" "$base/receipts/$receipt117_id")" = 404
expect_status 403 "$seller" /receipts "$receipt117"
# Historical API payload stays compatible, no invented tax breakdown.
legacy117=$(jq -c '.request_id="11700000-0000-4000-8000-000000000003" | .document_number="117003" | .items=[.items[0]|del(.tax_treatment)]' <<< "$receipt117")
expect_status 201 "$token" /receipts "$legacy117"
legacy117_id=$(jq -er '.receipt_id' "$qa_tmp/response.json")
expect_status 200 "$token" /receipts "$legacy117"
get_qa "$token" "/receipts/$legacy117_id" | jq -e '.receipt.cost_breakdown==null and all(.items[];.cost_breakdown==null)'
# XML: discounted taxable line and exempt line, exact reconciliation and no tax-credit inference.
xml117=$(cat <<'XML'
<DTE xmlns="http://www.sii.cl/SiiDte"><Documento><Encabezado><IdDoc><TipoDTE>33</TipoDTE><Folio>117004</Folio><FchEmis>2026-01-01</FchEmis></IdDoc><Emisor><RUTEmisor>22222222-2</RUTEmisor><RznSoc>QA117 proveedor</RznSoc></Emisor><Receptor><RUTRecep>11111111-1</RUTRecep></Receptor><Totales><MntNeto>180</MntNeto><MntExe>20</MntExe><IVA>34</IVA><MntTotal>234</MntTotal></Totales></Encabezado><Detalle><NroLinDet>1</NroLinDet><NmbItem>QA117 C</NmbItem><QtyItem>2</QtyItem><UnmdItem>UN</UnmdItem><PrcItem>100</PrcItem><DescuentoMonto>20</DescuentoMonto><MontoItem>180</MontoItem></Detalle><Detalle><NroLinDet>2</NroLinDet><IndExe>1</IndExe><NmbItem>QA117 A</NmbItem><QtyItem>1</QtyItem><UnmdItem>UN</UnmdItem><PrcItem>20</PrcItem><MontoItem>20</MontoItem></Detalle></Documento></DTE>
XML
)
xml117_body=$(jq -c --arg x "$(printf '%s' "$xml117" | base64 -w0)" '.request_id="11700000-0000-4000-8000-000000000004" | .document_number="117004" | .xml_base64=$x | .items=[{product_id:11703,quantity:2,unit_cost_clp:90},{product_id:11701,quantity:1,unit_cost_clp:20}]' <<< "$receipt117")
expect_status 201 "$token" /receipts "$xml117_body"
xml117_id=$(jq -er '.receipt_id' "$qa_tmp/response.json")
expect_status 200 "$token" /receipts "$xml117_body"
get_qa "$token" "/receipts/$xml117_id" | jq -e '(.receipt.cost_breakdown | (.base_clp|tonumber)==200 and (.vat_clp|tonumber)==34 and (.gross_clp|tonumber)==234 and .effective_cost_clp==null) and any(.items[];.cost_breakdown.xml_discount_clp==20 and .cost_breakdown.tax_treatment=="vat_unknown") and any(.items[];.cost_breakdown.tax_treatment=="exempt" and .cost_breakdown.vat_clp==0)'
test "$(sql -e "SELECT COUNT(*) FROM receipt_cost_snapshots WHERE business_id=1 AND receipt_id IN ($receipt117_id,$xml117_id)")" = 2
test "$(sql -e "SELECT COUNT(*) FROM products WHERE ((id=11701 AND price_clp=1190 AND stock_qty=3) OR (id=11703 AND price_clp=777 AND stock_qty=4))")" = 2
echo '#117: receipt costs, legacy, XML discount, replay, price and tenant isolation passed'
