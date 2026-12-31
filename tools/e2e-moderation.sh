#!/usr/bin/env bash
# End-to-end test: the admin removes messages and members, puts them back, and erases a member for good.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-moderation.sh
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
sql() { $MYSQL -N -e "$1"; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="_token" value="[^"]+"' | head -1 | sed -E 's/.*value="//;s/"//'; }
get() { curl -s -b "$1" -c "$1" "$BASE$2"; }
code() { curl -s -o /dev/null -w '%{http_code}' -b "$1" -c "$1" "$BASE$2"; }
post() { local jar=$1 page=$2 action=$3 T; shift 3; T=$(token "$jar" "$BASE$page"); curl -s -o "$WORK/last.html" -w '%{http_code}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }
login() { rm -f "$1"; post "$1" /login /login -d phone="$2" -d password="$3" >/dev/null; }

sql "DELETE FROM login_attempts"
HASH=$(php -r 'echo password_hash("student-pass-1", PASSWORD_DEFAULT);')
add() { sql "INSERT INTO users (role, full_name, phone, email, gender, password_hash, last_login_at) VALUES ('$1', '$2', '$3', '$4', 'female', '$HASH', NOW()); SELECT LAST_INSERT_ID()"; }
A=$(add student 'Modesta Kachale' +265997100001 modesta@example.com); B=$(add student 'Bertha Zimba' +265997100002 '')
L=$(add alumni 'Alinafe Moyo' +265997100003 ''); P=$(add partner 'Precious Gondwe' +265997100004 '')
for u in $A $B; do sql "INSERT INTO student_profiles (user_id, form, track, guardian_name, guardian_phone, guardian_token, agreement_accepted_at, guardian_confirmed_at) VALUES ($u, 2, 'general', 'Mai Kachale', '+265888100001', MD5($u), NOW(), NOW())"; done
sql "INSERT INTO alumni_profiles (user_id, left_year) VALUES ($L, 2025)"
sql "INSERT INTO partner_profiles (user_id, subjects) VALUES ($P, 'biology')"
TUTOR=$(sql "SELECT id FROM users WHERE phone='+265999123456'")
TJ="$WORK/t.txt"; AJ="$WORK/a.txt"; BJ="$WORK/b.txt"; LJ="$WORK/l.txt"
login "$TJ" 0999123456 correct-horse-1; login "$AJ" 0997100001 student-pass-1; login "$BJ" 0997100002 student-pass-1; login "$LJ" 0997100003 student-pass-1

echo "Removing a private message"
post "$AJ" /messages/new /messages -d to="$TUTOR" --data-urlencode "subject=E2E question" --data-urlencode "body=A rude E2EWORD here" >/dev/null
C=$(sql "SELECT MAX(id) FROM conversations WHERE created_by=$A"); M=$(sql "SELECT MAX(id) FROM messages WHERE conversation_id=$C")
post "$TJ" "/messages/$C" "/messages/$C/reply" --data-urlencode "body=Please be kind" -d quote_id="$M" >/dev/null
check "the tutor has a Remove control"      'name="type" value="message"' "$(get "$TJ" "/messages/$C")"
refute "  the student does not"             '/studio/moderation/remove' "$(get "$AJ" "/messages/$C")"
check "  and cannot post to it"             "403" "$(post "$AJ" /messages/new /studio/moderation/remove -d type=message -d id="$M" -d reason=because)"
post "$TJ" "/messages/$C" /studio/moderation/remove -d type=message -d id="$M" -d reason= >/dev/null
check "a reason is needed"                  "why it is being removed" "$(get "$TJ" "/messages/$C")"
check "removed: back to the conversation"   "303" "$(post "$TJ" "/messages/$C" /studio/moderation/remove -d type=message -d id="$M" --data-urlencode "reason=Rude words")"
X=$(get "$AJ" "/messages/$C")
check "  a line takes its place"            "Message removed by the admin." "$X"
refute "  not in the quotation either"      "E2EWORD" "$X"
refute "  not in the message list"          "E2EWORD" "$(get "$TJ" /messages)"
refute "  the reason is not shown"          "Rude words" "$X"
X=$(get "$TJ" /studio/moderation)
check "  the admin still has the words"     "A rude E2EWORD here" "$X"; check "  and the reason" "Rude words" "$X"
check "  audited"                           "message $M: Rude words" "$(sql "SELECT details FROM audit_log WHERE action='message_removed' ORDER BY id DESC LIMIT 1")"
E=$(sql "SELECT MAX(id) FROM moderation_log")
post "$TJ" /studio/moderation "/studio/moderation/$E/restore" >/dev/null
check "put back"                            "A rude E2EWORD here" "$(get "$AJ" "/messages/$C")"
check "  only once"                         "0" "$(post "$TJ" /studio/moderation "/studio/moderation/$E/restore" >/dev/null; sql "SELECT COUNT(*) FROM messages WHERE id=$M AND body=''")"

echo "Removing a lesson comment and an alumni post"
LESSON=$(sql "INSERT INTO lessons (title, form, subject, status, created_by, published_at, sha256) VALUES ('E2E moderation lesson', 2, 'biology', 'published', $TUTOR, NOW(), REPEAT('a',64)); SELECT LAST_INSERT_ID()")
CM=$(sql "INSERT INTO comments (target_type, target_id, user_id, body) VALUES ('lesson', $LESSON, $A, 'Bad E2ECOMMENT'); SELECT LAST_INSERT_ID()")
sql "INSERT INTO comments (target_type, target_id, parent_id, user_id, body) VALUES ('lesson', $LESSON, $CM, $B, 'A helpful E2EREPLY')"
sql "INSERT INTO notifications (user_id, type, title, body, link) VALUES ($B, 'discussion', 'New', 'Modesta: Bad E2ECOMMENT', '/lessons/$LESSON#comment-$CM')"
post "$TJ" "/lessons/$LESSON" /studio/moderation/remove -d type=comment -d id="$CM" -d reason=Unkind >/dev/null
X=$(get "$BJ" "/lessons/$LESSON")
check "comment: a line in its place"        "Message removed by the admin." "$X"
check "  the reply under it stays"          "E2EREPLY" "$X"
refute "  words gone from the page"         "E2ECOMMENT" "$X"
check "  and from notifications"            "0" "$(sql "SELECT COUNT(*) FROM notifications WHERE body LIKE '%E2ECOMMENT%'")"
post "$TJ" "/lessons/$LESSON" "/comments/$CM/show" >/dev/null
check "  'Show' cannot bring it back"       "removed" "$(sql "SELECT status FROM comments WHERE id=$CM")"
PO=$(sql "INSERT INTO community_posts (user_id, kind, title, body) VALUES ($L, 'story', 'E2ETITLE', 'E2EBODY'); SELECT LAST_INSERT_ID()")
post "$TJ" "/alumni/community/$PO" /studio/moderation/remove -d type=community_post -d id="$PO" -d reason=Advert >/dev/null
X=$(get "$LJ" "/alumni/community/$PO")
check "alumni post: a line in its place"    "Message removed by the admin." "$X"; refute "  title and text gone" "E2ETITLE" "$X"
check "unknown kinds are refused"           "404" "$(post "$TJ" /studio/moderation /studio/moderation/remove -d type=users -d id="$A" -d reason=because)"

echo "Removing a member"
X=$(get "$TJ" "/studio/members/$A/remove")
check "says what is hidden"                 "Their way in" "$X"; check "  and what is kept" "1 comments and community posts" "$X"
check "an admin cannot be removed"          "404" "$(code "$TJ" "/studio/members/$TUTOR/remove")"
check "students cannot open this"           "403" "$(code "$BJ" "/studio/members/$A/remove")"
check "erasing comes only after removing"   "404" "$(code "$TJ" "/studio/members/$A/erase")"
check "the full name must be typed"         "422" "$(post "$TJ" "/studio/members/$A/remove" "/studio/members/$A/remove" -d name=Modesta -d reason=Moved)"
check "  nothing happened"                  "active" "$(sql "SELECT status FROM users WHERE id=$A")"
check "removed"                             "303" "$(post "$TJ" "/studio/members/$A/remove" "/studio/members/$A/remove" --data-urlencode "name=modesta kachale" --data-urlencode "reason=Moved away")"
check "  signed out at once"                "303" "$(code "$AJ" /dashboard)"
check "  no name, phone or email left"      "Former member removed-$A NULL removed" "$(sql "SELECT full_name, phone, email, status FROM users WHERE id=$A" | tr '\t' ' ')"
check "  guardian's details hidden"         "left NULL NULL NULL" "$(sql "SELECT status, guardian_name, guardian_phone, guardian_token FROM student_profiles WHERE user_id=$A" | tr '\t' ' ')"
login "$AJ" 0997100001 student-pass-1
check "  cannot log in"                     "303" "$(code "$AJ" /dashboard)"
refute "  not in the student list"          "Modesta" "$(get "$TJ" /studio/students)"
check "  shown as a former member"          "Former member" "$(get "$TJ" "/messages/$C")"
check "  the admin sees who and why"        "Moved away" "$(get "$TJ" /studio/moderation)"
post "$TJ" /studio/moderation "/studio/members/$A/restore" >/dev/null
login "$AJ" 0997100001 student-pass-1
check "undone: can log in again"            "200" "$(code "$AJ" /dashboard)"
check "  with everything back"              "Modesta Kachale active Mai Kachale" "$(sql "SELECT u.full_name, u.status, p.guardian_name FROM users u JOIN student_profiles p ON p.user_id=u.id WHERE u.id=$A" | tr '\t' ' ')"
post "$TJ" "/studio/members/$P/remove" "/studio/members/$P/remove" --data-urlencode "name=Precious Gondwe" -d reason=Left >/dev/null
check "a removed teacher's page closes"     "404" "$(code "$TJ" "/studio/partners/$P")"

echo "Erasing for good"
post "$TJ" "/studio/members/$A/remove" "/studio/members/$A/remove" --data-urlencode "name=Modesta Kachale" -d reason=Asked >/dev/null
TOPIC=$(sql "SELECT MIN(id) FROM topics WHERE form=2 AND subject='biology'")
R=$(sql "INSERT INTO topic_requests (topic_id, user_id, struggle_type, details) VALUES ($TOPIC, $A, 'idea', 'my words'); SELECT LAST_INSERT_ID()")
sql "INSERT INTO topic_request_votes (request_id, user_id, struggle_type, details) VALUES ($R, $B, 'exam', 'her words')"
sql "INSERT INTO audit_log (user_id, action, details) VALUES ($TUTOR, 'e2e', 'Admitted Modesta Kachale')"
check "needs the words and the tick"        "422" "$(post "$TJ" "/studio/members/$A/erase" "/studio/members/$A/erase" --data-urlencode "words=erase for good")"
check "  still there"                       "1" "$(sql "SELECT COUNT(*) FROM users WHERE id=$A")"
check "erased"                              "303" "$(post "$TJ" "/studio/members/$A/erase" "/studio/members/$A/erase" --data-urlencode "words=Erase for good" -d understood=1)"
check "  the account is gone"               "0" "$(sql "SELECT (SELECT COUNT(*) FROM users WHERE id=$A) + (SELECT COUNT(*) FROM removed_members WHERE user_id=$A) + (SELECT COUNT(*) FROM moderation_log WHERE author_id=$A) + (SELECT COUNT(*) FROM conversations WHERE id=$C)")"
check "  the classmate's reply stays"       "E2EREPLY" "$(get "$BJ" "/lessons/$LESSON")"
check "  her request goes on"               "$B her words" "$(sql "SELECT user_id, details FROM topic_requests WHERE id=$R" | tr '\t' ' ')"
check "  no name in the audit log"          "0" "$(sql "SELECT COUNT(*) FROM audit_log WHERE details LIKE '%Modesta%'")"

echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
