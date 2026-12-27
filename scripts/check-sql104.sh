#!/usr/bin/env bash
# Run ONLY in a fresh, disposable Docker container. Never accepts a remote host.
set -euo pipefail
cd "$(dirname "$0")/.."
image="${1:-mysql:8.0}"
case "$image" in
  mysql:8.0) client=mysql ;;
  mariadb:10.11) client=mariadb ;;
  *) echo "Unsupported isolated test engine: $image" >&2; exit 2 ;;
esac
pw='rt003_fixture_only'
container=$(docker run -d -p 127.0.0.1::3306 -e MYSQL_ROOT_PASSWORD="$pw" "$image")
trap 'docker rm -f "$container" >/dev/null' EXIT
db() { docker exec -i "$container" "$client" --protocol=TCP -h127.0.0.1 -uroot "-p$pw" --batch --skip-column-names "$@"; }
for i in $(seq 1 90); do
 if db -e 'SELECT 1' >/dev/null 2>&1; then break; fi
 if [ "$i" = 90 ]; then docker logs "$container"; exit 1; fi
 sleep 2
done
db -e 'SELECT VERSION()'
db < scripts/sql104-fixture.sql
db < database/101_advance_dispatches.sql
db < database/103_advance_reversal_plans.sql
db < scripts/sql104-fixture-history.sql
# Validate the same read-only preflight/verification queries shipped for cPanel.
check_controls() {
 local output
 output=$(db < "$1")
 printf '%s\n' "$output"
 awk -F '\t' 'NF==3 {n++; if ($2!=$3) bad=1} END {exit (n!=4 || bad)}' <<< "$output"
}
check_controls docs/rt003-sql104-preflight.sql
# Test exact checked-in SQL, including repeat on existing schema.
db < database/104_advance_reversal_executions.sql
db < database/104_advance_reversal_executions.sql
check_controls docs/rt003-sql104-verification.sql
run() { db maderas7_ttrazabilidad -e "$1"; }
h="INSERT INTO advance_reversal_executions(id,business_id,sale_id,plan_id,executed_by,request_id,snapshot_json,snapshot_sha256) VALUES"
i="INSERT INTO advance_reversal_execution_items(id,business_id,execution_id,sale_id,sale_item_id,product_id,dispatch_id,cancelled_quantity,returned_quantity,stock_movement_id) VALUES"
u="INSERT INTO advance_reversal_execution_units(business_id,execution_item_id,dispatch_id,product_id,unit_id) VALUES"
hdr() { echo "($1,$2,$3,$4,$5,'00000000-0000-0000-0001-$(printf '%012d' "$6")','{}',REPEAT('a',64))"; }
reject() {
 local name="$1" expected="$2" statement="$3" output
 if output=$(run "$statement" 2>&1); then
   echo "FAIL accepted $name"; exit 1
 fi
 if ! grep -Eq "ERROR ($expected) " <<< "$output"; then
   echo "FAIL wrong error for $name: $output"; exit 1
 fi
 echo "PASS rejected $name"
}
run "$h $(hdr 1 1 100 1 11 1),$(hdr 2 1 100 2 11 2)"
run "$i (1,1,1,100,1001,10,NULL,1,0,NULL),(2,1,1,100,1001,10,10,0,1,5),(3,1,1,100,1002,20,10,0,1,6)"
run "$u (1,2,10,10,111),(1,3,10,20,221)"
run "$i (4,1,2,100,1001,10,10,0,1,7)"
run "$u (1,4,10,10,112)"
echo "PASS valid cancellation, two different serialized products and partial return"
reject 'same proposal twice' 1062 "$h $(hdr 9 1 100 1 11 9)"
reject 'same request twice' 1062 "$h $(hdr 9 1 100 5 11 1)"
reject 'cross-tenant plan' 1452 "$h $(hdr 9 1 100 3 11 9)"
reject 'cross-tenant actor' 1452 "$h $(hdr 9 1 100 5 22 9)"
reject 'plan from another sale' 1452 "$h $(hdr 9 1 100 4 11 9)"
reject 'same cancellation line (NULL dispatch)' 1062 "$i (9,1,1,100,1001,10,NULL,2,0,NULL)"
reject 'same movement reused' 1062 "$i (9,1,2,100,1002,20,10,0,1,6)"
reject 'cross-tenant execution item' 1452 "$i (9,2,1,100,1002,20,NULL,1,0,NULL)"
reject 'sale item belongs to other sale' 1452 "$i (9,1,2,100,1011,10,NULL,1,0,NULL)"
reject 'product does not match sale item' 1452 "$i (9,1,2,100,1002,10,NULL,1,0,NULL)"
reject 'dispatch from another sale' 1452 "$i (9,1,2,100,1002,20,11,0,1,11)"
reject 'cross-tenant dispatch' 1452 "$i (9,1,2,100,1002,20,20,0,1,11)"
reject 'movement from another tenant' 1452 "$i (9,1,2,100,1002,20,10,0,1,9)"
reject 'movement from another product' 1452 "$i (9,1,2,100,1002,20,10,0,1,8)"
reject 'movement from another sale' 1452 "$i (9,1,2,100,1002,20,10,0,1,10)"
reject 'mixed cancellation and return' '3819|4025' "$i (9,1,2,100,1002,20,10,1,1,11)"
reject 'negative quantity' '3819|4025' "$i (9,1,2,100,1002,20,NULL,-1,0,NULL)"
reject 'cancellation with stock movement' '3819|4025' "$i (9,1,2,100,1002,20,NULL,1,0,11)"
reject 'return missing stock movement' '3819|4025' "$i (9,1,2,100,1002,20,10,0,1,NULL)"
reject 'return missing dispatch' '3819|4025' "$i (9,1,2,100,1002,20,NULL,0,1,11)"
reject 'unit from different product' 1452 "$u (1,2,10,10,222)"
reject 'unit from different dispatch' 1452 "$u (1,2,10,10,311)"
reject 'unit with forged detail product' 1452 "$u (1,2,10,20,222)"
reject 'series attached to cancellation' 1452 "$u (1,1,10,20,222)"
reject 'unit cross tenant' 1452 "$u (2,3,10,20,222)"
reject 'same delivered unit returned twice' 1062 "$u (1,4,10,10,111)"
run "START TRANSACTION; $h $(hdr 9 1 100 5 11 9); $i (9,1,9,100,1002,20,NULL,1,0,NULL); ROLLBACK;"
[ "$(run 'SELECT COUNT(*) FROM advance_reversal_executions WHERE id=9')" = 0 ]
[ "$(run 'SELECT COUNT(*) FROM advance_reversal_execution_items WHERE id=9')" = 0 ]
echo "PASS rollback leaves no ledger rows"
# These counts also catch accidental re-creation/destruction on repeat apply.
[ "$(run 'SELECT COUNT(*) FROM advance_dispatches')" = 3 ]
[ "$(run 'SELECT COUNT(*) FROM advance_reversal_plans')" = 5 ]
[ "$(run 'SELECT COUNT(*) FROM advance_reversal_executions')" = 2 ]
[ "$(run 'SELECT COUNT(*) FROM advance_reversal_execution_items')" = 4 ]
[ "$(run 'SELECT COUNT(*) FROM advance_reversal_execution_units')" = 3 ]
# Test the PHP reads too, against this exact isolated migration fixture.
db < scripts/sql104-context-fixture.sql
run "CREATE USER 'rt003_fixture'@'%' IDENTIFIED BY '$pw'; GRANT SELECT, INSERT, UPDATE ON maderas7_ttrazabilidad.* TO 'rt003_fixture'@'%';"
port=$(docker port "$container" 3306/tcp | awk -F: '/^127[.]0[.]0[.]1:/ {print $NF; exit}')
[[ "$port" =~ ^[0-9]+$ ]] || { echo 'Missing local Docker port'; exit 1; }
php -d display_errors=1 -d error_reporting=32767 scripts/sql104-context-check.php "$port"
echo "SQL 104 validated on $image"

check_controls docs/rt022-sql105-preflight.sql
db < database/105_product_categories.sql
db < database/105_product_categories.sql
check_controls docs/rt022-sql105-verification.sql
run "INSERT INTO product_categories(id,business_id,name) VALUES(1,1,'Cocinas'),(2,2,'Cocinas')"
reject duplicate_family 1062 "INSERT INTO product_categories(business_id,name) VALUES(1,'Cocinas')"
reject foreign_family 1452 "UPDATE products SET category_id=2 WHERE id=10"
run "UPDATE products SET category_id=1 WHERE id=20"
php scripts/sql105-check.php "$port"

db < scripts/dispatch-fixture.sql
php scripts/dispatch-check.php "$port"
