#!/usr/bin/env bash
# End-to-end test: spam protection on public forms, and an application that is not lost when its page expires.
# Uses the real limits (guard.per_ip = 1), which e2e-all.sh sets for this suite only.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-guard.sh
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
sql() { $MYSQL -N -e "$1"; }
J="$WORK/j.txt"
open() { curl -s -b "$J" -c "$J" "$BASE$1" > "$WORK/page.html"; T=$(grep -oE 'name="_token" value="[^"]+"' "$WORK/page.html" | head -1 | sed -E 's/.*value="//;s/"//'); AT=$(grep -oE 'name="_at" value="[^"]+"' "$WORK/page.html" | head -1 | sed -E 's/.*value="//;s/"//'); }
send() { local a=$1; shift; curl -s -o "$WORK/last.html" -w '%{http_code}' -b "$J" -c "$J" -e "$BASE$a" --data-urlencode "_token=$T" "$@" "$BASE$a"; }
last() { cat "$WORK/last.html"; }
empty() { sql "UPDATE rate_limits SET tokens = 0, updated_at = UNIX_TIMESTAMP()"; }

sql "DELETE FROM login_attempts; DELETE FROM rate_limits"

echo "Every public form is protected"
for P in /apply /apply/status /welcome /login; do open "$P"; check "$P has the hidden field and the stamp" "2" "$(grep -cE 'name="(website|_at)"' "$WORK/page.html")"; done
refute "nothing is loaded from Cloudflare while it is off" "cloudflare" "$(curl -s -D - "$BASE/login")"

echo "Setup code form"
# Only a try that starts and ends within one second of the clock can show this rule, so repeat until one does.
for _ in 1 2 3 4 5 6 7 8 9 10; do
    began=$(date +%s)
    open /welcome
    send /welcome --data-urlencode "_at=$AT" -d phone=0999000000 -d code=ABCD2345 >/dev/null
    [ "$(date +%s)" = "$began" ] && break
done
check "sent in the same second: asked again" "take a moment" "$(last)"
sleep 1.2
check "a person's speed goes on"            "do not match" "$(send /welcome --data-urlencode "_at=$AT" -d phone=0999000000 -d code=ABCD2345 >/dev/null; last)"
check "the hidden field stops robots"       "take a moment" "$(send /welcome --data-urlencode "_at=$AT" -d website=x -d phone=0999000000 -d code=ABCD2345 >/dev/null; last)"
empty
check "too many tries: please wait"         "many times from this connection" "$(send /welcome --data-urlencode "_at=$AT" -d phone=0999000000 -d code=ABCD2345 >/dev/null; last)"
check "  the number typed is still there"   'value="0999000000"' "$(last)"
sql "UPDATE rate_limits SET updated_at = updated_at - 600"
check "  ten minutes later it works again"  "do not match" "$(send /welcome --data-urlencode "_at=$AT" -d phone=0999000000 -d code=ABCD2345 >/dev/null; last)"
check "no address is stored"                "0" "$(sql "SELECT COUNT(*) FROM rate_limits WHERE bucket LIKE '%127%' OR CHAR_LENGTH(bucket) <> 64")"

echo "Login"
sql "DELETE FROM rate_limits"; open /login
check "a password manager is not too fast"  "303" "$(send /login --data-urlencode "_at=$AT" -d phone=0999123456 -d password=correct-horse-1)"
rm -f "$J"; open /login; empty
check "limited as well"                     "many times from this connection" "$(send /login --data-urlencode "_at=$AT" -d phone=0999123456 -d password=correct-horse-1 >/dev/null; last)"

echo "An application whose page was open too long"
sql "DELETE FROM rate_limits"; rm -f "$J"; open /apply; sql "DELETE FROM sessions"
check "is not refused"                      "422" "$(send /apply --data-urlencode "_at=$AT" --data-urlencode "full_name=Tiyamike Nkhoma" --data-urlencode "motivation=I want to learn")"
check "  says what happened"                "Your answers are still here" "$(last)"
check "  and they are"                      'value="Tiyamike Nkhoma"' "$(last)"
check "  nothing was saved"                 "0" "$(sql "SELECT COUNT(*) FROM applications WHERE full_name='Tiyamike Nkhoma'")"
check "  a form from another site is refused" "403" "$(curl -s -o /dev/null -w '%{http_code}' -e https://evil.example/ -d full_name=x "$BASE/apply")"
check "  a changed stamp is ignored"        "do not match" "$(open /welcome; send /welcome -d _at=MQ.9999999999.x -d phone=0999000000 -d code=ABCD2345 >/dev/null; last)"

echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
