#!/usr/bin/env bash
set -u
cd "$(dirname "$0")/.."
failed=0
while IFS= read -r -d '' f; do
  php -l "$f" || failed=1
done < <(find backend/private backend/public backend/tests -name '*.php' -print0)
for f in backend/tests/*_test.php; do
  echo "== $f =="
  php -d display_errors=1 -d error_reporting=32767 "$f" || failed=1
done
# Execute the migration checks in disposable containers on hosted CI only.
if [[ "${GITHUB_ACTIONS:-}" == "true" ]]; then
  for engine in mysql:8.0 mariadb:10.11; do
    echo "== SQL 104: $engine =="
    bash scripts/check-sql104.sh "$engine" || failed=1
  done
fi
exit "$failed"
