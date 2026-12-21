# Company SMTP: temporary database, transport replaced ONLY in disposable CI checkout.
test "$GITHUB_ACTIONS" = true
sed 's/maderas7_ttrazabilidad/tito_qa/g' database/107_company_mail_settings.sql | sql
sed 's/maderas7_ttrazabilidad/tito_qa/g' database/107_company_mail_settings.sql | sql
test "$(sql -e "SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='tito_qa' AND TABLE_NAME='company_mail_settings'")" = 2
test "$(sql -e "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='tito_qa' AND TABLE_NAME='company_mail_settings' AND INDEX_NAME='PRIMARY' AND COLUMN_NAME='business_id'")" = 1
kill "$api_pid"; wait "$api_pid" 2>/dev/null || true
# Replace SMTP network boundary with local capture, preserving application/DB/HTTP logic.
sed -i '/^function companyMailSmtpSend(array .*:bool{$/a\    file_put_contents(getenv("QA_SMTP_CAPTURE"),json_encode(["recipient"=>$recipient,"subject"=>$subject,"body"=>$body]).PHP_EOL,FILE_APPEND);return $cfg["smtp_user"]!=="fail@example.invalid";' backend/private/company_mail.php
grep -Fq 'QA_SMTP_CAPTURE' backend/private/company_mail.php
export QA_SMTP_CAPTURE="$qa_tmp/smtp-capture.jsonl"
export TITO_MAIL_CONFIG_KEY="$(php -r 'echo base64_encode(str_repeat("q",32));')"
export TITO_QUOTE_PUBLIC_URL_1=https://example.invalid/
php -S 127.0.0.1:8765 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
api_pid=$!
for _ in {1..20}; do if get_qa "$token" /quotes >/dev/null 2>&1; then break; fi; sleep 1; done
path=/settings/mail
test "$(httpget "$cashier" "$path")" = 403
get_qa "$token" "$path" | jq -e '.ready and .server_ready and .settings==null'
mail_cfg='{"smtp_host":"smtp.gmail.com","smtp_port":587,"smtp_user":"qa@example.invalid","sender_email":"qa@example.invalid","sender_name":"Empresa QA","password":"synthetic-app-password","revision":0}'
expect_status 403 "$cashier" "$path" "$mail_cfg"
expect_status 422 "$token" "$path" "$(jq -c '.smtp_host="127.0.0.1"' <<< "$mail_cfg")"
expect_status 200 "$token" "$path" "$mail_cfg"
jq -e '.settings.revision==1 and .settings.has_password and (.settings.enabled|not) and (.settings|has("password")|not) and (.settings|has("password_box")|not)' "$qa_tmp/response.json"
test "$(sql -e "SELECT COUNT(*) FROM company_mail_settings WHERE business_id=1 AND password_box NOT LIKE '%synthetic-app-password%'")" = 1
get_qa "$other" "$path" | jq -e '.settings==null'
expect_status 409 "$token" "$path/enable" '{"revision":1,"enabled":true}'
expect_status 409 "$token" "$path" "$mail_cfg"
expect_status 200 "$token" "$path/test" '{"revision":1}'
jq -e '.settings.test_status=="accepted" and (.settings.enabled|not)' "$qa_tmp/response.json"
jq -e '.recipient=="admin-a@example.invalid"' "$QA_SMTP_CAPTURE"
expect_status 429 "$token" "$path/test" '{"revision":1}'
expect_status 200 "$token" "$path/enable" '{"revision":1,"enabled":true}'
jq -e '.settings.enabled' "$qa_tmp/response.json"
expect_status 201 "$token" /quotes "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$mail_quote")"
smtp_qid=$(jq -er '.quote_id' "$qa_tmp/response.json")
get_qa "$token" "/quotes/$smtp_qid/mail" | jq -e '.can_send'
expect_status 201 "$token" "/quotes/$smtp_qid/mail" "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid' <<< "$mail_body")"
jq -e '.status=="queued"' "$qa_tmp/response.json"
smtp_token=$(tail -1 "$QA_SMTP_CAPTURE" | jq -r '.body' | grep -oE '#cotizacion=[a-f0-9]{64}' | cut -d= -f2)
test "$("public_quote" preview "$(jq -nc --arg t "$smtp_token" '{token:$t}')")" = 200
expect_status 200 "$token" "$path" "$(jq -c '.revision=1 | .password="" | .sender_name="Empresa actualizada"' <<< "$mail_cfg")"
jq -e '.settings.revision==2 and (.settings.enabled|not) and .settings.test_status==null' "$qa_tmp/response.json"
expect_status 409 "$token" "$path/enable" '{"revision":2,"enabled":true}'
echo 'SMTP configuration, encryption, role/company isolation, test capture, cooldown, activation, quote response and revision reset passed'
