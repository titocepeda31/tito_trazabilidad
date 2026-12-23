#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
test "${GITHUB_ACTIONS:-}" = true
name="tito-return-policy-$$"
trap 'docker rm -f "$name" >/dev/null 2>&1 || true' EXIT
docker run -d --name "$name" -e MYSQL_ROOT_PASSWORD=qa_fixture_only -e MYSQL_DATABASE=tito_qa mysql:8.0 >/dev/null
for i in $(seq 1 90);do if docker exec "$name" mysql -uroot -pqa_fixture_only -e 'SELECT 1' >/dev/null 2>&1;then break;fi;sleep 2;done
sql(){ docker exec -i "$name" mysql -uroot -pqa_fixture_only -N -B tito_qa "$@"; }
# Minimal disposable fixture with the referenced historical column types.
sql <<'SQL'
CREATE TABLE businesses(id BIGINT UNSIGNED PRIMARY KEY);
CREATE TABLE users(id BIGINT UNSIGNED PRIMARY KEY,business_id BIGINT UNSIGNED);
CREATE TABLE sales(id BIGINT UNSIGNED PRIMARY KEY,business_id BIGINT UNSIGNED,status VARCHAR(20),voided_by BIGINT UNSIGNED NULL);
CREATE TABLE customer_returns(id BIGINT UNSIGNED PRIMARY KEY,business_id BIGINT UNSIGNED,sale_id BIGINT UNSIGNED);
CREATE TABLE sale_items(id BIGINT UNSIGNED PRIMARY KEY,sale_id BIGINT UNSIGNED,quantity DECIMAL(14,3),subtotal_clp BIGINT);
CREATE TABLE customer_return_items(return_id BIGINT UNSIGNED,sale_item_id BIGINT UNSIGNED,quantity DECIMAL(14,3),amount_clp BIGINT);
INSERT INTO businesses VALUES(1);
INSERT INTO users VALUES(1,1),(2,1);
INSERT INTO sales VALUES(1,1,'completed',NULL);
INSERT INTO customer_returns VALUES(1,1,1);
INSERT INTO sale_items VALUES(1,1,2,2380);
INSERT INTO customer_return_items VALUES(1,1,1,1190);
SQL
sql < database/109_return_authorizations.sql
sql < database/109_return_authorizations.sql
reject_void(){ if sql -e "$1" >/dev/null 2>&1;then echo 'Void guard unexpectedly accepted';exit 1;fi; }
reject_void "UPDATE sales SET status='voided',voided_by=1 WHERE id=1"
sql -e 'UPDATE customer_return_items SET quantity=2,amount_clp=2380'
reject_void "UPDATE sales SET status='voided',voided_by=1 WHERE id=1"
sql -e "INSERT INTO return_operation_requests(business_id,sale_id,requested_by,request_id,operation_kind,payload_json,payload_sha256,status,decided_by) VALUES(1,1,1,'00000000-0000-4000-8000-000000000001','void','{}',REPEAT('a',64),'approved',2)"
reject_void "UPDATE sales SET status='voided',voided_by=1 WHERE id=1"
sql -e "UPDATE return_operation_requests SET status='completed',executed_by=2,result_return_id=1 WHERE id=1"
reject_void "UPDATE sales SET status='voided',voided_by=1 WHERE id=1"
sql -e "UPDATE sales SET status='voided',voided_by=2 WHERE id=1"
test "$(sql -e 'SELECT COUNT(*) FROM sales WHERE id=1 AND status="voided" AND voided_by=2')" = 1
echo 'SQL109 MySQL8: idempotence, partial/no approval/unconsumed/wrong executor rejection and authorized complete return PASSED'
