#!/usr/bin/env bash
# End-to-end test: people come back to the page they were on after logging in again.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-return.sh
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="_token" value="[^"]+"' | head -1 | sed -E 's/.*value="//;s/"//'; }
where() { curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$@"; }
login() { local jar=$1 T; shift; T=$(token "$jar" "$BASE/login"); where -b "$jar" -c "$jar" --data-urlencode "_token=$T" -d phone=0999123456 -d password=correct-horse-1 "$@" "$BASE/login"; }
expire() { $MYSQL -N -e "DELETE FROM sessions; DELETE FROM login_attempts"; }

echo "Opening a page while signed out"
A="$WORK/a.txt"; expire
check "sent to log in"                     "303 $BASE/login" "$(where -b "$A" -c "$A" "$BASE/studio/admissions?status=submitted&form=2")"
check "back to the page with its filter"   "303 $BASE/studio/admissions?status=submitted&form=2" "$(login "$A")"
check "used once: next login is normal"    "303 $BASE/dashboard" "$(expire; login "$A")"

echo "The session runs out on an open page"
expire
check "a picture request is not remembered" "303 $BASE/login" "$(where -b "$A" -c "$A" -H 'Accept: image/avif,*/*;q=0.8' "$BASE/studio/report.csv")"
check "  so login goes to the dashboard"   "303 $BASE/dashboard" "$(login "$A")"
expire
check "sending a form: log in first"       "303 $BASE/login" "$(where -b "$A" -c "$A" -e "$BASE/studio/settings" -d _token=old -d tutor_whatsapp=0888000111 "$BASE/studio/settings")"
check "  told that it was not saved"       "was not saved" "$(curl -s -b "$A" -c "$A" "$BASE/login")"
check "  nothing changed"                  "0" "$($MYSQL -N -e "SELECT COUNT(*) FROM settings WHERE value='+265888000111'")"
check "  back to the form, at its section" "303 $BASE/studio/settings#signature" "$(login "$A" --data-urlencode 'at=#signature')"
expire
check "a form from another site: refused"  "403" "$(where -b "$A" -c "$A" -e "https://evil.example/x" -d _token=old "$BASE/studio/settings")"
check "a login page left open for hours"   "303 $BASE/login" "$(where -b "$A" -c "$A" -e "$BASE/login" -d _token=old -d phone=0999123456 -d password=correct-horse-1 "$BASE/login")"

echo "A forged return cookie"
B="$WORK/b.txt"; T=$(token "$B" "$BASE/login")
printf '127.0.0.1\tFALSE\t/\tFALSE\t0\tsc_return\tLy9ldmlsLmV4YW1wbGU.9999999999.x\n' >> "$B"
check "is ignored"                         "303 $BASE/dashboard" "$(where -b "$B" -c "$B" --data-urlencode "_token=$T" -d phone=0999123456 -d password=correct-horse-1 "$BASE/login")"

echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
