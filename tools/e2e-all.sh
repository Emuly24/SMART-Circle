#!/usr/bin/env bash
# Runs every end-to-end suite, each on its own copy of a freshly installed database, several at a time.
#
#   DB_HOST=127.0.0.1 DB_PORT=3306 DB_USER=... DB_PASS=... tools/e2e-all.sh            # everything
#   DB_...  tools/e2e-all.sh e2e-notes e2e-library                                     # only these
#   FEATURES=on DB_... tools/e2e-all.sh        # every feature flag on (off = every flag off; default = config)
#
# The database user must be allowed to create and drop databases named sce2e_*. Test servers only.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
HOST="${DB_HOST:-127.0.0.1}"; DBPORT="${DB_PORT:-3306}"; DBU="${DB_USER:?}"; DBP="${DB_PASS:-}"
JOBS="${JOBS:-$(nproc)}"; FIRST_PORT="${FIRST_PORT:-8200}"; FEATURES="${FEATURES:-default}"
OUT="${OUT:-$(mktemp -d)}"; mkdir -p "$OUT"
PRE="sce2e_"; [[ "$FEATURES" == default ]] || PRE="sce2e_${FEATURES}_"  # so that runs with other flags can go side by side (own FIRST_PORT and OUT)
CLIENT="$(command -v mariadb || command -v mysql)"; DUMP="$(command -v mariadb-dump || command -v mysqldump)"
CONN=(-h"$HOST" -P"$DBPORT" -u"$DBU"); [[ -z "$DBP" ]] || CONN+=(-p"$DBP")
TOKEN="e2e-install-token-0123456789"
PUSH_KEYS="$(php "$ROOT/bin/push-keys.php")"   # new ones for every run

secrets() { # dir db port smtp-port -> secrets.php
    cat > "$1/secrets.php" <<PHP
<?php
\$flags = array_keys((require '$ROOT/config/features.php')['flags']);
return [
  'app' => ['debug' => true, 'url' => 'http://127.0.0.1:$3'],
  'db' => ['host' => '$HOST', 'port' => $DBPORT, 'name' => '$2', 'user' => '$DBU', 'password' => '$DBP'],
  'security' => ['timer_key' => 'e2e-timer-key-for-tests-only-0001', 'install_token' => '$TOKEN', 'login_max_attempts' => 3],
  'admissions' => ['min_seconds_to_fill' => 0, 'max_per_ip_per_day' => 100],
  'guard' => ['per_ip' => ${PER_IP:-1000}],
  'mail' => ['host' => '127.0.0.1', 'port' => $4, 'encryption' => 'none', 'username' => '$( [[ "$4" == 0 ]] || echo test )', 'password' => '$( [[ "$4" == 0 ]] || echo test-only )', 'from_email' => 'smartcircle@zohomail.com'],
  'paths' => ['storage' => '$1/storage'],
  $PUSH_KEYS
  'features' => '$FEATURES' === 'default' ? [] : array_fill_keys(\$flags, '$FEATURES' === 'on'),
];
PHP
}
# PHP's server starts workers of its own, which outlive it unless they are stopped too.
stop() { local w; w=$(pgrep -P "$1" || true); kill "$1" $w 2>/dev/null || true; }
serve() { # dir port
    SMARTCIRCLE_SECRETS="$1/secrets.php" PHP_CLI_SERVER_WORKERS=3 php -S "127.0.0.1:$2" -t "$ROOT/public" "$ROOT/tools/dev-router.php" >"$1/server.log" 2>&1 &
    SERVER=$!
    for _ in $(seq 1 60); do curl -s -o /dev/null "http://127.0.0.1:$2/" && break; sleep 0.1; done
}

run_suite() { # name number
    local PER_IP name=$1 dir="$OUT/$1" port=$((FIRST_PORT + $2)) db="$PRE${1//-/_}" smtp=0 rc=0 smtp_pid=""
    rm -rf "$dir/storage"; mkdir -p "$dir"; cp -r "$OUT/base/storage" "$dir/storage"
    "$CLIENT" "${CONN[@]}" -e "DROP DATABASE IF EXISTS $db; CREATE DATABASE $db"
    "$CLIENT" "${CONN[@]}" "$db" < "$OUT/base/dump.sql"
    if [[ "$name" == e2e-email || "$name" == e2e-actions ]]; then
        smtp=$((port + 500)); python3 "$ROOT/tools/fake-smtp.py" "$smtp" "$dir/mailbox" >/dev/null 2>&1 & smtp_pid=$!
    fi
    # Every suite uses one address, so only the suite about limits gets the real ones.
    PER_IP=1000; [[ "$name" != e2e-guard ]] || PER_IP=1
    secrets "$dir" "$db" "$port" "$smtp"; serve "$dir" "$port"
    # The site's own time zone, or "today" differs from the site's between midnight and 2 am in Malawi.
    BASE_URL="http://127.0.0.1:$port" STORAGE_DIR="$dir/storage" INSTALL_TOKEN="$TOKEN" MAILBOX="$dir/mailbox" FEATURES="$FEATURES" \
        TZ=Africa/Blantyre MYSQL="$CLIENT --init-command=SET/**/time_zone='+02:00' ${CONN[*]} $db" timeout 180 bash "$ROOT/tools/$name.sh" >"$dir/out.log" 2>&1 || rc=$?
    stop "$SERVER"; [[ -z "$smtp_pid" ]] || kill "$smtp_pid" 2>/dev/null || true
    if grep -qE "PHP (Fatal|Warning|Deprecated|Parse)" "$dir/server.log"; then echo "PHP problems:" >>"$dir/out.log"; grep -E "PHP (Fatal|Warning|Deprecated|Parse)" "$dir/server.log" | head -5 >>"$dir/out.log"; rc=1; fi
    if [[ $rc == 0 ]]; then echo "ok    $name"; else
        echo "FAIL  $name (log: $dir/out.log)"; { grep -E "^  FAIL|PHP " "$dir/out.log" || tail -5 "$dir/out.log"; } | cut -c1-220; touch "$OUT/failed"; fi
    "$CLIENT" "${CONN[@]}" -e "DROP DATABASE IF EXISTS $db"
}

rm -f "$OUT/failed"
SUITES=("$@")
if [[ ${#SUITES[@]} == 0 ]]; then for f in "$ROOT"/tools/e2e-*.sh; do n=$(basename "$f" .sh); [[ "$n" == e2e-all || "$n" == *.inc ]] || SUITES+=("$n"); done; fi

# Install once (this is itself the foundation suite), then every other suite starts from a copy.
rm -rf "$OUT/base/storage"; mkdir -p "$OUT/base/storage"  # an old run must not look installed
"$CLIENT" "${CONN[@]}" -e "DROP DATABASE IF EXISTS ${PRE}base; CREATE DATABASE ${PRE}base"
secrets "$OUT/base" ${PRE}base "$FIRST_PORT" 0; serve "$OUT/base" "$FIRST_PORT"
if BASE_URL="http://127.0.0.1:$FIRST_PORT" STORAGE_DIR="$OUT/base/storage" INSTALL_TOKEN="$TOKEN" bash "$ROOT/tools/e2e.sh" >"$OUT/base/out.log" 2>&1; then echo "ok    e2e"; else
    echo "FAIL  e2e"; grep FAIL "$OUT/base/out.log" | cut -c1-220; stop $SERVER; exit 1; fi
stop $SERVER
"$DUMP" "${CONN[@]}" ${PRE}base > "$OUT/base/dump.sql"
"$CLIENT" "${CONN[@]}" -e "DROP DATABASE ${PRE}base"

i=0
for s in "${SUITES[@]}"; do
    i=$((i + 1)); while (( $(jobs -rp | wc -l) >= JOBS )); do wait -n || true; done
    run_suite "$s" "$i" &
done
wait
[[ ! -e "$OUT/failed" ]] && echo "All suites passed." || { echo "Some suites failed."; exit 1; }
