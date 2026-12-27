# Disposable HTTP QA only. Provider remains the dte-auto.sh local stub.
test "${GITHUB_ACTIONS:-}" = true
test "$(sql -e 'SELECT DATABASE()')" = tito_qa
sql -e "INSERT INTO users(id,business_id,email,password_hash,role) SELECT 13,1,'manager-a@example.invalid',password_hash,'cashier' FROM users WHERE id=12"
manager=$(login manager-a@example.invalid)
return_permissions(){ jq -nc --argjson direct "$1" --argjson approve "$2" --argjson void "$3" --argjson cancel "${4:-false}" '{can_return_without_approval:$direct,can_approve_returns:$approve,can_approve_cancellations:$cancel,can_cancel_without_approval:$void}'; }
expect_status 403 "$cashier" /staff/return-permissions/12 "$(return_permissions true true true)"
expect_status 404 "$token" /staff/return-permissions/21 "$(return_permissions true true true)"
expect_status 200 "$token" /staff/return-permissions/13 "$(return_permissions false true false)"
sql -e "UPDATE products SET stock_qty=stock_qty+20 WHERE id=901 AND business_id=1"
b=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,payment_method:"efectivo",warehouse_id:901,customer_mode:"registered",client_id:101,items:[{product_id:901,quantity:3}]}')
expect_status 201 "$token" /sales "$b"
rsale=$(jq -er '.sale_id' "$qa_tmp/response.json")
rline=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$rsale")
expect_status 201 "$token" "/sales/$rsale/dte-test/auto" "$(auto_request 33)"
roriginal=$(jq -er '.attempt_id' "$qa_tmp/response.json")
return_body(){ jq -nc --arg rid "$(qa_uuid)" --argjson li "$rline" '{request_id:$rid,return_kind:"commercial",item_condition:"resellable",resolution:"refund",reason:"QA partial received product",inspection_confirmed:true,items:[{sale_item_id:$li,quantity:1}]}'; }
rb=$(return_body)
stable=$(auto_invariant)
expect_status 403 "$cashier" "/sales/$rsale/returns" "$rb"
expect_status 403 "$manager" "/sales/$rsale/returns" "$rb"
request_body=$(jq -nc --argjson p "$rb" '{operation_kind:"return",payload:$p}')
expect_status 201 "$cashier" "/sales/$rsale/return-requests" "$request_body"
req=$(jq -er '.request_id' "$qa_tmp/response.json")
expect_status 200 "$cashier" "/sales/$rsale/return-requests" "$request_body"
test "$(jq -er '.request_id' "$qa_tmp/response.json")" = "$req"
test "$(auto_invariant)" = "$stable"
# Self-approval forbidden even after granting only approval permission.
expect_status 200 "$token" /staff/return-permissions/12 "$(return_permissions false true false)"
expect_status 403 "$cashier" "/returns/requests/$req/decision" '{"approved":true,"reason":"QA self approval forbidden"}'
expect_status 404 "$other" "/returns/requests/$req/decision" '{"approved":true,"reason":"QA foreign tenant forbidden"}'
expect_status 200 "$manager" "/returns/requests/$req/decision" '{"approved":true,"reason":"QA reviewed products and balance"}'
expect_status 409 "$manager" "/returns/requests/$req/decision" '{"approved":true,"reason":"QA repeat approval forbidden"}'
approved=$(jq -c --argjson id "$req" '.approval_request_id=$id' <<< "$rb")
expect_status 409 "$cashier" "/sales/$rsale/returns" "$(jq '.items[0].quantity=2' <<< "$approved")"
# Revoking approver permissions invalidates the unexecuted approval.
expect_status 200 "$token" /staff/return-permissions/13 "$(return_permissions false false false)"
expect_status 403 "$cashier" "/sales/$rsale/returns" "$approved"
expect_status 200 "$token" /staff/return-permissions/13 "$(return_permissions false true false)"
# A later custom restricted role also revokes outstanding approval authority.
expect_status 200 "$token" /access/roles '{"name":"QA restricted approver","permissions":["inventory.view"]}'
restricted=$(jq -er '.id' "$qa_tmp/response.json")
expect_status 200 "$token" /access/users/13/role "$(jq -nc --argjson id "$restricted" '{role_id:$id}')"
expect_status 403 "$cashier" "/sales/$rsale/returns" "$approved"
expect_status 200 "$token" /access/users/13/role '{"role_id":null}'
manager=$(login manager-a@example.invalid)
sql -e "UPDATE return_operation_requests SET decided_at=UTC_TIMESTAMP()-INTERVAL 25 HOUR WHERE id=$req"
expect_status 409 "$cashier" "/sales/$rsale/returns" "$approved"
sql -e "UPDATE return_operation_requests SET decided_at=UTC_TIMESTAMP() WHERE id=$req"
return_race(){ curl --max-time 30 -sS -o "$qa_tmp/return-$1.json" -w '%{http_code}' -H "Authorization: Bearer $cashier" -H 'Content-Type: application/json' -d "$approved" "$2/sales/$rsale/returns" > "$qa_tmp/return-$1.status"; }
return_race a "$base" & rp1=$!
return_race b "$base2" & rp2=$!
wait "$rp1";wait "$rp2"
test "$(sort "$qa_tmp/return-a.status" "$qa_tmp/return-b.status" | tr -d '\n')" = 200201
cp "$qa_tmp/return-a.json" "$qa_tmp/response.json"
rfirst=$(jq -er '.return_id' "$qa_tmp/response.json")
expect_status 200 "$cashier" "/sales/$rsale/returns" "$approved"
test "$(sql -e "SELECT COUNT(*) FROM customer_return_items WHERE return_id=$rfirst")" = 1
test "$(sql -e "SELECT CONCAT(requested_by,'/',decided_by,'/',executed_by,'/',status) FROM return_operation_requests WHERE id=$req")" = 12/13/12/completed
seller_get 200 "$cashier" "/dte/return-credit/customer_return/$rfirst"
expect_status 200 "$cashier" "/dte/sale-test/$roriginal/files/xml" '{}'
nb=$(auto_request 61 | jq --argjson id "$rfirst" '.return_id=$id')
expect_status 201 "$cashier" "/sales/$rsale/dte-test/auto" "$nb"
nfirst=$(jq -er '.attempt_id' "$qa_tmp/response.json")
expect_status 201 "$cashier" "/sales/$rsale/dte-test/auto" "$nb"
jq -e '.reused' "$qa_tmp/response.json"
# Historical real-note identity stays intact and repeated request is recovered.
sql -e "UPDATE dte_sale_test_attempts SET source_key='note:$rsale' WHERE business_id=1 AND id=$nfirst"
expect_status 201 "$cashier" "/sales/$rsale/dte-test/auto" "$nb"
jq -e --argjson id "$nfirst" '.reused and .attempt_id==$id' "$qa_tmp/response.json"
# Database guard still rejects a raw void after a partial return, without consumed auth.
if sql -e "UPDATE sales SET status='voided',voided_by=11 WHERE id=$rsale AND business_id=1" 2>/dev/null; then echo 'Raw void bypassed return guard';exit 1;fi
# Approval of returns does not grant approval of cancellations.
vb=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,reason:"QA independent cancellation approval",serial_inspection_confirmed:true}')
expect_status 201 "$cashier" "/sales/$rsale/return-requests" "$(jq -nc --argjson p "$vb" '{operation_kind:"void",payload:$p}')"
vreq=$(jq -er '.request_id' "$qa_tmp/response.json")
expect_status 403 "$manager" "/returns/requests/$vreq/decision" '{"approved":true,"reason":"QA separate permission denied"}'
expect_status 200 "$token" /staff/return-permissions/13 "$(return_permissions false true false true)"
expect_status 200 "$manager" "/returns/requests/$vreq/decision" '{"approved":true,"reason":"QA separate permission granted"}'
seller_get 200 "$other" /returns/requests
jq -e '.requests|length==0' "$qa_tmp/response.json"
# Direct return permission permits own execution; approval alone never did.
expect_status 200 "$token" /staff/return-permissions/12 "$(return_permissions true false false)"
rb2=$(return_body)
expect_status 201 "$cashier" "/sales/$rsale/returns" "$rb2"
rsecond=$(jq -er '.return_id' "$qa_tmp/response.json")
expect_status 201 "$cashier" "/sales/$rsale/dte-test/auto" "$(auto_request 61 | jq --argjson id "$rsecond" '.return_id=$id')"
nsecond=$(jq -er '.attempt_id' "$qa_tmp/response.json")
test "$nfirst" != "$nsecond"
# One remaining product: void permission is independent, including own sales.
void=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,reason:"QA void remaining product",serial_inspection_confirmed:true}')
expect_status 403 "$cashier" "/sales/$rsale/void" "$void"
expect_status 200 "$token" /staff/return-permissions/12 "$(return_permissions true false true)"
# Synthetic ownership assignment tests explicit own-sale permission.
sql -e "UPDATE sales SET sold_by=12 WHERE id=$rsale AND business_id=1"
expect_status 201 "$cashier" "/sales/$rsale/void" "$void"
rlast=$(jq -er '.return_id' "$qa_tmp/response.json")
jq -e '.status=="voided" and .amount_clp==1190' "$qa_tmp/response.json"
expect_status 201 "$cashier" "/sales/$rsale/dte-test/auto" "$(auto_request 61 | jq --argjson id "$rlast" '.return_id=$id')"
test "$(sql -e "SELECT SUM(ri.quantity) FROM customer_return_items ri JOIN customer_returns r ON r.id=ri.return_id WHERE r.sale_id=$rsale")" = 3.000
test "$(sql -e "SELECT COUNT(*) FROM dte_sale_test_attempts WHERE business_id=1 AND sale_id=$rsale AND document_type=61")" = 3
test "$(sql -e "SELECT SUM(JSON_EXTRACT(snapshot_json,'$.totals.total_clp')) FROM dte_sale_test_attempts WHERE business_id=1 AND sale_id=$rsale AND document_type=61")" = 3570
test "$(sql -e "SELECT JSON_EXTRACT(snapshot_json,'$.reference_code') FROM dte_sale_test_attempts WHERE business_id=1 AND sale_id=$rsale AND source_key='return:$rlast'")" = 3
seller_get 200 "$cashier" "/dte/return-credit/customer_return/$rfirst"
jq -e --argjson id "$nfirst" '.test_note.id|tonumber==$id' "$qa_tmp/response.json"
seller_get 200 "$cashier" "/dte/return-credit/customer_return/$rsecond"
jq -e --argjson id "$nsecond" '.test_note.id|tonumber==$id' "$qa_tmp/response.json"
# Refund requires physical commercial confirmation, records cash only once.
cash_before=$(sql -e 'SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements')
expect_status 200 "$token" "/returns/$rfirst/confirm-refund" '{"method":"efectivo","reference":"QA authorized refund"}'
expect_status 200 "$token" "/returns/$rfirst/confirm-refund" '{"method":"efectivo","reference":"QA authorized refund"}'
test "$(sql -e 'SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements')" = "$((cash_before-1190))"
# Unknown/foreign/revoked permissions never grant tenant or role expansion.
expect_status 200 "$token" /staff/return-permissions/12 "$(return_permissions false false false)"
expect_status 403 "$cashier" "/sales/$rsale/returns" "$(return_body)"
test "$(sql -e 'SELECT COUNT(*) FROM return_permission_changes')" -ge 6
# A provider timeout after a recorded return never resends or repeats commerce.
b=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,payment_method:"efectivo",warehouse_id:901,customer_mode:"registered",client_id:101,items:[{product_id:901,quantity:2}]}')
expect_status 201 "$token" /sales "$b"
ts=$(jq -er '.sale_id' "$qa_tmp/response.json");tl=$(sql -e "SELECT id FROM sale_items WHERE sale_id=$ts")
expect_status 201 "$token" "/sales/$ts/dte-test/auto" "$(auto_request 33)"
ti=$(jq -er '.attempt_id' "$qa_tmp/response.json")
expect_status 200 "$token" "/dte/sale-test/$ti/files/xml" '{}'
tr=$(jq -nc --arg rid "$(qa_uuid)" --argjson li "$tl" '{request_id:$rid,return_kind:"commercial",item_condition:"resellable",resolution:"refund",reason:"QA uncertain credit note",inspection_confirmed:true,items:[{sale_item_id:$li,quantity:1}]}')
expect_status 201 "$token" "/sales/$ts/returns" "$tr"
trid=$(jq -er '.return_id' "$qa_tmp/response.json")
stable=$(auto_invariant);sends=$(wc -l < "$QA_DTE_SEND_LOG")
echo timeout > "$QA_DTE_SEND_MODE"
tn=$(auto_request 61 | jq --argjson id "$trid" '.return_id=$id')
expect_status 201 "$token" "/sales/$ts/dte-test/auto" "$tn"
jq -e '.status=="uncertain"' "$qa_tmp/response.json"
expect_status 201 "$token" "/sales/$ts/dte-test/auto" "$tn"
jq -e '.reused and .status=="uncertain"' "$qa_tmp/response.json"
test "$(wc -l < "$QA_DTE_SEND_LOG")" = "$((sends+1))"
test "$(auto_invariant)" = "$stable"
# End isolated fixture; no reemission of the uncertain record.
sql -e "DELETE FROM dte_sale_test_attempts WHERE business_id=1 AND sale_id=$ts AND status='uncertain'"
echo success > "$QA_DTE_SEND_MODE"
# Exchanges/repairs retain their separate workflow instead of silently voiding money.
stable=$(auto_invariant)
expect_status 409 "$token" "/sales/${auto_sales[4]}/void" "$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,reason:"QA exchange cannot be auto voided",serial_inspection_confirmed:true}')"
test "$(auto_invariant)" = "$stable"
# Do not mutate original emitted document rows or their payload/hash.
test "$(sql -e "SELECT COUNT(*) FROM dte_original_documents WHERE business_id=1 AND sale_id=$rsale")" = 0
echo 'RETURN AUTHORIZATIONS: pending without effects, self/tenant/revocation/tamper guards, direct roles, two partial NC plus remaining void, note identity, refunds once and audit PASSED'
