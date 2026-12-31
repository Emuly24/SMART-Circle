#!/usr/bin/env bash
# End-to-end test of the lesson player's data and "Ask about this": chapters (from the recording and typed), captions,
# questions on a moment of a lesson or a part of notes, sending twice, where a student stopped, the tutor's page of
# questions, and the honesty rule and subject limits on all of it.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-ask.sh
# Uses Form 2 Biology, students +26599830000x, schools, lessons and notes "E2E Ask ...".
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
field() { php -r '$j=json_decode(stream_get_contents(STDIN),true); echo $j[$argv[1]] ?? "";' "$1"; }
key() { php -r '$h=bin2hex(random_bytes(16)); echo implode("-", [substr($h,0,8), substr($h,8,4), "7".substr($h,13,3), "a".substr($h,17,3), substr($h,20)]);'; }
json() { local jar=$1 url=$2 body=$3 T; T=$(curl -s -b "$jar" -c "$jar" "$BASE/session/token" | field token); curl -s -w '\n%{http_code}' -b "$jar" -c "$jar" -H "X-CSRF-Token: $T" -H 'Content-Type: application/json' -H 'Accept: application/json' -d "$body" "$BASE$url"; }
wipe() {
    sql "DELETE FROM lessons WHERE title LIKE 'E2E Ask %'; DELETE FROM notes WHERE title LIKE 'E2E Ask %'"
    sql "DELETE FROM users WHERE phone LIKE '+26599830000%'; DELETE FROM schools WHERE name LIKE 'E2E Ask %'"
}
trap 'wipe; rm -rf "$WORK"' EXIT

sql "DELETE FROM login_attempts"; wipe
sql "INSERT INTO schools (name, district) VALUES ('E2E Ask Taught', 'Salima'), ('E2E Ask Untaught', 'Chitipa')"
TAUGHT=$(sql "SELECT id FROM schools WHERE name='E2E Ask Taught'"); UNTAUGHT=$(sql "SELECT id FROM schools WHERE name='E2E Ask Untaught'")
TOPIC=$(sql "SELECT id FROM topics WHERE form=2 AND subject='biology' AND parent_id IS NULL ORDER BY sort_order LIMIT 1")
sql "INSERT INTO topic_coverage (school_id, topic_id, status, source) VALUES ($TAUGHT, $TOPIC, 'covered', 'tutor')"
HASH=$(php -r 'echo password_hash("comm-pass-1", PASSWORD_DEFAULT);')
student() {
    sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', '$2', '$1', 'female', '$HASH')"
    sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 2, 'general', $3, NOW(), NOW() FROM users WHERE phone='$1'"
}
student +265998300001 "Alinafe Ask" "$TAUGHT"
student +265998300002 "Chisomo Ask" "$UNTAUGHT"
A=$(sql "SELECT id FROM users WHERE phone='+265998300001'"); TID=$(sql "SELECT id FROM users WHERE phone='+265999123456'")
for n in 3:biology 4:physics; do
    sql "INSERT INTO users (role, full_name, phone, password_hash) VALUES ('team', 'Helper ${n#*:}', '+26599830000${n%:*}', '$HASH')"
    sql "INSERT INTO team_profiles (user_id, subjects, status, agreement_version, agreed_at) SELECT id, '${n#*:}', 'active', '2026-11', NOW() FROM users WHERE phone='+26599830000${n%:*}'"
done
TJ="$WORK/t.txt"; AJ="$WORK/a.txt"; CJ="$WORK/c.txt"; BJ="$WORK/b.txt"; PJ="$WORK/p.txt"
login "$TJ" 0999123456 correct-horse-1; login "$AJ" 0998300001 comm-pass-1; login "$CJ" 0998300002 comm-pass-1; login "$BJ" 0998300003 comm-pass-1; login "$PJ" 0998300004 comm-pass-1

echo "Chapters come with the recording"
sql "INSERT INTO notes (title, form, subject, topic_id, status, created_by) VALUES ('E2E Ask Leaves', 2, 'biology', $TOPIC, 'published', $TID)"
N=$(sql "SELECT id FROM notes WHERE title='E2E Ask Leaves'")
sql "INSERT INTO note_blocks (note_id, type, sort_order, body) VALUES ($N, 'text', 1, '## Leaves\n\nLeaves are green.'), ($N, 'text', 2, '## Roots\n\nRoots take in water.')"
K1=$(sql "SELECT id FROM note_blocks WHERE note_id=$N ORDER BY sort_order LIMIT 1"); K2=$(sql "SELECT id FROM note_blocks WHERE note_id=$N ORDER BY sort_order DESC LIMIT 1")
php -r '$h = json_encode(["version"=>2,"durationMs"=>300000,"events"=>[],"chapters"=>[["t"=>0,"title"=>"Leaves","note"=>(int)$argv[2],"block"=>(int)$argv[3]],["t"=>125400,"title"=>"Roots <b>","note"=>(int)$argv[2],"block"=>(int)$argv[4]],["t"=>"x"]]]);
  file_put_contents($argv[1], "SCL1" . pack("V", strlen($h)) . $h . str_repeat("x", 3000));' "$WORK/l.scl" "$N" "$K1" "$K2"
UP=$(json "$TJ" /studio/uploads "{\"client_key\":\"e2e-ask\",\"title\":\"E2E Ask Photosynthesis\",\"size\":$(stat -c %s "$WORK/l.scl"),\"sha256\":\"$(sha256sum "$WORK/l.scl" | cut -d' ' -f1)\"}" | head -1 | field upload_id)
T=$(curl -s -b "$TJ" "$BASE/session/token" | field token)
curl -s -o /dev/null -b "$TJ" -H "X-CSRF-Token: $T" -H 'Content-Type: application/octet-stream' --data-binary "@$WORK/l.scl" "$BASE/studio/uploads/$UP/chunk?offset=0"
L=$(json "$TJ" "/studio/uploads/$UP/finish" '{}' | head -1 | field lesson_id)
check "saved with the lesson"               "0 Leaves $K1,125400 Roots <b> $K2" "$(sql "SELECT GROUP_CONCAT(at_ms, ' ', title, ' ', note_block_id ORDER BY at_ms) FROM lesson_chapters WHERE lesson_id=$L")"
sql "UPDATE lessons SET topic_id=$TOPIC, form=2, subject='biology', status='published', published_at=NOW() WHERE id=$L"
LP="/lessons/$L"; NP="/notes/$N"
P=$(curl -s -b "$AJ" "$BASE$LP")
check "the page gives them to the player"   "&quot;title&quot;:&quot;Roots" "$P"
refute "  escaped"                           "Roots <b>" "$P"
check "  who is speaking"                   'id="speaker"' "$P"
check "  the ask dialog"                    'id="ask-dialog"' "$P"
check "notes lead to the moment"            "$LP#t=125" "$(curl -s -b "$AJ" "$BASE$NP")"

echo "Editing chapters and captions"
E="/studio/lessons/$L"
check "shown as text"                       "2:05 Roots" "$(curl -s -b "$TJ" "$BASE$E")"
check "saved"                               "303" "$(post "$TJ" "$E" "$E/timeline" --data-urlencode $'chapters=0:00 Leaves\n2:05 What roots do' --data-urlencode $'captions=0:00 Welcome.\n0:06 Look at the leaf.')"
check "  a renamed chapter keeps its notes" "125400 $K2" "$(sql "SELECT at_ms, note_block_id FROM lesson_chapters WHERE title='What roots do'")"
check "  captions reach the player"         "Look at the leaf." "$(curl -s -b "$AJ" "$BASE$LP")"
check "a bad line is explained"             "422" "$(post "$TJ" "$E" "$E/timeline" --data-urlencode "chapters=no time here" --data-urlencode "captions=")"
check "  and what was typed stays"          "no time here" "$(cat "$WORK/last.html")"
printf '1\n00:00:01,000 --> 00:00:03,000\nFrom a file\n' > "$WORK/c.srt"
T=$(token "$TJ" "$BASE$E"); curl -s -o /dev/null -b "$TJ" --form-string "_token=$T" --form-string "chapters=0:00 Leaves" --form-string "captions=" -F "captions_file=@$WORK/c.srt" "$BASE$E/timeline"
check "captions from a file"                "From a file" "$(sql "SELECT captions FROM lessons WHERE id=$L")"
check "students cannot"                     "403" "$(post "$AJ" "$LP" "$E/timeline" --data-urlencode "chapters=0:00 X")"

echo "Asking about a moment"
K=$(key)
Q="{\"place\":\"lesson\",\"id\":$L,\"body\":\"E2E-ASK why green?\",\"time_ms\":125000,\"section\":\"Leaves\",\"quote\":\"Leaves are <i>green</i>.\",\"key\":\"$K\",\"again\":true,\"struggle_type\":\"idea\"}"
R=$(json "$AJ" /ask "$Q")
check "sent"                                "200" "$(tail -1 <<<"$R")"
check "  also as a topic request"           "1" "$(head -1 <<<"$R" | field requested)"
json "$AJ" /ask "$Q" >/dev/null
check "sent twice, stored once"             "1" "$(sql "SELECT COUNT(*) FROM comments WHERE body LIKE 'E2E-ASK why%'")"
P=$(curl -s -b "$AJ" "$BASE$LP")
check "the question carries the quote"      "Leaves are &lt;i&gt;green&lt;/i&gt;." "$P"
check "  and leads to the moment"           'href="#t=125"' "$P"
check "an empty question is refused"        "422" "$(json "$AJ" /ask "{\"place\":\"lesson\",\"id\":$L,\"body\":\" \",\"key\":\"$(key)\"}" | tail -1)"
check "without a form token: refused"       "403" "$(code -b "$AJ" -H 'Content-Type: application/json' -d "$Q" "$BASE/ask")"
check "never on GET"                        "405" "$(code -b "$AJ" "$BASE/ask")"

echo "Asking about a part of the notes"
check "sent"                                "200" "$(json "$AJ" /ask "{\"place\":\"note\",\"id\":$N,\"body\":\"E2E-ASK how do roots drink?\",\"block\":$K2,\"section\":\"Roots\",\"quote\":\"Roots take in water.\",\"key\":\"$(key)\"}" | tail -1)"
P=$(curl -s -b "$AJ" "$BASE$NP")
check "shown under the notes"               "how do roots drink?" "$P"
check "  linked to its part"                "#block-$K2" "$P"

echo "The honesty rule"
check "untaught school: lesson"             "422" "$(json "$CJ" /ask "{\"place\":\"lesson\",\"id\":$L,\"body\":\"E2E-SNEAK\",\"key\":\"$(key)\"}" | tail -1)"
check "  notes"                             "422" "$(json "$CJ" /ask "{\"place\":\"note\",\"id\":$N,\"body\":\"E2E-SNEAK\",\"key\":\"$(key)\"}" | tail -1)"
check "  progress"                          "422" "$(json "$CJ" "$LP/progress" '{"position":5000,"furthest":5000}' | tail -1)"
check "  nothing stored"                    "0" "$(sql "SELECT COUNT(*) FROM comments WHERE body='E2E-SNEAK'")"
refute "  the page tells nothing"           "how do roots drink?" "$(curl -s -b "$CJ" "$BASE$NP")"

echo "Where a student stopped"
json "$AJ" "$LP/progress" '{"position":90000,"furthest":100000}' >/dev/null
check "remembered"                          "90000 100000 0" "$(sql "SELECT position_ms, watched_ms, completed_at IS NOT NULL FROM lesson_views WHERE lesson_id=$L AND user_id=$A")"
check "offered next time"                   'data-resume="90000"' "$(curl -s -b "$AJ" "$BASE$LP")"
json "$AJ" "$LP/progress" '{"position":1000,"furthest":999999999}' >/dev/null
check "the end counts as watched"           "1000 300000 1" "$(sql "SELECT position_ms, watched_ms, completed_at IS NOT NULL FROM lesson_views WHERE lesson_id=$L AND user_id=$A")"
json "$AJ" "$LP/progress" '{"position":2000,"furthest":2000}' >/dev/null
check "  and stays so"                      "300000 1" "$(sql "SELECT watched_ms, completed_at IS NOT NULL FROM lesson_views WHERE lesson_id=$L AND user_id=$A")"

echo "The tutor's page of questions"
P=$(curl -s -b "$TJ" "$BASE/studio/asked")
check "both questions wait"                 "how do roots drink?" "$P"
check "  with the quote"                    "Leaves are &lt;i&gt;green&lt;/i&gt;." "$P"
check "  and the moment"                    "$LP#t=125" "$P"
REQ=$(sql "SELECT MAX(id) FROM topic_requests WHERE topic_id=$TOPIC")
check "shown with the topic request"        "E2E-ASK why green?" "$(curl -s -b "$TJ" "$BASE/studio/requests/$REQ")"
QID=$(sql "SELECT id FROM comments WHERE body LIKE 'E2E-ASK why%'")
check "answering"                           "303" "$(post "$TJ" /studio/asked "/studio/asked/$QID" --data-urlencode "body=E2E-ANSWER chlorophyll")"
check "  reaches the student"               "E2E-ANSWER chlorophyll" "$(curl -s -b "$AJ" "$BASE$LP")"
refute "  and leaves the waiting list"      "E2E-ASK why green?" "$(curl -s -b "$TJ" "$BASE/studio/asked")"
check "  but not the full one"              "E2E-ASK why green?" "$(curl -s -b "$TJ" "$BASE/studio/asked?all=1")"
check "students cannot open it"             "403" "$(code -b "$AJ" "$BASE/studio/asked")"
P=$(curl -s -b "$BJ" "$BASE/studio/asked")
check "a biology team tutor sees them"      "how do roots drink?" "$P"
refute "a physics team tutor does not"      "how do roots drink?" "$(curl -s -b "$PJ" "$BASE/studio/asked")"
NID=$(sql "SELECT id FROM comments WHERE body LIKE 'E2E-ASK how do%'")
post "$PJ" /studio/asked "/studio/asked/$NID" --data-urlencode "body=E2E-WRONG subject" >/dev/null
check "  nor can answer"                    "0" "$(sql "SELECT COUNT(*) FROM comments WHERE body LIKE 'E2E-WRONG%'")"
post "$BJ" /studio/asked "/studio/asked/$NID" --data-urlencode "body=E2E-ROOT hairs" >/dev/null
check "the biology tutor's answer is there" "E2E-ROOT hairs" "$(curl -s -b "$AJ" "$BASE$NP")"

echo; echo "Ask: $PASS passed, $FAIL failed"
[[ $FAIL -eq 0 ]]
