#!/usr/bin/env bash
# Isolated synthetic database only. Never connects to the business database.
set -euo pipefail
cd "$(dirname "$0")/../.."
test ! -e backend/private/config.php
name="tito-identity-qa-$$"
cleanup(){
 local rc=$?
 if [[ "$rc" != 0 ]]; then tail -40 /tmp/tito-identity-api.log || true; fi
 if [[ -n "${api_pid:-}" ]]; then kill "$api_pid" 2>/dev/null || true; fi
 rm -f backend/private/config.php
 docker rm -f "$name" >/dev/null 2>&1 || true
}
trap cleanup EXIT
docker run -d -p 127.0.0.1::3306 --name "$name" -e MARIADB_ROOT_PASSWORD=qa_fixture_only -e MARIADB_DATABASE=tito_qa mariadb:10.11
for i in $(seq 1 60); do
 if docker exec "$name" mariadb -uroot -pqa_fixture_only -e 'SELECT 1' >/dev/null 2>&1; then break; fi
 sleep 1
done
sql(){ docker exec -i "$name" mariadb -uroot -pqa_fixture_only -N -B tito_qa "$@"; }
sql < tests/qa/fixtures/schema-baseline.sql
sql < database/109_return_authorizations.sql
sql < tests/qa/fixtures/rt014-seed.sql
hash=$(php -r 'echo password_hash("QA-only-password-2026",PASSWORD_DEFAULT);')
sql -e "UPDATE users SET password_hash='$hash'"
export QA_DB_PORT="$(docker port "$name" 3306/tcp | head -1 | cut -d: -f2)"
php -r 'file_put_contents("backend/private/config.php","<?php return ".var_export(["db_host"=>"127.0.0.1","db_port"=>(int)getenv("QA_DB_PORT"),"db_name"=>"tito_qa","db_user"=>"root","db_password"=>"qa_fixture_only","allowed_origins"=>[]],true).";");'
composer install --working-dir=backend --no-interaction --prefer-dist
php -S 127.0.0.1:8765 -t backend/public backend/public/index.php >/tmp/tito-identity-api.log 2>&1 &
api_pid=$!
for i in $(seq 1 30); do
 if curl -fsS http://127.0.0.1:8765/tito-trazabilidad-api/health >/dev/null; then break; fi
 sleep 1
done
QA_IDENTITY_CONTAINER="$name" node --test tests/userIdentity.http.mjs
