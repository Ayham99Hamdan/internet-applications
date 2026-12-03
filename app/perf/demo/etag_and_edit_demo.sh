#!/usr/bin/env bash
# Requirement 3 - live proof for the discussion:
#   1) second request with If-None-Match -> 304 and NO body
#   2) after a product edit -> 200 with the NEW data immediately (cache + ETag both updated)
#
# Run from the project folder, server already running (php artisan serve):
#   PERF_DEBUG_HEADERS=true  in .env  (to see X-DB-Queries / X-Cache-Hits)
#   bash perf/demo/etag_and_edit_demo.sh
set -euo pipefail

BASE=${BASE_URL:-http://127.0.0.1:8000}
MOBILE=${MOBILE:-+963930000001}
PASS=${PASSWORD:-Perf@2026pass}
PRODUCT_ID=${PRODUCT_ID:-1}
URL="$BASE/api/users/products/$PRODUCT_ID"

TOKEN=$(curl -s -X POST "$BASE/api/auth/login" -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d "{\"mobile\":\"$MOBILE\",\"password\":\"$PASS\"}" | php -r '$j=json_decode(stream_get_contents(STDIN),true); echo $j["data"]["token"] ?? "";')
[ -n "$TOKEN" ] || { echo "login failed"; exit 1; }
AUTH=(-H "Authorization: Bearer $TOKEN" -H 'Accept: application/json')

show() { grep -iE '^(HTTP/|etag|x-db-queries|x-cache-hits|x-cache-misses|x-response-time-ms|cache-control)' | tr -d '\r'; }

echo "=== 1) first request (cache miss, full body) ==="
curl -s -D /tmp/h1 -o /tmp/b1 "${AUTH[@]}" "$URL"; show < /tmp/h1; echo "body bytes: $(wc -c < /tmp/b1)"
ETAG=$(grep -i '^etag:' /tmp/h1 | cut -d' ' -f2- | tr -d '\r')

echo; echo "=== 2) same request again with If-None-Match: $ETAG ==="
curl -s -D /tmp/h2 -o /tmp/b2 "${AUTH[@]}" -H "If-None-Match: $ETAG" "$URL"; show < /tmp/h2; echo "body bytes: $(wc -c < /tmp/b2)   <-- must be 0"

echo; echo "=== 3) edit the product name (goes through Eloquent -> observer clears the cache) ==="
NEW="EDITED $(date +%H:%M:%S)"
php artisan tinker --execute="App\Models\Product::find($PRODUCT_ID)->update(['name' => '$NEW']); echo 'updated';" >/dev/null
echo "new name: $NEW"

echo; echo "=== 4) request again with the OLD ETag: must be 200 with the new name, not 304 ==="
curl -s -D /tmp/h3 -o /tmp/b3 "${AUTH[@]}" -H "If-None-Match: $ETAG" "$URL"; show < /tmp/h3
if grep -q "$NEW" /tmp/b3; then echo "RESULT: OK - the edit is visible immediately"; else echo "RESULT: FAIL - old data"; exit 2; fi
