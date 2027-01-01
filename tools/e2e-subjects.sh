#!/usr/bin/env bash
# End-to-end test: Agriculture beside the other subjects, and topic lists that show only the chosen form and subject.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-subjects.sh
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
sql() { $MYSQL -N -e "$1"; }
get() { curl -s -b "$1" -c "$1" "$BASE$2"; }
post() { local jar=$1 from=$2 act=$3; shift 3; local t; t=$(get "$jar" "$from" | grep -oE 'name="_token" value="[^"]+"' | head -1 | sed -E 's/.*value="//;s/"//'); curl -s -o "$WORK/last.html" -w '%{http_code}' -b "$jar" -c "$jar" --data-urlencode "_token=$t" "$@" "$BASE$act"; }
topic() { sql "SELECT id FROM topics WHERE form=$1 AND subject='$2' AND parent_id IS NULL ORDER BY sort_order LIMIT 1"; }

sql "DELETE FROM login_attempts"
TJ="$WORK/t.txt"; post "$TJ" /login /login -d phone=0999123456 -d password=correct-horse-1 >/dev/null

echo "Agriculture"
check "on the home page"                     "badge--agriculture" "$(get "$TJ" /)"
check "in the application form"              'name="subjects_taken[]" value="agriculture"' "$(curl -s "$BASE/apply")"
for F in 1 2 3 4; do check "Form $F has draft topics" "8" "$(sql "SELECT COUNT(*) FROM topics WHERE form=$F AND subject='agriculture' AND parent_id IS NULL")"; done
check "in the topic pages"                   "Soil fertility" "$(get "$TJ" "/studio/topics?form=2&subject=agriculture")"
AG=$(topic 1 agriculture); BIO=$(topic 1 biology); CH=$(topic 3 chemistry)
check "notes can be written for it"          "303" "$(post "$TJ" /studio/notes/new /studio/notes -d kind=notes --data-urlencode "title=E2E Farm tools" -d form=1 -d subject=agriculture -d topic_id=$AG)"
NOTE=$(sql "SELECT id FROM notes WHERE title='E2E Farm tools'")

echo "Topic lists show only the chosen form and subject"
ONLY="$(get "$TJ" "/topic-options?form=1&subject=agriculture")"
check "the list for a choice"                "Farm tools and equipment" "$ONLY"
refute "  no other subject"                  "$(sql "SELECT title FROM topics WHERE id=$BIO")" "$ONLY"
refute "  no other form"                     "Soil chemistry" "$ONLY"
refute "  main topics only, when asked"      " › " "$(get "$TJ" "/topic-options?form=1&subject=agriculture&main=1")"
check "an unknown subject has none"          '"topics":[]' "$(get "$TJ" "/topic-options?form=1&subject=magic")"
check "not for visitors"                     "303" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/topic-options?form=1&subject=biology")"
has() { get "$TJ" "$1" | grep -c "<option value=\"$2\"" || true; }
check "notes page: its own topic"            "1" "$(has "/studio/notes/$NOTE" "$AG")"
check "  not another subject's"              "0" "$(has "/studio/notes/$NOTE" "$BIO")"
check "new notes: not another form's"        "0" "$(has /studio/notes/new "$CH")"
check "new question: not another form's"     "0" "$(has "/studio/questions/new?form=1&subject=biology" "$CH")"
check "community page: not another form's"   "0" "$(has /studio/community "$CH")"
check "the server refuses a wrong topic (notes)" "422" "$(post "$TJ" /studio/notes/new /studio/notes -d kind=notes --data-urlencode "title=E2E Wrong" -d form=1 -d subject=agriculture -d topic_id=$BIO)"
check "  and then shows the right list"      "<option value=\"$AG\"" "$(cat "$WORK/last.html")"
check "the server refuses a wrong topic (questions)" "same form and subject" "$(post "$TJ" "/studio/questions/new?form=1&subject=biology" /studio/questions -d form=1 -d subject=biology -d topic_id=$CH -d type=short_text --data-urlencode "prompt=E2E What is soil?" -d marks=2 >/dev/null; cat "$WORK/last.html")"

echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
