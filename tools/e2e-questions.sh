#!/usr/bin/env bash
# The question bank: sections, adding many questions at once, adding from an exam. Test databases only.
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="_token" value="[^"]+"' | head -1 | sed -E 's/.*value="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
login() { local T; T=$(token "$1" "$BASE/login"); curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$T" --data-urlencode "phone=$2" --data-urlencode "password=$3" "$BASE/login"; }
post() { local jar=$1 page=$2 action=$3 T; shift 3; T=$(token "$jar" "$BASE$page"); curl -s -o "$WORK/last.html" -w '%{http_code} %{redirect_url}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }

sql "DELETE FROM login_attempts"
sql "DELETE FROM users WHERE phone LIKE '+26599710000%'"
sql "DELETE FROM assessments WHERE title LIKE 'E2EQ %'; DELETE FROM questions WHERE prompt LIKE 'E2EQ%'; DELETE FROM question_sections WHERE title LIKE 'E2EQ%'; DELETE FROM schools WHERE name = 'E2EQ School'"
sql "INSERT INTO schools (name, district) VALUES ('E2EQ School', 'Zomba')"
SCHOOL=$(sql "SELECT id FROM schools WHERE name='E2EQ School'")
TOPIC=$(sql "SELECT id FROM topics WHERE form=2 AND subject='physics' AND parent_id IS NULL ORDER BY sort_order LIMIT 1")
sql "INSERT INTO topic_coverage (school_id, topic_id, status, source) VALUES ($SCHOOL, $TOPIC, 'covered', 'tutor')"
HASH=$(php -r 'echo password_hash("student-pass-1", PASSWORD_DEFAULT);')
sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', 'Quest Student', '+265997100001', 'female', '$HASH')"
sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 2, 'general', $SCHOOL, NOW(), NOW() FROM users WHERE phone='+265997100001'"
TJ="$WORK/qt.txt"; SJ="$WORK/qs.txt"; login "$TJ" 0999123456 correct-horse-1; login "$SJ" 0997100001 student-pass-1
Q="form=2&subject=physics"
base=(--data-urlencode form=2 --data-urlencode subject=physics --data-urlencode "topic_id=$TOPIC")
get() { curl -s -b "$TJ" "$BASE$1"; }

echo "One question with a section"
N=$(get "/studio/questions/new?$Q")
check "section fields in the form"         'name="section_instructions"' "$N"
check "new section needs a title"          "Give the section a title" "$(post "$TJ" "/studio/questions/new?$Q" /studio/questions "${base[@]}" --data-urlencode type=short_text --data-urlencode "prompt=E2EQ lost" --data-urlencode marks=1 --data-urlencode section_id=new >/dev/null; cat "$WORK/last.html")"
check "  nothing saved"                    "0" "$(sql "SELECT COUNT(*) FROM questions WHERE prompt='E2EQ lost'")"
R=$(post "$TJ" "/studio/questions/new?$Q" /studio/questions "${base[@]}" --data-urlencode type=short_text --data-urlencode "prompt=E2EQ What is H_2O?" --data-urlencode marks=2 --data-urlencode section_id=new --data-urlencode "section_number=Section A" --data-urlencode "section_title=E2EQ Mechanics" --data-urlencode "section_instructions=Answer **all** questions." --data-urlencode next=1)
SEC=$(sql "SELECT id FROM question_sections WHERE title='E2EQ Mechanics'")
check "Save and add another keeps place"   "type=short_text&topic=$TOPIC&section=$SEC" "$R"
check "  the word Section is not doubled"  "A" "$(sql "SELECT number FROM question_sections WHERE id=$SEC")"
B=$(get "/studio/questions?$Q")
check "bank shows the section"             "Section A: E2EQ Mechanics" "$B"
check "Add another question under it"      "Add another question" "$B"
check "sections follow form and subject"   "E2EQ Mechanics" "$(get "/studio/section-options?$Q")"
refute "  not in another subject"          "E2EQ Mechanics" "$(get "/studio/section-options?form=2&subject=biology")"
check "  a wrong one is refused"           "same form and subject" "$(post "$TJ" "/studio/questions/new?$Q" /studio/questions --data-urlencode form=2 --data-urlencode subject=biology --data-urlencode type=short_text --data-urlencode "prompt=E2EQ wrong" --data-urlencode marks=1 --data-urlencode "section_id=$SEC" >/dev/null; cat "$WORK/last.html")"

echo "A whole section at once"
post "$TJ" /studio/assessments/new /studio/assessments --data-urlencode kind=weekly_check --data-urlencode "title=E2EQ Paper" --data-urlencode form=2 --data-urlencode subject=physics >/dev/null
A=$(sql "SELECT id FROM assessments WHERE title='E2EQ Paper'")
P="/studio/questions/section?$Q&assessment=$A"
check "exam page: always a way to add more" "Add many at once" "$(get "/studio/assessments/$A")"
TEXT='Q: E2EQ speed of 120 km in 1.5 h? [2]
A: 80 km/h

Q: E2EQ which is a vector?
a) mass
b) velocity
A: b
Q: E2EQ why do we wear seat belts?
A: Inertia keeps us moving.'
SEEN=$(php -r 'echo md5($argv[1]);' "$TEXT")
sect=("${base[@]}" --data-urlencode "assessment=$A" --data-urlencode section_id=new --data-urlencode section_number=B --data-urlencode "section_title=E2EQ Motion" --data-urlencode "section_instructions=Take g = 9.8 m/s^2.")
batch() { post "$TJ" "$P" /studio/questions/section "${sect[@]}" "$@"; }
check "preview"                            "200" "$(batch --data-urlencode "questions=$TEXT" --data-urlencode do=preview)"
check "  three questions, four marks"      '3 questions, <span class="js-total">4</span> marks' "$(cat "$WORK/last.html")"
check "  nothing saved yet"                "0" "$(sql "SELECT COUNT(*) FROM questions WHERE prompt LIKE 'E2EQ which%'")"
check "changed text is shown again first"  "Look through them once more" "$(batch --data-urlencode "questions=$TEXT x" --data-urlencode "seen=$SEEN" --data-urlencode do=save >/dev/null; cat "$WORK/last.html")"
BAD='Q: E2EQ good one?
A: 5
Q: E2EQ no answer?'
check "one wrong question stops them all"  "422" "$(batch --data-urlencode "questions=$BAD" --data-urlencode "seen=$(php -r 'echo md5($argv[1]);' "$BAD")" --data-urlencode do=save)"
check "  says which and why"               "after A:" "$(cat "$WORK/last.html")"
check "  nothing saved, no empty section"  "0 0" "$(sql "SELECT (SELECT COUNT(*) FROM questions WHERE prompt LIKE 'E2EQ good%'), (SELECT COUNT(*) FROM question_sections WHERE title='E2EQ Motion')")"
check "save them together"                 "303 $BASE/studio/assessments/$A" "$(batch --data-urlencode "questions=$TEXT" --data-urlencode "seen=$SEEN" --data-urlencode "marks[0]=3" --data-urlencode "marks[1]=1" --data-urlencode "marks[2]=4" --data-urlencode "real[]=2" --data-urlencode do=save)"
check "  with the marks from the preview"  "numeric:3:0 mcq:1:0 short_text:4:1" "$(sql "SELECT GROUP_CONCAT(CONCAT_WS(':', type, marks, is_application) ORDER BY q.id SEPARATOR ' ') FROM questions q JOIN question_sections s ON s.id=q.section_id WHERE s.title='E2EQ Motion'")"
check "  in the exam, in order"            "3" "$(sql "SELECT COUNT(*) FROM assessment_questions WHERE assessment_id=$A")"
check "a whole section from the bank"      "303" "$(post "$TJ" "/studio/assessments/$A" "/studio/assessments/$A/questions" --data-urlencode "section_id=$SEC")"
check "  added"                            "4" "$(sql "SELECT COUNT(*) FROM assessment_questions WHERE assessment_id=$A")"
R=$(post "$TJ" "/studio/questions/new?$Q&assessment=$A" /studio/questions "${base[@]}" --data-urlencode "assessment=$A" --data-urlencode type=short_text --data-urlencode "prompt=E2EQ written from the exam" --data-urlencode marks=1)
check "a new question goes into the exam"  "303 $BASE/studio/assessments/$A" "$R"
check "  added"                            "5" "$(sql "SELECT COUNT(*) FROM assessment_questions WHERE assessment_id=$A")"

echo "What students see"
post "$TJ" "/studio/assessments/$A" "/studio/assessments/$A/publish" >/dev/null
post "$SJ" "/assessments/$A" "/assessments/$A/start" >/dev/null
T=$(curl -s -L -b "$SJ" "$BASE/assessments/$A/take")
check "section heading"                    "Section B: E2EQ Motion" "$T"
check "  with its instructions"            "m/s<sup>2</sup>" "$T"
check "questions look like the notes"      "H<sub>2</sub>O" "$T"
refute "model answers never sent"          "Inertia keeps us moving" "$T"
check "students kept out of sections"      "403" "$(code -b "$SJ" "$BASE/studio/questions/sections/$SEC")"
check "locked once started"                "already started" "$(batch --data-urlencode "questions=$TEXT" --data-urlencode "seen=$SEEN" --data-urlencode do=save >/dev/null; cat "$WORK/last.html")"

echo "Looking after sections"
check "edit a section"                     "Section saved" "$(post "$TJ" "/studio/questions/sections/$SEC" "/studio/questions/sections/$SEC" --data-urlencode section_number=C --data-urlencode "section_title=E2EQ Forces" >/dev/null; get "/studio/questions/sections/$SEC")"
post "$TJ" "/studio/questions/sections/$SEC" "/studio/questions/sections/$SEC/delete" >/dev/null
check "taken away: its questions stay"     "1" "$(sql "SELECT COUNT(*) FROM questions WHERE prompt LIKE 'E2EQ What is%' AND section_id IS NULL")"

echo
echo "Passed: $PASS  Failed: $FAIL"
[[ $FAIL -eq 0 ]]
