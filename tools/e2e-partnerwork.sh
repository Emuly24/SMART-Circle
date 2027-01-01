#!/usr/bin/env bash
# End-to-end test of a partner teacher's work: suggested changes to the syllabus (accepted by the tutor, with versions),
# asking for a lesson, comments on notes, progress as numbers only, and invitations to present a lesson.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-partnerwork.sh
# Makes its own schools ("E2E Work ..."), teachers and students (phones +26599710000x).
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="(_token|csrf-token)" (value|content)="[^"]+"' | head -1 | sed -E 's/.*(value|content)="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
get() { curl -s -b "$1" "$BASE$2"; }
login() { local T; T=$(token "$1" "$BASE/login"); curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$T" --data-urlencode "phone=$2" --data-urlencode "password=$3" "$BASE/login"; }
post() { local jar=$1 page=$2 action=$3 T; shift 3; T=$(token "$jar" "$BASE$page"); curl -s -o "$WORK/last.html" -w '%{http_code}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }
cleanup() { sql "DELETE FROM notes WHERE title LIKE 'E2E Work %'; DELETE FROM topics WHERE title LIKE 'E2E Work %'; DELETE FROM users WHERE phone LIKE '+26599710000%'; DELETE FROM schools WHERE name LIKE 'E2E Work %'"; }
trap 'cleanup; rm -rf "$WORK"' EXIT
cleanup
sql "DELETE FROM login_attempts"
sql "INSERT INTO schools (name, district) VALUES ('E2E Work Secondary', 'Zomba'), ('E2E Work Other', 'Dedza')"
SCH=$(sql "SELECT id FROM schools WHERE name='E2E Work Secondary'"); OTH=$(sql "SELECT id FROM schools WHERE name='E2E Work Other'")
HASH=$(php -r 'echo password_hash("work-pass-1", PASSWORD_DEFAULT);')
teacher() { sql "INSERT INTO users (role, full_name, phone, password_hash) VALUES ('partner', '$2', '$1', '$HASH'); INSERT INTO partner_profiles (user_id, school_id, subjects, verified_at) SELECT id, $4, '$3', NOW() FROM users WHERE phone='$1'"; }
student() { sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', '$2', '$1', 'female', '$HASH'); INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 2, 'general', $SCH, NOW(), NOW() FROM users WHERE phone='$1'"; }
teacher +265997100001 "Ruth Sokoluku" physics,mathematics "$SCH"
teacher +265997100002 "Peter Colleague" biology "$SCH"
teacher +265997100003 "Agnes Stranger" physics "$OTH"
student +265997100005 "Work Esnart"; student +265997100006 "Work Wongani"
E1=$(sql "SELECT id FROM users WHERE phone='+265997100005'"); W1=$(sql "SELECT id FROM users WHERE phone='+265997100006'")
topic() { sql "SELECT id FROM topics WHERE form=2 AND subject='$1' AND parent_id IS NULL AND is_active=1 ORDER BY sort_order LIMIT 1 OFFSET $2"; }
T1=$(topic physics 0); T2=$(topic physics 1); T3=$(topic physics 2); B1=$(topic biology 0)
TJ="$WORK/t"; PJ="$WORK/p"; CJ="$WORK/c"; OJ="$WORK/o"; EJ="$WORK/e"; WJ="$WORK/w"
login "$TJ" 0999123456 correct-horse-1; login "$PJ" 0997100001 work-pass-1; login "$CJ" 0997100002 work-pass-1; login "$OJ" 0997100003 work-pass-1
login "$EJ" 0997100005 work-pass-1; login "$WJ" 0997100006 work-pass-1


echo "How students are doing"
P=$(get "$PJ" /partner/progress)
check "page opens with their subjects"     "badge--physics" "$P"
refute "  not other subjects"              "badge--biology" "$P"
refute "  no student names"                "Esnart" "$P"
check "students kept out (403)"            "403" "$(code -b "$EJ" "$BASE/partner/progress")"
AS() { sql "INSERT INTO submissions (assessment_id, user_id, status, submitted_at) VALUES ($A, $1, 'marked', NOW()); INSERT INTO submission_answers (submission_id, question_id, manual_score) SELECT id, $Q, $2 FROM submissions WHERE assessment_id=$A AND user_id=$1"; }
sql "INSERT INTO questions (form, subject, type, prompt, marks, data) VALUES (2, 'physics', 'short_text', 'E2E-WORK question', 4, '{}')"; Q=$(sql "SELECT MAX(id) FROM questions WHERE prompt='E2E-WORK question'")
sql "INSERT INTO assessments (title, kind, form, subject, status) VALUES ('E2E Work test', 'assignment', 2, 'physics', 'closed')"; A=$(sql "SELECT MAX(id) FROM assessments WHERE title='E2E Work test'")
sql "INSERT INTO assessment_questions (assessment_id, question_id, sort_order) VALUES ($A, $Q, 1)"
AS "$E1" 4; AS "$W1" 2
check "two students: results stay hidden"  "not enough yet" "$(get "$PJ" /partner/progress)"
student +265997100007 "Work Third"; AS "$(sql "SELECT id FROM users WHERE phone='+265997100007'")" 0
check "three students: shown as shares"    "Got it 33%" "$(get "$PJ" /partner/progress)"
sql "DELETE FROM assessments WHERE id=$A; DELETE FROM questions WHERE id=$Q"

echo "Syllabus topics"
if [[ "$(code -b "$PJ" "$BASE/partner/topics")" == 404 ]]; then
    refute "off: no link"                  'href="/partner/topics"' "$(get "$PJ" /dashboard)"
    check "  the short form still works"   "303" "$(post "$PJ" /partner/contribute /partner/contribute/suggest --data-urlencode form=2 --data-urlencode subject=physics --data-urlencode "title=E2E Work short form")"
else
    check "lists their topics"             "/partner/topics/$T1\"" "$(get "$PJ" "/partner/topics?form=2&subject=physics")"
    check "other subjects refused (403)"   "403" "$(code -b "$PJ" "$BASE/partner/topics/$B1")"
    check "a term must be 1 to 3"          "422" "$(post "$PJ" /partner/topics /partner/topics --data-urlencode form=2 --data-urlencode subject=physics --data-urlencode "title=E2E Work Levers" --data-urlencode term=7)"
    check "suggest a topic with details"   "303" "$(post "$PJ" /partner/topics /partner/topics --data-urlencode form=2 --data-urlencode subject=physics --data-urlencode "title=E2E Work Levers" --data-urlencode code=2.9 --data-urlencode term=2 --data-urlencode "description=How a small push lifts a big load")"
    check "  not in the list yet"          "0" "$(sql "SELECT COUNT(*) FROM topics WHERE title='E2E Work Levers'")"
    G=$(sql "SELECT MAX(id) FROM topic_suggestions WHERE title='E2E Work Levers'")
    check "  tutor sees the details"       "Syllabus code: 2.9" "$(get "$TJ" /studio/contributions)"
    check "partners cannot accept (403)"   "403" "$(post "$PJ" /partner/topics "/studio/contributions/suggestions/$G" --data-urlencode decision=add)"
    post "$TJ" /studio/contributions "/studio/contributions/suggestions/$G" --data-urlencode decision=add --data-urlencode "title=E2E Work Levers" >/dev/null
    N=$(sql "SELECT id FROM topics WHERE title='E2E Work Levers'")
    check "  accepted with its details"    "2.9 2 How a small push" "$(sql "SELECT code, term, description FROM topics WHERE id=$N")"
    check "no change: nothing to send"     "422" "$(post "$PJ" "/partner/topics/$N" "/partner/topics/$N" --data-urlencode kind=edit --data-urlencode "title=E2E Work Levers" --data-urlencode code=2.9 --data-urlencode term=2 --data-urlencode "description=How a small push lifts a big load")"
    check "suggest a change"               "303" "$(post "$PJ" "/partner/topics/$N" "/partner/topics/$N" --data-urlencode kind=edit --data-urlencode "title=E2E Work Levers and pulleys" --data-urlencode code=2.9 --data-urlencode term=3 --data-urlencode "description=How a small push lifts a big load")"
    check "  the topic stays as it is"     "E2E Work Levers 2" "$(sql "SELECT title, term FROM topics WHERE id=$N")"
    check "  a second one must wait"       "422" "$(post "$PJ" "/partner/topics/$N" "/partner/topics/$N" --data-urlencode kind=edit --data-urlencode "title=E2E Work Again")"
    check "tutor sees before and after"    "<del>2</del> → <ins>3</ins>" "$(get "$TJ" /studio/contributions)"
    sql "UPDATE topics SET code='2.10' WHERE id=$N"
    G=$(sql "SELECT MAX(id) FROM topic_suggestions WHERE target_id=$N"); post "$TJ" /studio/contributions "/studio/contributions/suggestions/$G" --data-urlencode decision=add >/dev/null
    check "  only those fields change"     "E2E Work Levers and pulleys 3 2.10" "$(sql "SELECT title, term, code FROM topics WHERE id=$N")"
    P=$(get "$TJ" "/studio/topics/$N")
    check "versions say who"               "suggested by Ruth Sokoluku" "$P"
    check "archive needs a reason"         "422" "$(post "$PJ" "/partner/topics/$N" "/partner/topics/$N" --data-urlencode kind=archive)"
    post "$PJ" "/partner/topics/$N" "/partner/topics/$N" --data-urlencode kind=archive --data-urlencode "note=No longer in the syllabus" >/dev/null
    G=$(sql "SELECT MAX(id) FROM topic_suggestions WHERE target_id=$N"); post "$TJ" /studio/contributions "/studio/contributions/suggestions/$G" --data-urlencode decision=add >/dev/null
    check "  archived, not deleted"        "0" "$(sql "SELECT is_active FROM topics WHERE id=$N")"
    check "  history kept"                 "added,changed,archived" "$(sql "SELECT GROUP_CONCAT(action ORDER BY id) FROM topic_versions WHERE topic_id=$N")"
    echo "Ask for a lesson"
    check "say what it should help with"   "422" "$(post "$PJ" "/partner/topics/$T1" "/partner/topics/$T1/request" --data-urlencode details=x)"
    check "ask"                            "303" "$(post "$PJ" "/partner/topics/$T1" "/partner/topics/$T1/request" --data-urlencode "details=My class mixes up mass and weight")"
    R=$(sql "SELECT id FROM topic_requests WHERE topic_id=$T1")
    check "  the tutor sees it"            "My class mixes up mass and weight" "$(get "$TJ" "/studio/requests/$R")"
    check "  and it is remembered"         "You have asked for a lesson" "$(get "$PJ" "/partner/topics/$T1")"
fi

echo "Comments on notes"
sql "INSERT INTO notes (title, form, subject, topic_id, created_by, review_requested_at) SELECT 'E2E Work Forces', 2, 'physics', $T1, id, NOW() FROM users WHERE phone='+265999123456'"
NID=$(sql "SELECT id FROM notes WHERE title='E2E Work Forces'")
if [[ "$(post "$PJ" "/partner/reviews/$NID" "/partner/reviews/$NID/comments" --data-urlencode "body=@tutor could example 2 use a maize field?")" == 404 ]]; then
    refute "off: no comments on the page"  'id="comments"' "$(get "$PJ" "/partner/reviews/$NID")"
    check "  the decision still works"     "303" "$(post "$PJ" "/partner/reviews/$NID" "/partner/reviews/$NID" --data-urlencode decision=changes --data-urlencode "comment=Please add units")"
else
    check "teacher comments"               "could example 2 use a maize field?" "$(get "$PJ" "/partner/reviews/$NID")"
    check "  tutor told they were named"   "Ruth Sokoluku mentioned you: E2E Work Forces" "$(get "$TJ" /notifications)"
    check "a biology teacher cannot (404)" "404" "$(post "$CJ" /partner/reviews "/partner/reviews/$NID/comments" --data-urlencode "body=hello there")"
    check "students cannot (403)"          "403" "$(post "$EJ" /topics "/partner/reviews/$NID/comments" --data-urlencode "body=hello there")"
    C=$(sql "SELECT id FROM note_comments WHERE note_id=$NID")
    check "tutor can answer"               "303" "$(post "$TJ" "/studio/notes/$NID" "/studio/notes/$NID/comments" --data-urlencode "parent_id=$C" --data-urlencode "body=Good idea @Ruth <b>done</b>")"
    P=$(get "$PJ" "/partner/reviews/$NID")
    check "tutor answers in the thread"    "$C" "$(sql "SELECT parent_id FROM note_comments WHERE note_id=$NID ORDER BY id DESC LIMIT 1")"
    check "  shown safely"                 "&lt;b&gt;done&lt;/b&gt;" "$P"
    check "  on the teacher's dashboard"   "1 answer" "$(get "$PJ" /dashboard)"
    post "$TJ" "/studio/notes/$NID" "/studio/notes/$NID/comments/$C/resolve" --data-urlencode done=1 >/dev/null
    check "marked as done"                 "✓ Done:" "$(get "$PJ" "/partner/reviews/$NID")"
    check "another teacher may not reopen" "403" "$(post "$OJ" "/partner/reviews/$NID" "/partner/reviews/$NID/comments/$C/resolve" --data-urlencode done=0)"
fi

echo "Invited to present a lesson"
PID=$(sql "SELECT id FROM users WHERE phone='+265997100001'")
if [[ "$(post "$TJ" "/studio/partners/$PID" "/studio/partners/$PID/invite" --data-urlencode "topic_id=$T2" --data-urlencode "until_day=$(date -d '+5 days' +%F)" --data-urlencode "note=You explain this so well")" == 404 ]]; then
    post "$TJ" "/studio/partners/$PID" "/studio/partners/$PID/guest" --data-urlencode guest=1 >/dev/null
    check "off: the switch opens the board" "200" "$(code -b "$PJ" "$BASE/studio/lab")"
else
    post "$TJ" "/studio/partners/$PID" "/studio/partners/$PID/invite" --data-urlencode "topic_id=$B1" --data-urlencode "until_day=$(date -d '+5 days' +%F)" >/dev/null
    post "$TJ" "/studio/partners/$PID" "/studio/partners/$PID/invite" --data-urlencode "topic_id=$T3" --data-urlencode "until_day=$(date -d '-1 days' +%F)" >/dev/null
    check "their subjects, future days only" "$T2" "$(sql "SELECT GROUP_CONCAT(topic_id) FROM guest_invitations WHERE user_id=$PID")"
    check "on their dashboard"             "You explain this so well" "$(get "$PJ" /dashboard)"
    check "no board before they accept"    "403" "$(code -b "$PJ" "$BASE/studio/lab")"
    I=$(sql "SELECT id FROM guest_invitations WHERE user_id=$PID")
    post "$OJ" /dashboard "/partner/invitations/$I" --data-urlencode decision=accept >/dev/null
    check "nobody else can answer"         "invited" "$(sql "SELECT status FROM guest_invitations WHERE id=$I")"
    post "$PJ" /dashboard "/partner/invitations/$I" --data-urlencode decision=accept --data-urlencode "reply=With pleasure" >/dev/null
    check "accepted: ends on that day"     "1 $(date -d '+5 days' +%F)" "$(sql "SELECT guest_teacher, DATE(guest_until) FROM partner_profiles WHERE user_id=$PID")"
    check "  the agreement comes first"    "/partner/guest-agreement" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$PJ" "$BASE/studio/lab")"
    check "  uploads wait for it too"      "403" "$(post "$PJ" /dashboard /studio/uploads)"
    post "$PJ" /partner/guest-agreement /partner/guest-agreement --data-urlencode agree=1 >/dev/null
    P=$(get "$PJ" /studio/lab)
    check "  then the board opens"         "Guest: Ruth Sokoluku" "$P"
    check "  recorded"                     "guest_agreement" "$(sql "SELECT action FROM audit_log WHERE user_id=$PID AND action='guest_agreement'")"
    sql "UPDATE partner_profiles SET guest_until = NOW() - INTERVAL 1 MINUTE WHERE user_id=$PID"
    check "time is up: closed"             "403" "$(code -b "$PJ" "$BASE/studio/lab")"
    sql "UPDATE partner_profiles SET guest_until = NOW() + INTERVAL 1 DAY WHERE user_id=$PID"
    post "$TJ" "/studio/partners/$PID" "/studio/partners/$PID/invitations/$I/revoke" >/dev/null
    check "taken back: closed"             "403" "$(code -b "$PJ" "$BASE/studio/lab")"
fi

echo
echo "Passed: $PASS  Failed: $FAIL"
[[ $FAIL -eq 0 ]]
