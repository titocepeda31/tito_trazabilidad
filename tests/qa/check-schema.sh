#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
name="tito-schema-qa-$$"
trap 'docker rm -f "$name" >/dev/null 2>&1 || true' EXIT
docker run -d --name "$name" -e MARIADB_ROOT_PASSWORD=qa_fixture_only -e MARIADB_DATABASE=tito_qa mariadb:10.11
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
