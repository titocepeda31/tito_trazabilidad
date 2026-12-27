#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/../.."
image="${1:-mysql:8.0}"
case "$image" in mysql:8.0) client=mysql;; mariadb:10.11) client=mariadb;; *) exit 2;; esac
pw=qa_fixture_only
cid=$(docker run -d -p 127.0.0.1::3306 -e MYSQL_ROOT_PASSWORD="$pw" "$image")
trap 'docker rm -f "$cid" >/dev/null' EXIT
db(){ docker exec -i "$cid" "$client" --protocol=TCP -h127.0.0.1 -uroot "-p$pw" --batch --skip-column-names "$@"; }
for i in $(seq 1 90); do
  if db -e 'SELECT 1' >/dev/null 2>&1; then break; fi
  if [[ "$i" == 90 ]]; then docker logs "$cid"; exit 1; fi
  sleep 2
done
db < tests/qa/fixtures/sql100-parents.sql
db < database/100_bank_transfer_receipts.sql
db < database/100_bank_transfer_receipts.sql
db < tests/qa/integration/sql100-smoke.sql
[[ "$(db -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='maderas7_ttrazabilidad' AND TABLE_NAME IN ('bank_transfer_receipts','bank_transfer_batches','bank_transfer_allocations','bank_transfer_sale_references')")" == 4 ]]
[[ "$(db -e "SELECT COUNT(*) FROM maderas7_ttrazabilidad.bank_transfer_allocations")" == 2 ]]
[[ "$(db -e "SELECT COUNT(*) FROM maderas7_ttrazabilidad.bank_transfer_receipts")" == 1 ]]
if output=$(db maderas7_ttrazabilidad -e "INSERT INTO bank_transfer_receipts(business_id,client_id,bank_entry_id,bank_account_key,bank_reference,amount_clp,received_on,created_by,request_id,payload_hash) SELECT business_id,client_id,bank_entry_id,bank_account_key,bank_reference,amount_clp,received_on,created_by,UUID(),payload_hash FROM bank_transfer_receipts" 2>&1); then
 echo 'FAIL duplicate accepted'; exit 1
fi
grep -q 'ERROR 1062' <<< "$output"
echo "PASS SQL100 migration, synthetic persistence and duplicate constraint ($image)"

db maderas7_ttrazabilidad -e "ALTER TABLE credit_payments ADD business_id BIGINT UNSIGNED, ADD account_id BIGINT UNSIGNED, ADD amount_clp BIGINT UNSIGNED; UPDATE credit_payments SET business_id=1,account_id=id,amount_clp=CASE id WHEN 1 THEN 300000 WHEN 2 THEN 200000 ELSE 150000 END; CREATE USER 'qa_reader'@'%' IDENTIFIED BY '$pw'; GRANT SELECT, UPDATE ON maderas7_ttrazabilidad.* TO 'qa_reader'@'%';"
port=$(docker port "$cid" 3306/tcp | awk -F: '/^127[.]0[.]0[.]1:/ {print $NF; exit}')
[[ "$port" =~ ^[0-9]+$ ]]
php tests/qa/integration/rt014-readers.php "$port"
