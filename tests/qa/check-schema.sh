#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
name="tito-schema-qa-$$"
test ! -e backend/private/config.php
unset TITO_BANK_TRANSFERS_ENABLED_1 TITO_BANK_TRANSFERS_ENABLED_2
cleanup() {
  local rc=$?
  if [[ "$rc" != 0 && -f /tmp/tito-qa-api.log ]]; then grep -E 'SQLSTATE|Exception|Fatal error|Uncaught|PDOException|Stack trace|Error:' /tmp/tito-qa-api.log | tail -40 || true; fi
  if [[ -n "${api_pid:-}" ]]; then kill "$api_pid" 2>/dev/null || true; fi
  if [[ -n "${api_pid_2:-}" ]]; then kill "$api_pid_2" 2>/dev/null || true; fi
  if [[ -n "${qa_tmp:-}" ]]; then
    if [[ -f "$qa_tmp/mixed_payments.php" ]]; then cp "$qa_tmp/mixed_payments.php" backend/private/mixed_payments.php; fi
    if [[ -f "$qa_tmp/dte_sandbox.php" ]]; then cp "$qa_tmp/dte_sandbox.php" backend/private/dte_sandbox.php; fi
    if [[ -f "$qa_tmp/dte_lab.php" ]]; then cp "$qa_tmp/dte_lab.php" backend/private/dte_lab.php; fi
    rm -rf "$qa_tmp"
  fi
  rm -f backend/private/config.php
  docker rm -f "$name" >/dev/null 2>&1 || true
}
trap cleanup EXIT
docker run -d -p 127.0.0.1::3306 --name "$name" -e MARIADB_ROOT_PASSWORD=qa_fixture_only -e MARIADB_DATABASE=tito_qa mariadb:10.11
for i in $(seq 1 90); do
  if docker exec "$name" mariadb -uroot -pqa_fixture_only -e 'SELECT 1' >/dev/null 2>&1; then break; fi
  sleep 2
done
sql() { docker exec -i "$name" mariadb -uroot -pqa_fixture_only -N -B tito_qa "$@"; }
sql < tests/qa/fixtures/schema-baseline.sql
test "$(sql -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='tito_qa' AND TABLE_TYPE='BASE TABLE'")" = 177
test "$(sql -e "SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA='tito_qa'")" = 10
sql -e "SELECT COUNT(*) AS foreign_keys FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='tito_qa'"
test "$(sql -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='tito_qa' AND TABLE_NAME IN ('bank_transfer_receipts','bank_transfer_batches','bank_transfer_allocations','bank_transfer_sale_references')")" = 4
echo 'Full schema restored successfully'
sql < database/108_cash_fund_discrepancies.sql
sql < database/108_cash_fund_discrepancies.sql
test "$(sql -e "SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='tito_qa' AND TABLE_NAME='cash_fund_discrepancies'")" = 4
test "$(sql -e "SELECT COUNT(DISTINCT INDEX_NAME) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='tito_qa' AND TABLE_NAME='cash_fund_discrepancies' AND NON_UNIQUE=0")" = 2
sql < database/109_return_authorizations.sql
sql < database/109_return_authorizations.sql
sql < tests/qa/fixtures/rt014-seed.sql
test "$(sql -e "SELECT COUNT(*) FROM businesses")" = 2
test "$(sql -e "SELECT COUNT(*) FROM users")" = 3
test "$(sql -e "SELECT COUNT(*) FROM credit_accounts")" = 5
test "$(sql -e "SELECT SUM(original_total_clp) FROM credit_accounts WHERE business_id=1 AND client_id=101")" = 650000
test "$(sql -e "SELECT amount_clp FROM bank_statement_entries WHERE id=501 AND business_id=1")" = 550000
test "$(sql -e "SELECT COUNT(*) FROM credit_payments")" = 0
echo 'RT014 synthetic fixture verified'

port=$(docker port "$name" 3306/tcp | head -1 | cut -d: -f2)
sql -e "CREATE USER 'qa_api'@'%' IDENTIFIED BY 'qa_fixture_only'; GRANT ALL ON tito_qa.* TO 'qa_api'@'%';"
export QA_DB_PORT="$port"
php -r 'file_put_contents("backend/private/config.php", "<?php return ".var_export(["db_host"=>"127.0.0.1","db_port"=>(int)getenv("QA_DB_PORT"),"db_name"=>"tito_qa","db_user"=>"qa_api","db_password"=>"qa_fixture_only","allowed_origins"=>[]],true).";");'
hash=$(php -r 'echo password_hash("QA-only-password-2026", PASSWORD_DEFAULT);')
sql -e "UPDATE users SET password_hash='$hash'"
composer install --working-dir=backend --no-interaction --prefer-dist
php -S 127.0.0.1:8765 -t backend/public backend/public/index.php > /tmp/tito-qa-api.log 2>&1 &
api_pid=$!
base=http://127.0.0.1:8765/tito-trazabilidad-api
for i in $(seq 1 30); do
  if curl -fsS "$base/health" >/dev/null; then break; fi
  sleep 1
done
curl -fsS "$base/health" | jq -e '.ok == true'
token=$(curl -fsS -H 'Content-Type: application/json' -d '{"email":"admin-a@example.invalid","password":"QA-only-password-2026"}' "$base/auth/login" | jq -er '.token')
curl -fsS -H "Authorization: Bearer $token" "$base/credit/bank-transfers" | jq -e '.ready == true and .enabled == false and .total == 0'
# Document identity is read-only, one row per account, including a historical sandbox case.
curl -fsS -H "Authorization: Bearer $token" "$base/credit/accounts" | jq -e '(.accounts|length)==4 and all(.accounts[]; .sale_document==null)'
sql < tests/qa/fixtures/rt014-documents.sql
curl -fsS -H "Authorization: Bearer $token" "$base/credit/accounts" | jq -e '(.accounts|length)==4 and ([.accounts[].id]|unique|length)==4 and ([.accounts[].balance_clp|tonumber]|add)==740000 and any(.accounts[]; (.id|tonumber)==301 and .sale_document.document_type==33 and .sale_document.folio=="910001" and .sale_document.state=="original") and any(.accounts[]; (.id|tonumber)==302 and .sale_document.document_type==39 and .sale_document.folio=="910002") and any(.accounts[]; (.id|tonumber)==303 and .sale_document.state=="draft" and .sale_document.folio==null) and any(.accounts[]; (.id|tonumber)==304 and .sale_document.state=="test" and .sale_document.folio=="910003")'
curl -fsS -H "Authorization: Bearer $token" "$base/credit/accounts/302" | jq -e '.account.sale_document.folio=="910002"'
node --input-type=module <<'JS'
import assert from 'node:assert/strict';
import {saleDocumentLabel,filterCollections} from './src/collections.js';
const row={id:301,sale_id:1001,balance_clp:100,client_name:'QA',sale_document:{document_type:33,folio:'910001',state:'original',source:'external_manual'}};
assert.match(saleDocumentLabel(row),/Factura N° 910001/);
assert.match(saleDocumentLabel({sale_document:{document_type:39,folio:'910003',state:'test'}}),/PRUEBA/);
assert.match(saleDocumentLabel({sale_document:{document_type:34,folio:null,state:'draft'}}),/borrador sin folio/);
assert.equal(saleDocumentLabel({sale_id:1001}),'Sin DTE registrado');
assert.equal(filterCollections([row],{query:'910001'},'2026-12-22').length,1);
assert.equal(filterCollections([row],{query:'Factura'},'2026-12-22').length,1);
assert.equal(filterCollections([row],{query:'999999'},'2026-12-22').length,0);
JS
echo 'RT014 document labels and folio lookup passed'

curl -fsS -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d '{"client_id":101,"amount_clp":550000,"items":[{"account_id":301,"amount_clp":300000},{"account_id":302,"amount_clp":200000},{"account_id":303,"amount_clp":50000}]}' "$base/credit/bank-transfers/preview" | jq -e '.preview_only == true and .applied_clp == 550000 and .remaining_clp == 0 and (.allocations | map(.balance_after_clp) | add) == 100000 and (.allocations|length)==3 and any(.allocations[]; .account_id==301 and .sale_document.folio=="910001") and any(.allocations[]; .account_id==302 and .sale_document.document_type==39 and .sale_document.folio=="910002") and any(.allocations[]; .account_id==303 and .sale_document.state=="draft")'
test "$(sql -e 'SELECT COUNT(*) FROM credit_payments')" = 0
test "$(curl -s -o /dev/null -w '%{http_code}' "$base/credit/bank-transfers")" = 401
test "$(curl -s -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d '{}' "$base/credit/bank-transfers")" = 409
echo 'RT014 HTTP read-only checks passed'

login() {
  curl -fsS -H 'Content-Type: application/json' -d "{\"email\":\"$1\",\"password\":\"QA-only-password-2026\"}" "$base/auth/login" | jq -er '.token'
}
cashier=$(login cashier-a@example.invalid)
other=$(login admin-b@example.invalid)
curl -fsS -H "Authorization: Bearer $other" "$base/credit/accounts" | jq -e '(.accounts|length)==1 and .accounts[0].sale_document==null'
test "$(curl -s -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $other" "$base/credit/accounts/301")" = 404
test "$(curl -s -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $cashier" "$base/credit/bank-transfers")" = 403
curl -fsS -H "Authorization: Bearer $other" "$base/credit/bank-transfers" | jq -e '.total == 0 and .summary.received_clp == 0'
preview_status() {
  curl -s -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $1" -H 'Content-Type: application/json' -d "$2" "$base/credit/bank-transfers/preview"
}
test "$(preview_status "$token" '{"client_id":101,"amount_clp":550000,"items":[{"account_id":301,"amount_clp":300001}]}')" = 409
test "$(preview_status "$token" '{"client_id":101,"amount_clp":550000,"items":[{"account_id":304,"amount_clp":50000}]}')" = 409
status=$(preview_status "$other" '{"client_id":101,"amount_clp":550000,"items":[{"account_id":301,"amount_clp":300000}]}')
case "$status" in 404|409) ;; *) echo "Unexpected cross-company response: $status"; exit 1;; esac
test "$(sql -e 'SELECT COUNT(*) FROM credit_payments')" = 0
test "$(sql -e 'SELECT COUNT(*) FROM bank_transfer_receipts')" = 0
echo 'RT014 HTTP authorization and negative checks passed'

# Exercise the actual server-side company gate without patching app code.
test "${GITHUB_ACTIONS:-}" = true
kill "$api_pid"
wait "$api_pid" || true
qa_tmp=$(mktemp -d)
export TITO_BANK_TRANSFERS_ENABLED_1=1
export TITO_BANK_ACCOUNT_ALIASES_1='{"QA-BANCO-A":"QA-A"}'
php -S 127.0.0.1:8765 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
api_pid=$!
for i in $(seq 1 30); do
  if curl -fsS "$base/health" >/dev/null; then break; fi
  sleep 1
done
curl -fsS -H "Authorization: Bearer $token" "$base/credit/bank-transfers" | jq -e '.ready and .enabled'
curl -fsS -H "Authorization: Bearer $other" "$base/credit/bank-transfers" | jq -e '.ready and (.enabled == false)'
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $other" -H 'Content-Type: application/json' -d '{}' "$base/credit/bank-transfers")" = 409
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $other" -H 'Content-Type: application/json' -d '{}' "$base/credit/bank-transfers/1/allocations")" = 409
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $other" -H 'Content-Type: application/json' -d '{}' "$base/credit/bank-transfers/1/allocations/1/reverse")" = 409
test "$(sql -e 'SELECT COUNT(*) FROM bank_transfer_receipts')" = 0
echo 'RT014 enabled company A only; company B denied on all three write routes'
# Enable both synthetic tenants to preserve cross-company authorization regression.
kill "$api_pid"
wait "$api_pid" || true
export TITO_BANK_TRANSFERS_ENABLED_2=1
php -S 127.0.0.1:8765 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
api_pid=$!
for i in $(seq 1 30); do
  if curl -fsS "$base/health" >/dev/null; then break; fi
  sleep 1
done
curl -fsS -H "Authorization: Bearer $other" "$base/credit/bank-transfers" | jq -e '.ready and .enabled'
post() {
  curl --fail-with-body -sS -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d "$2" "$base$1"
}
day=$(TZ=America/Santiago date +%F)
sql -e "UPDATE bank_statement_entries SET booked_on='$day' WHERE id IN (501,502,601)"
receipt=$(jq -nc --arg day "$day" '{request_id:"40000000-0000-4000-8000-000000000001",client_id:101,bank_entry_id:501,bank_account_key:"QA-A",bank_reference:"QA-DEP-001",amount_clp:550000,received_on:$day,bank_confirmed:true}')
id=$(post /credit/bank-transfers "$receipt" | jq -er '.transfer_id')
post /credit/bank-transfers "$receipt" | jq -e '.already_recorded == true'
allocation='{"request_id":"40000000-0000-4000-8000-000000000002","items":[{"account_id":301,"amount_clp":300000},{"account_id":302,"amount_clp":200000},{"account_id":303,"amount_clp":50000}]}'
post "/credit/bank-transfers/$id/allocations" "$allocation" | jq -e '.applied_clp == 550000 and .remaining_clp == 0'
post "/credit/bank-transfers/$id/allocations" "$allocation" | jq -e '.already_recorded == true'
test "$(sql -e 'SELECT COUNT(*) FROM credit_payments')" = 3
test "$(sql -e 'SELECT SUM(amount_clp) FROM credit_payments')" = 550000
# Verify the transfer was assigned to three distinct sales, not just three payments.
actual_sales=$(sql -e "SELECT GROUP_CONCAT(CONCAT(a.sale_id,':',p.amount_clp) ORDER BY a.sale_id SEPARATOR ',') FROM bank_transfer_allocations l JOIN credit_accounts a ON a.id=l.account_id AND a.business_id=l.business_id JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id WHERE l.business_id=1 AND l.reversed_at IS NULL")
test "$actual_sales" = '1001:300000,1002:200000,1003:50000'
echo 'RT014 one transfer distributed to three distinct sales with exact amounts'
detail=$(curl -fsS -H "Authorization: Bearer $token" "$base/credit/bank-transfers/$id")
jq -e '(.allocations|length)==3 and any(.allocations[]; (.account_id|tonumber)==301 and .sale_document.folio=="910001") and any(.allocations[]; (.account_id|tonumber)==302 and .sale_document.folio=="910002") and any(.allocations[]; (.account_id|tonumber)==303 and .sale_document.state=="draft")' <<< "$detail"
# Remove only this synthetic DTE evidence before the remaining independent regressions.
sql -e "DELETE FROM dte_original_documents WHERE business_id=1 AND id IN (9101,9102); DELETE FROM dte_tax_reviews WHERE business_id=1 AND id IN (9101,9102); DELETE FROM dte_documents WHERE business_id=1 AND id IN (9101,9102,9103); DELETE FROM dte_config_versions WHERE business_id=1 AND id=9101; DELETE FROM dte_sale_test_attempts WHERE business_id=1 AND id=9101;"
line=$(jq -er '.allocations[] | select((.account_id|tonumber)==301) | .id' <<< "$detail")
reverse='{"request_id":"40000000-0000-4000-8000-000000000003","reason":"QA reversal"}'
post "/credit/bank-transfers/$id/allocations/$line/reverse" "$reverse" | jq -e '.reversed_clp == 300000 and .balance_clp == 300000 and .remaining_clp == 300000'
post "/credit/bank-transfers/$id/allocations/$line/reverse" "$reverse" | jq -e '.already_reversed == true'
test "$(sql -e 'SELECT COUNT(*) FROM credit_payments')" = 3
test "$(sql -e 'SELECT COUNT(*) FROM bank_transfer_allocations WHERE reversed_at IS NOT NULL')" = 1
echo 'RT014 HTTP write and reversal checks passed'

# Negative writes must not leak another tenant's data or change monetary totals.
status() {
  curl --max-time 30 -sS -o "$qa_tmp/response.json" -w '%{http_code}' -H "Authorization: Bearer $1" -H 'Content-Type: application/json' -d "$3" "$base$2"
}
expect_status() {
  local expected="$1" actual
  shift
  actual=$(status "$@")
  if [[ "$actual" != "$expected" ]]; then
    echo "Expected HTTP $expected, got $actual"
    cat "$qa_tmp/response.json"
    return 1
  fi
}
path="/credit/bank-transfers/$id/allocations"
bad='{"request_id":"40000000-0000-4000-8000-000000000004","items":[{"account_id":301,"amount_clp":10000}]}'
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $other" "$base/credit/bank-transfers/$id")" = 404
expect_status 404 "$other" "$path" "$bad"
expect_status 403 "$cashier" "$path" "$bad"
expect_status 404 "$other" "$path/$line/reverse" '{"request_id":"40000000-0000-4000-8000-000000000005","reason":"QA denied"}'
expect_status 409 "$token" "$path" '{"request_id":"40000000-0000-4000-8000-000000000002","items":[{"account_id":301,"amount_clp":10000}]}'
expect_status 409 "$token" "$path/$line/reverse" '{"request_id":"40000000-0000-4000-8000-000000000003","reason":"Changed reason"}'
expect_status 409 "$token" /credit/bank-transfers "$(jq -c '.request_id="40000000-0000-4000-8000-000000000006"' <<< "$receipt")"
expect_status 409 "$token" /credit/bank-transfers "$(jq -c '.amount_clp=1' <<< "$receipt")"
expect_status 409 "$other" /credit/bank-transfers "$(jq -c '.client_id=201 | .request_id="40000000-0000-4000-8000-000000000007"' <<< "$receipt")"
expect_status 409 "$token" "$path" '{"request_id":"40000000-0000-4000-8000-000000000008","items":[{"account_id":301,"amount_clp":10000},{"account_id":304,"amount_clp":10000}]}'
test "$(sql -e 'SELECT COUNT(*) FROM bank_transfer_receipts')" = 1
test "$(sql -e 'SELECT COUNT(*) FROM bank_transfer_batches')" = 1
test "$(sql -e 'SELECT COUNT(*) FROM credit_payments')" = 3
test "$(sql -e 'SELECT COUNT(*) FROM bank_transfer_allocations WHERE reversed_at IS NOT NULL')" = 1
curl -fsS -H "Authorization: Bearer $token" "$base/credit/bank-transfers" | jq -e '.summary.received_clp == 550000 and .summary.applied_clp == 250000 and .summary.remaining_clp == 300000'
echo 'RT014 HTTP denied writes and atomic rollback passed'

# Two independent PHP processes share the same SQL database. Each attempts
# to spend 200000 of the same remaining 300000, with different request IDs.
php -S 127.0.0.1:8766 -t backend/public backend/public/index.php > "$qa_tmp/api2.log" 2>&1 &
api_pid_2=$!
base2=http://127.0.0.1:8766/tito-trazabilidad-api
for i in $(seq 1 30); do
  if curl -fsS "$base2/health" >/dev/null; then break; fi
  sleep 1
done
curl -fsS "$base2/health" | jq -e '.ok == true'
race() {
  curl --max-time 30 -sS -o "$qa_tmp/race-$2.json" -w '%{http_code}\n' -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d "$3" "$1$path" > "$qa_tmp/race-$2.status"
}
race "$base" 1 '{"request_id":"40000000-0000-4000-8000-000000000009","items":[{"account_id":301,"amount_clp":200000}]}' &
race1=$!
race "$base2" 2 '{"request_id":"40000000-0000-4000-8000-000000000010","items":[{"account_id":301,"amount_clp":200000}]}' &
race2=$!
wait "$race1"
wait "$race2"
if [[ "$(sort "$qa_tmp"/race-*.status | paste -sd, -)" != 201,409 ]]; then
  cat "$qa_tmp"/race-*.status "$qa_tmp"/race-*.json
  exit 1
fi
test "$(sql -e 'SELECT COUNT(*) FROM bank_transfer_batches')" = 2
test "$(sql -e 'SELECT COUNT(*) FROM credit_payments')" = 4
test "$(sql -e 'SELECT COUNT(*) FROM credit_payments WHERE business_id<>1 OR cash_session_id IS NOT NULL OR method<>"transferencia"')" = 0
test "$(sql -e 'SELECT SUM(p.amount_clp) FROM bank_transfer_allocations l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id WHERE l.reversed_at IS NULL')" = 450000
test "$(sql -e 'SELECT SUM(p.amount_clp) FROM bank_transfer_allocations l JOIN credit_payments p ON p.id=l.payment_id AND p.business_id=l.business_id WHERE l.reversed_at IS NULL AND l.account_id=301')" = 200000
curl -fsS -H "Authorization: Bearer $token" "$base/credit/bank-transfers/$id" | jq -e '.transfer.applied_clp == 450000 and .transfer.remaining_clp == 100000 and (.allocations | length) == 4'
curl -fsS -H "Authorization: Bearer $other" "$base/credit/bank-transfers" | jq -e '.total == 0 and .summary.received_clp == 0'
echo 'RT014 HTTP concurrent allocation and tenant accounting checks passed'

# Cross-module regression on the same isolated fixture after allocation/reversal.
get_qa() { curl -fsS -H "Authorization: Bearer $1" "$base$2"; }
for period in all_time month; do
  get_qa "$token" "/reports/financial-summary?period=$period" | jq -e '.summary | .receivables_clp == 290000 and .bank_transfer_received_clp == 550000 and .bank_transfer_unapplied_clp == 100000 and .credit_payments_clp == 0 and .net_collections_declared_clp == 550000'
  get_qa "$other" "/reports/financial-summary?period=$period" | jq -e '.summary | .receivables_clp == 250000 and .bank_transfer_received_clp == 0 and .net_collections_declared_clp == 0'
  get_qa "$token" "/reports/management-dashboard?period=$period" | jq -e '.financial | .receivables_clp == 290000 and .bank_transfer_received_clp == 550000 and .net_collections_declared_clp == 550000'
done
month=${day:0:7}
get_qa "$token" "/reports/bank-reconciliation?month=$month" | jq -e --argjson id "$id" '.enabled == true and (.sources | length) == 1 and .sources[0].kind == "bank_transfer_receipt" and .sources[0].amount_clp == 550000 and (.entries | any((.id|tonumber)==501 and .reserved_transfer_id==$id))'
get_qa "$other" "/reports/bank-reconciliation?month=$month" | jq -e '(.sources | length)==0 and (.entries | length)==1 and (.entries[0].id|tonumber)==601'
echo 'RT014 cross-module credit, financial dashboard and bank reconciliation checks passed'

# Actual reconciliation writes, idempotency, tenant isolation and reversal.
match=$(jq -nc --arg month "$month" --argjson id "$id" '{request_id:"50000000-0000-4000-8000-000000000001",month:$month,source_kind:"bank_transfer_receipt",source_id:$id,bank_entry_id:501,fee_clp:0,reason:"QA match"}')
matchpath=/reports/bank-reconciliation/match
reversepath=/reports/bank-reconciliation/reverse
expect_status 409 "$token" "$matchpath" "$(jq -c '.bank_entry_id=502' <<< "$match")"
expect_status 409 "$other" "$matchpath" "$match"
expect_status 403 "$cashier" "$matchpath" "$match"
expect_status 201 "$token" "$matchpath" "$match"
mid=$(jq -er '.match_id' "$qa_tmp/response.json")
post "$matchpath" "$match" | jq -e --argjson mid "$mid" '.ok and .match_id==$mid'
expect_status 409 "$token" "$matchpath" "$(jq -c '.request_id="50000000-0000-4000-8000-000000000002"' <<< "$match")"
test "$(sql -e "SELECT COUNT(*) FROM bank_reconciliation_matches WHERE business_id=1 AND id=$mid AND active_slot=1 AND source_amount_clp=550000 AND bank_entry_id=501")" = 1
get_qa "$token" "/reports/bank-reconciliation?month=$month" | jq -e --argjson mid "$mid" '.sources[0].match_id==$mid and (.entries | any((.id|tonumber)==501 and .match_id==$mid))'
rev=$(jq -nc --argjson mid "$mid" '{request_id:"50000000-0000-4000-8000-000000000003",match_id:$mid,reason:"QA reverse match"}')
expect_status 409 "$other" "$reversepath" "$rev"
expect_status 403 "$cashier" "$reversepath" "$rev"
post "$reversepath" "$rev" | jq -e --argjson mid "$mid" '.ok and .match_id==$mid'
post "$reversepath" "$rev" | jq -e --argjson mid "$mid" '.ok and .match_id==$mid'
test "$(sql -e "SELECT COUNT(*) FROM bank_reconciliation_matches WHERE id=$mid AND active_slot IS NULL AND reversed_at IS NOT NULL AND reversed_by=11")" = 1
get_qa "$token" "/reports/bank-reconciliation?month=$month" | jq -e --argjson id "$id" '.sources[0].match_id==null and (.entries | any((.id|tonumber)==501 and .match_id==null and .reserved_transfer_id==$id))'
expect_status 201 "$token" "$matchpath" "$(jq -c '.request_id="50000000-0000-4000-8000-000000000004"' <<< "$match")"
test "$(sql -e 'SELECT COUNT(*) FROM bank_reconciliation_matches WHERE business_id=1')" = 2
test "$(sql -e 'SELECT COUNT(*) FROM bank_reconciliation_matches WHERE business_id=1 AND active_slot=1')" = 1
test "$(sql -e 'SELECT COUNT(*) FROM credit_payments')" = 4
get_qa "$token" "/reports/financial-summary" | jq -e '.summary | .receivables_clp==290000 and .net_collections_declared_clp==550000 and .bank_transfer_unapplied_clp==100000'
echo 'RT014 reconciliation creation, reversal, rematch and accounting invariants passed'

# ACC / RT001 / RT005: real HTTP user lifecycle and custom role restrictions.
expect_status 403 "$cashier" /users '{"email":"denied@example.invalid","role":"admin","password":"QA-only-password-2026"}'
expect_status 404 "$token" /users/21/update '{"is_active":false}'
expect_status 409 "$token" /users/11/update '{"is_active":false}'
newuser=$(post /users '{"email":"seller-qa@example.invalid","role":"cashier","password":"QA-only-password-2026"}' | jq -er '.user_id')
seller=$(login seller-qa@example.invalid)
get_qa "$seller" /me | jq -e 'type=="object"'
get_qa "$token" /users | jq -e --argjson uid "$newuser" '(.users | any((.id|tonumber)==$uid)) and (.users | all((.id|tonumber)!=21 and (has("password_hash")|not)))'
expect_status 422 "$token" /access/roles '{"name":"Invalid QA","permissions":["quotes.create"]}'
role=$(post /access/roles '{"name":"QA seller","permissions":["inventory.view","quotes.view","quotes.create","sales.own_view"]}' | jq -er '.id')
post "/access/users/$newuser/role" "$(jq -nc --argjson role "$role" '{role_id:$role}')" | jq -e '.ok'
httpget() { curl -sS -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $1" "$base$2"; }
test "$(httpget "$seller" /me)" = 401
seller=$(login seller-qa@example.invalid)
test "$(httpget "$seller" /quotes)" = 200
test "$(httpget "$seller" /products)" = 200
test "$(httpget "$seller" /users)" = 403
test "$(httpget "$seller" /reports/financial-summary)" = 403
test "$(httpget "$seller" /sales/1001)" = 404
test "$(httpget "$seller" /sales/2001)" = 404
expect_status 404 "$other" "/access/users/$newuser/role" "$(jq -nc --argjson role "$role" '{role_id:$role}')"
post "/access/users/$newuser/branches" '{"scope":"selected","branch_ids":[]}' | jq -e '.ok'
test "$(httpget "$seller" /me)" = 401
seller=$(login seller-qa@example.invalid)
get_qa "$seller" /access/branch-inventory | jq -e '.products==[]'
test "$(httpget "$seller" /products)" = 403
test "$(httpget "$seller" /quotes)" = 403
expect_status 409 "$token" "/access/users/$newuser/role" '{"role_id":null}'
post "/access/users/$newuser/branches" '{"scope":"all","branch_ids":[]}' | jq -e '.ok'
post "/access/roles/$role/update" '{"name":"QA seller","permissions":["inventory.view"]}' | jq -e '.ok'
seller=$(login seller-qa@example.invalid)
test "$(httpget "$seller" /quotes)" = 403
post "/users/$newuser/update" '{"is_active":false}' | jq -e '.ok'
test "$(httpget "$seller" /me)" = 401
test "$(sql -e "SELECT is_active FROM users WHERE id=$newuser AND business_id=1")" = 0
echo 'ACC HTTP user lifecycle, roles, scope and session invalidation passed'

# RT002: independent commission rates and version protection.
c1='{"commission_bps":250,"expected_version_id":null,"reason":"QA initial rate"}'
c2='{"commission_bps":400,"expected_version_id":null,"reason":"QA second rate"}'
expect_status 403 "$cashier" /users/12/commission "$c1"
expect_status 404 "$other" /users/12/commission "$c1"
v1=$(post /users/12/commission "$c1" | jq -er '.version_id')
post /users/11/commission "$c2" | jq -e '.changed==true'
expect_status 409 "$token" /users/12/commission "$c1"
post /users/12/commission "$(jq -nc --argjson v "$v1" '{commission_bps:300,expected_version_id:$v,reason:"QA rate update"}')" | jq -e '.changed==true'
get_qa "$token" /users/12/commission-history | jq -e '(.history|length)==2 and (.history[0].new_bps|tonumber)==300 and (.history[1].new_bps|tonumber)==250'
get_qa "$token" /users/commissions | jq -e '(.commissions|any((.user_id|tonumber)==11 and (.commission_bps|tonumber)==400)) and (.commissions|any((.user_id|tonumber)==12 and (.commission_bps|tonumber)==300))'
echo 'RT002 HTTP commission configuration and history passed'

# Branch lifecycle and positive inventory isolation with synthetic stock.
a=$(post /organization/branches '{"code":"QA-A","name":"QA North"}' | jq -er '.id')
b=$(post /organization/branches '{"code":"QA-B","name":"QA South"}' | jq -er '.id')
expect_status 403 "$cashier" /organization/branches '{"code":"DENIED","name":"Denied"}'
expect_status 404 "$other" "/organization/branches/$a/update" '{"name":"Denied","is_active":true}'
post "/organization/branches/$a/update" '{"name":"QA North updated","city":"Talca","is_active":true}' | jq -e '.ok'
get_qa "$token" /organization | jq -e --argjson a "$a" '.branches|any((.id|tonumber)==$a and .name=="QA North updated" and .city=="Talca")'
sql -e "INSERT INTO warehouses(id,business_id,code,name) VALUES(901,1,'QA-W1','QA Warehouse 1'),(902,1,'QA-W2','QA Warehouse 2'),(903,2,'QA-W3','QA Warehouse 3'); INSERT INTO products(id,business_id,name,price_clp,stock_qty) VALUES(901,1,'QA Product A',1000,12),(902,2,'QA Product B',1000,9); INSERT INTO warehouse_stocks(business_id,warehouse_id,product_id,qty) VALUES(1,901,901,5),(1,902,901,7),(2,903,902,9) ON DUPLICATE KEY UPDATE qty=VALUES(qty)"
post /organization/warehouses/901/branch "$(jq -nc --argjson a "$a" '{branch_id:$a}')" | jq -e '.ok'
post /organization/warehouses/902/branch "$(jq -nc --argjson b "$b" '{branch_id:$b}')" | jq -e '.ok'
expect_status 404 "$token" /organization/warehouses/903/branch "$(jq -nc --argjson a "$a" '{branch_id:$a}')"
expect_status 409 "$token" "/organization/branches/$a/update" '{"name":"QA North updated","is_active":false}'
post "/users/$newuser/update" '{"is_active":true}' | jq -e '.ok'
post "/access/users/$newuser/branches" "$(jq -nc --argjson a "$a" '{scope:"selected",branch_ids:[$a]}')" | jq -e '.ok'
seller=$(login seller-qa@example.invalid)
get_qa "$seller" /access/branch-inventory | jq -e '(.products|length)==1 and (.products[0].warehouse_id|tonumber)==901 and (.products[0].stock_qty|tonumber)==5'
post "/access/users/$newuser/branches" "$(jq -nc --argjson b "$b" '{scope:"selected",branch_ids:[$b]}')" | jq -e '.ok'
test "$(httpget "$seller" /me)" = 401
seller=$(login seller-qa@example.invalid)
get_qa "$seller" /access/branch-inventory | jq -e '(.products|length)==1 and (.products[0].warehouse_id|tonumber)==902 and (.products[0].stock_qty|tonumber)==7'
post /organization/warehouses/901/branch '{"branch_id":null}' | jq -e '.ok'
post "/organization/branches/$a/update" '{"name":"QA North updated","is_active":false}' | jq -e '.ok'
test "$(sql -e "SELECT is_active FROM branches WHERE id=$a")" = 0
echo 'ACC branch creation, update, warehouse assignment, stock isolation and deactivation passed'

# RT005: actual seller quote, list price, idempotency and rollback.
post "/access/users/$newuser/branches" '{"scope":"all","branch_ids":[]}' | jq -e '.ok'
post "/access/roles/$role/update" '{"name":"QA seller","permissions":["inventory.view","quotes.view","quotes.create"]}' | jq -e '.ok'
seller=$(login seller-qa@example.invalid)
valid=$(TZ=America/Santiago date -d '+7 days' +%F)
quote=$(jq -nc --arg date "$valid" '{request_id:"60000000-0000-4000-8000-000000000001",client_id:101,valid_until:$date,items:[{product_id:901,quantity:2}]}')
expect_status 201 "$seller" /quotes "$quote"
qid=$(jq -er '.quote_id' "$qa_tmp/response.json")
expect_status 200 "$seller" /quotes "$quote"
jq -e --argjson q "$qid" '.already_recorded and .quote_id==$q and .total_clp==2000' "$qa_tmp/response.json"
expect_status 403 "$seller" /quotes "$(jq -c '.request_id="60000000-0000-4000-8000-000000000002" | .items[0].unit_price_clp=900 | .items[0].discount_reason="QA discount"' <<< "$quote")"
expect_status 422 "$seller" /quotes "$(jq -c '.request_id="60000000-0000-4000-8000-000000000003" | .client_id=201' <<< "$quote")"
expect_status 422 "$seller" /quotes "$(jq -c '.request_id="60000000-0000-4000-8000-000000000004" | .items[0].product_id=902' <<< "$quote")"
expect_status 403 "$seller" "/quotes/$qid/edit" '{}'
test "$(httpget "$other" "/quotes/$qid")" = 404
test "$(sql -e "SELECT COUNT(*) FROM quotes WHERE business_id=1 AND id=$qid AND created_by=$newuser AND total_clp=2000")" = 1
test "$(sql -e "SELECT COUNT(*) FROM quotes WHERE business_id=1")" = 1
test "$(sql -e "SELECT COUNT(*) FROM quote_items WHERE quote_id=$qid AND product_id=901 AND subtotal_clp=2000")" = 1
test "$(sql -e "SELECT COUNT(*) FROM products WHERE id=901 AND stock_qty=12")" = 1
echo 'RT005 seller quote creation, list price, tenant isolation and rollback passed'

# RT002 / POS / CAJ: actual cash sale and historical commission snapshot.
sql -e "UPDATE warehouses SET code='local',is_sales_location=1 WHERE id=901 AND business_id=1; UPDATE users SET sales_warehouse_id=901 WHERE id=12 AND business_id=1"
cashier=$(login cashier-a@example.invalid)
drawer=$(post /cash/drawers '{"warehouse_id":901,"code":"QA-CASH","name":"QA Cash","cashier_id":12,"default_opening_clp":10000,"reason":"QA initial fund"}' | jq -er '.drawer_id')
opening=$(jq -nc --argjson d "$drawer" '{request_id:"70000000-0000-4000-8000-000000000001",drawer_id:$d,opening_clp:10000,confirmed_receipt:true}')
# Cash fund discrepancy: no automatic ledger/fund change; durable and scoped.
fund_moves_before=$(sql -e 'SELECT COUNT(*) FROM cash_movements')
fund_at=$(get_qa "$cashier" /cash/current | jq -er --argjson d "$drawer" '.drawers[] | select((.id|tonumber)==$d) | .opening_fund_set_at')
report=$(jq -nc --argjson d "$drawer" --arg at "$fund_at" '{request_id:"70000000-0000-4000-8000-000000000099",drawer_id:$d,expected_fund_clp:10000,received_clp:9000,expected_fund_set_at:$at,reason:"QA physical shortage"}')
expect_status 422 "$cashier" /cash/fund-discrepancies "$(jq -c '.received_clp=10000' <<< "$report")"
expect_status 201 "$cashier" /cash/fund-discrepancies "$report"
fund_request=$(jq -er '.id' "$qa_tmp/response.json")
expect_status 200 "$cashier" /cash/fund-discrepancies "$report"
expect_status 409 "$cashier" /cash/fund-discrepancies "$(jq -c '.received_clp=8000' <<< "$report")"
expect_status 409 "$cashier" /cash/fund-discrepancies "$(jq -c '.request_id="70000000-0000-4000-8000-000000000098"' <<< "$report")"
get_qa "$token" /cash/fund-discrepancies | jq -e --argjson id "$fund_request" '.ready and any(.rows[]; (.id|tonumber)==$id and .status=="pending")'
get_qa "$cashier" /cash/fund-discrepancies | jq -e '.ready and (.rows|length)==1'
get_qa "$other" /cash/fund-discrepancies | jq -e '.ready and (.rows|length)==0'
expect_status 409 "$cashier" /cash/sessions/open "$opening"
resolve=$(jq -nc --arg at "$fund_at" '{expected_current_clp:10000,expected_current_set_at:$at,confirmed_regularization:true,reason:"QA physical delivery corrected"}')
expect_status 403 "$cashier" "/cash/fund-discrepancies/$fund_request/resolve" "$resolve"
expect_status 404 "$other" "/cash/fund-discrepancies/$fund_request/resolve" "$resolve"
expect_status 422 "$token" "/cash/fund-discrepancies/$fund_request/resolve" "$(jq -c '.confirmed_regularization=false' <<< "$resolve")"
expect_status 200 "$token" "/cash/fund-discrepancies/$fund_request/resolve" "$resolve"
expect_status 200 "$token" "/cash/fund-discrepancies/$fund_request/resolve" "$resolve"
test "$(sql -e "SELECT COUNT(*) FROM cash_fund_discrepancies WHERE id=$fund_request AND status='resolved' AND authorized_clp=10000 AND received_clp=9000 AND resolved_fund_clp=10000")" = 1
test "$(sql -e "SELECT default_opening_clp FROM cash_drawers WHERE id=$drawer")" = 10000
test "$(sql -e "SELECT COUNT(*) FROM cash_sessions WHERE drawer_id=$drawer")" = 0
test "$(sql -e "SELECT COUNT(*) FROM cash_movements")" = "$fund_moves_before"
echo 'Cash fund discrepancy report, deduplication, tenant isolation, opening guard and resolution passed'
expect_status 201 "$cashier" /cash/sessions/open "$opening"
sid=$(jq -er '.session_id' "$qa_tmp/response.json")
expect_status 200 "$cashier" /cash/sessions/open "$opening"
sale='{"request_id":"70000000-0000-4000-8000-000000000002","payment_method":"efectivo","warehouse_id":901,"customer_mode":"registered","client_id":101,"items":[{"product_id":901,"quantity":2}]}'
expect_status 201 "$cashier" /sales "$sale"
saleid=$(jq -er '.sale_id' "$qa_tmp/response.json")
jq -e '.total_clp==2000' "$qa_tmp/response.json"
expect_status 200 "$cashier" /sales "$sale"
test "$(sql -e "SELECT COUNT(*) FROM sale_commission_snapshots WHERE sale_id=$saleid AND business_id=1 AND seller_id=12 AND rate_bps=300 AND base_total_clp=2000 AND commission_clp=60")" = 1
test "$(sql -e "SELECT COUNT(*) FROM cash_movements WHERE cash_session_id=$sid AND amount_delta_clp=2000")" = 1
test "$(sql -e "SELECT COUNT(*) FROM products WHERE id=901 AND stock_qty=10")" = 1
test "$(sql -e "SELECT COUNT(*) FROM warehouse_stocks WHERE warehouse_id=901 AND product_id=901 AND qty=3")" = 1
withdraw='{"request_id":"70000000-0000-4000-8000-000000000003","amount_clp":1000,"receiver":"QA receiver","reason":"QA withdrawal"}'
expect_status 403 "$cashier" "/cash/sessions/$sid/withdraw" "$withdraw"
expect_status 201 "$token" "/cash/sessions/$sid/withdraw" "$withdraw"
expect_status 200 "$token" "/cash/sessions/$sid/withdraw" "$withdraw"
expect_status 200 "$cashier" "/cash/sessions/$sid/close" '{"counted_clp":11000}'
test "$(sql -e "SELECT COUNT(*) FROM cash_sessions WHERE id=$sid AND status='closed' AND closing_expected_clp=11000 AND closing_counted_clp=11000 AND closing_difference_clp=0")" = 1
echo 'RT002 POS cash sale, commission snapshot, stock and cash closing passed'

# SQL116: admin-only recount of a closed drawer, preserving actual cash ledger and history.
test "$(sql -e 'SELECT DATABASE()')" = tito_qa
rectify_path="/cash/sessions/$sid/rectify"
rectify_body=$(jq -nc --arg rid "$(cat /proc/sys/kernel/random/uuid)" '{request_id:$rid,expected_rectification_id:0,counted_clp:10000,reason:"QA recuento documentado",confirmed_recount:true}')
expect_status 503 "$token" "$rectify_path" "$rectify_body"
sql < database/116_cash_closure_rectifications.sql
sql < database/116_cash_closure_rectifications.sql
test "$(sql -e "SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA='tito_qa' AND TABLE_NAME='cash_closure_rectifications'")" = 3
rectify_before=$(sql -e "SELECT CONCAT(COUNT(*),'/',SUM(amount_delta_clp)) FROM cash_movements WHERE cash_session_id=$sid")
expect_status 403 "$cashier" "$rectify_path" "$rectify_body"
expect_status 404 "$other" "$rectify_path" "$rectify_body"
expect_status 422 "$token" "$rectify_path" "$(jq -c '.confirmed_recount=false' <<< "$rectify_body")"
expect_status 422 "$token" "$rectify_path" "$(jq -c '.reason="no"' <<< "$rectify_body")"
expect_status 422 "$token" "$rectify_path" "$(jq -c '.counted_clp=-1' <<< "$rectify_body")"
expect_status 422 "$token" "$rectify_path" "$(jq -c '.counted_clp=11000' <<< "$rectify_body")"
expect_status 201 "$token" "$rectify_path" "$rectify_body"
rectify_id=$(jq -er '.rectification_id' "$qa_tmp/response.json")
jq -e '.difference_clp==-1000' "$qa_tmp/response.json"
expect_status 200 "$token" "$rectify_path" "$rectify_body"
jq -e '.already_recorded==true' "$qa_tmp/response.json"
expect_status 409 "$token" "$rectify_path" "$(jq -c '.counted_clp=12000' <<< "$rectify_body")"
rectify_next=$(jq -nc --arg rid "$(cat /proc/sys/kernel/random/uuid)" --argjson revision "$rectify_id" '{request_id:$rid,expected_rectification_id:$revision,counted_clp:11500,reason:"QA segundo recuento",confirmed_recount:true}')
expect_status 409 "$token" "$rectify_path" "$(jq -c '.expected_rectification_id=0' <<< "$rectify_next")"
expect_status 201 "$token" "$rectify_path" "$rectify_next"
rectify_id2=$(jq -er '.rectification_id' "$qa_tmp/response.json")
jq -e '.difference_clp==500' "$qa_tmp/response.json"
curl -fsS -H "Authorization: Bearer $token" "$base/cash/sessions/$sid" | jq -e '.rectification_ready==true and (.session.closing_counted_clp|tonumber)==11500 and (.session.closing_difference_clp|tonumber)==500 and (.session.original_closing_counted_clp|tonumber)==11000 and (.rectifications|length)==2'
curl -fsS -H "Authorization: Bearer $token" "$base/cash/history" | jq -e --argjson sid "$sid" 'any(.sessions[]; (.id|tonumber)==$sid and (.closing_counted_clp|tonumber)==11500 and (.closing_difference_clp|tonumber)==500)'
# Administrative closed history: filters, tenant and role isolation.
closure_warehouse=$(sql -e "SELECT warehouse_id FROM cash_sessions WHERE id=$sid")
closure_cashier=$(sql -e "SELECT cashier_id FROM cash_sessions WHERE id=$sid")
curl -fsS -H "Authorization: Bearer $token" "$base/cash/history?closed=1&warehouse_id=$closure_warehouse&cashier_id=$closure_cashier" | jq -e --argjson sid "$sid" 'any(.sessions[]; (.id|tonumber)==$sid and (.closing_counted_clp|tonumber)==11500) and all(.sessions[]; .status=="closed") and (.filters.warehouses|length)>0'
curl -fsS -H "Authorization: Bearer $token" "$base/cash/history?closed=1&from=2000-01-01&to=2000-01-01" | jq -e '.sessions|length==0'
curl -fsS -H "Authorization: Bearer $token" "$base/cash/history?closed=1&cursor=$sid" | jq -e --argjson sid "$sid" 'all(.sessions[]; (.id|tonumber)<$sid)'
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $cashier" "$base/cash/history?closed=1")" = 403
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $token" "$base/cash/history?closed=1&from=2026-02-30")" = 422
curl -fsS -H "Authorization: Bearer $other" "$base/cash/history?closed=1" | jq -e --argjson sid "$sid" 'all(.sessions[]; (.id|tonumber)!=$sid)'
curl -fsS -H "Authorization: Bearer $cashier" "$base/cash/sessions/$sid" | jq -e '(.session.closing_counted_clp|tonumber)==11000 and (.session|has("closing_difference_clp")|not) and (has("rectifications")|not)'
rectify_zero=$(jq -nc --arg rid "$(cat /proc/sys/kernel/random/uuid)" --argjson revision "$rectify_id2" '{request_id:$rid,expected_rectification_id:$revision,counted_clp:11000,reason:"QA recuento final",confirmed_recount:true}')
expect_status 201 "$token" "$rectify_path" "$rectify_zero"
jq -e '.difference_clp==0' "$qa_tmp/response.json"
expect_status 200 "$token" "$rectify_path" "$rectify_body"
test "$(sql -e "SELECT COUNT(*) FROM cash_closure_rectifications WHERE cash_session_id=$sid AND business_id=1")" = 3
test "$(sql -e "SELECT COUNT(*) FROM cash_sessions WHERE id=$sid AND status='closed' AND closing_counted_clp=11000 AND closing_expected_clp=11000 AND closing_difference_clp=0")" = 1
test "$rectify_before" = "$(sql -e "SELECT CONCAT(COUNT(*),'/',SUM(amount_delta_clp)) FROM cash_movements WHERE cash_session_id=$sid")"
echo 'SQL116: deny cashier/cross-company, audit/retry/stale revision, surplus/shortage, original close and ledger unchanged'


# RT011: preview, operational guard and isolated real mixed sale.
preview='{"total_clp":2000,"payments":[{"method":"efectivo","amount_clp":800},{"method":"debito","amount_clp":1200}]}'
expect_status 200 "$cashier" /sales/mixed-payment-preview "$preview"
jq -e '.preview_only and (.sale_enabled|not) and .plan.cash_clp==800 and .plan.noncash_clp==1200' "$qa_tmp/response.json"
expect_status 422 "$cashier" /sales/mixed-payment-preview "$(jq -c '.payments[0].amount_clp=801' <<< "$preview")"
mixed=$(jq -nc '{request_id:"80000000-0000-4000-8000-000000000001",payment_method:"mixto",warehouse_id:901,customer_mode:"registered",client_id:101,items:[{product_id:901,quantity:2}],expected_total_clp:2000,payments:[{method:"efectivo",amount_clp:800},{method:"debito",amount_clp:1200,reference:"QA-DEBIT-001"}]}')
expect_status 409 "$cashier" /sales "$mixed"
test "$(sql -e 'SELECT COUNT(*) FROM sale_payment_lines')" = 0
# Enable only in disposable checkout, with restoration in cleanup.
test "${GITHUB_ACTIONS:-}" = true
cp backend/private/mixed_payments.php "$qa_tmp/mixed_payments.php"
sed -i 's/function mixedPaymentOperationalEnabled():bool{return false;}/function mixedPaymentOperationalEnabled():bool{return true;}/' backend/private/mixed_payments.php
grep -Fq 'function mixedPaymentOperationalEnabled():bool{return true;}' backend/private/mixed_payments.php
kill "$api_pid"
wait "$api_pid" || true
php -S 127.0.0.1:8765 -t backend/public backend/public/index.php >> /tmp/tito-qa-api.log 2>&1 &
api_pid=$!
for i in {1..30}; do if curl -s -o /dev/null "$base/health"; then break; fi; sleep 1; done
opening2=$(jq -c '.request_id="80000000-0000-4000-8000-000000000002"' <<< "$opening")
expect_status 201 "$cashier" /cash/sessions/open "$opening2"
sid2=$(jq -er '.session_id' "$qa_tmp/response.json")
expect_status 409 "$token" "/cash/sessions/$sid2/rectify" "$(jq -c --arg rid "$(cat /proc/sys/kernel/random/uuid)" '.request_id=$rid' <<< "$rectify_body")"
expect_status 422 "$cashier" /sales "$(jq -c 'del(.payments[1].reference)' <<< "$mixed")"
expect_status 201 "$cashier" /sales "$mixed"
mixid=$(jq -er '.sale_id' "$qa_tmp/response.json")
expect_status 200 "$cashier" /sales "$mixed"
test "$(sql -e "SELECT COUNT(*) FROM sale_payment_lines WHERE sale_id=$mixid AND business_id=1")" = 2
test "$(sql -e "SELECT SUM(amount_clp) FROM sale_payment_lines WHERE sale_id=$mixid")" = 2000
test "$(sql -e "SELECT SUM(amount_delta_clp) FROM cash_movements WHERE cash_session_id=$sid2")" = 800
test "$(sql -e "SELECT COUNT(*) FROM sale_commission_snapshots WHERE sale_id=$mixid AND commission_clp=60")" = 1
test "$(sql -e "SELECT stock_qty FROM products WHERE id=901")" = "$(sql -e "SELECT CAST(8 AS DECIMAL(15,3))")"
expect_status 200 "$cashier" "/cash/sessions/$sid2/close" '{"counted_clp":10800}'
test "$(sql -e "SELECT COUNT(*) FROM cash_sessions WHERE id=$sid2 AND closing_difference_clp=0 AND closing_expected_clp=10800")" = 1
echo 'RT011 mixed sale preview, guard, payment persistence, cash and commission passed'

# Fiado: admin creates an actual credit sale, then partial and final payments.
sql -e "UPDATE users SET sales_warehouse_id=901 WHERE id=11 AND business_id=1"
adrawer=$(post /cash/drawers '{"warehouse_id":901,"code":"QA-ADMIN","name":"QA Admin","cashier_id":11,"default_opening_clp":10000,"reason":"QA credit fund"}' | jq -er '.drawer_id')
aopen=$(jq -nc --argjson d "$adrawer" '{request_id:"90000000-0000-4000-8000-000000000001",drawer_id:$d,opening_clp:10000,confirmed_receipt:true}')
expect_status 201 "$token" /cash/sessions/open "$aopen"
asid=$(jq -er '.session_id' "$qa_tmp/response.json")
due=$(TZ=America/Santiago date -d '+30 days' +%F)
fiado=$(jq -nc --arg due "$due" '{request_id:"90000000-0000-4000-8000-000000000002",client_id:102,due_date:$due,warehouse_id:901,items:[{product_id:901,quantity:1,unit_price_clp:1000}]}')
expect_status 201 "$token" /credit/sales "$fiado"
aid=$(jq -er '.account_id' "$qa_tmp/response.json")
fsale=$(jq -er '.sale_id' "$qa_tmp/response.json")
expect_status 200 "$token" /credit/sales "$fiado"
test "$(sql -e "SELECT COUNT(*) FROM credit_accounts WHERE id=$aid AND sale_id=$fsale AND business_id=1 AND client_id=102 AND original_total_clp=1000")" = 1
test "$(sql -e "SELECT COUNT(*) FROM warehouse_stocks WHERE warehouse_id=901 AND product_id=901 AND qty=0")" = 1
test "$(sql -e "SELECT COUNT(*) FROM cash_movements WHERE cash_session_id=$asid")" = 0
abono='{"request_id":"90000000-0000-4000-8000-000000000003","amount_clp":400,"method":"efectivo"}'
expect_status 404 "$other" "/credit/accounts/$aid/payments" "$abono"
expect_status 201 "$token" "/credit/accounts/$aid/payments" "$abono"
jq -e '.balance_clp==600' "$qa_tmp/response.json"
expect_status 200 "$token" "/credit/accounts/$aid/payments" "$abono"
expect_status 409 "$token" "/credit/accounts/$aid/payments" '{"request_id":"90000000-0000-4000-8000-000000000004","amount_clp":601,"method":"efectivo"}'
expect_status 201 "$token" "/credit/accounts/$aid/payments" '{"request_id":"90000000-0000-4000-8000-000000000005","amount_clp":600,"method":"efectivo"}'
jq -e '.balance_clp==0' "$qa_tmp/response.json"
test "$(sql -e "SELECT COUNT(*) FROM credit_payments WHERE account_id=$aid")" = 2
test "$(sql -e "SELECT SUM(amount_delta_clp) FROM cash_movements WHERE cash_session_id=$asid")" = 1000
echo 'Credit fiado sale, stock, partial payment, settlement and tenant isolation passed'

# RT010: initial payment and installment calendar on a real credit sale.
# Replenish synthetic stock via the product trigger for this independent case.
sql -e "UPDATE products SET stock_qty=stock_qty+3 WHERE id=901 AND business_id=1"
d1=$(TZ=America/Santiago date -d '+30 days' +%F)
d2=$(TZ=America/Santiago date -d '+60 days' +%F)
d3=$(TZ=America/Santiago date -d '+90 days' +%F)
plan=$(jq -nc --arg d1 "$d1" --arg d2 "$d2" --arg d3 "$d3" '{request_id:"a0000000-0000-4000-8000-000000000001",client_id:102,due_date:$d1,warehouse_id:901,items:[{product_id:901,quantity:3,unit_price_clp:1000}],installment_plan:{initial_payment_clp:600,initial_payment_method:"efectivo",installments:[{due_on:$d1,amount_clp:800},{due_on:$d2,amount_clp:800},{due_on:$d3,amount_clp:800}]}}')
expect_status 422 "$token" /credit/sales "$(jq -c '.installment_plan.installments[0].amount_clp=801' <<< "$plan")"
expect_status 201 "$token" /credit/sales "$plan"
pid=$(jq -er '.account_id' "$qa_tmp/response.json")
psale=$(jq -er '.sale_id' "$qa_tmp/response.json")
expect_status 200 "$token" /credit/sales "$plan"
test "$(sql -e "SELECT COUNT(*) FROM credit_installment_plans WHERE account_id=$pid AND initial_payment_clp=600 AND JSON_LENGTH(installments_json)=3")" = 1
test "$(sql -e "SELECT SUM(amount_clp) FROM credit_payments WHERE account_id=$pid")" = 600
test "$(sql -e "SELECT SUM(amount_delta_clp) FROM cash_movements WHERE cash_session_id=$asid")" = 1600
test "$(sql -e "SELECT COUNT(*) FROM sale_commission_snapshots WHERE sale_id=$psale AND rate_bps=400 AND commission_clp=120")" = 1
get_qa "$token" "/credit/accounts/$pid" | jq -e '(.account.balance_clp|tonumber)==2400 and (.account.installment_plan.rows|map(.status))==["pending","pending","pending"]'
expect_status 201 "$token" "/credit/accounts/$pid/payments" '{"request_id":"a0000000-0000-4000-8000-000000000002","amount_clp":1000,"method":"efectivo"}'
jq -e '.balance_clp==1400' "$qa_tmp/response.json"
get_qa "$token" "/credit/accounts/$pid" | jq -e '(.account.balance_clp|tonumber)==1400 and (.account.installment_plan.rows|map(.status))==["paid","partial","pending"] and (.account.installment_plan.rows|map(.balance_clp))==[0,600,800] and .account.installment_plan.next_due_on==.account.installment_plan.rows[1].due_on'
expect_status 201 "$token" "/credit/accounts/$pid/payments" '{"request_id":"a0000000-0000-4000-8000-000000000003","amount_clp":1400,"method":"efectivo"}'
jq -e '.balance_clp==0' "$qa_tmp/response.json"
test "$(sql -e "SELECT SUM(amount_clp) FROM credit_payments WHERE account_id=$pid")" = 3000
echo 'RT010 initial payment, installment persistence, commission and full settlement passed'

get_qa "$token" "/credit/accounts/$pid" | jq -e '(.account.installment_plan.rows|map(.status))==["paid","paid","paid"] and .account.installment_plan.next_due_on==null'
echo 'RT010 individual installment states and next due date passed'
# Seller authorization: request, reject, approve, consume exactly once.
sql -e "UPDATE products SET stock_qty=stock_qty+2 WHERE id=901 AND business_id=1"
opening3=$(jq -c '.request_id="b0000000-0000-4000-8000-000000000001"' <<< "$opening")
expect_status 201 "$cashier" /cash/sessions/open "$opening3"
approvalSale=$(jq -c '.request_id="b0000000-0000-4000-8000-000000000002" | .items[0].quantity=1 | .installment_plan.initial_payment_clp=200 | .installment_plan.installments=[(.installment_plan.installments[0]|.amount_clp=800)]' <<< "$plan")
expect_status 403 "$cashier" /credit/sales "$(jq -c '.approval_action="request"' <<< "$approvalSale")"
jq -e '.error=="El administrador no ha habilitado este permiso para tu cuenta."' "$qa_tmp/response.json"
simpleSale=$(jq -c '.request_id="b0000000-0000-4000-8000-000000000004" | del(.installment_plan) | .due_date=null' <<< "$approvalSale")
expect_status 403 "$cashier" /credit/sales "$(jq -c '.approval_action="request"' <<< "$simpleSale")"
# Grant only the synthetic cashier permission in the disposable QA database.
sql -e "INSERT INTO pos_staff_permissions (business_id,user_id,can_sell_credit,updated_by) VALUES (1,12,1,11) ON DUPLICATE KEY UPDATE can_sell_credit=1,updated_by=11"
cashier=$(login cashier-a@example.invalid)
expect_status 403 "$cashier" /credit/sales "$approvalSale"
expect_status 201 "$cashier" /credit/sales "$(jq -c '.approval_action="request"' <<< "$approvalSale")"
ap=$(jq -er '.approval.id' "$qa_tmp/response.json")
jq -e '.approval.status=="pending"' "$qa_tmp/response.json"
expect_status 403 "$cashier" /credit/sales "$approvalSale"
expect_status 403 "$cashier" "/credit/approvals/$ap/decision" '{"decision":"approved"}'
expect_status 404 "$other" "/credit/approvals/$ap/decision" '{"decision":"approved"}'
expect_status 200 "$token" "/credit/approvals/$ap/decision" '{"decision":"rejected","reason":"QA rejection"}'
expect_status 403 "$cashier" /credit/sales "$approvalSale"
test "$(sql -e "SELECT COUNT(*) FROM sales WHERE request_id='b0000000-0000-4000-8000-000000000002'")" = 0
approvalSale=$(jq -c '.request_id="b0000000-0000-4000-8000-000000000003"' <<< "$approvalSale")
expect_status 201 "$cashier" /credit/sales "$(jq -c '.approval_action="request"' <<< "$approvalSale")"
ap=$(jq -er '.approval.id' "$qa_tmp/response.json")
expect_status 200 "$token" "/credit/approvals/$ap/decision" '{"decision":"approved"}'
expect_status 201 "$cashier" /credit/sales "$approvalSale"
approvedSale=$(jq -er '.sale_id' "$qa_tmp/response.json")
expect_status 200 "$cashier" /credit/sales "$approvalSale"
test "$(sql -e "SELECT COUNT(*) FROM credit_sale_approvals WHERE id=$ap AND used_sale_id=$approvedSale AND decided_by=11")" = 1
echo 'RT010 seller credit approval rejection, authorization and single consumption passed'

# RT010/013: overdue alerts and dashboard balances after real payments.
alertAid=$(jq -er '.account_id' "$qa_tmp/response.json")
# Move the synthetic installment due date into the past to simulate elapsed time.
yesterday=$(TZ=America/Santiago date -d yesterday +%F)
sql -e "UPDATE credit_installment_plans SET installments_json=JSON_SET(installments_json,'\$[0].due_on','$yesterday') WHERE account_id=$alertAid AND business_id=1"
get_qa "$token" '/credit/alerts?status=overdue&per_page=100' | jq -e --argjson id "$alertAid" 'any(.rows[]; .account_id==$id and .number==1 and .amount_clp==800 and .status=="overdue")'
get_qa "$other" '/credit/alerts?status=all&per_page=100' | jq -e --argjson id "$alertAid" 'all(.rows[]; .account_id!=$id)'
test "$(httpget "$cashier" /credit/alerts)" = 403
before=$(get_qa "$token" '/reports/management-dashboard?period=all_time')
expect_status 201 "$token" "/credit/accounts/$alertAid/payments" '{"request_id":"c0000000-0000-4000-8000-000000000001","amount_clp":300,"method":"efectivo"}'
get_qa "$token" '/credit/alerts?status=overdue&per_page=100' | jq -e --argjson id "$alertAid" 'any(.rows[]; .account_id==$id and .amount_clp==500)'
get_qa "$token" '/reports/management-dashboard?period=all_time' | jq -e --argjson b "$before" '.financial.receivables_clp==($b.financial.receivables_clp-300) and .receivables.overdue_clp==($b.receivables.overdue_clp-300)'
expect_status 201 "$token" "/credit/accounts/$alertAid/payments" '{"request_id":"c0000000-0000-4000-8000-000000000002","amount_clp":500,"method":"efectivo"}'
get_qa "$token" '/credit/alerts?status=all&per_page=100' | jq -e --argjson id "$alertAid" 'all(.rows[]; .account_id!=$id)'
get_qa "$token" '/reports/management-dashboard?period=all_time' | jq -e --argjson b "$before" '.financial.receivables_clp==($b.financial.receivables_clp-800) and .receivables.overdue_clp==($b.receivables.overdue_clp-800) and .receivables.accounts_collected==($b.receivables.accounts_collected+1)'
echo 'RT010/013 overdue alerts, partial payment, dashboard and settlement passed'

# RT010: seller simple credit without deposit or installments, preserves approval and accounting.
get_qa "$cashier" /credit/installment-settings | jq -e '.approval_available==true and .approval_required==true'
sql -e "UPDATE products SET stock_qty=stock_qty+1 WHERE id=901 AND business_id=1"
cash_before=$(sql -e "SELECT COUNT(*) FROM cash_movements WHERE business_id=1")
stock_before=$(sql -e "SELECT qty FROM warehouse_stocks WHERE warehouse_id=901 AND product_id=901")
expect_status 403 "$cashier" /credit/sales "$simpleSale"
expect_status 201 "$cashier" /credit/sales "$(jq -c '.approval_action="request"' <<< "$simpleSale")"
jq -e '.approval.status=="pending" and .approval.snapshot.plan==null and .approval.snapshot.initial_payment_clp==0 and .approval.snapshot.financed_clp==1000 and .approval.snapshot.due_on==null' "$qa_tmp/response.json"
simpleAp=$(jq -er '.approval.id' "$qa_tmp/response.json")
test "$(sql -e "SELECT COUNT(*) FROM sales WHERE business_id=1 AND request_id='b0000000-0000-4000-8000-000000000004'")" = 0
test "$(sql -e "SELECT qty FROM warehouse_stocks WHERE warehouse_id=901 AND product_id=901")" = "$stock_before"
expect_status 403 "$cashier" /credit/sales "$simpleSale"
expect_status 404 "$other" "/credit/approvals/$simpleAp/decision" '{"decision":"approved"}'
expect_status 200 "$token" "/credit/approvals/$simpleAp/decision" '{"decision":"approved"}'
expect_status 409 "$cashier" /credit/sales "$(jq -c '.notes="changed after approval"' <<< "$simpleSale")"
expect_status 201 "$cashier" /credit/sales "$simpleSale"
simpleAid=$(jq -er '.account_id' "$qa_tmp/response.json")
simpleSid=$(jq -er '.sale_id' "$qa_tmp/response.json")
jq -e '.balance_clp==1000 and .total_clp==1000' "$qa_tmp/response.json"
expect_status 200 "$cashier" /credit/sales "$simpleSale"
test "$(jq -er '.sale_id' "$qa_tmp/response.json")" = "$simpleSid"
test "$(sql -e "SELECT COUNT(*) FROM credit_accounts WHERE id=$simpleAid AND business_id=1 AND original_total_clp=1000 AND due_date IS NULL")" = 1
test "$(sql -e "SELECT COUNT(*) FROM credit_sale_approvals WHERE id=$simpleAp AND status='completed' AND used_sale_id=$simpleSid")" = 1
test "$(sql -e "SELECT COUNT(*) FROM credit_installment_plans WHERE account_id=$simpleAid")" = 0
test "$(sql -e "SELECT COUNT(*) FROM credit_payments WHERE account_id=$simpleAid")" = 0
test "$(sql -e "SELECT COUNT(*) FROM cash_movements WHERE business_id=1")" = "$cash_before"
test "$(sql -e "SELECT COUNT(*) FROM warehouse_stocks WHERE warehouse_id=901 AND product_id=901 AND qty=$stock_before-1")" = 1
get_qa "$token" "/credit/accounts/$simpleAid" | jq -e '(.account.balance_clp|tonumber)==1000'
echo "RT010 seller simple credit approval, no deposit/calendar/cash and idempotency passed"

# DTE internal drafts only; no provider credentials or transmission.
sql -e "INSERT INTO business_profiles (business_id,legal_name,tax_id,address,city,email) VALUES (1,'QA Empresa A','11111111-1','QA Calle 1','Talca','qa@example.invalid') ON DUPLICATE KEY UPDATE legal_name=VALUES(legal_name),tax_id=VALUES(tax_id),address=VALUES(address),city=VALUES(city),email=VALUES(email)"
cfg='{"request_id":"d0000000-0000-4000-8000-000000000001","expected_config_id":null,"business_activity":"Comercio QA","activity_code":"475201","commune":"Talca","price_basis":"gross","evidence_reference":"QA synthetic only"}'
expect_status 201 "$token" /dte/config "$cfg"
cid=$(jq -er '.config_id' "$qa_tmp/response.json")
get_qa "$token" /dte/config | jq -e '.production_enabled==false and .sandbox_key_configured==false'
draft=$(jq -nc --argjson s "$saleid" --argjson c "$cid" '{request_id:"d0000000-0000-4000-8000-000000000002",sale_id:$s,config_id:$c,document_type:39}')
expect_status 403 "$cashier" /dte/documents "$draft"
expect_status 409 "$token" /dte/documents "$draft"
jq -e '.error=="Falta configuración de emisión vigente a fecha de venta."' "$qa_tmp/response.json"
policy=$(jq -nc --arg day "$(TZ=America/Santiago date +%F)" '{request_id:"d0000000-0000-4000-8000-000000000005",expected_id:null,effective_on:$day,invoices_enabled:true,receipts_enabled:true,card_provider:"transbank",sii_receipt_model:"always_receipt",card_receipt_issuer:"tito",evidence_reference:"QA synthetic policy only"}')
expect_status 201 "$token" /dte/payment-policy "$policy"
expect_status 201 "$token" /dte/documents "$draft"
did=$(jq -er '.document_id' "$qa_tmp/response.json")
expect_status 200 "$token" /dte/documents "$draft"
expect_status 409 "$token" /dte/documents "$(jq -c '.request_id="d0000000-0000-4000-8000-000000000003"' <<< "$draft")"
get_qa "$token" "/dte/documents/$did" | jq -e '.document.status=="draft" and .document.snapshot.document_type==39 and .document.snapshot.commercial_total_clp==2000 and .document.snapshot.official_folio==null'
test "$(httpget "$other" "/dte/documents/$did")" = 404
expect_status 200 "$token" "/dte/documents/$did/discard" '{"reason":"QA change document type"}'
expect_status 200 "$token" "/dte/documents/$did/discard" '{"reason":"QA change document type"}'
# Historical tax identity fixture, not a change to a real sale.
invoice=$(jq -c '.request_id="d0000000-0000-4000-8000-000000000004" | .document_type=33' <<< "$draft")
expect_status 422 "$token" /dte/documents "$invoice"
sql -e "UPDATE habitual_clients SET rut='22222222-2',business_activity='Comercio QA',address='QA Calle 2',commune='Talca' WHERE id=101 AND business_id=1; UPDATE sales SET client_rut_snapshot='22222222-2' WHERE id=$saleid AND business_id=1"
expect_status 201 "$token" /dte/documents "$invoice"
fid=$(jq -er '.document_id' "$qa_tmp/response.json")
get_qa "$token" "/dte/documents/$fid" | jq -e '.document.status=="draft" and .document.snapshot.document_type==33 and .document.snapshot.commercial_total_clp==2000 and .document.snapshot.official_folio==null and .document.snapshot.recipient.client_id==101'
test "$(sql -e "SELECT COUNT(*) FROM dte_documents WHERE sale_id=$saleid AND status='draft'")" = 1
echo 'DTE internal receipt and invoice drafts, identity guard, discard and isolation passed'

# QA01 reference regression on the restored operational guards.
source tests/qa/qa01-references.sh

source tests/qa/dte-mixed-review.sh
source tests/qa/dte-mixed-sandbox.sh

# Retain historical draft evidence, but close the synthetic draft before returning stock.
expect_status 200 "$token" "/dte/documents/$mix_inv/discard" '{"reason":"QA combined regression before return"}'
source tests/qa/multiple-operations.sh

source tests/qa/quote-mail.sh

source tests/qa/company-mail.sh

# RT010 commercial credit: synthetic client, full debt, 30/60 days; never transmit.
# Replenish through the existing product trigger; do not increment warehouse twice.
sql -e "UPDATE habitual_clients SET rut='33333333-3',business_activity='Comercio QA',address='QA Calle 3',commune='Talca',billing_email='qa-credit@example.invalid' WHERE id=102 AND business_id=1; UPDATE products SET stock_qty=stock_qty+2 WHERE id=901 AND business_id=1"
commercial_cash_before=$(sql -e "SELECT COUNT(*) FROM cash_movements WHERE business_id=1")
commercial_stock_before=$(sql -e "SELECT qty FROM warehouse_stocks WHERE business_id=1 AND warehouse_id=901 AND product_id=901")
for term in 30 60; do
  commercial_due=$(TZ=America/Santiago date -d "$term days" +%F)
  commercial_sale=$(jq -c --arg rid "$(qa_uuid)" --arg due "$commercial_due" --arg notes "QA commercial term $term days" '.request_id=$rid | .due_date=$due | .notes=$notes' <<< "$simpleSale")
  expect_status 201 "$token" /credit/sales "$commercial_sale"
  commercial_sid=$(jq -er '.sale_id' "$qa_tmp/response.json")
  commercial_aid=$(jq -er '.account_id' "$qa_tmp/response.json")
  expect_status 200 "$token" /credit/sales "$commercial_sale"
  test "$(jq -er '.sale_id' "$qa_tmp/response.json")" = "$commercial_sid"
  test "$(sql -e "SELECT COUNT(*) FROM credit_accounts WHERE business_id=1 AND id=$commercial_aid AND sale_id=$commercial_sid AND due_date='$commercial_due' AND original_total_clp=1000")" = 1
  test "$(sql -e "SELECT COUNT(*) FROM credit_installment_plans WHERE account_id=$commercial_aid")" = 0
  test "$(sql -e "SELECT COUNT(*) FROM credit_payments WHERE account_id=$commercial_aid")" = 0
  get_qa "$token" "/credit/accounts/$commercial_aid" | jq -e '(.account.balance_clp|tonumber)==1000'
  commercial_draft=$(jq -nc --arg rid "$(qa_uuid)" --argjson s "$commercial_sid" --argjson c "$cid" '{request_id:$rid,sale_id:$s,config_id:$c,document_type:33}')
  expect_status 403 "$cashier" /dte/documents "$commercial_draft"
  expect_status 201 "$token" /dte/documents "$commercial_draft"
  commercial_doc=$(jq -er '.document_id' "$qa_tmp/response.json")
  get_qa "$token" "/dte/documents/$commercial_doc" | jq -e --arg due "$commercial_due" --argjson aid "$commercial_aid" '.document.status=="draft" and .document.snapshot.official_folio==null and .document.snapshot.payment.due_date==$due and .document.snapshot.payment.credit_reference.account_id==$aid and .document.snapshot.commercial_total_clp==1000'
  test "$(httpget "$other" "/dte/documents/$commercial_doc")" = 404
  commercial_tax=$(post "/dte/documents/$commercial_doc/tax/preview" '{}')
  jq -e '.calculation.status=="reconciled"' <<< "$commercial_tax"
  expect_status 201 "$token" "/dte/documents/$commercial_doc/tax/review" "$(jq -nc --arg rid "$(qa_uuid)" --arg hash "$(jq -er '.preview_hash' <<< "$commercial_tax")" '{request_id:$rid,preview_hash:$hash,evidence_reference:"QA only",confirmed:true}')"
  expect_status 200 "$token" "/dte/documents/$commercial_doc/provider-preview" '{}'
  jq -e --arg due "$commercial_due" '.environment=="local_preview" and (.transmission_enabled|not) and .payload.dte.Encabezado.IdDoc.TipoDTE==33 and .payload.dte.Encabezado.IdDoc.FmaPago==2 and .payload.dte.Encabezado.IdDoc.FchVenc==$due and .payload.dte.Encabezado.IdDoc.Folio==0' "$qa_tmp/response.json"
  commercial_hash=$(jq -er '.payload_sha256' "$qa_tmp/response.json")
  expect_status 503 "$token" "/dte/documents/$commercial_doc/emit" "$(jq -nc --arg rid "$(qa_uuid)" --arg hash "$commercial_hash" '{request_id:$rid,payload_sha256:$hash,confirmed:true}')"
  test "$(sql -e "SELECT COUNT(*) FROM dte_original_documents WHERE business_id=1 AND sale_id=$commercial_sid")" = 0
  echo "RT010 commercial credit $term days: debt, due date, local invoice preview and transmission guard passed"
done
test "$(sql -e "SELECT COUNT(*) FROM cash_movements WHERE business_id=1")" = "$commercial_cash_before"
test "$(sql -e "SELECT COUNT(*) FROM warehouse_stocks WHERE business_id=1 AND warehouse_id=901 AND product_id=901 AND qty=$commercial_stock_before-2")" = 1

# RT011 cash/transfer pilot, actual company gate (no patch for this block).
test "${GITHUB_ACTIONS:-}" = true
grep -Fq 'function mixedPaymentOperationalEnabled():bool{return false;}' backend/private/mixed_payments.php
sql -e "UPDATE products SET stock_qty=stock_qty+2 WHERE id=901 AND business_id=1"
pilot_sale=$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .payments[1].method="transferencia" | .payments[1].reference="QA-PILOT-MIX"' <<< "$mixed")
pilot_preview=$(jq -c '{total_clp:.expected_total_clp,payments,financed_clp:0}' <<< "$pilot_sale")
expect_status 200 "$token" /sales/mixed-payment-preview "$pilot_preview"
jq -e '(.cash_transfer_review_enabled|not) and .preview_only and (.sale_enabled|not)' "$qa_tmp/response.json"
expect_status 409 "$token" /sales "$pilot_sale"
kill "$api_pid" "$api_pid_2"; wait "$api_pid" || true; wait "$api_pid_2" || true
export TITO_MIXED_CASH_TRANSFER_QA_1=1
qa_dte_restart
expect_status 200 "$token" /sales/mixed-payment-preview "$pilot_preview"
jq -e '.cash_transfer_review_enabled and .preview_only and (.sale_enabled|not)' "$qa_tmp/response.json"
expect_status 200 "$other" /sales/mixed-payment-preview "$pilot_preview"
jq -e '(.cash_transfer_review_enabled|not)' "$qa_tmp/response.json"
expect_status 409 "$other" /sales "$pilot_sale"
expect_status 409 "$token" /sales "$(jq -c '.payments[1].method="debito"' <<< "$pilot_sale")"
expect_status 422 "$token" /sales "$(jq -c '.payments[1].reference=null' <<< "$pilot_sale")"
expect_status 422 "$token" /sales "$(jq -c '.items[0].unit_price_clp=900' <<< "$pilot_sale")"
pilot_cash=$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0) FROM cash_movements WHERE business_id=1")
pilot_stock=$(sql -e "SELECT stock_qty FROM products WHERE id=901 AND business_id=1")
expect_status 201 "$token" /sales "$pilot_sale"
pilot_id=$(jq -er '.sale_id' "$qa_tmp/response.json")
expect_status 200 "$token" /sales "$pilot_sale"
test "$(jq -er '.sale_id' "$qa_tmp/response.json")" = "$pilot_id"
test "$(sql -e "SELECT COUNT(*) FROM sale_payment_lines WHERE business_id=1 AND sale_id=$pilot_id")" = 2
test "$(sql -e "SELECT SUM(amount_clp) FROM sale_payment_lines WHERE business_id=1 AND sale_id=$pilot_id")" = 2000
test "$(sql -e "SELECT COALESCE(SUM(amount_delta_clp),0)=$pilot_cash+800 FROM cash_movements WHERE business_id=1")" = 1
test "$(sql -e "SELECT stock_qty=$pilot_stock-2 FROM products WHERE id=901 AND business_id=1")" = 1
test "$(sql -e "SELECT COUNT(*) FROM dte_original_documents WHERE business_id=1 AND sale_id=$pilot_id")" = 0
kill "$api_pid" "$api_pid_2"; wait "$api_pid" || true; wait "$api_pid_2" || true
unset TITO_MIXED_CASH_TRANSFER_QA_1
qa_dte_restart
expect_status 409 "$token" /sales "$(jq -c --arg rid "$(qa_uuid)" '.request_id=$rid | .payments[1].reference="QA-PILOT-OFF"' <<< "$pilot_sale")"
expect_status 200 "$token" /sales "$pilot_sale"
echo 'RT011 actual company pilot: cash/transfer isolated, card/discount/reference guards, replay, stock/cash and deactivation passed'

source tests/qa/dte-auto.sh
source tests/qa/return-authorizations.sh

if [[ "${QA_DTE52:-}" = 1 ]]; then
  php tests/qa/dte52-commercial.php "${auto_sales[5]}"
fi

source tests/qa/quote-history.sh

source tests/qa/sales-history.sh

source tests/qa/quote-payments.sh

source tests/qa/quote-card.sh

source tests/qa/financial-movements.sh

source tests/qa/quote-agenda.sh
source tests/qa/manual-agenda.sh

source tests/qa/receipt-costs.sh

if [[ "${QA_PRODUCTS_PRICES:-}" = 1 ]]; then source tests/qa/products-prices.sh; fi
source tests/qa/receivable-references.sh

if [[ "${QA_SCHEMA_DIAGNOSTICS:-}" = 1 ]]; then source tests/qa/schema-diagnostics.sh; fi
if [[ "${QA_DB_MANAGER:-}" = 1 ]]; then source tests/qa/db-manager.sh; fi
if [[ "${QA_PASSWORD_RECOVERY:-}" = 1 ]]; then source tests/qa/password-recovery.sh; fi
