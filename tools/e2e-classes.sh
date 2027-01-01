#!/usr/bin/env bash
# End-to-end test of classes: a partner teacher adds classes and ticks what each has covered, the honesty rule opens the
# topic for that class only, taking a tick back needs a reason and closes it, and the tutor corrects or opens early.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-classes.sh
# Makes its own schools ("E2E Classes ..."), teachers and students (phones +26599700000x).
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
cleanup() { sql "DELETE FROM users WHERE phone LIKE '+26599700000%'; DELETE FROM schools WHERE name LIKE 'E2E Classes %'"; }
trap 'cleanup; rm -rf "$WORK"' EXIT
cleanup
sql "DELETE FROM login_attempts"
sql "INSERT INTO schools (name, district) VALUES ('E2E Classes Secondary', 'Zomba'), ('E2E Classes Other', 'Dedza')"
SCH=$(sql "SELECT id FROM schools WHERE name='E2E Classes Secondary'"); OTH=$(sql "SELECT id FROM schools WHERE name='E2E Classes Other'")
HASH=$(php -r 'echo password_hash("classes-pass-1", PASSWORD_DEFAULT);')
teacher() { sql "INSERT INTO users (role, full_name, phone, password_hash) VALUES ('partner', '$2', '$1', '$HASH'); INSERT INTO partner_profiles (user_id, school_id, subjects, verified_at) SELECT id, $4, '$3', NOW() FROM users WHERE phone='$1'"; }
student() { sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', '$2', '$1', 'female', '$HASH'); INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 2, 'general', $SCH, NOW(), NOW() FROM users WHERE phone='$1'"; }
teacher +265997000001 "Classes Sokoluku" physics,mathematics "$SCH"
teacher +265997000002 "Classes Colleague" biology "$SCH"
teacher +265997000003 "Classes Stranger" physics "$OTH"
student +265997000005 "Classes Esnart"; student +265997000006 "Classes Wongani"
E1=$(sql "SELECT id FROM users WHERE phone='+265997000005'"); W1=$(sql "SELECT id FROM users WHERE phone='+265997000006'")
topic() { sql "SELECT id FROM topics WHERE form=2 AND subject='$1' AND parent_id IS NULL AND is_active=1 ORDER BY sort_order LIMIT 1 OFFSET $2"; }
T1=$(topic physics 0); T2=$(topic physics 1); T3=$(topic physics 2); B1=$(topic biology 0)
TJ="$WORK/t"; PJ="$WORK/p"; CJ="$WORK/c"; OJ="$WORK/o"; EJ="$WORK/e"; WJ="$WORK/w"
login "$TJ" 0999123456 correct-horse-1; login "$PJ" 0997000001 classes-pass-1; login "$CJ" 0997000002 classes-pass-1; login "$OJ" 0997000003 classes-pass-1
login "$EJ" 0997000005 classes-pass-1; login "$WJ" 0997000006 classes-pass-1

echo "School-wide ticks: taking one back"
post "$PJ" "/partner/coverage?form=2&subject=physics" /partner/coverage --data-urlencode form=2 --data-urlencode subject=physics --data-urlencode "status[$T1]=covered" --data-urlencode "status[$T2]=covered" >/dev/null
check "ticked for the whole school"        "Taught at your school" "$(get "$EJ" "/topics/$T1")"
check "taking back needs a reason"         "422" "$(post "$PJ" "/partner/coverage?form=2&subject=physics" /partner/coverage --data-urlencode form=2 --data-urlencode subject=physics --data-urlencode "status[$T2]=")"
check "  explained"                        "Write why" "$(cat "$WORK/last.html")"
check "  nothing changed"                  "covered" "$(sql "SELECT status FROM topic_coverage WHERE school_id=$SCH AND topic_id=$T2")"
check "with a reason"                      "303" "$(post "$PJ" "/partner/coverage?form=2&subject=physics" /partner/coverage --data-urlencode form=2 --data-urlencode subject=physics --data-urlencode "status[$T2]=" --data-urlencode "reason=Ticked by mistake")"
check "  closed again"                     "Not taught at your school yet" "$(get "$EJ" "/topics/$T2")"
check "  and logged with the reason"       "covered Ticked by mistake" "$(sql "SELECT from_status, reason FROM coverage_log WHERE school_id=$SCH AND topic_id=$T2 AND to_status IS NULL")"

echo "The tutor opens a topic early"
check "needs a note"                       "303" "$(post "$TJ" "/studio/students/$W1" "/studio/students/$W1/open-early" --data-urlencode "topic_id=$T3" --data-urlencode note=)"
check "  still closed"                     "Not taught at your school yet" "$(get "$WJ" "/topics/$T3")"
post "$TJ" "/studio/students/$W1" "/studio/students/$W1/open-early" --data-urlencode "topic_id=$T3" --data-urlencode "note=Your school has no teacher for this part" >/dev/null
P=$(get "$WJ" "/topics/$T3")
check "opened early"                       "Opened early by the tutor" "$P"
check "  with the note"                    "Your school has no teacher for this part" "$P"
check "  not for a classmate"              "Not taught at your school yet" "$(get "$EJ" "/topics/$T3")"
check "students cannot do it (403)"        "403" "$(post "$EJ" /topics "/studio/students/$E1/open-early" --data-urlencode "topic_id=$T3" --data-urlencode "note=Please open it")"

if [[ "$(code -b "$PJ" "$BASE/partner/classes")" == 404 ]]; then
    echo "Classes are switched off"
    refute "no link in the menu"           'href="/partner/classes"' "$(get "$PJ" /dashboard)"
    check "no class page for the tutor"    "404" "$(code -b "$TJ" "$BASE/studio/classes/1")"
    sql "INSERT INTO school_classes (school_id, form, name) VALUES ($SCH, 2, 'Off')"
    C=$(sql "SELECT id FROM school_classes WHERE school_id=$SCH"); sql "INSERT INTO class_coverage (class_id, topic_id, status) VALUES ($C, $T1, 'not_yet'); UPDATE student_profiles SET class_id=$C WHERE user_id=$E1"
    check "  the school's tick decides"    "Taught at your school" "$(get "$EJ" "/topics/$T1")"
    echo; echo "Passed: $PASS  Failed: $FAIL"; [[ $FAIL -eq 0 ]]; exit
fi

echo "A teacher's classes"
check "menu has My classes"                'href="/partner/classes"' "$(get "$PJ" /dashboard)"
check "students kept out (403)"            "403" "$(code -b "$EJ" "$BASE/partner/classes")"
check "a name and a subject are needed"    "422" "$(post "$PJ" /partner/classes /partner/classes --data-urlencode form=2 --data-urlencode name= )"
check "only subjects they teach"           "422" "$(post "$PJ" /partner/classes /partner/classes --data-urlencode form=2 --data-urlencode name=East --data-urlencode subjects[]=biology)"
check "missing CSRF refused"               "403" "$(code -b "$PJ" --data-urlencode form=2 "$BASE/partner/classes")"
check "add Form 2 East"                    "303" "$(post "$PJ" /partner/classes /partner/classes --data-urlencode form=2 --data-urlencode "name=Form 2 East" --data-urlencode subjects[]=physics)"
post "$PJ" /partner/classes /partner/classes --data-urlencode form=2 --data-urlencode name=West --data-urlencode subjects[]=physics >/dev/null
EAST=$(sql "SELECT id FROM school_classes WHERE school_id=$SCH AND name='East'"); WEST=$(sql "SELECT id FROM school_classes WHERE school_id=$SCH AND name='West'")
post "$CJ" /partner/classes /partner/classes --data-urlencode form=2 --data-urlencode name=east --data-urlencode subjects[]=biology >/dev/null
check "a colleague joins the same class"   "1" "$(sql "SELECT COUNT(*) FROM school_classes WHERE school_id=$SCH AND name='East'")"
check "students are asked once"            "1" "$(sql "SELECT COUNT(*) FROM notifications WHERE user_id=$E1 AND title='Which class are you in?'")"
check "another school cannot see it (404)" "404" "$(code -b "$OJ" "$BASE/partner/classes/$EAST")"
check "  nor tick it (404)"                "404" "$(post "$OJ" /partner/classes "/partner/classes/$EAST" --data-urlencode subject=physics --data-urlencode "status[$T1]=covered")"
check "a colleague cannot tick physics"    "403" "$(post "$CJ" /partner/classes "/partner/classes/$EAST" --data-urlencode subject=physics --data-urlencode "status[$T1]=covered")"
check "  nor a class they do not teach"    "403" "$(code -b "$CJ" "$BASE/partner/classes/$WEST")"

echo "Students choose their class"
check "asked on the topics page"           "Which class are you in?" "$(get "$EJ" /topics)"
check "another school's class refused"     "303" "$(post "$EJ" /topics /my-class --data-urlencode class_id=999999)"
check "  not saved"                        "NULL" "$(sql "SELECT class_id FROM student_profiles WHERE user_id=$E1")"
post "$EJ" /topics /my-class --data-urlencode "class_id=$EAST" >/dev/null; post "$WJ" /topics /my-class --data-urlencode "class_id=$WEST" >/dev/null
check "saved"                              "$EAST" "$(sql "SELECT class_id FROM student_profiles WHERE user_id=$E1")"
refute "  not asked again"                 "Which class are you in?</h2>" "$(get "$EJ" /topics)"
post "$EJ" /topics /my-class --data-urlencode "class_id=$WEST" >/dev/null
check "  cannot be changed by the student" "$EAST" "$(sql "SELECT class_id FROM student_profiles WHERE user_id=$E1")"

echo "Ticks for one class"
DAY=$(date -d '-3 days' +%F)
check "a day in the future is refused"     "422" "$(post "$PJ" "/partner/classes/$EAST" "/partner/classes/$EAST" --data-urlencode subject=physics --data-urlencode "taught_on=$(date -d '+2 days' +%F)" --data-urlencode "status[$T2]=covered")"
check "tick a topic for East"              "303" "$(post "$PJ" "/partner/classes/$EAST" "/partner/classes/$EAST" --data-urlencode subject=physics --data-urlencode "taught_on=$DAY" --data-urlencode "status[$T2]=covered" --data-urlencode "status[$B1]=covered")"
check "  another subject's topic ignored"  "$T2" "$(sql "SELECT GROUP_CONCAT(topic_id) FROM class_coverage WHERE class_id=$EAST")"
P=$(get "$EJ" "/topics/$T2")
check "opens for East"                     "Covered in your class" "$P"
check "  with the day"                     "Covered in class on <strong>$(date -d '-3 days' +'%-d %B %Y')" "$P"
check "  and they are told"                "Your class has covered" "$(get "$EJ" /notifications)"
check "stays closed for West"              "Not taught at your school yet" "$(get "$WJ" "/topics/$T2")"
check "no second-hand ticks for the school" "0" "$(sql "SELECT COUNT(*) FROM topic_coverage WHERE school_id=$SCH AND topic_id=$T2")"

echo "Taking a tick back"
back() { post "$PJ" "/partner/classes/$EAST" "/partner/classes/$EAST" --data-urlencode subject=physics --data-urlencode "status[$T2]=" "$@"; }
check "needs a reason"                     "422" "$(back)"
check "  choices are kept on the page"     "name=\"status[$T2]\" value=\"\" checked" "$(cat "$WORK/last.html")"
check "with a reason"                      "303" "$(back --data-urlencode "reason=We repeat it next week")"
check "  closes the topic"                 "Your teacher has not covered it in your class yet" "$(get "$EJ" "/topics/$T2")"
check "  the change is kept"               "covered not_yet We repeat it next week" "$(sql "SELECT from_status, to_status, reason FROM coverage_log WHERE class_id=$EAST ORDER BY id DESC LIMIT 1")"
check "  and shown with the name"          "We repeat it next week" "$(get "$PJ" "/partner/classes/$EAST")"
check "the class goes before the school"   "303" "$(post "$PJ" "/partner/classes/$WEST" "/partner/classes/$WEST" --data-urlencode subject=physics --data-urlencode "status[$T1]=next")"
check "  closed for West"                  "Your teacher has not covered it in your class yet" "$(get "$WJ" "/topics/$T1")"
check "  still open for East"              "Taught at your school" "$(get "$EJ" "/topics/$T1")"

echo "The tutor"
check "school page lists the classes"      "Form 2 East" "$(get "$TJ" "/studio/schools/$SCH")"
check "can tick any class"                 "303" "$(post "$TJ" "/studio/classes/$WEST" "/studio/classes/$WEST" --data-urlencode subject=physics --data-urlencode "status[$T1]=covered")"
check "  opens for West"                   "Covered in your class" "$(get "$WJ" "/topics/$T1")"
post "$TJ" "/studio/students/$E1" "/studio/students/$E1/class" --data-urlencode "class_id=$WEST" >/dev/null
check "corrects a student's class"         "$WEST" "$(sql "SELECT class_id FROM student_profiles WHERE user_id=$E1")"
check "year end offers to close old ones"  "0" "$(get "$TJ" /studio/year-end | grep -c close_classes || true)"
sql "UPDATE school_classes SET created_at = NOW() - INTERVAL 200 DAY WHERE id=$EAST"
check "  once they are old"                "close_classes" "$(get "$TJ" /studio/year-end)"
post "$TJ" "/studio/classes/$WEST" "/studio/classes/$WEST/end" >/dev/null
check "closing a class frees its students" "NULL" "$(sql "SELECT class_id FROM student_profiles WHERE user_id=$E1")"
check "  its ticks no longer count"        "Taught at your school" "$(get "$WJ" "/topics/$T1")"
check "  it is gone for the teacher"       "404" "$(code -b "$PJ" "$BASE/partner/classes/$WEST")"
post "$PJ" "/partner/classes/$EAST" "/partner/classes/$EAST/leave" >/dev/null
refute "a teacher can leave a class"       "classes/$EAST" "$(get "$PJ" /partner/classes)"

echo
echo "Passed: $PASS  Failed: $FAIL"
[[ $FAIL -eq 0 ]]
