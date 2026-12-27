#!/usr/bin/env bash
# Sourced ONLY at the end of check-schema.sh, against its disposable MariaDB.
schema_diagnostics_qa() (
 set -euo pipefail
 local sd_pid='' sd_base='http://127.0.0.1:8778/tito-trazabilidad-api'
 trap 'rc=$?; if [[ $rc != 0 && -f "${sd_file:-}" ]];then echo "SCHEMA88 last synthetic response:";cat "$sd_file";fi; [[ -z "$sd_pid" ]] || kill "$sd_pid" 2>/dev/null || true' EXIT
 local path='/admin/diagnostics/schema?profile=cash88' before after
 local sd_file="$qa_tmp/schema88.json"
 # The normal application remains closed when owner opt-in is absent.
 test "$(curl -sS -o "$sd_file" -w '%{http_code}' -H "Authorization: Bearer $token" "$base$path")" = 403
 TITO_SCHEMA_DIAGNOSTICS_BUSINESS_ID=1 TITO_SCHEMA_DIAGNOSTICS_ADMIN_ID=11 php -S 127.0.0.1:8778 -t backend/public backend/public/index.php > "$qa_tmp/schema88-server.log" 2>&1 &
 sd_pid=$!
 for i in $(seq 1 30);do if curl -fsS "$sd_base/health" >/dev/null;then break;fi;sleep 1;done
 local admin cashier88 other88
 admin=$(curl -fsS -H 'Content-Type: application/json' -d '{"email":"admin-a@example.invalid","password":"QA-only-password-2026"}' "$sd_base/auth/login" | jq -er '.token')
 cashier88=$(curl -fsS -H 'Content-Type: application/json' -d '{"email":"cashier-a@example.invalid","password":"QA-only-password-2026"}' "$sd_base/auth/login" | jq -er '.token')
 other88=$(curl -fsS -H 'Content-Type: application/json' -d '{"email":"admin-b@example.invalid","password":"QA-only-password-2026"}' "$sd_base/auth/login" | jq -er '.token')
 sd_get(){ curl -sS -o "$sd_file" -w '%{http_code}' -H "Authorization: Bearer $1" "$sd_base$2"; }
 test "$(curl -sS -o "$sd_file" -w '%{http_code}' "$sd_base$path")" = 401
 test "$(sd_get "$cashier88" "$path")" = 403
 test "$(sd_get "$other88" "$path")" = 403
 # A custom-role cashier also cannot reach the diagnostic.
 sql -e "INSERT INTO access_roles(business_id,name,description,is_active) VALUES(1,'QA88 role','QA isolated',1); SET @rid=LAST_INSERT_ID(); INSERT INTO access_user_roles(business_id,user_id,role_id) VALUES(1,12,@rid)"
 test "$(sd_get "$cashier88" "$path")" = 403
 sql -e 'DELETE FROM access_user_roles WHERE business_id=1 AND user_id=12; DELETE FROM access_roles WHERE business_id=1 AND name="QA88 role"'
 before=$(sql -e 'CHECKSUM TABLE cash_drawers,cash_sessions,cash_drawer_fund_history,cash_fund_discrepancies,cash_movements')
 test "$(sd_get "$admin" "$path")" = 200
 jq -e '.read_only==true and .structure_complete==true and .migration_execution_history_verified==false and (.migrations|length)==3 and all(.migrations[];.status=="complete") and (.tables|keys)==["cash_drawer_fund_history","cash_drawers","cash_fund_discrepancies","cash_sessions"]' "$sd_file"
 jq -e '[..|objects|keys[]|select(.=="default" or .=="rows" or .=="password" or .=="db_name" or .=="TABLE_ROWS")]|length==0' "$sd_file"
 local hash
 hash=$(jq -er '.schema_sha256' "$sd_file")
 test "$(sd_get "$admin" "$path")" = 200
 test "$(jq -er '.schema_sha256' "$sd_file")" = "$hash"
 test "$(sd_get "$admin" '/admin/diagnostics/schema?sql=SELECT%201')" = 422
 test "$(sd_get "$admin" '/admin/diagnostics/schema?profile=all')" = 422
 test "$(sd_get "$admin" '/admin/diagnostics/schema?profile%5B%5D=cash88')" = 422
 test "$(curl -sS -o "$sd_file" -w '%{http_code}' -H "Authorization: Bearer $admin" -H 'Content-Type: application/json' --request GET --data '{}' "$sd_base$path")" = 422
 test "$(curl -sS -o "$sd_file" -w '%{http_code}' -H "Authorization: Bearer $admin" --request POST "$sd_base/admin/diagnostics/schema")" = 405
 after=$(sql -e 'CHECKSUM TABLE cash_drawers,cash_sessions,cash_drawer_fund_history,cash_fund_discrepancies,cash_movements')
 test "$before" = "$after"
 # General discovery: any visible table, with keyset pagination and bound names.
 test "$(sd_get "$cashier88" '/admin/diagnostics/tables')" = 403
 test "$(sd_get "$other88" '/admin/diagnostics/schema?profile=table&table=users')" = 403
 test "$(sd_get "$admin" '/admin/diagnostics/tables?limit=1')" = 200
 jq -e '(.tables|length)==1 and .next_after!=null and .evidence=="structure_only"' "$sd_file"
 local cursor
 cursor=$(jq -er '.next_after' "$sd_file")
 test "$(sd_get "$admin" "/admin/diagnostics/tables?limit=1&after=$cursor")" = 200
 jq -e --arg cursor "$cursor" '.tables[0].name>$cursor' "$sd_file"
 test "$(sd_get "$admin" '/admin/diagnostics/tables?limit%5B%5D=1')" = 422
 test "$(sd_get "$admin" '/admin/diagnostics/tables?schema=other')" = 422
 test "$(sd_get "$admin" '/admin/diagnostics/schema?profile=table&table=users')" = 200
 jq -e '.profile=="table" and (.tables|keys)==["users"] and .tables.users.columns.password_hash.type!=null and (.tables.users|has("rows")|not)' "$sd_file"
 test "$(sd_get "$admin" '/admin/diagnostics/schema?profile=table&table=qa88_nonexistent')" = 404
 test "$(sd_get "$admin" '/admin/diagnostics/schema?profile=table&table%5B%5D=users')" = 422
 test "$(sd_get "$admin" '/admin/diagnostics/schema?profile=table&table=users%27%3BDROP%20TABLE%20users%3B--')" = 404
 test "$(sql -e 'SELECT COUNT(*)>0 FROM users')" = 1
 sql -e "CREATE TABLE qa88_metadata_privacy(id INT PRIMARY KEY,hidden VARCHAR(50) DEFAULT 'QA88_SECRET_DEFAULT') ENGINE=InnoDB"
 test "$(sd_get "$admin" '/admin/diagnostics/schema?profile=table&table=qa88_metadata_privacy')" = 200
 ! grep -q 'QA88_SECRET_DEFAULT' "$sd_file"
 jq -e '[..|objects|keys[]|select(.=="default" or .=="rows")]|length==0' "$sd_file"
 sql -e 'DROP TABLE qa88_metadata_privacy'
 # Controlled schema defects are made only in this disposable database.
 sql -e 'ALTER TABLE cash_fund_discrepancies RENAME COLUMN resolution_note TO qa88_note'
 test "$(sd_get "$admin" "$path")" = 200
 jq -e '.structure_complete==false and any(.migrations[];.migration=="108" and .status=="incomplete" and any(.issues[];.column=="resolution_note" and .kind=="column_missing"))' "$sd_file"
 sql -e 'ALTER TABLE cash_fund_discrepancies RENAME COLUMN qa88_note TO resolution_note'
 sql -e 'ALTER TABLE cash_fund_discrepancies DROP INDEX idx_cash_discrepancy_status'
 test "$(sd_get "$admin" "$path")" = 200
 jq -e 'any(.migrations[];.migration=="108" and .status=="incomplete" and any(.issues[];.kind=="index_missing_or_incompatible"))' "$sd_file"
 sql -e 'ALTER TABLE cash_fund_discrepancies ADD INDEX idx_cash_discrepancy_status(business_id,status,id)'
 sql -e 'RENAME TABLE cash_fund_discrepancies TO qa88_hidden_discrepancies'
 test "$(sd_get "$admin" "$path")" = 200
 jq -e 'any(.migrations[];.migration=="108" and .status=="missing")' "$sd_file"
 sql -e 'RENAME TABLE qa88_hidden_discrepancies TO cash_fund_discrepancies'
 test "$(sd_get "$admin" "$path")" = 200
 jq -e '.structure_complete==true' "$sd_file"
 curl -fsS -D "$qa_tmp/schema88-headers" -o /dev/null -H "Authorization: Bearer $admin" "$sd_base$path"
 grep -qi '^Cache-Control: no-store' "$qa_tmp/schema88-headers"
 grep -qi '^X-Robots-Tag: noindex, nofollow' "$qa_tmp/schema88-headers"
 echo 'SCHEMA88 HTTP: disabled/owner/roles/tenant, schema defects, no SQL, privacy, no data changes and cache guards passed'
)
schema_diagnostics_qa
