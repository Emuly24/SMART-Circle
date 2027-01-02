#!/usr/bin/env bash
# End-to-end test of livelier dashboards: greetings that do not repeat, a word from the tutor, lessons left half-way (only
# while they are open to the student), the cards' script, and the Explore window.
#
# Needs an INSTALLED server and database access:
#   BASE_URL=... MYSQL="..." tools/e2e-home.sh
# Makes its own people (phones +26599740010x). Follows FEATURES (on | off | empty).
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="(_token|csrf-token)" (value|content)="[^"]+"' | head -1 | sed -E 's/.*(value|content)="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
get() { curl -s -b "$1" "$BASE$2"; }
login() { local T; T=$(token "$1" "$BASE/login"); curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$T" --data-urlencode "phone=$2" --data-urlencode "password=$3" "$BASE/login"; }
post() { local jar=$1 page=$2 action=$3 T; shift 3; T=$(token "$jar" "$BASE$page"); curl -s -o "$WORK/last.html" -w '%{http_code}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }
cleanup() { sql "DELETE FROM lessons WHERE title LIKE 'E2E Home%'; DELETE FROM users WHERE phone LIKE '+26599740010%'; DELETE FROM schools WHERE name='E2E Home School'; DELETE FROM settings WHERE name IN ('student_nudge', 'student_nudge_until', 'explore_links')"; }
trap 'cleanup; rm -rf "$WORK"' EXIT
cleanup; sql "DELETE FROM login_attempts"

TJ="$WORK/t"; SJ="$WORK/s"; G="$WORK/g"
TUTOR=$(sql "SELECT id FROM users WHERE phone='+265999123456'")
HASH=$(php -r 'echo password_hash("home-pass-1", PASSWORD_DEFAULT);')
sql "INSERT INTO schools (name) VALUES ('E2E Home School')"; SCHOOL=$(sql "SELECT id FROM schools WHERE name='E2E Home School'")
sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', 'Homa Tester', '+265997400101', 'female', '$HASH')"
S=$(sql "SELECT id FROM users WHERE phone='+265997400101'")
sql "INSERT INTO student_profiles (user_id, school_id, form, track, agreement_accepted_at, guardian_confirmed_at) VALUES ($S, $SCHOOL, 2, 'general', NOW(), NOW())"
login "$TJ" 0999123456 correct-horse-1; login "$SJ" 0997400101 home-pass-1
TOPIC=$(sql "SELECT id FROM topics WHERE form=2 AND subject='biology' AND parent_id IS NULL ORDER BY id LIMIT 1")
sql "INSERT INTO lessons (title, subject, form, topic_id, status, published_at, duration_ms, created_by, sha256) VALUES ('E2E Home lesson', 'biology', 2, $TOPIC, 'published', NOW(), 600000, $TUTOR, REPEAT('0', 64))"
L=$(sql "SELECT id FROM lessons WHERE title='E2E Home lesson'")
sql "INSERT INTO lesson_views (user_id, lesson_id, watched_ms, position_ms) VALUES ($S, $L, 60000, 60000)"

if [[ "${FEATURES:-}" == off ]]; then
    echo "Flags off: the plain dashboard"
    D=$(get "$SJ" /dashboard)
    check "a plain hello" "Hello, Homa" "$D"; refute "no card memory" "js/home/dashboard.js" "$D"; refute "no Explore" 'id="explore"' "$D"
    check "no greeting form" "404" "$(post "$SJ" /profile /profile/greeting -d language=ny)"
    echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]; exit
fi

echo "Greetings"
D=$(get "$SJ" /dashboard); H=$(grep -o '<h1 class="greeting".*</h1>' <<<"$D")
check "greets by first name"               "Homa" "$H"; refute "  not by the whole name" "Tester" "$H"
check "the same on the next visit"         "$H" "$(get "$SJ" /dashboard)"
SEEN=""
for i in 1 2 3 4 5 6 7 8; do
    sql "UPDATE greeting_state SET slot='' WHERE user_id=$S"; get "$SJ" /dashboard >/dev/null
    SEEN+="$(sql "SELECT SUBSTRING_INDEX(hello, '|', 1) FROM greeting_state WHERE user_id=$S")"$'\n'
done
check "eight new ones: none of the last five again" "ok" "$(awk 'NF { for (i = NR - 5; i < NR; i++) if (i > 0 && a[i] == $0) bad = 1; a[NR] = $0 } END { print bad ? "repeated" : "ok" }' <<<"$SEEN")"
check "choose Chichewa"                    "303" "$(post "$SJ" /profile /profile/greeting -d language=ny)"
check "  used at once"                     'lang="ny"' "$(get "$SJ" /dashboard | grep '<h1')"
check "  shown as chosen"                  'value="ny" selected' "$(get "$SJ" /profile)"
check "  nothing else accepted"            "404" "$(post "$SJ" /profile /profile/greeting -d language=fr)"
H=$(TZ=Africa/Blantyre date +%-H); SKY=dusk; (( H < 16 )) && SKY=day; (( H < 8 )) && SKY=dawn; (( H < 5 || H >= 18 )) && SKY=night
check "the sky outside behind the greeting" "greet greet--$SKY" "$(get "$SJ" /dashboard)"
P=$(curl -s "$BASE/"); check "the steps are a path"  'class="steps" data-walk=".step"' "$P"
check "  the vision lights up as it is read" '<span data-read>' "$P"
check "  from our own server"              "200" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/assets/js/alive.js")"
check "the tutor is greeted too"           'class="greeting"' "$(get "$TJ" /dashboard)"

echo "Going on where you left off"
refute "a locked lesson is not offered"    "E2E Home lesson" "$(get "$SJ" /dashboard)"
sql "INSERT INTO topic_coverage (school_id, topic_id, status, reported_by) VALUES ($SCHOOL, $TOPIC, 'covered', $TUTOR)"
check "open once the school has taught it" "/lessons/$L\">E2E Home lesson" "$(get "$SJ" /dashboard)"
sql "UPDATE lesson_views SET completed_at=NOW() WHERE user_id=$S"
refute "  gone when finished"              "E2E Home lesson" "$(get "$SJ" /dashboard)"

echo "The tutor's word and links"
save() { post "$TJ" /studio/settings /studio/settings "$@"; }
check "saved"                              "303" "$(save --data-urlencode "student_nudge=One topic a day is enough <b>" --data-urlencode "student_nudge_until=2099-01-01" --data-urlencode "explore_links=/library | /english/writing | Write about it | A short speech.")"
check "  students see it, as plain text"   "One topic a day is enough &lt;b&gt;" "$(get "$SJ" /dashboard)"
sql "UPDATE settings SET value='2020-01-01' WHERE name='student_nudge_until'"
refute "  until its last day"              "One topic a day" "$(get "$SJ" /dashboard)"
check "the link is in the window"          "Write about it" "$(curl -s "$BASE/library")"
refute "  only on that page"               "Write about it" "$(curl -s "$BASE/about")"
check "a link to another site is refused"  "422" "$(save --data-urlencode "explore_links=/library | //evil.example | x | y")"
check "  and explained"                    "Line 1 is not complete" "$(cat "$WORK/last.html")"

echo "Explore and the cards"
check "on public pages"                    'id="explore"' "$(curl -s "$BASE/library")"
check "  for guests: how to apply"         'href="/apply"><strong>' "$(curl -s "$BASE/library")"
check "  for students: their own places"   "Quick 5" "$(get "$SJ" /notes)"
for p in /login /apply; do refute "not on $p" 'id="explore"' "$(curl -s "$BASE$p")"; done
refute "not in a private room"             'id="explore"' "$(get "$SJ" /support)"
check "cards remember on the dashboard"    "js/home/dashboard.js" "$(get "$SJ" /dashboard)"
check "  and other pages count"            "js/home/track.js" "$(get "$SJ" /notes)"
refute "  but not for guests"              "js/home/track.js" "$(curl -s "$BASE/library")"
check "the cards are plain links first"    'class="tile tile--link" href="/lessons"' "$(get "$SJ" /dashboard)"

echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
