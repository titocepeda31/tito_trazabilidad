#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
name="tito-schema-qa-$$"
test ! -e backend/private/config.php
cleanup() {
  if [[ -n "${api_pid:-}" ]]; then kill "$api_pid" 2>/dev/null || true; fi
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
curl -fsS -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d '{"client_id":101,"amount_clp":550000,"items":[{"account_id":301,"amount_clp":300000},{"account_id":302,"amount_clp":200000},{"account_id":303,"amount_clp":50000}]}' "$base/credit/bank-transfers/preview" | jq -e '.preview_only == true and .applied_clp == 550000 and .remaining_clp == 0 and (.allocations | map(.balance_after_clp) | add) == 100000'
test "$(sql -e 'SELECT COUNT(*) FROM credit_payments')" = 0
test "$(curl -s -o /dev/null -w '%{http_code}' "$base/credit/bank-transfers")" = 401
test "$(curl -s -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $token" -H 'Content-Type: application/json' -d '{}' "$base/credit/bank-transfers")" = 409
echo 'RT014 HTTP read-only checks passed'

login() {
  curl -fsS -H 'Content-Type: application/json' -d "{\"email\":\"$1\",\"password\":\"QA-only-password-2026\"}" "$base/auth/login" | jq -er '.token'
}
cashier=$(login cashier-a@example.invalid)
other=$(login admin-b@example.invalid)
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
