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
exit "$failed"
