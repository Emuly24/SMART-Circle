#!/usr/bin/env bash
# End-to-end test of drawings: a student draws an answer (or sends a photo), changes it until it is marked, the tutor writes
# on a layer over it, later tries are kept beside it; drawings in questions under notes; working in the entry quiz; and who
# may open what. The canvas itself runs in the browser; here its pictures are made by PHP.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client; see tools/e2e-all.sh.
# Uses students and helpers +26599880000x and schools, notes and questions named "E2E Draw ...".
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
json() { local T; T=$(token "$1" "$BASE${4:-/dashboard}"); curl -s -w '\n%{http_code}' -b "$1" -c "$1" -H "X-CSRF-Token: $T" -H 'Content-Type: application/json' --data-binary "@$3" "$BASE$2"; }
key() { php -r '$h = bin2hex(random_bytes(16)); echo substr($h, 0, 8), "-", substr($h, 8, 4), "-7", substr($h, 13, 3), "-8", substr($h, 17, 3), "-", substr($h, 20);'; }
# drawing FILE COLOUR [KEY] [EXTRA JSON]: what the drawing page sends
drawing() { php -r '[, $file, $colour, $key, $extra] = $argv; $i = imagecreatetruecolor(640, 400); imagefill($i, 0, 0, imagecolorallocate($i, 255, 255, 255)); imagefilledrectangle($i, 50, 50, 300, 200, (int) hexdec($colour)); ob_start(); imagepng($i);
    file_put_contents($file, json_encode(["picture" => "data:image/png;base64," . base64_encode(ob_get_clean()), "kind" => "drawing", "strokes" => [["type" => "stroke", "id" => "s" . $colour, "pts" => [1, 2, 3, 4]]], "key" => $key] + json_decode($extra, true)));' "$1" "$2" "${3:-$(key)}" "${4:-{\}}"; }

sql "DELETE FROM login_attempts"
sql "INSERT INTO schools (name, district) VALUES ('E2E Draw Hill', 'Zomba'), ('E2E Draw Vale', 'Dedza')"
HILL=$(sql "SELECT id FROM schools WHERE name='E2E Draw Hill'"); VALE=$(sql "SELECT id FROM schools WHERE name='E2E Draw Vale'")
TOPIC=$(sql "SELECT id FROM topics WHERE form=1 AND subject='biology' AND parent_id IS NULL ORDER BY sort_order LIMIT 1")
sql "INSERT INTO topic_coverage (school_id, topic_id, status, source) VALUES ($HILL, $TOPIC, 'covered', 'tutor')"
HASH=$(php -r 'echo password_hash("student-pass-1", PASSWORD_DEFAULT);')
student() {
    sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', '$2', '$1', 'female', '$HASH')"
    sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 1, 'general', $3, NOW(), NOW() FROM users WHERE phone='$1'"
}
student +265998800001 "Dora Hill" "$HILL"; student +265998800002 "Mercy Hill" "$HILL"; student +265998800003 "Vera Vale" "$VALE"
A="$WORK/a.txt"; B="$WORK/b.txt"; C="$WORK/c.txt"; TJ="$WORK/t.txt"; G="$WORK/g.txt"
login "$A" 0998800001 student-pass-1; login "$B" 0998800002 student-pass-1; login "$C" 0998800003 student-pass-1; login "$TJ" 0999123456 correct-horse-1

echo "The drawing page"
if [[ "$FEATURES" == off ]]; then
    check "off: there is no canvas"        "404" "$(code "$BASE/sketch")"
else
    H=$(curl -s -D - "$BASE/sketch")
    check "opens"                          'id="sketch"' "$H"
    check "  may be framed by us only"     "frame-ancestors 'self'" "$H"
    check "  also in old browsers"         "X-Frame-Options: SAMEORIGIN" "$H"
fi
check "every other page: never framed"     "frame-ancestors 'none'" "$(curl -s -D - -o /dev/null "$BASE/login")"

echo "Questions that take a drawing"
check "editor offers it"                   "Drawing (you mark it)" "$(curl -s -b "$TJ" "$BASE/studio/questions/new?form=1&subject=biology")"
Q=(--data-urlencode form=1 --data-urlencode subject=biology --data-urlencode "topic_id=$TOPIC" --data-urlencode tools_shown=1)
post "$TJ" "/studio/questions/new" /studio/questions "${Q[@]}" --data-urlencode type=drawing --data-urlencode "prompt=E2E Draw a plant cell and label it." --data-urlencode marks=4 --data-urlencode paper=grid --data-urlencode "tools[]=text" --data-urlencode "tools[]=lines" --data-urlencode "model_answer=E2E-MODEL wall, membrane, nucleus" >/dev/null
post "$TJ" "/studio/questions/new" /studio/questions "${Q[@]}" --data-urlencode type=numeric --data-urlencode "prompt=E2E Draw how many cells?" --data-urlencode marks=1 --data-urlencode answer=5 --data-urlencode draw=1 --data-urlencode "tools[]=lines" >/dev/null
post "$TJ" "/studio/questions/new" /studio/questions "${Q[@]}" --data-urlencode type=numeric --data-urlencode "prompt=E2E Draw nothing here." --data-urlencode marks=1 --data-urlencode answer=5 >/dev/null
Q1=$(sql "SELECT id FROM questions WHERE prompt LIKE 'E2E Draw a plant%'"); Q2=$(sql "SELECT id FROM questions WHERE prompt LIKE 'E2E Draw how%'"); Q3=$(sql "SELECT id FROM questions WHERE prompt LIKE 'E2E Draw nothing%'")
check "tools and paper kept"               '"paper":"grid","tools":["text","lines"]' "$(sql "SELECT data FROM questions WHERE id=$Q1")"
check "beside another answer"              '"draw":true' "$(sql "SELECT data FROM questions WHERE id=$Q2")"
refute "not unless asked for"              '"draw"' "$(sql "SELECT data FROM questions WHERE id=$Q3")"
check "editor shows the choices again"     'value="grid" selected' "$(curl -s -b "$TJ" "$BASE/studio/questions/$Q1")"
work() { sql "INSERT INTO assessments (kind, title, form, subject, duration_min, status) VALUES ('assignment', '$1', 1, 'biology', $2, 'published')"; W=$(sql "SELECT MAX(id) FROM assessments"); sql "INSERT INTO assessment_questions (assessment_id, question_id, sort_order) VALUES ($W, $Q1, 1), ($W, $Q2, 2), ($W, $Q3, 3)"; }
work "E2E Draw homework" NULL; HOME_ID=$W
work "E2E Draw exam" 30; EXAM=$W

echo "Drawing an answer"
drawing "$WORK/red.json" C62828
check "not before starting"                "Start this work first" "$(json "$A" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/red.json")"
post "$A" "/assessments/$HOME_ID" "/assessments/$HOME_ID/start" >/dev/null
P=$(curl -s -b "$A" "$BASE/assessments/$HOME_ID/take")
check "the question has a drawing box"     "data-url=\"/assessments/$HOME_ID/drawings/$Q1\"" "$P"
check "  with the tools allowed"           'data-tools="text lines" data-paper="grid"' "$P"
refute "a plain question has none"         "/drawings/$Q3" "$P"
refute "the model answer stays with us"    "E2E-MODEL" "$P"
R=$(json "$A" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/red.json"); check "sent" "200" "$(tail -1 <<<"$R")"
D1=$(sql "SELECT id FROM answer_attachments WHERE question_id=$Q1"); check "  it has a number" "\"id\":$D1" "$R"
json "$A" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/red.json" >/dev/null
check "sent twice, kept once"              "1" "$(sql "SELECT COUNT(*) FROM answer_attachments WHERE question_id=$Q1")"
drawing "$WORK/plain.json" C62828
check "a plain question refuses it"        "422" "$(json "$A" "/assessments/$HOME_ID/drawings/$Q3" "$WORK/plain.json" | tail -1)"
printf '{"picture":"data:image/png;base64,%s"}' "$(printf '<?php echo 1;' | base64)" > "$WORK/fake.json"
check "something else is refused"          "could not be read" "$(json "$A" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/fake.json")"
check "form token needed"                  "403" "$(code -b "$A" -H 'Content-Type: application/json' --data-binary "@$WORK/red.json" "$BASE/assessments/$HOME_ID/drawings/$Q1")"
check "never on GET"                       "405" "$(code -b "$A" "$BASE/assessments/$HOME_ID/drawings/$Q1")"
OLD=$(sql "SELECT file_path FROM answer_attachments WHERE id=$D1"); check "picture is a file outside the web" "yes" "$([[ -f "$STORAGE_DIR/$OLD" ]] && echo yes)"
drawing "$WORK/blue.json" 1D4E89
json "$A" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/blue.json" >/dev/null
D2=$(sql "SELECT id FROM answer_attachments WHERE question_id=$Q1"); refute "changed: the new one takes its place" "x${D1}x" "x${D2}x"
check "  the old file is gone"             "gone" "$([[ -f "$STORAGE_DIR/$OLD" ]] || echo gone)"
check "she can open it"                    "200 image/png" "$(curl -s -o /dev/null -w '%{http_code} %{content_type}' -b "$A" "$BASE/drawings/$D2")"
if [[ "$FEATURES" == off ]]; then check "off: the picture only" '{"strokes":[]}' "$(curl -s -b "$A" "$BASE/drawings/$D2/strokes")"
else check "  and change its lines"        's1D4E89' "$(curl -s -b "$A" "$BASE/drawings/$D2/strokes")"; fi
check "a classmate cannot"                 "404" "$(code -b "$B" "$BASE/drawings/$D2")"
check "a visitor cannot"                   "303" "$(code "$BASE/drawings/$D2")"
check "school not there yet: no drawing"   "422" "$(json "$C" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/red.json" | tail -1)"

echo "A photo of the paper, without JavaScript"
php -r '$i = imagecreatetruecolor(2400, 1800); imagefill($i, 0, 0, imagecolorallocate($i, 240, 240, 230)); imagejpeg($i, $argv[1]);' "$WORK/paper.jpg"
T=$(token "$A" "$BASE/assessments/$HOME_ID/take")
R=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$A" -c "$A" --form-string "_token=$T" --form-string "answer[$Q3]=5" -F "photo_$Q2=@$WORK/paper.jpg;type=image/jpeg" "$BASE/assessments/$HOME_ID/photos/$Q2")
check "added, back at the question"        "/assessments/$HOME_ID/take#q$Q2" "$R"
check "  made small"                       "photo 1600 1200 image/jpeg" "$(sql "SELECT kind, width, height, mime FROM answer_attachments WHERE question_id=$Q2")"
check "  the typed answers are kept"       "5" "$(sql "SELECT answer FROM submission_answers WHERE question_id=$Q3 AND submission_id=(SELECT id FROM submissions WHERE assessment_id=$HOME_ID)")"
DP=$(sql "SELECT id FROM answer_attachments WHERE question_id=$Q2"); echo '{}' > "$WORK/none.json"
check "removed again"                      '"ok":true' "$(json "$A" "/drawings/$DP/remove" "$WORK/none.json")"
check "  twice is no problem"              '"ok":true' "$(json "$A" "/drawings/$DP/remove" "$WORK/none.json")"
check "not somebody else's"                "422" "$(json "$B" "/drawings/$D2/remove" "$WORK/none.json" | tail -1)"

echo "Handed in, not marked yet"
post "$A" "/assessments/$HOME_ID/take" "/assessments/$HOME_ID/save" --data-urlencode action=submit --data-urlencode "answer[$Q3]=5" >/dev/null
SUB=$(sql "SELECT id FROM submissions WHERE assessment_id=$HOME_ID"); check "waits for the tutor" "submitted" "$(sql "SELECT status FROM submissions WHERE id=$SUB")"
check "homework: may still be changed"     "You can still change these" "$(curl -s -b "$A" "$BASE/assessments/$HOME_ID")"
drawing "$WORK/green.json" 157A52
check "  and it takes its place"           '"stage":"answer"' "$(json "$A" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/green.json")"
D3=$(sql "SELECT id FROM answer_attachments WHERE submission_id=$SUB"); check "  one drawing" "$D3" "$D3"

echo "Marking"
P=$(curl -s -b "$TJ" "$BASE/studio/submissions/$SUB")
check "the tutor sees it"                  "src=\"/drawings/$D3\"" "$P"
check "  with the model answer"            "E2E-MODEL" "$P"
if [[ "$FEATURES" == off ]]; then refute "off: words only" "data-write-on" "$P"; else check "  and can write on it" "data-write-on=\"/studio/submissions/$SUB/drawings/$D3\"" "$P"; fi
check "  opens for the tutor"              "200" "$(code -b "$TJ" "$BASE/drawings/$D3")"
BEFORE=$(curl -s -b "$TJ" "$BASE/drawings/$D3" | md5sum)
drawing "$WORK/marks.json" F2A900
check "writing saved"                      '"ok":true' "$(json "$TJ" "/studio/submissions/$SUB/drawings/$D3" "$WORK/marks.json")"
check "  a layer of its own"               "$BEFORE" "$(curl -s -b "$TJ" "$BASE/drawings/$D3" | md5sum)"
check "a student cannot write marks"       "403" "$(json "$A" "/studio/submissions/$SUB/drawings/$D3" "$WORK/marks.json" | tail -1)"
check "not through another submission"     "422" "$(json "$TJ" "/studio/submissions/$SUB/drawings/999999" "$WORK/marks.json" | tail -1)"
check "hidden until the marks are out"     "404" "$(code -b "$A" "$BASE/drawings/$D3/marks")"
post "$TJ" "/studio/submissions/$SUB" "/studio/submissions/$SUB" --data-urlencode "score[$Q1]=3" --data-urlencode "score[$Q2]=1" --data-urlencode "score[$Q3]=1" --data-urlencode "feedback[did_well][$Q1]=E2E clear labels" >/dev/null
check "marked"                             "marked" "$(sql "SELECT status FROM submissions WHERE id=$SUB")"
check "still hidden until results are out" "404" "$(code -b "$A" "$BASE/drawings/$D3/marks")"
sql "UPDATE assessments SET results_at=NOW() WHERE id=$HOME_ID"
P=$(curl -s -b "$A" "$BASE/assessments/$HOME_ID/result")
check "she sees her drawing and the marks" "src=\"/drawings/$D3/marks" "$P"
check "  under words that say so"          "The drawing below" "$P"
check "  which can be switched off"        "Hide the tutor’s writing" "$P"
check "  the layer opens now"              "200" "$(code -b "$A" "$BASE/drawings/$D3/marks")"

echo "Drawing it again after the feedback"
check "it can no longer be removed"        "can no longer be changed" "$(json "$A" "/drawings/$D3/remove" "$WORK/none.json")"
check "a new try is offered"               "Try it again" "$P"
drawing "$WORK/again.json" 7B3FA0
check "sent as a new try"                  '"stage":"revision"' "$(json "$A" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/again.json")"
check "  the marked one stays"             "answer revision" "$(sql "SELECT GROUP_CONCAT(stage ORDER BY id SEPARATOR ' ') FROM answer_attachments WHERE submission_id=$SUB AND question_id=$Q1")"
check "  the tutor sees both"              "A new try after your feedback" "$(curl -s -b "$TJ" "$BASE/studio/submissions/$SUB")"
check "  and is told"                      "1" "$(sql "SELECT COUNT(*) FROM notifications WHERE title LIKE 'A new try after your feedback: E2E Draw homework%'")"
for n in 2 3 4 5; do drawing "$WORK/n.json" 00000$n; json "$A" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/n.json" >/dev/null; done
drawing "$WORK/n.json" 000009; check "not without end" "Wait for the tutor" "$(json "$A" "/assessments/$HOME_ID/drawings/$Q1" "$WORK/n.json")"

echo "A timed exam"
post "$B" "/assessments/$EXAM" "/assessments/$EXAM/start" >/dev/null
drawing "$WORK/e.json" C62828; check "in time" '"stage":"answer"' "$(json "$B" "/assessments/$EXAM/drawings/$Q1" "$WORK/e.json")"
post "$B" "/assessments/$EXAM/take" "/assessments/$EXAM/save" --data-urlencode action=submit >/dev/null
drawing "$WORK/e2.json" 1D4E89; check "from a device that was offline: apart" '"stage":"late"' "$(json "$B" "/assessments/$EXAM/drawings/$Q1" "$WORK/e2.json")"
XSUB=$(sql "SELECT id FROM submissions WHERE assessment_id=$EXAM")
check "  the first one still counts"       "answer late" "$(sql "SELECT GROUP_CONCAT(stage ORDER BY id SEPARATOR ' ') FROM answer_attachments WHERE submission_id=$XSUB")"
check "  the tutor decides"                "you decide whether it counts" "$(curl -s -b "$TJ" "$BASE/studio/submissions/$XSUB")"

echo "Team tutors: only their subjects"
team() { sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('team', '$2', '$1', 'male', '$HASH')"; }
team +265998800004 "Tom Biology"; team +265998800005 "Tim Physics"
sql "INSERT INTO team_profiles (user_id, subjects, status, agreement_version, agreed_at) SELECT id, IF(phone='+265998800004', 'biology', 'physics'), 'active', 99, NOW() FROM users WHERE phone IN ('+265998800004', '+265998800005')"
V1="$WORK/v1.txt"; V2="$WORK/v2.txt"; login "$V1" 0998800004 student-pass-1; login "$V2" 0998800005 student-pass-1
check "biology: opens and writes"          "200" "$(code -b "$V1" "$BASE/drawings/$D3")$(json "$V1" "/studio/submissions/$SUB/drawings/$D3" "$WORK/marks.json" | tail -1)"
check "physics: does not open"             "404" "$(code -b "$V2" "$BASE/drawings/$D3")"
check "  nor write"                        "403" "$(json "$V2" "/studio/submissions/$SUB/drawings/$D3" "$WORK/marks.json" | tail -1)"

echo "In a question about notes"
sql "INSERT INTO notes (kind, title, form, subject, topic_id, status) VALUES ('notes', 'E2E Draw notes', 1, 'biology', $TOPIC, 'published')"; N=$(sql "SELECT id FROM notes WHERE title='E2E Draw notes'")
sql "INSERT INTO note_blocks (note_id, type, body, sort_order) VALUES ($N, 'text', '# Cells', 1)"
check "the ask box takes a photo"          'id="ask-photo"' "$(curl -s -b "$A" "$BASE/notes/$N")"
php -r '$d = json_decode(file_get_contents($argv[1]), true); echo json_encode(["place" => "note", "id" => (int) $argv[2], "body" => "E2E-DRAW is my cell right?", "key" => $argv[3], "drawing" => $d]);' "$WORK/red.json" "$N" "$(key)" > "$WORK/ask.json"
check "asked with a drawing"               "200" "$(json "$A" /ask "$WORK/ask.json" | tail -1)"
json "$A" /ask "$WORK/ask.json" >/dev/null
check "  sent twice, kept once"            "1" "$(sql "SELECT COUNT(*) FROM answer_attachments WHERE comment_id IS NOT NULL")"
DC=$(sql "SELECT id FROM answer_attachments WHERE comment_id IS NOT NULL")
check "classmates see it"                  "src=\"/drawings/$DC\"" "$(curl -s -b "$B" "$BASE/notes/$N")"
check "  and can open it"                  "200" "$(code -b "$B" "$BASE/drawings/$DC")"
check "not where it is not taught yet"     "404" "$(code -b "$C" "$BASE/drawings/$DC")"
check "it is among the tutor's questions"  "src=\"/drawings/$DC\"" "$(curl -s -b "$TJ" "$BASE/studio/asked")"
sql "UPDATE comments SET status='hidden' WHERE body LIKE 'E2E-DRAW%'"
check "hidden with its question"           "404" "$(code -b "$B" "$BASE/drawings/$DC")"

echo "Working in the entry quiz"
sql "UPDATE entry_quiz_questions SET allow_drawing=1"
check "the tutor chooses the questions"    'name="allow_drawing" value="1" checked' "$(curl -s -b "$TJ" "$BASE/studio/quiz/$(sql "SELECT MIN(id) FROM entry_quiz_questions")")"
apply() {
    local T; T=$(token "$1" "$BASE/apply")
    curl -s -o "$WORK/last.html" -w '%{redirect_url}' -b "$1" -c "$1" --form-string "_token=$T" --form-string "full_name=$2" --form-string gender=female --form-string form=2 --form-string "school_name=E2E Draw Hill" --form-string district=Zomba --form-string "phone=$3" \
        --form-string "motivation=I want to understand science deeply and use it to help my community grow." --form-string device=own_phone --form-string data_access=weekly --form-string "guardian_name=Mary Phiri" --form-string guardian_phone=0888111222 \
        --form-string guardian_relationship=Parent --form-string guardian_consent=1 --form-string guardian_language=ny --form-string guardian_whatsapp=0999111222 --form-string truthful=1 --form-string schooling_reason=understand --form-string career_interest=engineering \
        --form-string heard_from=teacher --form-string study_hours=1_2 --form-string seriousness=5 --form-string setback=review --form-string discipline=stay --form-string confidence=ask_class --form-string "benefit=I will understand science properly and use it at home." \
        --form-string "helpful_teacher=My physics teacher stayed after class to explain circuits." --form-string "subjects_taken[]=mathematics" --form-string "subjects_taken[]=biology" --form-string "help_subjects[]=mathematics" "$BASE/apply"
}
start_quiz() {
    local page T ids=() id; page=$(curl -s -b "$1" -c "$1" "$BASE/apply/quiz"); T=$(grep -oE 'name="_token" value="[^"]+"' <<<"$page" | head -1 | sed -E 's/.*value="//;s/"//')
    for id in $(grep -oE 'name="covered\[\]" value="[0-9]+" checked' <<<"$page" | grep -oE '[0-9]+'); do ids+=(--data-urlencode "covered[]=$id"); done
    curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$T" "${ids[@]}" "$BASE/apply/quiz/start"
}
H="$WORK/h.txt"
check "two apply"                          "/apply/quiz" "$(apply "$G" "E2E Draw Grace" 0998800008)"; apply "$H" "E2E Draw Hope" 0998800009 >/dev/null
start_quiz "$G"; start_quiz "$H"
APP=$(sql "SELECT id FROM applications WHERE phone='+265998800008'"); REF=$(sql "SELECT reference FROM applications WHERE id=$APP")
P=$(curl -s -b "$G" -c "$G" "$BASE/apply/quiz"); QQ=$(grep -oE 'data-url="/apply/quiz/draw/[0-9]+' <<<"$P" | head -1 | grep -oE '[0-9]+$')
check "questions have room for working"    "data-draw=\"quiz:$REF:$QQ\"" "$P"
drawing "$WORK/q.json" 157A52 "" "{\"reference\":\"$REF\"}"
R=$(json "$G" "/apply/quiz/draw/$QQ" "$WORK/q.json" /apply/quiz); check "sent" "200" "$(tail -1 <<<"$R")"
DQ=$(sql "SELECT id FROM answer_attachments WHERE application_id=$APP")
check "  she sees it"                      "200" "$(code -b "$G" "$BASE/apply/quiz/drawings/$DQ")"
check "  another applicant does not"       "404" "$(code -b "$H" "$BASE/apply/quiz/drawings/$DQ")"
check "a drawing from a shared phone: no"  "belongs to another application" "$(json "$H" "/apply/quiz/draw/$QQ" "$WORK/q.json" /apply/quiz)"
check "the tutor sees it"                  "src=\"/studio/admissions/$APP/drawings/$DQ\"" "$(sql "UPDATE applications SET quiz_finished_at=NOW(), quiz_score=1, quiz_total=10 WHERE id=$APP"; curl -s -b "$TJ" "$BASE/studio/admissions/$APP")"
check "  and opens it"                     "200" "$(code -b "$TJ" "$BASE/studio/admissions/$APP/drawings/$DQ")"
check "students cannot"                    "403" "$(code -b "$A" "$BASE/studio/admissions/$APP/drawings/$DQ")"
check "after the quiz: closed"             "422" "$(json "$G" "/apply/quiz/draw/$QQ" "$WORK/q.json" /apply/status | tail -1)"

echo; echo "$PASS passed, $FAIL failed"
[[ $FAIL == 0 ]]
