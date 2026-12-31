#!/usr/bin/env bash
# End-to-end test of the entry quiz: only covered topics are asked, every quiz differs, encouraging words,
# and the tutor's question list with drafts to approve.
# Needs an INSTALLED server (see e2e-admissions.sh):
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-quiz.sh
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
sql() { $MYSQL -N -e "$1"; }
page() { curl -s -b "$1" -c "$1" "$BASE$2"; }
token() { page "$1" "$2" | grep -oE 'name="_token" value="[^"]+"' | head -1 | sed -E 's/.*value="//;s/"//'; }
# post JAR page-with-form action args...
post() { local j=$1 f=$2 a=$3 T; shift 3; T=$(token "$j" "$f"); curl -s -o "$WORK/last.html" -w '%{http_code} %{redirect_url}' -b "$j" -c "$j" --data-urlencode "_token=$T" "$@" "$BASE$a"; }

sql "DELETE FROM login_attempts"
INTAKE=$(sql "SELECT id FROM intakes ORDER BY id DESC LIMIT 1")
# applicant N form track subjects [phone]: puts an application in and signs JAR a$N in to it.
applicant() {
    local ref="SC-27-QUZ0$1" phone="${5:-+26599130000$1}"
    sql "INSERT INTO applications (intake_id, reference, full_name, gender, form, track, phone, subjects_taken, motivation, guardian_name, guardian_phone) VALUES ($INTAKE, '$ref', 'Quiz Person $1', 'female', $2, '$3', '$phone', '$4', 'x', 'G', '+265888000000')"
    post "$WORK/a$1" /apply/status /apply/status --data-urlencode "reference=$ref" --data-urlencode "phone=$phone" >/dev/null
    sql "SELECT id FROM applications WHERE reference = '$ref'"
}
asked() { sql "SELECT GROUP_CONCAT(question_id ORDER BY question_id) FROM entry_quiz_answers WHERE application_id = $1"; }
topic() { sql "SELECT id FROM topics WHERE form = $1 AND subject = '$2' AND title = '$3' AND parent_id IS NULL"; }

echo "The tutor's questions"
J="$WORK/t"; post "$J" /login /login --data-urlencode phone=0999123456 --data-urlencode password=correct-horse-1 >/dev/null
check "admissions links to them"          "/studio/quiz" "$(page "$J" /studio/admissions)"
P=$(page "$J" "/studio/quiz?level=0&subject=physics")
check "Standard 8 drafts wait"            "Drafts to approve" "$P"
check "  with the right answer shown"     "✓ right" "$P"
check "drafts are never asked"            "0" "$(sql "SELECT COUNT(*) FROM entry_quiz_questions WHERE is_draft = 1 AND is_active = 1")"
ALL=(); for id in $(sql "SELECT id FROM entry_quiz_questions WHERE is_draft = 1"); do ALL+=(--data-urlencode "ids[]=$id"); done
check "approving"                         "303 $BASE/studio/quiz?level=0&subject=physics" "$(post "$J" "/studio/quiz?level=0&subject=physics" /studio/quiz/approve --data-urlencode level=0 --data-urlencode subject=physics "${ALL[@]}")"
check "  puts them in use"                "0" "$(sql "SELECT COUNT(*) FROM entry_quiz_questions WHERE is_draft = 1 OR is_active = 0")"
QF=(--data-urlencode form=2 --data-urlencode subject=physics --data-urlencode "question=Which is faster, 10 m/s or 20 km/h?" --data-urlencode "option_a=10 m/s" --data-urlencode "option_b=20 km/h" --data-urlencode "option_c=They are equal" --data-urlencode correct=a --data-urlencode is_active=1)
check "a new question needs a topic"      "422" "$(post "$J" /studio/quiz/new /studio/quiz "${QF[@]}" --data-urlencode "option_d=10 m/s" --data-urlencode topic_id=0)"
check "  and four different choices"      "Two choices are the same" "$(cat "$WORK/last.html")"
check "  and says why it needs the topic" "only asked when the class has covered it" "$(cat "$WORK/last.html")"
check "  saved when complete"             "303" "$(post "$J" /studio/quiz/new /studio/quiz "${QF[@]}" --data-urlencode "option_d=Nobody can tell" --data-urlencode "topic_id=$(topic 2 physics Motion)")"
NEW=$(sql "SELECT MAX(id) FROM entry_quiz_questions")
check "  deleted while unused"            "303" "$(post "$J" "/studio/quiz/$NEW" "/studio/quiz/$NEW/delete")"
check "    and gone"                      "0" "$(sql "SELECT COUNT(*) FROM entry_quiz_questions WHERE id = $NEW")"

echo "Only what the class has covered"
A1=$(applicant 1 4 science mathematics,physics,chemistry,biology,agriculture,english)
P=$(page "$WORK/a1" /apply/quiz)
check "Form 4: Form 3 topics start ticked" "value=\"$(topic 3 physics Pressure)\" checked" "$P"
check "  first Form 4 topics are offered"  "value=\"$(topic 4 mathematics Matrices)\" >" "$P"
check "  later Form 4 topics are not"      "0" "$(grep -c "value=\"$(topic 4 mathematics Probability)\"" <<<"$P" || true)"
check "reading the page changes nothing"   "NULL" "$(sql "SELECT quiz_started_at FROM applications WHERE id = $A1")"
check "nothing ticked: asked again"        "422" "$(post "$WORK/a1" /apply/quiz /apply/quiz/start)"
check "not on GET"                         "405" "$(curl -s -o /dev/null -w '%{http_code}' -b "$WORK/a1" "$BASE/apply/quiz/start")"
PR=$(topic 3 physics Pressure); GA=$(topic 3 physics 'Gas Laws'); MA=$(topic 4 mathematics Matrices); PB=$(topic 4 mathematics Probability)
check "start with three topics"            "303 $BASE/apply/quiz" "$(post "$WORK/a1" /apply/quiz /apply/quiz/start --data-urlencode "covered[]=$PR" --data-urlencode "covered[]=$GA" --data-urlencode "covered[]=$MA" --data-urlencode "covered[]=$PB")"
check "  asks only those topics"           "$(printf '%s\n' "$PR" "$GA" "$MA" | sort -n | paste -sd,)" "$(sql "SELECT GROUP_CONCAT(DISTINCT q.topic_id ORDER BY q.topic_id) FROM entry_quiz_answers a JOIN entry_quiz_questions q ON q.id = a.question_id WHERE a.application_id = $A1")"
check "  a topic never offered is refused" "0" "$(sql "SELECT COUNT(*) FROM applications WHERE id = $A1 AND JSON_CONTAINS(quiz_covered, '$PB')")"
FIRST=$(asked "$A1"); post "$WORK/a1" /apply/quiz /apply/quiz/start --data-urlencode "covered[]=$PR" >/dev/null
check "starting again keeps the same quiz" "$FIRST" "$(asked "$A1")"

echo "Right answers, encouraging words"
ANS=(); while read -r id c; do ANS+=(--data-urlencode "q$id=$c"); done < <(sql "SELECT q.id, IF(q.subject = 'physics', q.correct, IF(q.correct = 'a', 'b', 'a')) FROM entry_quiz_answers a JOIN entry_quiz_questions q ON q.id = a.question_id WHERE a.application_id = $A1")
OTHER=$(sql "SELECT id FROM entry_quiz_questions WHERE subject = 'english' LIMIT 1")
check "submit"                             "303 $BASE/apply/done" "$(post "$WORK/a1" /apply/quiz /apply/quiz "${ANS[@]}" --data-urlencode "q$OTHER=a")"
D=$(page "$WORK/a1" /apply/done)
check "  physics: Got it"                  "Got it" "$(grep 'Physics' <<<"$D")"
check "  mathematics: Not yet"             "Not yet" "$(grep 'Mathematics' <<<"$D")"
check "  no score, only a starting point"  "starting point" "$D"
check "  marked over the questions asked"  "$(sql "SELECT COUNT(*) FROM entry_quiz_answers WHERE application_id = $A1")" "$(sql "SELECT quiz_total FROM applications WHERE id = $A1")"
R=$(page "$J" "/studio/admissions/$A1")
check "tutor sees what was covered"        "What they say their class has covered" "$R"
check "  and no crosses"                   "0" "$(grep -c '✗' <<<"$R" || true)"
USED=${FIRST%%,*}
post "$J" "/studio/quiz/$USED" "/studio/quiz/$USED/delete" >/dev/null
check "an answered question cannot go"     "1" "$(sql "SELECT COUNT(*) FROM entry_quiz_questions WHERE id = $USED")"

echo "Form 1, nothing covered, never the same quiz twice"
A2=$(applicant 2 1 general mathematics,physics,chemistry,biology,agriculture,english)
P=$(page "$WORK/a2" /apply/quiz)
check "Form 1 is offered Form 1 topics only" "0" "$(grep -c '<h2 class="h3">Form 0' <<<"$P" || true)"
check "nothing covered is a fair answer"   "303" "$(post "$WORK/a2" /apply/quiz /apply/quiz/start --data-urlencode none=1)"
check "  so all of it is Standard 8 work"  "0 12" "$(sql "SELECT CONCAT(MAX(q.form), ' ', COUNT(*)) FROM entry_quiz_answers a JOIN entry_quiz_questions q ON q.id = a.question_id WHERE a.application_id = $A2")"
A3=$(applicant 3 3 humanities mathematics,biology); post "$WORK/a3" /apply/quiz /apply/quiz/start --data-urlencode none=1 >/dev/null
check "Form 3 with nothing: no quiz, no fail" "0 0" "$(sql "SELECT CONCAT(quiz_total, ' ', quiz_finished_at IS NULL) FROM applications WHERE id = $A3")"
check "  the tutor is told"                "no questions yet on what their class has covered" "$(page "$J" "/studio/admissions/$A3")"
SETS=""
for n in 4 5 6 7 8; do
    id=$(applicant $n 1 general mathematics,physics,chemistry,biology,agriculture,english); post "$WORK/a$n" /apply/quiz /apply/quiz/start --data-urlencode none=1 >/dev/null; SETS+="$(asked "$id")"$'\n'
done
check "five applicants, five quizzes"      "5" "$(sort -u <<<"$SETS" | grep -c ,)"
sql "UPDATE applications SET status = 'declined', phone = '+265991300099' WHERE id = $A2"
A9=$(applicant 9 1 general mathematics,physics,chemistry,biology,agriculture,english +265991300099); post "$WORK/a9" /apply/quiz /apply/quiz/start --data-urlencode none=1 >/dev/null
check "applying again: all new questions"  "0" "$(sql "SELECT COUNT(*) FROM entry_quiz_answers a JOIN entry_quiz_answers b ON a.question_id = b.question_id WHERE a.application_id = $A2 AND b.application_id = $A9")"

echo; echo "Passed: $PASS  Failed: $FAIL"; [[ $FAIL -eq 0 ]]
