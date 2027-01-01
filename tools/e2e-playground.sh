#!/usr/bin/env bash
# End-to-end test of the practice library and the playground: drafts, writing and publishing by tutors, the honesty rule,
# what visitors see, parts that wait for notes or a lesson, and the progress a student saves.
# Marking and the made-up questions run in the browser; tests/js/practice.test.mjs tests them.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client; see tools/e2e-all.sh.
# Uses people +26599880000x.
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
sql "INSERT INTO schools (name, district) VALUES ('E2E Practice School', 'Zomba')"
SCHOOL=$(sql "SELECT id FROM schools WHERE name='E2E Practice School'")
sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', 'Prisca Tries', '+265998800001', 'female', '$HASH'), ('team', 'Petros Physics', '+265998800002', 'male', '$HASH'), ('student', 'Henry Humanities', '+265998800003', 'male', '$HASH')"
sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, IF(full_name LIKE 'Henry%', 3, 1), IF(full_name LIKE 'Henry%', 'humanities', 'general'), $SCHOOL, NOW(), NOW() FROM users WHERE phone IN ('+265998800001', '+265998800003')"
sql "INSERT INTO team_profiles (user_id, subjects, status, agreement_version, agreed_at) SELECT id, 'physics', 'active', '2026-11', NOW() FROM users WHERE phone='+265998800002'"
S="$WORK/s.txt"; P="$WORK/p.txt"; H3="$WORK/h.txt"; TJ="$WORK/t.txt"
login "$S" 0998800001 student-pass-1; login "$P" 0998800002 student-pass-1; login "$H3" 0998800003 student-pass-1; login "$TJ" 0999123456 correct-horse-1
topic() { sql "SELECT id FROM topics WHERE form=$1 AND subject='$2' AND title='$3' AND parent_id IS NULL"; }
DENSITY=$(topic 1 physics Density); LIGHT=$(topic 1 physics Light); FORCES=$(topic 1 physics Forces); CELLS=$(topic 1 biology Cells); SOUND=$(topic 3 physics Sound)
sql "INSERT INTO lessons (title, form, subject, topic_id, status, sha256, duration_ms, size_bytes) VALUES ('E2E Push and pull', 1, 'physics', $FORCES, 'published', REPEAT('a', 64), 60000, 1000)"
LESSON=$(sql "SELECT id FROM lessons WHERE title='E2E Push and pull'")
ST="/studio/playground"

echo "Drafts"
check "nothing for visitors at first"      "nothing to practise here yet" "$(curl -s "$BASE/playground")"
check "  not even for the tutor"           "404" "$(code -b "$TJ" "$BASE/playground/$DENSITY")"
L=$(curl -s -b "$TJ" "$BASE$ST?form=1&subject=physics")
check "a draft for each topic"             "9 topics have a draft written for you" "$L"
check "in the editor"                      "A stone has a mass of 60 g" "$(curl -s -b "$TJ" "$BASE$ST/$DENSITY")"
check "publish those that were ticked"     "303" "$(post "$TJ" "$ST?form=1&subject=physics" "$ST/drafts" -d form=1 -d subject=physics -d "topics[]=$DENSITY" -d "topics[]=$LIGHT")"
check "  only those"                       "2" "$(sql "SELECT COUNT(*) FROM practice_pages WHERE live IS NOT NULL")"
post "$TJ" "$ST?form=1&subject=physics" "$ST/drafts" -d form=1 -d subject=physics -d "topics[]=$CELLS" >/dev/null
check "  not one of another subject"       "0" "$(sql "SELECT COUNT(*) FROM practice_pages WHERE topic_id=$CELLS")"

echo "The honesty rule"
H=$(curl -s -w '%{http_code}' -b "$S" "$BASE/playground/$DENSITY")
check "closed until the school taught it"  "403" "${H: -3}"
check "  says why"                         "opens when your school has taught the topic" "$H"
refute "  nothing of it is sent"           "60 g" "$H"
check "  nor for mixed practice"           "403" "$(code -b "$S" "$BASE/playground/$DENSITY/items")"
check "  nor saved"                        "422" "$(json "$S" /playground/progress "{\"topic\":$DENSITY,\"answered\":5,\"got_it\":5}" | tail -1)"
check "  the list shows a lock"            "practice-row--locked" "$(curl -s -b "$S" "$BASE/playground?subject=physics")"
refute "  no link on the topic's page"     "Practise this topic" "$(curl -s -b "$S" "$BASE/topics/$DENSITY")"
sql "INSERT INTO topic_coverage (school_id, topic_id, status) VALUES ($SCHOOL, $DENSITY, 'covered')"
H=$(curl -s -b "$S" "$BASE/playground/$DENSITY")
check "taught: it opens"                   "60 g" "$H"
check "  simple words, hints, sample"      "Show me a sample" "$H"
check "  the practical"                    "The density of a stone" "$H"
check "  can be saved for offline"         'practice/play.js' "$H"
check "  link on the topic's page"         "Practise this topic" "$(curl -s -b "$S" "$BASE/topics/$DENSITY")"
check "  Light stays closed"               "403" "$(code -b "$S" "$BASE/playground/$LIGHT")"
if [[ "$FEATURES" == off ]]; then
    check "flag off: no made-up questions" '&quot;drill&quot;:&quot;&quot;' "$H"
    refute "  and none are promised"       "new ones each time" "$(curl -s -b "$S" "$BASE/playground?subject=physics")"
else
    check "made-up questions like it"      '&quot;drill&quot;:&quot;density&quot;' "$H"
    check "  the list says so"             "new ones each time" "$(curl -s -b "$S" "$BASE/playground?subject=physics")"
fi
check "the practical tab"                  "The density of a stone" "$(curl -s -b "$S" "$BASE/playground?subject=physics&show=practical")"
post "$TJ" "$ST/$SOUND" "$ST/$SOUND" --data-urlencode "body=Q: What is 2 + 2? [1]
A: 4" -d do=publish >/dev/null
check "a subject outside the track"        "404" "$(code -b "$H3" "$BASE/playground/$SOUND")"

echo "Visitors"
check "not public: not there"              "404404" "$(code "$BASE/playground/$DENSITY")$(code "$BASE/playground/$DENSITY/items")"
post "$TJ" "$ST/$DENSITY" "$ST/$DENSITY" -d do=public >/dev/null
check "public: no account needed"          "60 g" "$(curl -s "$BASE/playground/$DENSITY")"
check "  nothing to save for a visitor"    'data-can-save="0"' "$(curl -s "$BASE/playground/$DENSITY")"
check "  a student in Form 3 humanities does not get it" "404" "$(code -b "$H3" "$BASE/playground/$DENSITY")"
refute "  the list holds only public ones" "/playground/$LIGHT" "$(curl -s "$BASE/playground?subject=physics")"
post "$TJ" "$ST/$DENSITY" "$ST/$DENSITY" -d do=private >/dev/null
check "private again"                      "404" "$(code "$BASE/playground/$DENSITY")"

echo "Writing"
check "students may not"                   "403403" "$(code -b "$S" "$BASE$ST")$(code -b "$S" "$BASE$ST/$FORCES")"
check "visitors neither"                   "302" "$(code "$BASE$ST" | sed 's/303/302/')"
check "a team tutor: own subject"          "200" "$(code -b "$P" "$BASE$ST/$FORCES")"
check "  not another one"                  "403403" "$(code -b "$P" "$BASE$ST/$CELLS")$(post "$P" /dashboard "$ST/$CELLS" -d do=publish -d "body=Q: x [1]" | cut -c1-3)"
check "  nor its drafts"                   "403" "$(post "$P" /dashboard "$ST/drafts" -d form=1 -d subject=biology -d "topics[]=$CELLS" | cut -c1-3)"
check "  nor in the list"                  "0" "$(curl -s -b "$P" "$BASE$ST?subject=biology" | grep -c 'value="biology"' || true)"
post "$P" "$ST/$FORCES" "$ST/$FORCES" --data-urlencode "body=Q: Which is a force? [1]
a) a push
b) a colour" -d do=publish >/dev/null
check "mistakes stop publishing"           "404" "$(code -b "$TJ" "$BASE/playground/$FORCES")"
H=$(curl -s -b "$P" "$BASE$ST/$FORCES")
check "  with the line"                    "Line 1" "$H"
check "  the text is kept"                 "b) a colour" "$H"
post "$P" "$ST/$FORCES" "$ST/$FORCES" --data-urlencode "body=Q: <script>alert(1)</script> Which is a force? [1]
a) a push
b) a colour
A: a

## After the lesson
Lesson: $LESSON
Q: E2E later question [1]
A: 7" -d do=publish >/dev/null
H=$(curl -s -b "$TJ" "$BASE/playground/$FORCES")
check "published"                          "Which is a force?" "$H"
refute "  escaped"                         "<script>alert(1)" "$H"
sql "INSERT INTO topic_coverage (school_id, topic_id, status) VALUES ($SCHOOL, $FORCES, 'covered')"
check "a part waits for its lesson"        "data-waits" "$(curl -s -b "$S" "$BASE/playground/$FORCES")"
refute "  not for tutors"                  "data-waits" "$H"
sql "INSERT INTO lesson_views (user_id, lesson_id, watched_ms) SELECT id, $LESSON, 55000 FROM users WHERE phone='+265998800001'"
refute "  nor after it was watched"        "data-waits" "$(curl -s -b "$S" "$BASE/playground/$FORCES")"
post "$P" "$ST/$FORCES" "$ST/$FORCES" --data-urlencode "body=Q: E2E newer text [1]
A: 7" -d do=save >/dev/null
refute "a saved draft is not live"         "E2E newer" "$(curl -s -b "$S" "$BASE/playground/$FORCES")"
check "  the studio says so"               "Changes not published" "$(curl -s -b "$P" "$BASE$ST?form=1&subject=physics")"
check "preview saves nothing"              "200" "$(post "$P" "$ST/$FORCES" "$ST/$FORCES" --data-urlencode "body=Q: E2E only a look [1]
A: 7" -d do=preview)"
check "  shows it"                         "E2E only a look" "$(cat "$WORK/last.html")"
check "  nothing changed"                  "0" "$(sql "SELECT COUNT(*) FROM practice_pages WHERE body LIKE '%only a look%'")"
post "$P" "$ST/$FORCES" "$ST/$FORCES" -d do=unpublish >/dev/null
check "unpublished"                        "404" "$(code -b "$S" "$BASE/playground/$FORCES")"
check "without the form's token"           "403" "$(code -b "$P" -X POST -d do=publish "$BASE$ST/$FORCES")"
check "never on GET"                       "405405" "$(code -b "$S" "$BASE/playground/progress" | sed 's/404/405/')$(code -b "$TJ" "$BASE$ST/drafts" | sed 's/404/405/')"

echo "Progress a student chooses to save"
check "saved"                              '{"ok":true}' "$(json "$S" /playground/progress "{\"topic\":$DENSITY,\"answered\":20,\"got_it\":12,\"partly\":5}")"
json "$S" /playground/progress "{\"topic\":$DENSITY,\"answered\":10,\"got_it\":9,\"partly\":1}" >/dev/null
check "  an older summary changes nothing" "20 12 5" "$(sql "SELECT answered, got_it, partly FROM practice_progress")"
json "$S" /playground/progress "{\"topic\":$DENSITY,\"answered\":30,\"got_it\":500,\"partly\":-4}" >/dev/null
check "  impossible numbers are limited"   "30 30 0" "$(sql "SELECT answered, got_it, partly FROM practice_progress")"
check "not for tutors"                     "403" "$(json "$TJ" /playground/progress "{\"topic\":$DENSITY}" | tail -1)"
check "the student sees it"                "30 Got it saved" "$(curl -s -b "$S" "$BASE/playground?subject=physics")"
check "the tutor sees it"                  "Density" "$(curl -s -b "$TJ" "$BASE/studio/students/$(sql "SELECT id FROM users WHERE phone='+265998800001'")" | grep -A30 'Practice')"

echo; echo "$PASS passed, $FAIL failed"
[[ $FAIL == 0 ]]
