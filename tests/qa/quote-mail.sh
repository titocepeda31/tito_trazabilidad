# Quote email + customer response; temporary MariaDB and local capture only.
sed 's/maderas7_ttrazabilidad/tito_qa/g' database/106_quote_mail_response.sql | sql
sed 's/maderas7_ttrazabilidad/tito_qa/g' database/106_quote_mail_response.sql | sql
test "$(sql -e "SELECT COUNT(DISTINCT INDEX_NAME) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='tito_qa' AND TABLE_NAME='quote_mail_deliveries' AND INDEX_NAME IN ('uq_quote_mail_request','uq_quote_mail_revision','uq_quote_mail_token') AND NON_UNIQUE=0")" = 3
sql -e "UPDATE habitual_clients SET billing_email='qa-recipient@example.invalid' WHERE id=101 AND business_id=1"
export QA_QUOTE_MAIL_CAPTURE="$qa_tmp/quote-mail.txt"
cat > "$qa_tmp/quote-sendmail" <<'EOF'
#!/bin/sh
cat >> "$QA_QUOTE_MAIL_CAPTURE"
exit 0
EOF
chmod +x "$qa_tmp/quote-sendmail"
kill "$api_pid"
wait "$api_pid" 2>/dev/null || true
TITO_QUOTE_MAIL_ENABLED_1=1 TITO_QUOTE_MAIL_FROM_1=qa@example.invalid TITO_QUOTE_PUBLIC_URL_1=https://example.invalid/ php -d "sendmail_path=$qa_tmp/quote-sendmail" -S 127.0.0.1:8765 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
api_pid=$!
for _ in {1..20}; do if get_qa "$token" /quotes >/dev/null 2>&1; then break; fi; sleep 1; done
mail_quote=$(jq -nc --arg rid "$(qa_uuid)" --arg date "$(TZ=America/Santiago date -d '+7 days' +%F)" '{request_id:$rid,client_id:101,valid_until:$date,items:[{product_id:901,quantity:1}]}')
expect_status 201 "$token" /quotes "$mail_quote"
mail_qid=$(jq -er '.quote_id' "$qa_tmp/response.json")
mail_path="/quotes/$mail_qid/mail"
get_qa "$token" "$mail_path" | jq -e '.ready and .configured and .can_send and .recipient=="qa-recipient@example.invalid"'
test "$(httpget "$other" "$mail_path")" = 404
test "$(httpget "$cashier" "$mail_path")" = 403
# Current client email is preferred to the immutable quote snapshot, even when removed.
sql -e "UPDATE habitual_clients SET billing_email='qa-current@example.invalid' WHERE id=101 AND business_id=1"
get_qa "$token" "$mail_path" | jq -e '.can_send and .recipient=="qa-current@example.invalid"'
sql -e "UPDATE habitual_clients SET billing_email=NULL WHERE id=101 AND business_id=1"
get_qa "$token" "$mail_path" | jq -e '.can_send and .recipient==null'
mail_body=$(jq -nc --arg rid "$(qa_uuid)" '{request_id:$rid,revision:1,recipient:"other@example.invalid"}')
expect_status 422 "$token" "$mail_path" "$(jq -c '.recipient="not-an-email"' <<< "$mail_body")"
expect_status 422 "$token" "$mail_path" "$(jq -c '.recipient=""' <<< "$mail_body")"
expect_status 403 "$cashier" "$mail_path" "$mail_body"
expect_status 404 "$other" "$mail_path" "$mail_body"
test "$(sql -e "SELECT COUNT(*) FROM quote_mail_deliveries WHERE quote_id=$mail_qid")" = 0
sql -e "UPDATE habitual_clients SET billing_email='qa-current@example.invalid' WHERE id=101 AND business_id=1"
expect_status 201 "$token" "$mail_path" "$mail_body"
jq -e '.status=="queued"' "$qa_tmp/response.json"
expect_status 200 "$token" "$mail_path" "$mail_body"
jq -e '.reused and .status=="queued"' "$qa_tmp/response.json"
expect_status 409 "$token" "$mail_path" "$(jq -c '.recipient="different@example.invalid"' <<< "$mail_body")"
expect_status 409 "$token" "$mail_path" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .revision=2' <<< "$mail_body")"
get_qa "$token" "$mail_path" | jq -e '.recipient=="qa-current@example.invalid" and (.history|length)==1 and .history[0].recipient=="other@example.invalid" and (.can_send==false)'
test "$(sql -e "SELECT customer_email FROM quotes WHERE id=$mail_qid")" = qa-recipient@example.invalid
test "$(sql -e "SELECT billing_email FROM habitual_clients WHERE id=101 AND business_id=1")" = qa-current@example.invalid
grep -q 'To: other@example.invalid' "$QA_QUOTE_MAIL_CAPTURE"
sql -e "UPDATE habitual_clients SET billing_email='qa-recipient@example.invalid' WHERE id=101 AND business_id=1"
test "$(grep -c 'Subject: Cotizacion' "$QA_QUOTE_MAIL_CAPTURE")" = 1
mail_token=$(grep -oE '#cotizacion=[a-f0-9]{64}' "$QA_QUOTE_MAIL_CAPTURE" | cut -d= -f2)
test "${#mail_token}" = 64
test "$(sql -e "SELECT COUNT(*) FROM quote_mail_deliveries WHERE quote_id=$mail_qid AND token_hash=SHA2('$mail_token',256)")" = 1
public_quote() { curl -sS -o "$qa_tmp/public-quote.json" -w '%{http_code}' -H 'Content-Type: application/json' -X POST "$base/public/quote/$1" --data "$2"; }
mail_preview=$(jq -nc --arg t "$mail_token" '{token:$t}')
test "$(public_quote preview "$mail_preview")" = 200
jq -e --argjson q "$mail_qid" '.quote.quote_id==$q and .decision==null and (.quote.items|length)==1' "$qa_tmp/public-quote.json"
get_qa "$token" "/quotes/$mail_qid" | jq -e '.quote.status=="sent"'
mail_accept=$(jq -c '.decision="accepted" | .reason=null' <<< "$mail_preview")
test "$(public_quote respond "$mail_accept")" = 200
test "$(public_quote respond "$mail_accept")" = 200
jq -e '.decision=="accepted" and .reused' "$qa_tmp/public-quote.json"
test "$(public_quote respond "$(jq -c '.decision="rejected" | .reason="QA"' <<< "$mail_preview")")" = 409
get_qa "$token" "/quotes/$mail_qid" | jq -e '.quote.status=="accepted" and ([.events[] | select(.event_type=="accepted" and .details.source=="customer_link")]|length)==1'
test "$(public_quote preview "$(jq -nc '{token:("0"*64)}')")" = 404
# Separate response: require reason before rejecting.
expect_status 201 "$token" /quotes "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$mail_quote")"
mail_qid2=$(jq -er '.quote_id' "$qa_tmp/response.json")
expect_status 201 "$token" "/quotes/$mail_qid2/mail" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$mail_body")"
mail_token2=$(grep -oE '#cotizacion=[a-f0-9]{64}' "$QA_QUOTE_MAIL_CAPTURE" | tail -1 | cut -d= -f2)
mail_reject=$(jq -nc --arg t "$mail_token2" '{token:$t,decision:"rejected",reason:"QA no requiere esta oferta"}')
test "$(public_quote respond "$(jq -c '.reason=""' <<< "$mail_reject")")" = 422
test "$(public_quote respond "$mail_reject")" = 200
get_qa "$token" "/quotes/$mail_qid2" | jq -e '.quote.status=="rejected"'
echo 'Quote mail, transport capture, explicit customer response, replay, isolation and indexes passed'
