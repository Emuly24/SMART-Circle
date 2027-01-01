#!/usr/bin/env bash
# End-to-end test of head teachers: the account and its setup code, the whole school as numbers, the summary on paper and
# as PDF, the message for staff, and that they can change nothing and see no student, no other school.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-headteacher.sh
# Makes its own schools ("E2E Head ..."), teachers and students (phones +26599720000x).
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
cleanup() { sql "DELETE FROM notes WHERE title LIKE 'E2E Head %'; DELETE FROM topics WHERE title LIKE 'E2E Head %'; DELETE FROM users WHERE phone LIKE '+26599720000%'; DELETE FROM schools WHERE name LIKE 'E2E Head %'"; }
trap 'cleanup; rm -rf "$WORK"' EXIT
cleanup
sql "DELETE FROM login_attempts"
sql "INSERT INTO schools (name, district) VALUES ('E2E Head Secondary', 'Zomba'), ('E2E Head Other', 'Dedza')"
SCH=$(sql "SELECT id FROM schools WHERE name='E2E Head Secondary'"); OTH=$(sql "SELECT id FROM schools WHERE name='E2E Head Other'")
HASH=$(php -r 'echo password_hash("head-pass-1", PASSWORD_DEFAULT);')
teacher() { sql "INSERT INTO users (role, full_name, phone, password_hash) VALUES ('partner', '$2', '$1', '$HASH'); INSERT INTO partner_profiles (user_id, school_id, subjects, verified_at) SELECT id, $4, '$3', NOW() FROM users WHERE phone='$1'"; }
student() { sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', '$2', '$1', 'female', '$HASH'); INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 2, 'general', $SCH, NOW(), NOW() FROM users WHERE phone='$1'"; }
teacher +265997200001 "Ruth Sokoluku" physics,mathematics "$SCH"
teacher +265997200002 "Peter Colleague" biology "$SCH"
teacher +265997200003 "Agnes Stranger" physics "$OTH"
student +265997200005 "Head Esnart"; student +265997200006 "Head Wongani"
E1=$(sql "SELECT id FROM users WHERE phone='+265997200005'"); W1=$(sql "SELECT id FROM users WHERE phone='+265997200006'")
topic() { sql "SELECT id FROM topics WHERE form=2 AND subject='$1' AND parent_id IS NULL AND is_active=1 ORDER BY sort_order LIMIT 1 OFFSET $2"; }
T1=$(topic physics 0); T2=$(topic physics 1); T3=$(topic physics 2); B1=$(topic biology 0)
TJ="$WORK/t"; PJ="$WORK/p"; CJ="$WORK/c"; OJ="$WORK/o"; EJ="$WORK/e"; WJ="$WORK/w"
login "$TJ" 0999123456 correct-horse-1; login "$PJ" 0997200001 head-pass-1; login "$CJ" 0997200002 head-pass-1; login "$OJ" 0997200003 head-pass-1
login "$EJ" 0997200005 head-pass-1; login "$WJ" 0997200006 head-pass-1


H="$WORK/h"
if [[ "$(code -b "$TJ" "$BASE/studio/head-teachers")" == 404 ]]; then
    echo "Off: the tutor still has the summary"
    check "summary of a school"            "E2E Head Secondary" "$(get "$TJ" "/studio/schools/$SCH/report")"
    sql "INSERT INTO users (role, full_name, phone, password_hash) VALUES ('head_teacher', 'Mphatso Head', '+265997200009', '$HASH')"
    login "$H" 0997200009 head-pass-1
    check "  a head teacher is told"       "The tutor can send you the school summary" "$(get "$H" /dashboard)"
    check "  and has no summary page"      "404" "$(code -b "$H" "$BASE/school/summary")"
else
echo "The account"
check "only the admin adds them (403)"     "403" "$(code -b "$PJ" "$BASE/studio/head-teachers")"
check "a wrong phone is refused"           "422" "$(post "$TJ" /studio/head-teachers /studio/head-teachers --data-urlencode "full_name=Mphatso Head" --data-urlencode phone=12 --data-urlencode "school_name=E2E Head Secondary" --data-urlencode district=Zomba)"
check "created"                            "303" "$(post "$TJ" /studio/head-teachers /studio/head-teachers --data-urlencode "full_name=Mphatso Head" --data-urlencode phone=0997200009 --data-urlencode "school_name=E2E Head Secondary" --data-urlencode district=Zomba)"
check "  at the same school"               "$SCH" "$(sql "SELECT pp.school_id FROM partner_profiles pp JOIN users u ON u.id=pp.user_id WHERE u.phone='+265997200009'")"
P=$(get "$TJ" /studio/head-teachers); CODE=$(grep -oE 'class="reference">[^<]+' <<<"$P" | sed 's/.*>//;s/ //')
check "  setup code shown"                 "8" "${#CODE}"
refute "  only once"                       'class="reference"' "$(get "$TJ" /studio/head-teachers)"
sql "UPDATE users SET password_hash='$HASH' WHERE phone='+265997200009'"
login "$H" 0997200009 head-pass-1

echo "The whole school, as numbers"
D=$(get "$H" /dashboard)
check "their school"                       "2 students of E2E Head Secondary" "$D"
check "every subject"                      "badge--agriculture" "$D"
refute "no student names"                  "Esnart" "$D"
check "what the school can do"             "Tick the topics already taught in" "$D"
check "  missing teachers"                 "be the link for" "$D"
check "  one tap to tell the staff"        "https://wa.me/?text=Dear%20colleagues" "$D"
sql "INSERT INTO topic_coverage (school_id, topic_id, status, source, reported_by) SELECT $SCH, $T1, 'covered', 'partner', id FROM users WHERE phone='+265997200001'"
check "a tick by a teacher shows"          "1 of " "$(get "$H" /dashboard)"
P=$(get "$H" /school/summary)
check "summary to print"                   "School summary" "$P"
refute "  no student names"                "Esnart" "$P"
curl -s -b "$H" -o "$WORK/s.pdf" "$BASE/school/summary.pdf"
check "summary as PDF"                     "%PDF-" "$(head -c 8 "$WORK/s.pdf" | tr -d '\0')"
check "  taking it is recorded"            "school_summary" "$(sql "SELECT action FROM audit_log a JOIN users u ON u.id=a.user_id WHERE u.phone='+265997200009' ORDER BY a.id DESC LIMIT 1")"
check "the tutor has the same"             "E2E Head Other" "$(get "$TJ" "/studio/schools/$OTH/report")"

echo "Nothing can be changed, nothing private is open"
for u in /partner/coverage /partner/classes /partner/progress /partner/topics /partner/reviews /studio/students /studio/marking /studio/notes "/studio/schools/$OTH/report" "/studio/schools/$SCH" /topics /notes /community /assessments /studio/lab; do
    C=$(code -b "$H" "$BASE$u"); check "$u closed" "40" "$C"
done
check "ticks refused (403)"                "403" "$(post "$H" /profile /partner/coverage --data-urlencode form=2 --data-urlencode subject=physics)"
check "teachers have no school summary"    "403" "$(code -b "$PJ" "$BASE/school/summary")"
check "students neither"                   "403" "$(code -b "$EJ" "$BASE/school/summary")"
check "a guest signs in first"             "303" "$(code "$BASE/school/summary")"
HID=$(sql "SELECT id FROM users WHERE phone='+265997200009'")
post "$TJ" /studio/head-teachers "/studio/head-teachers/$HID/status" --data-urlencode status=disabled >/dev/null
check "disabled: signed out"               "303" "$(code -b "$H" "$BASE/dashboard")"
check "practice head teacher"              "303" "$(post "$TJ" /studio/practice /studio/practice/enter --data-urlencode as=head)"
check "  sees the practice school"         "Practice Secondary School" "$(get "$TJ" /dashboard)"
post "$TJ" /dashboard /practice/leave >/dev/null
fi

echo
echo "Passed: $PASS  Failed: $FAIL"
[[ $FAIL -eq 0 ]]
