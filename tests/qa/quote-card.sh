# Authorized extension of #123; synthetic CI, no terminal/acquirer charge.
quote_card_qa(){
 local qa_author qa_operator quote_id quote_body revision body sold before cash stock method line ret refund turn
 qa_author=$(login quote-author@example.invalid);qa_operator=$(login quote-operator@example.invalid)
 quote_new
 body='{"warehouse_id":901,"payment_method":"mixto","payments":[{"method":"efectivo","amount_clp":400},{"method":"debito","amount_clp":600,"reference":"QA-CARD"}]}'
 before=$(q123_invariant);expect_status 409 "$qa_operator" "/quotes/$quote_id/convert" "$body";test "$(q123_invariant)" = "$before"
 export TITO_MIXED_CASH_CARD_QA_1=1
 q123_restart
 for method in debito tarjeta_credito; do
  quote_new
  body=$(jq -nc --arg m "$method" '{warehouse_id:901,payment_method:"mixto",payments:[{method:"efectivo",amount_clp:400},{method:$m,amount_clp:600,reference:("QA-CARD-"+$m)}]}')
  before=$(q123_invariant)
  expect_status 422 "$qa_operator" "/quotes/$quote_id/convert" "$(jq -c '.payments[1].reference=null' <<< "$body")"
  expect_status 422 "$qa_operator" "/quotes/$quote_id/convert" "$(jq -c '.payments[1].amount_clp=601' <<< "$body")"
  expect_status 422 "$qa_operator" "/quotes/$quote_id/convert" "$(jq -c '.financed_clp=100' <<< "$body")"
  test "$(q123_invariant)" = "$before"
  cash=$(sql -e 'SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements');stock=$(sql -e 'SELECT stock_qty FROM products WHERE id=901')
  expect_status 201 "$qa_operator" "/quotes/$quote_id/convert" "$body";sold=$(jq -er '.sale_id' "$qa_tmp/response.json");q123_commission "$sold" 17
  test "$(sql -e "SELECT COUNT(*) FROM sale_payment_lines WHERE sale_id=$sold AND method='$method' AND amount_clp=600")" = 1
  test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$cash+400 FROM cash_movements")" = 1
  test "$(sql -e "SELECT stock_qty=$stock-1 FROM products WHERE id=901")" = 1
  before=$(q123_invariant);expect_status 200 "$qa_operator" "/quotes/$quote_id/convert" "$body";test "$(q123_invariant)" = "$before"
  line=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$sold")
  ret=$(jq -nc --arg rid "$(qa_uuid)" --argjson l "$line" '{request_id:$rid,return_kind:"commercial",item_condition:"resellable",resolution:"refund",reason:"QA card total return",inspection_confirmed:true,full_mixed_return:true,items:[{sale_item_id:$l,quantity:1}]}')
  if [[ "$method" = tarjeta_credito ]]; then
   ret=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,reason:"QA mixed card cancellation",serial_inspection_confirmed:true}')
   expect_status 201 "$token" "/sales/$sold/void" "$ret"
   jq -e '.status=="voided" and .full_mixed_return' "$qa_tmp/response.json"
  else expect_status 201 "$token" "/sales/$sold/returns" "$ret";fi
  ret=$(jq -er '.return_id' "$qa_tmp/response.json")
  refund=$(get_qa "$token" "/returns/$ret/refund-distribution" | jq -c '{refund_lines:[.payments[]|{payment_line_id:.id,amount_clp:.available_clp,reference:(if .method=="efectivo" then null else "QA-CARD-REFUND" end)}]}')
  expect_status 200 "$token" "/returns/$ret/confirm-refund" "$refund"
  expect_status 200 "$token" "/returns/$ret/confirm-refund" "$refund"
  test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$cash FROM cash_movements")" = 1
  test "$(sql -e "SELECT stock_qty=$stock FROM products WHERE id=901")" = 1
  test "$(sql -e "SELECT COUNT(*) FROM sale_refund_lines WHERE return_id=$ret")" = 2
 done
 unset TITO_MIXED_CASH_CARD_QA_1
 q123_restart
 echo 'QUOTE CARD PASS: separate company gate, debit/credit card, reference/amount/pie guards, cash-only drawer, original commission, replay and total returns/refunds once'
}
quote_card_qa
