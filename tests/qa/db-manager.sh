#!/usr/bin/env bash
# Sourced only by the disposable full-schema harness.
db_manager_host_qa() (
 set -euo pipefail
 local dir='backend/runtime/db-manager' file="$qa_tmp/db-manager-response.json"
 test ! -e "$dir"
 trap 'rm -f "$dir/maintenance.flag" "$dir/requests.lock"; rmdir "$dir" 2>/dev/null || true' EXIT
 local admin cashier_dm before after
 admin=$(login admin-a@example.invalid);cashier_dm=$(login cashier-a@example.invalid)
 dm_get(){ curl -sS -o "$file" -w '%{http_code}' -H "Authorization: Bearer $1" "$base$2"; }
 test "$(curl -sS -o "$file" -w '%{http_code}' "$base/admin/db-manager/status")" = 401
 test "$(dm_get "$admin" /admin/db-manager/status)" = 200
 jq -e '.enabled==false and .can_manage==false' "$file"
 test "$(dm_get "$cashier_dm" /admin/db-manager/status)" = 403
 # Slim has a global OPTIONS route: unregistered GET paths return405.
 test "$(dm_get "$admin" /ops/db/database)" = 405
 before=$(sql -e 'CHECKSUM TABLE sales,stock_movements,cash_movements,credit_payments')
 mkdir -m 700 "$dir"
 printf paused > "$dir/maintenance.flag"
 # Persisted maintenance must block DB writers even if feature enablement is removed.
 expect_status 503 "$admin" /products '{"name":"Never inserted during maintenance"}'
 expect_status 503 "$cashier_dm" /sales '{}'
 # The status endpoint still authenticates; it does not bypass role/session checks.
 test "$(dm_get "$admin" /admin/db-manager/status)" = 200
 jq -e '.enabled==false and .can_manage==false' "$file"
 test "$(dm_get "$cashier_dm" /admin/db-manager/status)" = 403
 test "$(curl -sS -o "$file" -w '%{http_code}' "$base/admin/db-manager/status")" = 401
 rm "$dir/maintenance.flag"
 test "$(dm_get "$admin" /products)" = 200
 after=$(sql -e 'CHECKSUM TABLE sales,stock_movements,cash_movements,credit_payments')
 test "$before" = "$after"
 echo 'DB MANAGER HOST: disabled default, session/role checks, persisted maintenance, writer blocking, resume and commercial invariants passed'
)
db_manager_host_qa
