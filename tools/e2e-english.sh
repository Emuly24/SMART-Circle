#!/usr/bin/env bash
# End-to-end test of the English section: word lists, search, guides, the files for the playground (and the edge flag),
# corrections by the tutor and team tutors of English, entries that are held back, and the progress a student saves.
# The playground itself runs in the browser; its questions are tested in tests/js/english.test.mjs.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client; see tools/e2e-all.sh.
# Uses people +26599870000x.
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"; FEATURES="${FEATURES:-default}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="(_token|csrf-token)" (value|content)="[^"]+"' | head -1 | sed -E 's/.*(value|content)="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
login() { local T; T=$(token "$1" "$BASE/login"); curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$T" --data-urlencode "phone=$2" --data-urlencode "password=$3" "$BASE/login"; }
post() { local jar=$1 page=$2 action=$3 T; shift 3; T=$(token "$jar" "$BASE$page"); curl -s -o "$WORK/last.html" -w '%{http_code} %{redirect_url}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }
json() { local T; T=$(token "$1" "$BASE/dashboard"); curl -s -w '\n%{http_code}' -b "$1" -c "$1" -H "X-CSRF-Token: $T" -H 'Content-Type: application/json' --data-binary "$3" "$BASE$2"; }

sql "DELETE FROM login_attempts"
HASH=$(php -r 'echo password_hash("student-pass-1", PASSWORD_DEFAULT);')
sql "INSERT INTO schools (name, district) VALUES ('E2E English Hill', 'Zomba')"
sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', 'Esnart Words', '+265998700001', 'female', '$HASH'), ('team', 'Eva English', '+265998700002', 'female', '$HASH'), ('team', 'Phil Physics', '+265998700003', 'male', '$HASH')"
sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 1, 'general', (SELECT id FROM schools WHERE name='E2E English Hill'), NOW(), NOW() FROM users WHERE phone='+265998700001'"
sql "INSERT INTO team_profiles (user_id, subjects, status, agreement_version, agreed_at) SELECT id, IF(full_name LIKE 'Eva%', 'english', 'physics'), 'active', '2026-11', NOW() FROM users WHERE phone IN ('+265998700002', '+265998700003')"
S="$WORK/s.txt"; E="$WORK/e.txt"; P="$WORK/p.txt"; TJ="$WORK/t.txt"
login "$S" 0998700001 student-pass-1; login "$E" 0998700002 student-pass-1; login "$P" 0998700003 student-pass-1; login "$TJ" 0999123456 correct-horse-1

echo "Reading, without an account"
H=$(curl -s "$BASE/english")
check "every topic"                        'href="/english/question-tags"' "$H"
check "  collocations too"                 'href="/english/collocations"' "$H"
check "  idiom of the day"                 "Idiom of the day" "$H"
check "the library leads here"             'href="/english"' "$(curl -s "$BASE/library")"
for t in prepositions phrasal-verbs idioms collocations confusable-words tenses verb-forms question-tags adjective-order registers; do
    check "$t: words, guide, playground"   "200200200" "$(code "$BASE/english/$t")$(code "$BASE/english/$t/guide")$(code "$BASE/english/$t/practise")"
done
H=$(curl -s "$BASE/english/idioms?s=0")
check "a list to start with"               "a piece of cake" "$H"
check "  with example in bold"             "The test was <strong>a piece of cake</strong>." "$H"
check "a letter"                           "Letter Z" "$(curl -s "$BASE/english/idioms?g=25")"
check "pages"                              "Page 2 of" "$(curl -s "$BASE/english/idioms?page=2")"
check "a page too far: the last one"       "Page 369 of 369" "$(curl -s "$BASE/english/idioms?page=9999")"
H=$(curl -s --get "$BASE/english/verb-forms" --data-urlencode "q=went")
check "search finds a form of a verb"      '<span class="word__term">go</span>' "$H"
check "  past participle"                  ">gone</dd>" "$H"
check "search: nothing"                    "Nothing found" "$(curl -s "$BASE/english/idioms?q=zzzzqq")"
check "search is escaped"                  "&lt;script&gt;" "$(curl -s --get "$BASE/english/idioms" --data-urlencode "q=<script>")"
check "strange filters do no harm"         "200" "$(code "$BASE/english/idioms?g=99&s=abc&page=-1")"
check "no such topic"                      "404" "$(code "$BASE/english/latin")"
check "the guide"                          "Key differentiation" "$(curl -s "$BASE/english/tenses/guide")"

echo "Files for the playground"
H=$(curl -s -D - "$BASE/english/idioms/data/1"); TAG=$(grep -i '^etag:' <<<"$H" | sed -E 's/^[^"]*("[^"]+").*/\1/')
check "100 entries"                        "100" "$(curl -s "$BASE/english/idioms/data/1" | php -r 'echo count(json_decode(stream_get_contents(STDIN), true));')"
check "unchanged: nothing is sent"         "304" "$(code -H "If-None-Match: $TAG" "$BASE/english/idioms/data/1")"
check "  also when a cache weakened it"    "304" "$(code -H "If-None-Match: W/$TAG" "$BASE/english/idioms/data/1")"
if [[ "$FEATURES" == on ]]; then
    check "edge on: shared caches may keep it" "Cache-Control: public" "$H"
    refute "  without anyone's session"    "Set-Cookie" "$H"
else
    check "edge off: asks each time"       "Cache-Control: private, no-cache" "$H"
fi
check "no such file"                       "404404" "$(code "$BASE/english/idioms/data/94")$(code "$BASE/english/idioms/data/x")"
refute "held-back entries are not sent"    '"i":551,' "$(curl -s "$BASE/english/idioms/data/6")"
refute "  nor shown"                       "birthday suit" "$(curl -s "$BASE/english/idioms?q=birthday")"

echo "Corrections"
check "students may not"                   "403" "$(code -b "$S" "$BASE/studio/english")"
check "nor tutors of another subject"      "403403" "$(code -b "$P" "$BASE/studio/english")$(code -b "$P" "$BASE/studio/english/idioms/1")"
check "the tutor sees what waits"          "birthday suit" "$(curl -s -b "$TJ" "$BASE/studio/english")"
refute "visitors see no edit link"         "/studio/english/" "$(curl -s "$BASE/english/idioms")"
check "team tutor of English does"         "/studio/english/idioms/" "$(curl -s -b "$E" "$BASE/english/idioms")"
ID=$(curl -s "$BASE/english/idioms?q=piece+of+cake" | grep -oE 'data-word="[0-9]+"' | head -1 | grep -oE '[0-9]+'); N=$(( (ID - 1) / 100 + 1 )); U="/studio/english/idioms/$ID"
BEFORE=$(curl -s -D - -o /dev/null "$BASE/english/idioms/data/$N" | grep -i '^etag')
check "needs a meaning"                    "422" "$(post "$E" "$U" "$U" --data-urlencode "term=a piece of cake" --data-urlencode "meaning=" --data-urlencode "example=It was **a piece of cake**.")"
check "needs the bold words"               "422" "$(post "$E" "$U" "$U" --data-urlencode "term=a piece of cake" --data-urlencode "meaning=easy" --data-urlencode "example=It was a piece of cake.")"
check "  says how"                         "Put ** before and after" "$(cat "$WORK/last.html")"
check "saved"                              "303" "$(post "$E" "$U" "$U" --data-urlencode "term=a piece of cake" --data-urlencode "meaning=E2E really very easy" --data-urlencode "example=It was **a piece of cake**.")"
check "everyone sees it"                   "E2E really very easy" "$(curl -s "$BASE/english/idioms?q=piece+of+cake")"
check "  the playground too"               "E2E really very easy" "$(curl -s "$BASE/english/idioms/data/$N")"
refute "  devices notice it"               "${BEFORE%$'\r'}" "$(curl -s -D - -o /dev/null "$BASE/english/idioms/data/$N")"
check "  in the tutor's list, with a name" "Eva English" "$(curl -s -b "$TJ" "$BASE/studio/english")"
post "$TJ" "$U" "$U" --data-urlencode action=restore >/dev/null
refute "put back"                          "E2E really" "$(curl -s "$BASE/english/idioms?q=piece+of+cake")"
check "  nothing stays behind"             "0" "$(sql "SELECT COUNT(*) FROM english_fixes")"
post "$TJ" "$U" "$U" --data-urlencode "term=a piece of cake" --data-urlencode "meaning=very easy" --data-urlencode "example=The test was **a piece of cake**." --data-urlencode hide=1 >/dev/null
check "hidden"                             "Nothing found" "$(curl -s "$BASE/english/idioms?q=piece+of+cake")"
T551=$(curl -s -b "$TJ" "$BASE/studio/english/idioms/551" | grep -oE 'name="term" value="[^"]+"' | sed 's/.*value="//;s/"//')
H551=$(curl -s -b "$TJ" "$BASE/studio/english/idioms/551"); X551=$(grep -oE 'name="example"[^>]*>[^<]*' <<<"$H551" | sed 's/.*>//'); M551=$(grep -oE 'name="meaning"[^>]*>[^<]*' <<<"$H551" | sed 's/.*>//')
post "$TJ" "/studio/english/idioms/551" "/studio/english/idioms/551" --data-urlencode "term=$T551" --data-urlencode "meaning=$M551" --data-urlencode "example=$X551" >/dev/null
check "the tutor may show a held one"      '"i":551,' "$(curl -s "$BASE/english/idioms/data/6")"
check "never on GET"                       "1" "$(curl -s -o /dev/null -b "$TJ" "$BASE$U?action=restore"; sql "SELECT hidden FROM english_fixes WHERE entry_id=$ID")"
check "no such entry"                      "404" "$(code -b "$TJ" "$BASE/studio/english/idioms/99999")"

echo "Progress a student chooses to save"
check "saved"                              '{"ok":true}' "$(json "$S" /english/progress '{"topic":"idioms","read":40,"answered":20,"got_it":12,"partly":5}')"
json "$S" /english/progress '{"topic":"idioms","read":25,"answered":10,"got_it":9,"partly":1}' >/dev/null
check "  an older summary changes nothing" "40 20 12 5" "$(sql "SELECT words_read, answered, got_it, partly FROM english_progress")"
json "$S" /english/progress '{"topic":"idioms","read":99999,"answered":30,"got_it":500,"partly":-4}' >/dev/null
check "  impossible numbers are limited"   "9216 30 30 0" "$(sql "SELECT words_read, answered, got_it, partly FROM english_progress")"
check "unknown topic"                      "422" "$(json "$S" /english/progress '{"topic":"latin"}' | tail -1)"
check "not for tutors"                     "403" "$(json "$TJ" /english/progress '{"topic":"idioms"}' | tail -1)"
check "the student sees it"                "30 Got it saved" "$(curl -s -b "$S" "$BASE/english")"
check "the tutor sees it"                  "Idioms: 9216 read" "$(curl -s -b "$TJ" "$BASE/studio/students/$(sql "SELECT id FROM users WHERE phone='+265998700001'")")"
check "the page lets a student save"       '&quot;canSave&quot;:true' "$(curl -s -b "$S" "$BASE/english/idioms/practise")"
check "  not a visitor"                    '&quot;canSave&quot;:false' "$(curl -s "$BASE/english/idioms/practise")"

echo; echo "$PASS passed, $FAIL failed"
[[ $FAIL == 0 ]]
