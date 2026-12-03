#!/usr/bin/env bash
# Requirement 3 - read replica proof ("the user must see what he just created").
#
# Needs: replica running (see docs), PERF_REPLICA_ENABLED=true, DB_READ_HOST/DB_READ_PORT set.
# MYSQL_PRIMARY / MYSQL_REPLICA are the commands that open a mysql shell on each server, e.g.
#   MYSQL_PRIMARY="mysql -h127.0.0.1 -P3310 -uroot"  MYSQL_REPLICA="mysql -h127.0.0.1 -P3310 -uroot"
set -euo pipefail
: "${MYSQL_PRIMARY:?set MYSQL_PRIMARY}"; : "${MYSQL_REPLICA:?set MYSQL_REPLICA}"
BASE=${BASE_URL:-http://127.0.0.1:8000}
MOBILE=${MOBILE:-+963930000001}; PASS=${PASSWORD:-Perf@2026pass}

selects() { $1 -N -e "SHOW GLOBAL STATUS LIKE 'Com_select'" | awk '{print $2}'; }

TOKEN=$(curl -s -X POST "$BASE/api/auth/login" -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d "{\"mobile\":\"$MOBILE\",\"password\":\"$PASS\"}" | php -r '$j=json_decode(stream_get_contents(STDIN),true); echo $j["data"]["token"] ?? "";')
AUTH=(-H "Authorization: Bearer $TOKEN" -H 'Accept: application/json')

echo "=== A) Reads reach the replica (other users, no recent write) ==="
sleep 6   # let the pin of the login expire (PERF_REPLICA_PIN_SECONDS)
P0=$(selects "$MYSQL_PRIMARY"); R0=$(selects "$MYSQL_REPLICA")
for i in $(seq 1 50); do curl -s -o /dev/null "${AUTH[@]}" "$BASE/api/users/products/categories"; done
P1=$(selects "$MYSQL_PRIMARY"); R1=$(selects "$MYSQL_REPLICA")
echo "SELECTs on primary: +$((P1-P0))   on replica: +$((R1-R0))"

echo; echo "=== B) Make the replica LAG on purpose, then write and read at once ==="
$MYSQL_REPLICA -e "STOP REPLICA SQL_THREAD"
trap '$MYSQL_REPLICA -e "START REPLICA SQL_THREAD"' EXIT

NEWNAME="Lag$(date +%s)"
curl -s -o /dev/null -X POST "$BASE/api/users/update-profile" "${AUTH[@]}" -F "f_name=$NEWNAME" -F "l_name=Perf"
echo "(a write was sent by this user; the replica is frozen and does not have it)"
RESP=$(curl -s "${AUTH[@]}" "$BASE/api/users/user-data")
echo "$RESP" | php -r '$j=json_decode(stream_get_contents(STDIN),true); echo "user-data shows f_name = ", $j["data"]["user"]["f_name"] ?? "?", PHP_EOL;'
echo "expected: $NEWNAME  -> if it matches, the read went to the primary (read-your-writes works)."
