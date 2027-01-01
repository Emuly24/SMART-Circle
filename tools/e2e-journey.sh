#!/usr/bin/env bash
# End-to-end test of "I think something is wrong here", My journey, the kind words above the grades and the question boxes.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-journey.sh
# Uses Form 2 Biology, people +26599840000x, schools, lessons, notes and assessments "E2E Way ...".
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="_token" value="[^"]+"' | head -1 | sed -E 's/.*value="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
login() { local T; T=$(token "$1" "$BASE/login"); curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$T" --data-urlencode "phone=$2" --data-urlencode "password=$3" "$BASE/login"; }
post() { local jar=$1 page=$2 action=$3 T; shift 3; T=$(token "$jar" "$BASE$page"); curl -s -o "$WORK/last.html" -w '%{http_code}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }
wipe() {
    sql "DELETE FROM lessons WHERE title LIKE 'E2E Way %'; DELETE FROM notes WHERE title LIKE 'E2E Way %'; DELETE FROM assessments WHERE title LIKE 'E2E Way %'"
    sql "DELETE FROM users WHERE phone LIKE '+26599840000%'; DELETE FROM applications WHERE phone LIKE '+26599840000%'; DELETE FROM schools WHERE name LIKE 'E2E Way %'"
}
trap 'wipe; rm -rf "$WORK"' EXIT

sql "DELETE FROM login_attempts"; wipe
sql "INSERT INTO schools (name, district) VALUES ('E2E Way Taught', 'Salima'), ('E2E Way Untaught', 'Chitipa')"
TAUGHT=$(sql "SELECT id FROM schools WHERE name='E2E Way Taught'"); UNTAUGHT=$(sql "SELECT id FROM schools WHERE name='E2E Way Untaught'")
TOPIC=$(sql "SELECT id FROM topics WHERE form=2 AND subject='biology' AND parent_id IS NULL ORDER BY sort_order LIMIT 1")
TID=$(sql "SELECT id FROM users WHERE phone='+265999123456'")
sql "INSERT INTO topic_coverage (school_id, topic_id, status, source) VALUES ($TAUGHT, $TOPIC, 'covered', 'tutor')"
HASH=$(php -r 'echo password_hash("comm-pass-1", PASSWORD_DEFAULT);')
student() {
    sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', '$2', '$1', 'female', '$HASH')"
    sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 2, 'general', $3, NOW(), NOW() FROM users WHERE phone='$1'"
}
student +265998400001 "Alinafe Way" "$TAUGHT"; student +265998400002 "Chisomo Way" "$UNTAUGHT"; student +265998400005 "Dalitso Way" "$TAUGHT"
for n in 3:biology 4:physics; do
    sql "INSERT INTO users (role, full_name, phone, password_hash) VALUES ('team', 'Helper ${n#*:}', '+26599840000${n%:*}', '$HASH')"
    sql "INSERT INTO team_profiles (user_id, subjects, status, agreement_version, agreed_at) SELECT id, '${n#*:}', 'active', '2026-11', NOW() FROM users WHERE phone='+26599840000${n%:*}'"
done
A=$(sql "SELECT id FROM users WHERE phone='+265998400001'"); B=$(sql "SELECT id FROM users WHERE phone='+265998400003'")
sql "INSERT INTO lessons (title, form, subject, topic_id, status, published_at, created_by, duration_ms, sha256) VALUES ('E2E Way Leaves', 2, 'biology', $TOPIC, 'published', NOW(), $B, 300000, REPEAT('0', 64))"
sql "INSERT INTO notes (title, form, subject, topic_id, status, created_by) VALUES ('E2E Way Roots', 2, 'biology', $TOPIC, 'published', $TID)"
L=$(sql "SELECT id FROM lessons WHERE title='E2E Way Leaves'"); N=$(sql "SELECT id FROM notes WHERE title='E2E Way Roots'")
sql "INSERT INTO note_blocks (note_id, type, sort_order, body) VALUES ($N, 'text', 1, 'Roots drink.')"
TJ="$WORK/t.txt"; AJ="$WORK/a.txt"; CJ="$WORK/c.txt"; BJ="$WORK/b.txt"; PJ="$WORK/p.txt"; DJ="$WORK/d.txt"
login "$TJ" 0999123456 correct-horse-1; login "$AJ" 0998400001 comm-pass-1; login "$CJ" 0998400002 comm-pass-1; login "$BJ" 0998400003 comm-pass-1; login "$PJ" 0998400004 comm-pass-1; login "$DJ" 0998400005 comm-pass-1
LP="/lessons/$L"; NP="/notes/$N"

echo "Question boxes"
P=$(curl -s -b "$AJ" "$BASE$LP")
check "no question is too small"            "No question is too small" "$P"
check "  an empty box invites"              "Where did you have to stop and think" "$P"
check "the lesson has the form"             "I think something is wrong here" "$P"
check "  the notes too"                     "I think something is wrong here" "$(curl -s -b "$AJ" "$BASE$NP")"

echo "Something is wrong here"
check "too short"                           "303" "$(post "$AJ" "$LP" "$LP/corrections" --data-urlencode "body=bad <b>" --data-urlencode "time=2:05")"
P=$(curl -s -b "$AJ" "$BASE$LP")
check "  explained beside the field"        "Please say in a few words what looks wrong" "$P"
check "  what was typed stays"              "bad &lt;b&gt;</textarea>" "$P"
check "  with the minute"                   'value="2:05"' "$P"
refute "  only once"                        "bad &lt;b&gt;" "$(curl -s -b "$AJ" "$BASE$LP")"
post "$AJ" "$LP" "$LP/corrections" --data-urlencode "body=E2E-WAY the leaf is green, not <i>red</i>" --data-urlencode "time=2:05" >/dev/null
check "sent with the moment"                "open 125000" "$(sql "SELECT status, lesson_time_ms FROM content_corrections WHERE user_id=$A AND target_type='lesson'")"
check "  the student sees it is being checked" "We are checking it" "$(curl -s -b "$AJ" "$BASE$LP")"
refute "  classmates do not see it"         "E2E-WAY the leaf" "$(curl -s -b "$DJ" "$BASE$LP")"
post "$AJ" "$NP" "$NP/corrections" --data-urlencode "body=E2E-WAY roots do not drink, they take in" >/dev/null
check "the one who made the lesson is told" "Something may be wrong: E2E Way Leaves" "$(curl -s -b "$BJ" "$BASE/notifications")"
check "  and the tutor"                     "Something may be wrong: E2E Way Roots" "$(curl -s -b "$TJ" "$BASE/notifications")"
post "$CJ" "$NP" "$NP/corrections" --data-urlencode "body=E2E-SNEAK from an untaught school" >/dev/null
post "$CJ" /topics "$LP/corrections" --data-urlencode "body=E2E-SNEAK from an untaught school" >/dev/null
check "the honesty rule holds"              "0" "$(sql "SELECT COUNT(*) FROM content_corrections WHERE body LIKE 'E2E-SNEAK%'")"
check "no form token: refused"              "403" "$(code -b "$AJ" -d "body=E2E-SNEAK without a token" "$BASE$LP/corrections")"

echo "Answering"
C1=$(sql "SELECT id FROM content_corrections WHERE user_id=$A AND target_type='lesson'"); C2=$(sql "SELECT id FROM content_corrections WHERE user_id=$A AND target_type='note'")
check "students cannot open the list"       "403" "$(code -b "$AJ" "$BASE/studio/corrections")"
P=$(curl -s -b "$BJ" "$BASE/studio/corrections")
check "the biology tutor sees it"           "green, not &lt;i&gt;red&lt;/i&gt;" "$P"
check "  with the moment"                   "at 2:05" "$P"
refute "the physics tutor does not"         "E2E-WAY" "$(curl -s -b "$PJ" "$BASE/studio/corrections")"
check "  nor can answer"                    "422" "$(post "$PJ" /messages "/studio/corrections/$C1" --data-urlencode decision=fixed --data-urlencode "reply=E2E sneaky answer")"
check "an answer needs words"               "422" "$(post "$BJ" /studio/corrections "/studio/corrections/$C1" --data-urlencode decision=fixed --data-urlencode "reply=ok")"
check "  and a decision"                    "Choose whether" "$(post "$BJ" /studio/corrections "/studio/corrections/$C1" --data-urlencode "reply=Leaves are green." >/dev/null; cat "$WORK/last.html")"
check "the student was right"               "303" "$(post "$BJ" /studio/corrections "/studio/corrections/$C1" --data-urlencode decision=fixed --data-urlencode "reply=E2E leaves are green <because> of chlorophyll.")"
post "$TJ" /studio/corrections "/studio/corrections/$C2" --data-urlencode decision=kept --data-urlencode "reply=E2E drink is a picture here; take in is the exact word." >/dev/null
check "answered once"                       "already been answered" "$(post "$TJ" /studio/corrections "/studio/corrections/$C1" --data-urlencode decision=kept --data-urlencode "reply=A second answer" >/dev/null; cat "$WORK/last.html")"
P=$(curl -s -b "$AJ" "$BASE/notifications")
check "the student is thanked"              "You were right. Thank you for looking closely!" "$P"
check "  and told when it stays"            "We looked again at what you wrote" "$P"
P=$(curl -s -b "$DJ" "$BASE$LP")
check "classmates see what was put right"   "At 2:05. E2E leaves are green &lt;because&gt;" "$P"
refute "  but not who saw it"               "Alinafe" "$P"
refute "  what stayed is private"           "drink is a picture" "$(curl -s -b "$DJ" "$BASE$NP")"
check "  the student reads it there"        "drink is a picture" "$(curl -s -b "$AJ" "$BASE$NP")"
check "nothing waits any more"              "0" "$(sql "SELECT COUNT(*) FROM content_corrections WHERE status='open' AND user_id=$A")"
sql "INSERT INTO content_corrections (target_type, target_id, user_id, body, status) SELECT 'note', $N, $A, 'filler text', 'kept' FROM topics LIMIT 10"
post "$AJ" "$NP" "$NP/corrections" --data-urlencode "body=E2E-WAY one too many today" >/dev/null
check "ten a day"                           "0" "$(sql "SELECT COUNT(*) FROM content_corrections WHERE body LIKE '%one too many%'")"

echo "My journey"
J=$(curl -s -b "$DJ" "$BASE/journey")
check "a new student is welcome"            "There is no hurry" "$J"
refute "  no PHP warnings"                  "Warning</b>" "$J"
sql "INSERT INTO applications (intake_id, reference, full_name, gender, form, track, phone, motivation, struggling_topics, guardian_name, guardian_phone, quiz_finished_at, user_id) SELECT id, 'E2E-WAY-1', 'Alinafe Way', 'female', 2, 'general', '+265998400001', 'E2E I want to <b>understand</b>.', 'E2E osmosis', 'G', '+265998400009', NOW(), $A FROM intakes ORDER BY id DESC LIMIT 1"
AP=$(sql "SELECT id FROM applications WHERE reference='E2E-WAY-1'"); sql "UPDATE student_profiles SET application_id=$AP WHERE user_id=$A"
Q=$(sql "SELECT GROUP_CONCAT(id) FROM (SELECT id FROM entry_quiz_questions WHERE subject='biology' ORDER BY id LIMIT 2) q")
sql "INSERT INTO entry_quiz_answers (application_id, question_id, chosen, is_correct, position) VALUES ($AP, ${Q%,*}, 'a', 0, 1), ($AP, ${Q#*,}, 'b', 0, 2)"
work() { # title kind score released
    sql "INSERT INTO assessments (kind, title, form, subject, status, results_at) VALUES ('$2', 'E2E Way $1', 2, 'biology', 'published', $4)"
    sql "INSERT INTO submissions (assessment_id, user_id, submitted_at, status, score, max_score, marked_at) SELECT id, $A, NOW(), 'marked', $3, 10, NOW() FROM assessments WHERE title='E2E Way $1'"
}
work one weekly_check 10 NULL; work two weekly_check 7 NULL; work secret test 0 NULL
J=$(curl -s -b "$AJ" "$BASE/journey")
check "their own words"                     "E2E I want to &lt;b&gt;understand&lt;/b&gt;." "$J"
check "  what was hard then"                "E2E osmosis" "$J"
check "where they started"                  "fb--not_yet" "$(grep -A1 'journey-subjects__then' <<<"$J")"
check "  where they are now"                "fb--got_it" "$(grep 'journey-subjects__now' <<<"$J")"
check "the next step"                       "E2E Way two" "$J"
check "the road"                            "You got everything in a piece of work: E2E Way one" "$J"
check "  a mistake they found"              "it was put right because of you" "$J"
refute "marks not released stay secret"     "E2E Way secret" "$J"
refute "no percentages"                     "%" "$(sed -n '/<h1>My journey/,/<\/section>/p' <<<"$J" | sed 's/<[^>]*>//g')"
check "for students only"                   "403" "$(code -b "$TJ" "$BASE/journey")"
check "on the dashboard"                    'href="/journey"' "$(curl -s -b "$AJ" "$BASE/dashboard")"

echo "Above the grades"
G=$(curl -s -b "$AJ" "$BASE/grades")
check "kind words"                          "It does not say who you are" "$G"
check "the next step comes first"           "next step E2E Way two Your grades" "$(grep -oE 'next step|E2E Way two|Your grades<' <<<"$G" | tr -d '<' | tr '\n' ' ')"
refute "  nothing that is not released"     "E2E Way secret" "$G"

echo; echo "Journey: $PASS passed, $FAIL failed"
[[ $FAIL -eq 0 ]]
