#!/usr/bin/env bash
# End-to-end test of the ready-made notes (database/notes): the tutor looks at a set with its answers, adds all of
# them with one button, everyone reads text and pictures in the free library, and an admitted student cannot go on
# before every question of the exercise has an answer.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-ready.sh
# Uses Form 4 Biology, students +26599850000x and schools named "E2E Ready ...". Removes the ready-made notes first.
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

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
ALL=$(ls "$ROOT"/database/notes/*.txt | wc -l)
sql "DELETE FROM login_attempts; DELETE FROM users WHERE phone LIKE '+26599850000%'; DELETE FROM notes WHERE ready_key IS NOT NULL; DELETE FROM schools WHERE name LIKE 'E2E Ready%'"
sql "INSERT INTO schools (name, district) VALUES ('E2E Ready Hill', 'Zomba'), ('E2E Ready Vale', 'Dedza')"
HILL=$(sql "SELECT id FROM schools WHERE name='E2E Ready Hill'"); VALE=$(sql "SELECT id FROM schools WHERE name='E2E Ready Vale'")
sql "INSERT INTO topic_coverage (school_id, topic_id, status, source) SELECT $HILL, id, 'covered', 'tutor' FROM topics WHERE form=4 AND subject='biology' AND parent_id IS NULL AND title IN ('Excretion', 'Genetics')"
HASH=$(php -r 'echo password_hash("student-pass-1", PASSWORD_DEFAULT);')
student() {
    sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', '$2', '$1', 'female', '$HASH')"
    sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 4, 'science', $3, NOW(), NOW() FROM users WHERE phone='$1'"
}
student +265998500001 "Rita Hill" "$HILL"; student +265998500002 "Vera Vale" "$VALE"
R1="$WORK/r1.txt"; R2="$WORK/r2.txt"; TJ="$WORK/t.txt"
login "$R1" 0998500001 student-pass-1; login "$R2" 0998500002 student-pass-1; login "$TJ" 0999123456 correct-horse-1
R1ID=$(sql "SELECT id FROM users WHERE phone='+265998500001'")
L=/studio/notes/ready

echo "Looking before adding"
check "students are kept out"              "403" "$(code -b "$R1" "$BASE$L")"
P=$(curl -s -b "$TJ" "$BASE$L")
check "every set is offered"               "Add all $ALL" "$P"
refute "  every topic is in the list"      "Needs the topic" "$P"
P=$(curl -s -b "$TJ" "$BASE$L/4-biology-excretion")
check "a set opens"                        "only for admitted students" "$P"
check "  with its answers"                 'class="ready-answer"' "$P"
check "  and pictures"                     "$L/pictures/nephron" "$P"
check "picture opens"                      "200" "$(code -b "$TJ" "$BASE$L/pictures/nephron")"
check "no way out of the folder"           "403" "$(code -b "$TJ" --path-as-is "$BASE$L/..%2F..%2Fschema")"
check "unknown set"                        "404" "$(code -b "$TJ" "$BASE$L/4-biology-nothing")"
check "nothing public yet"                 "0" "$(sql "SELECT COUNT(*) FROM notes WHERE ready_key IS NOT NULL")"

echo "One button"
check "no token, no change"                "403" "$(code -b "$TJ" -X POST "$BASE$L")"
check "one set"                            "303" "$(post "$TJ" "$L" "$L" --data-urlencode key=4-biology-excretion)"
check "  only that one"                    "1" "$(sql "SELECT COUNT(*) FROM notes WHERE ready_key IS NOT NULL")"
check "  the student hears of it once"     "1" "$(sql "SELECT COUNT(*) FROM notifications WHERE user_id=$R1ID AND type='notes_published'")"
for _ in 1 2 3 4 5 6; do
    [[ "$(sql "SELECT COUNT(*) FROM notes WHERE ready_key IS NOT NULL")" == "$ALL" ]] && break
    post "$TJ" "$L" "$L" >/dev/null
done
check "all sets, no doubles"               "$ALL $ALL $ALL" "$(sql "SELECT COUNT(*), COUNT(DISTINCT ready_key), SUM(status='published' AND in_library=1) FROM notes WHERE ready_key IS NOT NULL")"
check "page says so"                       "All of them are added" "$(curl -s -b "$TJ" "$BASE$L")"
check "every exercise has questions"       "0" "$(sql "SELECT COUNT(*) FROM note_blocks b JOIN notes n ON n.id=b.note_id WHERE n.ready_key IS NOT NULL AND b.type='checkpoint' AND NOT EXISTS (SELECT 1 FROM assessment_questions q WHERE q.assessment_id=b.assessment_id)")"
check "one end exercise in each"           "$ALL" "$(sql "SELECT COUNT(*) FROM note_blocks b JOIN notes n ON n.id=b.note_id WHERE n.ready_key IS NOT NULL AND b.is_final=1")"
NOTE=$(sql "SELECT id FROM notes WHERE ready_key='4-biology-excretion'")

echo "Everyone: text and pictures"
check "in the free library"                "Genetics" "$(curl -s "$BASE/library?form=4&subject=biology")"
P=$(curl -s "$BASE/library/notes/$NOTE")
check "  the whole text"                   "In short" "$P"
check "  pictures"                         "/library/notes/$NOTE/images/" "$P"
refute "  no exercise"                     "Submit and continue" "$P"
refute "  no questions"                    'name="answer[' "$P"
for id in $(sql "SELECT id FROM notes WHERE ready_key IS NOT NULL"); do [[ "$(code "$BASE/library/notes/$id")" == 200 ]] || echo "$id"; done > "$WORK/bad"
check "every set opens with no login"      "0 " "$(wc -l < "$WORK/bad") "
check "printed"                            "200" "$(code "$BASE/library/notes/$NOTE/print")"

echo "Admitted: try, then go on"
check "other school: still closed"         "403" "$(code -b "$R2" "$BASE/notes/$NOTE")"
block() { sql "SELECT b.id, b.assessment_id FROM note_blocks b WHERE b.note_id=$NOTE AND b.type='checkpoint' ORDER BY b.sort_order LIMIT 1 OFFSET $1"; }
parts() { curl -s -b "$R1" "$BASE/notes/$NOTE" | tee "$WORK/page.html" | grep -c 'class="note-prose"' || true; }
read -r B A <<<"$(block 0)"
questions() { sql "SELECT q.id FROM assessment_questions aq JOIN questions q ON q.id=aq.question_id WHERE aq.assessment_id=$1 ORDER BY aq.sort_order"; }
parts >/dev/null
check "the first exercise is there"        "Your turn" "$(cat "$WORK/page.html")"
refute "  the next section is not"         "# In short" "$(cat "$WORK/page.html")"
refute "  nor the summary"                 ">In short<" "$(cat "$WORK/page.html")"
FIRST=$(questions "$A" | head -1)
check "empty: not accepted"                "303 $BASE/notes/$NOTE#q$FIRST" "$(post "$R1" "/notes/$NOTE" "/notes/$NOTE/checkpoint/$B")"
check "  says what is missing"             "still need an answer" "$(curl -s -b "$R1" "$BASE/notes/$NOTE")"
check "  nothing handed in"                "0" "$(sql "SELECT COUNT(*) FROM submissions WHERE assessment_id=$A AND user_id=$R1ID AND status NOT IN ('in_progress')")"
# A try: the first choice, a number, or a word; often wrong, and that is fine.
answers() { local q t; ARGS=(); for q in $(questions "$1"); do t=$(sql "SELECT type FROM questions WHERE id=$q"); case "$t" in mcq) ARGS+=(--data-urlencode "answer[$q]=0");; numeric) ARGS+=(--data-urlencode "answer[$q]=1");; *) ARGS+=(--data-urlencode "answer[$q]=water");; esac; done; }
answers "$A"
check "every question tried: handed in"    "303 $BASE/notes/$NOTE#block-$B" "$(post "$R1" "/notes/$NOTE" "/notes/$NOTE/checkpoint/$B" "${ARGS[@]}")"
parts >/dev/null; P=$(cat "$WORK/page.html")
check "  marked at once"                   "Score: <strong>" "$P"
check "  says why"                         "fb-note--why" "$P"
check "  the next exercise waits"          "Your turn" "$P"
N=$(sql "SELECT COUNT(*) FROM note_blocks WHERE note_id=$NOTE AND type='checkpoint'")
for ((i = 1; i < N; i++)); do
    read -r B A <<<"$(block "$i")"; answers "$A"
    post "$R1" "/notes/$NOTE" "/notes/$NOTE/checkpoint/$B" "${ARGS[@]}" >/dev/null
done
P=$(curl -s -b "$R1" "$BASE/notes/$NOTE")
check "to the end"                         "You have finished these notes" "$P"
check "  end exercise done"                "End exercise done" "$P"

echo "A newer version of a set"
refute "nothing is newer yet"              "to the new version" "$(curl -s -b "$TJ" "$BASE$L")"
sql "UPDATE notes SET ready_version='old00000', title='The short old notes' WHERE id=$NOTE"
TRIED=$(sql "SELECT COUNT(*) FROM submissions WHERE user_id=$R1ID")
check "the tutor is told"                  "to the new version" "$(curl -s -b "$TJ" "$BASE$L")"
check "  also in the set"                  "$L/renew" "$(curl -s -b "$TJ" "$BASE$L/4-biology-excretion")"
check "no token, no change"                "403" "$(code -b "$TJ" -X POST "$BASE$L/renew")"
check "students can not"                   "403" "$(post "$R1" "/notes/$NOTE" "$L/renew")"
check "one button"                         "303" "$(post "$TJ" "$L" "$L/renew")"
check "  the same page, the new text"      "1 published 1" "$(sql "SELECT title<>'The short old notes' AND ready_version<>'old00000', status, in_library FROM notes WHERE id=$NOTE")"
check "  the old text is kept as a draft"  "draft 0" "$(sql "SELECT status, in_library FROM notes WHERE title LIKE 'The short old notes%' AND ready_key IS NULL")"
check "  with every answer students gave"  "$TRIED" "$(sql "SELECT COUNT(*) FROM submissions WHERE user_id=$R1ID")"
check "  the exercises are new"            "Your turn" "$(curl -s -b "$R1" "$BASE/notes/$NOTE")"
refute "  and nothing is left to change"   "to the new version" "$(curl -s -b "$TJ" "$BASE$L")"

echo "Work for marks: a draft of it, as often as the tutor needs one"
K=1-physics-measurements
P=$(curl -s -b "$TJ" "$BASE$L/$K")
check "the set shows its work"             "Practical questions" "$P"
check "  with how to mark it"              "How" "$P"
check "  and not in the notes themselves"  "0" "$(sql "SELECT COUNT(*) FROM notes n JOIN note_blocks b ON b.note_id=n.id WHERE n.ready_key='$K' AND b.body LIKE '%[quiz]%'")"
check "students can not make a draft"      "403" "$(post "$R1" "/notes/$NOTE" "$L/$K/draft" --data-urlencode "work=quiz")"
OUT=$(post "$TJ" "$L/$K" "$L/$K/draft" --data-urlencode "work=quiz"); DQ=${OUT##*/}
check "a draft of the quiz"                "/studio/assessments/" "$OUT"
check "  waits as a draft, marked at once" "draft weekly_check 1 physics" "$(sql "SELECT status, kind, form, subject FROM assessments WHERE id=$DQ")"
check "  every question has the topic"     "14 1" "$(sql "SELECT COUNT(*), COUNT(DISTINCT t.title) FROM assessment_questions aq JOIN questions q ON q.id=aq.question_id JOIN topics t ON t.id=q.topic_id AND t.title='Measurements I' WHERE aq.assessment_id=$DQ")"
check "  the tutor can open it"            "200" "$(code -b "$TJ" "$BASE/studio/assessments/$DQ")"
for w in assignment "practical questions"; do
    OUT=$(post "$TJ" "$L/$K" "$L/$K/draft" --data-urlencode "work=$w")
    check "a draft of the $w"              "draft assignment" "$(sql "SELECT status, kind FROM assessments WHERE id=${OUT##*/}")"
done
check "  some answers are drawn"           "1" "$(sql "SELECT COUNT(*)>0 FROM questions WHERE type='drawing' AND prompt LIKE 'Draw a graph: length of the string%'")"
check "unknown work: refused"              "$L/$K" "$(post "$TJ" "$L/$K" "$L/$K/draft" --data-urlencode "work=exam")"
check "  says so"                          "was not found" "$(curl -s -b "$TJ" "$BASE$L/$K")"
check "no token, no draft"                 "403" "$(code -b "$TJ" -X POST "$BASE$L/$K/draft")"
sql "DELETE FROM assessments WHERE title LIKE '%: Measurements I'"

sql "DELETE FROM users WHERE phone LIKE '+26599850000%'; DELETE FROM notes WHERE ready_key IS NOT NULL OR title LIKE 'The short old notes%'; DELETE FROM schools WHERE name LIKE 'E2E Ready%'"
echo; echo "Passed: $PASS, failed: $FAIL"; [[ "$FAIL" == 0 ]]
