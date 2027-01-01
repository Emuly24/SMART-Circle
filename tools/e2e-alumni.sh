#!/usr/bin/env bash
# End-to-end test of the Alumni Bridge: help for alumni first (stages, steps, next step), then alumni help students
# (answers, guides, stories), with the checks by teachers, the coordinator and the tutor, and what the public sees.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-alumni.sh
# Makes its own people (phones +26599730000x). With the flag alumni_bridge off it checks that the pages are gone.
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
last() { cat "$WORK/last.html"; }
cleanup() { sql "DELETE FROM alumni_guidance_posts WHERE title LIKE 'E2E Bridge %'; DELETE q FROM alumni_help_requests q JOIN users u ON u.id=q.user_id WHERE u.phone LIKE '+26599730000%'; DELETE FROM community_posts WHERE title LIKE 'E2E Bridge %'; DELETE FROM users WHERE phone LIKE '+26599730000%'; DELETE FROM schools WHERE name='E2E Bridge Secondary'; UPDATE alumni_guidance_posts SET status='draft', verified_by=NULL, pinned=0, is_public=0 WHERE topic='documents' AND author_id IS NULL; DELETE FROM settings WHERE name LIKE 'alumni_coordinator%'" 2>/dev/null || true; }
trap 'cleanup; rm -rf "$WORK"' EXIT
cleanup
sql "DELETE FROM login_attempts"

if [[ "$(code "$BASE/alumni-bridge")" == 404 ]]; then
    echo "Flag off: the older alumni pages stand on their own"
    refute "no link in the footer" "/alumni-bridge" "$(curl -s "$BASE/")"
    check "no desk" "404" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/studio/alumni-bridge")"
    echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]; exit
fi

sql "INSERT INTO schools (name, district) VALUES ('E2E Bridge Secondary', 'Zomba')"; SCH=$(sql "SELECT id FROM schools WHERE name='E2E Bridge Secondary'")
HASH=$(php -r 'echo password_hash("bridge-pass-1", PASSWORD_DEFAULT);')
user() { sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('$1', '$2', '$3', 'female', '$HASH')"; sql "SELECT id FROM users WHERE phone='$3'"; }
A=$(user alumni 'Bridge Esau' +265997300001); B=$(user alumni 'Bridge Tasneem' +265997300002)
S=$(user student 'Bridge Tadala' +265997300003); Y=$(user student 'Bridge Alice' +265997300004)
P=$(user partner 'Bridge Sokoloku' +265997300005); C=$(user team 'Bridge Taina' +265997300006)
sql "INSERT INTO alumni_profiles (user_id, left_year) VALUES ($A, 2025), ($B, 2025)"
sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) VALUES ($S, 3, 'science', $SCH, NOW(), NOW()), ($Y, 1, 'general', $SCH, NOW(), NOW())"
sql "INSERT INTO partner_profiles (user_id, school_id, subjects, verified_at) VALUES ($P, $SCH, 'biology', NOW())"
V=$(grep -oE "VERSION = '[^']+'" src/Application/Team/TeamAgreement.php | head -1 | cut -d"'" -f2)
sql "INSERT INTO team_profiles (user_id, subjects, agreed_at, agreement_version, status) VALUES ($C, 'chemistry', NOW(), '$V', 'active')"
TJ="$WORK/t"; AJ="$WORK/a"; BJ="$WORK/b"; SJ="$WORK/s"; YJ="$WORK/y"; PJ="$WORK/p"; CJ="$WORK/c"
login "$TJ" 0999123456 correct-horse-1; i=1; for j in "$AJ" "$BJ" "$SJ" "$YJ" "$PJ" "$CJ"; do login "$j" "099730000$i" bridge-pass-1; i=$((i+1)); done

echo "First we help them"
check "their page shows the next step"      "First we help you. Maria" "$(get "$AJ" /alumni)"
check "  helping comes later"               "This opens when you have settled in" "$(get "$AJ" /alumni)"
check "move the stage"                      "303" "$(post "$AJ" /alumni /alumni/stage -d stage=preparing)"
check "  cannot mark themselves settled"    "preparing" "$(post "$AJ" /alumni /alumni/stage -d stage=settled >/dev/null; sql "SELECT stage FROM alumni_profiles WHERE user_id=$A")"
check "save steps"                          "303" "$(post "$AJ" /alumni /alumni/steps -d 's[documents][status]=done' --data-urlencode 's[documents][notes]=Copies certified' -d 's[documents][helped_by]=Nobody' -d 's[loans][status]=bogus' -d 's[nonsense][status]=done')"
check "  kept; who helped is for staff"     "documents done Copies certified NULL" "$(sql "SELECT step_key, status, notes, helped_by FROM alumni_application_steps WHERE user_id=$A")"
check "not before they are admitted"        "0" "$(post "$AJ" /alumni /alumni/settled >/dev/null; sql "SELECT COUNT(*) FROM alumni_profiles WHERE user_id=$A AND settled_asked_at IS NOT NULL")"
check "no story yet"                        "403" "$(code -b "$AJ" "$BASE/alumni/story")"
check "  nor by posting"                    "422" "$(post "$AJ" /alumni /alumni/story -d headline=Headline)"
check "no guide yet"                        "422" "$(post "$AJ" /alumni/guides /alumni/guides -d topic=loans --data-urlencode "title=E2E Bridge early" --data-urlencode "body=Long enough to be a guide, were it allowed.")"
check "board: questions only"               "until you have settled in" "$(post "$AJ" /alumni/community /alumni/community -d kind=story --data-urlencode "title=E2E Bridge story" -d body=Hello >/dev/null; last)"
check "  a question is fine"                "303" "$(post "$AJ" /alumni/community /alumni/community -d kind=question --data-urlencode "title=E2E Bridge q" -d body=Hello)"
BP=$(sql "SELECT id FROM community_posts WHERE title='E2E Bridge q'")
check "  no replies to others"              "once you have settled in" "$(post "$BJ" /alumni/community "/alumni/community/$BP/reply" -d body=Advice >/dev/null; last)"
check "  replies under their own"           "303" "$(post "$AJ" /alumni/community "/alumni/community/$BP/reply" -d body=Thanks)"

echo "The coordinator"
check "team member has no access yet"       "403" "$(code -b "$CJ" "$BASE/studio/alumni-bridge")"
check "only the tutor names one"            "403" "$(post "$CJ" /dashboard /studio/alumni-bridge/coordinator -d coordinator=Me -d coordinator_id="$C")"
check "named"                               "303" "$(post "$TJ" /studio/alumni-bridge /studio/alumni-bridge/coordinator --data-urlencode "coordinator=Bridge Taina" -d coordinator_id="$C")"
check "  alumni see the name"               "First we help you. Bridge Taina" "$(get "$AJ" /alumni)"
check "  on their dashboard"                "You look after our alumni" "$(get "$CJ" /dashboard)"
check "  opens the desk"                    "Bridge Esau" "$(get "$CJ" /studio/alumni-bridge)"
check "  steps, and who helped"             "303" "$(post "$CJ" "/studio/alumni-bridge/$A" "/studio/alumni-bridge/$A/steps" -d 's[loans][status]=doing' --data-urlencode 's[loans][helped_by]=Taina')"
check "    alumnus sees it"                 "Helped by Taina" "$(get "$AJ" /alumni)"
check "  next step"                         "303" "$(post "$CJ" "/studio/alumni-bridge/$A" "/studio/alumni-bridge/$A" -d stage=admitted --data-urlencode "next_step=Collect the loan form")"
check "    alumnus is told"                 "Your next step: Collect the loan form" "$(get "$AJ" /notifications)"
check "others cannot open a person"         "403" "$(code -b "$PJ" "$BASE/studio/alumni-bridge/$A")"

echo "Guides"
G=$(sql "SELECT id FROM alumni_guidance_posts WHERE topic='documents' AND author_id IS NULL LIMIT 1")
check "drafts are for staff only"           "404" "$(code -b "$AJ" "$BASE/alumni/guides/$G")"
check "  not for teachers"                  "404" "$(code -b "$PJ" "$BASE/alumni/guides/$G")"
check "  and teachers cannot publish them"  "403" "$(post "$PJ" /alumni/guides "/alumni/guides/$G/review" -d action=publish)"
check "coordinator publishes"               "303" "$(post "$CJ" "/alumni/guides/$G" "/alumni/guides/$G/review" -d action=publish)"
check "  teacher pins"                      "303" "$(post "$PJ" "/alumni/guides/$G" "/alumni/guides/$G/review" -d action=pin)"
check "  coordinator cannot make it public" "403" "$(post "$CJ" "/alumni/guides/$G" "/alumni/guides/$G/review" -d action=public)"
refute "  public page does not have it"     "Papers to prepare" "$(curl -s "$BASE/alumni-bridge")"
check "  the tutor can"                     "303" "$(post "$TJ" "/alumni/guides/$G" "/alumni/guides/$G/review" -d action=public)"
check "  now it does"                       "Papers to prepare" "$(curl -s "$BASE/alumni-bridge")"
check "students from Form 3 read it"        "200" "$(code -b "$SJ" "$BASE/alumni/guides/$G")"
check "  Form 1 not yet"                    "403" "$(code -b "$YJ" "$BASE/alumni/guides/$G")"
check "  students cannot review"            "403" "$(post "$SJ" /alumni/questions "/alumni/guides/$G/review" -d action=hide)"

echo "Questions"
check "a student asks"                      "303" "$(post "$SJ" /alumni/questions /alumni/questions -d topic=loans --data-urlencode "question=E2E How did you get your loan form signed?")"
Q=$(sql "SELECT id FROM alumni_help_requests WHERE user_id=$S"); X=$(get "$AJ" "/alumni/questions/$Q")
check "  alumni see the form only"          "A Form 3 student" "$X"; refute "  never the name" "Tadala" "$X"
refute "  nor do teachers"                  "Tadala" "$(get "$PJ" "/alumni/questions/$Q")"
check "  the tutor does"                    "Bridge Tadala" "$(get "$TJ" "/alumni/questions/$Q")"
check "Form 1 cannot ask"                   "403" "$(post "$YJ" /dashboard /alumni/questions -d topic=loans --data-urlencode "question=Too early to ask this?")"
check "not settled: no own advice"          "Until you have settled in" "$(post "$AJ" "/alumni/questions/$Q" "/alumni/questions/$Q/answer" --data-urlencode "body=Just pay someone to do it." -d guide_id="$G" >/dev/null; last)"
check "  a pinned guide is welcome"         "303" "$(post "$AJ" "/alumni/questions/$Q" "/alumni/questions/$Q/answer" -d guide_id="$G")"
check "  the student is told"               "Your question has an answer" "$(get "$SJ" /notifications)"
check "  and finds the guide"               "Papers to prepare" "$(get "$SJ" "/alumni/questions/$Q")"
post "$TJ" "/alumni/guides/$G" "/alumni/guides/$G/review" -d action=unpin >/dev/null
check "  only pinned ones"                  "422" "$(post "$AJ" /alumni "/alumni/questions/$Q/answer" -d guide_id="$G")"
check "nobody answers their own question"   "422" "$(post "$SJ" "/alumni/questions/$Q" "/alumni/questions/$Q/answer" --data-urlencode "body=I answer myself here.")"
post "$AJ" /alumni/questions /alumni/questions -d topic=life --data-urlencode "question=E2E Where do first years find a room?" >/dev/null
AQ=$(sql "SELECT id FROM alumni_help_requests WHERE user_id=$A")
check "alumni ask too; students do not see" "404" "$(code -b "$SJ" "$BASE/alumni/questions/$AQ")"

echo "Settled in: now they help"
check "they say so"                         "303" "$(post "$AJ" /alumni /alumni/settled)"
check "  the desk shows it"                 "says: settled in" "$(get "$CJ" /studio/alumni-bridge)"
check "  not in the future"                 "422" "$(post "$TJ" "/studio/alumni-bridge/$A" "/studio/alumni-bridge/$A" -d stage=settled -d settled_in_at=2999-01-01)"
check "  confirmed"                         "303" "$(post "$TJ" "/studio/alumni-bridge/$A" "/studio/alumni-bridge/$A" -d stage=settled -d settled_in_at=2026-02-03)"
check "  the alumnus sees the date"         "Settled in since 3 February 2026" "$(get "$AJ" /alumni)"
check "answer in their own words"           "303" "$(post "$AJ" "/alumni/questions/$Q" "/alumni/questions/$Q/answer" --data-urlencode "body=E2E My head teacher signed it. <b>Go early</b>.")"
X=$(get "$SJ" "/alumni/questions/$Q")
check "  marked as not checked"             "not checked yet" "$X"; check "  with the alumnus mark" "settled in since February 2026" "$X"; refute "  escaped" "<b>Go early" "$X"
N=$(sql "SELECT id FROM alumni_help_answers WHERE body LIKE 'E2E My head%'")
check "  a teacher checks it"               "303" "$(post "$PJ" "/alumni/questions/$Q" "/alumni/answers/$N/review" -d action=check)"
check "  the student sees who"              "Checked by Bridge Sokoloku" "$(get "$SJ" "/alumni/questions/$Q")"
check "  teachers cannot hide"              "403" "$(post "$PJ" "/alumni/questions/$Q" "/alumni/answers/$N/review" -d action=hide)"
check "  staff can"                         "303" "$(post "$CJ" "/alumni/questions/$Q" "/alumni/answers/$N/review" -d action=hide)"
refute "  then it is gone"                  "My head teacher signed" "$(get "$SJ" "/alumni/questions/$Q")"
check "write a guide"                       "303" "$(post "$AJ" /alumni/guides /alumni/guides -d topic=loans --data-urlencode "title=E2E Bridge loan papers" --data-urlencode "body=Ask the head teacher early, and keep a copy of every page.")"
W=$(sql "SELECT id FROM alumni_guidance_posts WHERE title='E2E Bridge loan papers'")
check "  students wait for the check"       "404" "$(code -b "$SJ" "$BASE/alumni/guides/$W")"
check "  the author cannot publish"         "403" "$(post "$AJ" /alumni/guides "/alumni/guides/$W/review" -d action=publish)"
check "  a teacher can"                     "303" "$(post "$PJ" "/alumni/guides/$W" "/alumni/guides/$W/review" -d action=publish)"
check "  then students read it"             "Checked by Bridge Sokoloku" "$(get "$SJ" "/alumni/guides/$W")"
check "a story on the board"                "303" "$(post "$AJ" /alumni/community /alumni/community -d kind=story --data-urlencode "title=E2E Bridge my story" -d body=Hello)"

echo "Stories"
story() { post "$AJ" /alumni/story /alumni/story --data-urlencode "headline=E2E From one textbook" --data-urlencode "started=We shared one textbook between nine of us." --data-urlencode "helped=I replayed lessons at night until they made sense." --data-urlencode "now_text=I study agriculture and I like the fieldwork." "$@"; }
check "send a story"                        "303" "$(story -d on_public=1)"
ST=$(sql "SELECT id FROM alumni_story_cards WHERE user_id=$A")
refute "  not public before approval"       "From one textbook" "$(curl -s "$BASE/alumni-bridge")"
check "  teachers cannot feature it yet"    "403" "$(post "$PJ" /alumni/stories "/alumni/stories/$ST/review" -d action=feature)"
check "  approved"                          "303" "$(post "$TJ" /studio/alumni-bridge "/studio/alumni-bridge/stories/$ST" -d action=approve)"
X=$(curl -s "$BASE/alumni-bridge"); check "  public with consent" "From one textbook" "$X"; refute "  first name only" "Bridge Esau" "$X"
check "  no photo without consent"          "404" "$(code "$BASE/alumni-bridge/photo/$ST")"
check "  a teacher features it"             "303" "$(post "$PJ" /alumni/stories "/alumni/stories/$ST/review" -d action=feature)"
check "  Form 3 dashboard"                  "Someone who was where you are" "$(get "$SJ" /dashboard)"
refute "  not in Form 1"                    "Someone who was where you are" "$(get "$YJ" /dashboard)"
check "a change waits again"                "pending 0" "$(story >/dev/null; sql "SELECT status, featured FROM alumni_story_cards WHERE id=$ST")"
check "  taken back"                        "0" "$(post "$AJ" /alumni /alumni/story/remove >/dev/null; sql "SELECT COUNT(*) FROM alumni_story_cards WHERE user_id=$A")"

echo "Safety"
check "mute"                                "303" "$(post "$TJ" "/studio/alumni-bridge/$A" "/studio/alumni-bridge/$A" -d stage=settled -d settled_in_at=2026-02-03 -d muted=1)"
check "  no more answers"                   "422" "$(post "$AJ" /alumni "/alumni/questions/$Q/answer" --data-urlencode "body=One more piece of advice.")"
check "  nor on the board"                  "cannot write here" "$(post "$AJ" /alumni/community "/alumni/community/$BP/reply" -d body=Hi >/dev/null; last)"
check "hide a question"                     "404" "$(post "$TJ" "/alumni/questions/$Q" "/alumni/questions/$Q/show" -d show=0 >/dev/null; code -b "$PJ" "$BASE/alumni/questions/$Q")"
check "decisions are in the audit log"      "1" "$(sql "SELECT COUNT(*) > 0 FROM audit_log WHERE action='alumni_person' AND details LIKE '%$A%muted%'")"
check "guests are asked to log in"          "303" "$(code "$BASE/alumni/questions")"
check "no token, no change"                 "403" "$(code -b "$AJ" -X POST -d stage=waiting "$BASE/alumni/stage")"

echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
