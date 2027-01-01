#!/usr/bin/env bash
# End-to-end test of booklets: details and the checklist, what public notes need, the PDF and the page to print, who may
# open them, and the kept files. The look of the PDF, its colours in grey and the QR code are tested in BookletTest.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client; see tools/e2e-all.sh.
# Uses Form 2 Physics, people +26599880010x and notes titled "E2E Booklet ...".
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
post() { local jar=$1 action=$2 T; shift 2; T=$(token "$jar" "$BASE/dashboard"); curl -s -o "$WORK/last.html" -w '%{http_code} %{redirect_url}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }
kind() { curl -s -o "$WORK/f.pdf" -w '%{http_code} %{content_type} %{redirect_url}' "$@"; }

sql "DELETE FROM login_attempts"
TOPIC=$(sql "SELECT id FROM topics WHERE form=2 AND subject='physics' AND parent_id IS NULL ORDER BY sort_order LIMIT 1")
HASH=$(php -r 'echo password_hash("student-pass-1", PASSWORD_DEFAULT);')
sql "INSERT INTO schools (name, district) VALUES ('E2E Booklet Hill', 'Mzimba')"
sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', 'Bridget Booklet', '+265998800101', 'female', '$HASH'), ('team', 'Chisomo Phiri', '+265998800102', 'male', '$HASH'), ('team', 'Ella English', '+265998800103', 'female', '$HASH')"
sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 2, 'general', (SELECT id FROM schools WHERE name='E2E Booklet Hill'), NOW(), NOW() FROM users WHERE phone='+265998800101'"
sql "INSERT INTO team_profiles (user_id, subjects, status, agreement_version, agreed_at) SELECT id, IF(full_name LIKE 'Ella%', 'english', 'physics'), 'active', '2026-11', NOW() FROM users WHERE phone IN ('+265998800102', '+265998800103')"
SJ="$WORK/s.txt"; PJ="$WORK/p.txt"; EJ="$WORK/e.txt"; TJ="$WORK/t.txt"
login "$SJ" 0998800101 student-pass-1; login "$PJ" 0998800102 student-pass-1; login "$EJ" 0998800103 student-pass-1; login "$TJ" 0999123456 correct-horse-1

post "$PJ" /studio/notes --data-urlencode kind=notes --data-urlencode "title=E2E Booklet Forces" -d form=2 -d subject=physics -d "topic_id=$TOPIC" -d summary= >/dev/null
N=$(sql "SELECT id FROM notes WHERE title='E2E Booklet Forces'"); E="/studio/notes/$N"; L="/library/notes/$N"
post "$PJ" "$E/text" --data-urlencode "body=$(printf '# Force\nA force is a push. <i>x</i>\n\n# How to draw a force\nUse an arrow.')" >/dev/null

if [[ "$FEATURES" == off ]]; then
    echo "With every flag off"
    refute "no checklist"                  'class="checklist"' "$(curl -s -b "$PJ" "$BASE$E")"
    post "$PJ" "$E/library/on" >/dev/null; post "$PJ" "$E/publish" -d check=1 >/dev/null
    check "nothing is asked first"         "published 1" "$(sql "SELECT status, in_library FROM notes WHERE id=$N")"
    check "no PDF: the page to print"      "303 $BASE$L/print" "$(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$BASE$L/booklet.pdf")"
    check "  for the tutor too"            "$E/booklet" "$(kind -b "$PJ" "$BASE$E/booklet.pdf")"
    refute "  and no button for it"        "booklet.pdf" "$(curl -s "$BASE$L")"
    H=$(curl -s "$BASE$L/print")
    check "the page is whole"              "Explain force in your own words" "$H"
    refute "  without a code"              "bk-qr" "$H"
    echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]; exit
fi

echo "Details and the checklist"
H=$(curl -s -b "$PJ" "$BASE$E")
check "the checklist is there"             'class="checklist"' "$H"
check "  objectives from the headings"     "Explain force in your own words" "$H"
check "  and from How to"                  "Draw a force" "$H"
check "Publish shows it first"             "$E?publish=1#booklet" "$(post "$PJ" "$E/publish" -d check=1)"
check "  not published yet"                "draft" "$(sql "SELECT status FROM notes WHERE id=$N")"
check "  with a way to go on"              "Publish now" "$(curl -s -b "$PJ" "$BASE$E?publish=1")"
check "skip one"                           "publish=1#booklet" "$(post "$PJ" "$E/booklet/skip" -d item=dedication -d publish=1)"
check "  remembered"                       "(Skipped)" "$(curl -s -b "$PJ" "$BASE$E")"
post "$PJ" "$E/booklet/skip" -d "item=x,y" >/dev/null
check "  only known ones"                  "dedication" "$(sql "SELECT skipped FROM note_booklet_meta WHERE note_id=$N")"
post "$PJ" "$E/publish" >/dev/null
check "private notes publish without them" "published" "$(sql "SELECT status FROM notes WHERE id=$N")"
post "$PJ" "$E/library/on" >/dev/null
check "everyone: a description first"      "need short description and objectives" "$(curl -s -b "$PJ" "$BASE$E")"
check "  stays private"                    "0" "$(sql "SELECT in_library FROM notes WHERE id=$N")"
post "$PJ" "$E/unpublish" >/dev/null; post "$PJ" "$E/library/on" >/dev/null; post "$PJ" "$E/publish" >/dev/null
check "  the same the other way round"     "draft 1" "$(sql "SELECT status, in_library FROM notes WHERE id=$N")"
D=(--data-urlencode "summary=Pushes   and pulls" --data-urlencode "objectives=$(printf -- '- Say what a force is\n2. Draw one <b>')" --data-urlencode "dedication=For my mother")
check "another subject may not write"      "403" "$(post "$EJ" "$E/booklet" "${D[@]}")"
check "  nor a student"                    "403" "$(post "$SJ" "$E/booklet" "${D[@]}")"
post "$PJ" "$E/booklet" "${D[@]}" --data-urlencode "objectives=$(printf 'x%.0s' $(seq 1 201))" >/dev/null
check "too long is refused"                "under 200 letters" "$(curl -s -b "$PJ" "$BASE$E")"
post "$PJ" "$E/booklet" "${D[@]}" >/dev/null
check "saved, tidy"                        "Pushes and pulls|Say what a force is|Draw one <b>" "$(sql "SELECT CONCAT(n.summary, '|', REPLACE(m.objectives, '\n', '|')) FROM notes n JOIN note_booklet_meta m ON m.note_id = n.id WHERE n.id=$N")"
post "$PJ" "$E/publish" >/dev/null
check "now it can be published"            "published" "$(sql "SELECT status FROM notes WHERE id=$N")"
post "$PJ" "$E/booklet" -d summary= -d objectives= >/dev/null
check "public notes keep their details"    "Pushes and pulls" "$(sql "SELECT summary FROM notes WHERE id=$N")"
post "$PJ" "$E" -d kind=notes --data-urlencode "title=E2E Booklet Forces" -d form=2 -d subject=physics -d "topic_id=$TOPIC" -d summary= >/dev/null
check "  also in the other form"           "need a short summary" "$(cat "$WORK/last.html")"

echo "The booklet, for everyone"
H=$(curl -s "$BASE$L/print")
check "cover"                              "E2E Booklet Forces" "$H"
check "  volunteers by first name"         "Written by</strong> Chisomo</p>" "$H"
check "  dedication"                       "For my mother" "$H"
check "  objectives, escaped"              "Draw one &lt;b&gt;" "$H"
check "  contents"                         'class="bk-toc"' "$H"
check "  code for the website"             'class="bk-qr"' "$H"
refute "  not marked for students"         "For</strong> SMART Circle students" "$H"
check "buttons in the library"             "$L/booklet.pdf" "$(curl -s "$BASE$L")"
check "PDF"                                "200 application/pdf" "$(kind "$BASE$L/booklet.pdf")"
check "  a real one"                       "%PDF-1.5" "$(head -c 8 "$WORK/f.pdf")"
F=$(sql "SELECT path FROM generated_booklets WHERE note_id=$N"); G=$(sql "SELECT pages, audience FROM generated_booklets WHERE note_id=$N")
check "  kept"                             "5 public" "$G"
HD=$(curl -s -D - -o /dev/null "$BASE$L/booklet.pdf")
check "  a name to recognise"              "SMART Circle - E2E Booklet Forces.pdf" "$HD"
check "  shared caches only with the flag" "$([[ "$FEATURES" == on ]] && echo 's-maxage=86400' || echo 'private, no-cache')" "$HD"
TAG=$(grep -i '^etag' <<<"$HD" | cut -d' ' -f2 | tr -d '\r')
check "  not sent twice"                   "304" "$(code -H "If-None-Match: $TAG" "$BASE$L/booklet.pdf")"
check "  not made twice"                   "$F" "$(sql "SELECT path FROM generated_booklets WHERE note_id=$N")"
post "$PJ" "$E/text" --data-urlencode "body=## More" >/dev/null
check "a change gives a new one"           "200" "$(code -H "If-None-Match: $TAG" "$BASE$L/booklet.pdf")"
refute "  at another place"                "$F" "$(sql "SELECT path FROM generated_booklets WHERE note_id=$N")"
if [[ -n "${STORAGE_DIR:-}" ]]; then check "  the old file is gone" "1" "$(ls "$STORAGE_DIR/cache/booklets" | grep -c "^$N-")"; fi
check "the editor shows it"                "pages," "$(curl -s -b "$PJ" "$BASE$E")"
post "$PJ" "$E/booklet/again" >/dev/null
check "make it again"                      "0" "$(sql "SELECT COUNT(*) FROM generated_booklets WHERE note_id=$N")"
check "  never on GET"                     "405" "$(code -b "$PJ" "$BASE$E/booklet/again")"
check "  nor without the form token"       "403" "$(code -b "$PJ" -d x=1 "$BASE$E/booklet/again")"
check "files cannot be opened directly"    "404" "$(code "$BASE/storage/$F")"

echo "For students only"
post "$PJ" "$E/library/off" >/dev/null
check "no longer public"                   "404404" "$(code "$BASE$L/print")$(code "$BASE$L/booklet.pdf")"
check "honesty rule: not taught yet"       "303 text/html" "$(kind -b "$SJ" "$BASE/notes/$N/booklet.pdf" | sed 's/; charset=[^ ]*//;s/UTF-8//')"
check "  nor to print"                     "$BASE/notes/$N" "$(kind -b "$SJ" "$BASE/notes/$N/booklet")"
SCHOOL=$(sql "SELECT id FROM schools WHERE name='E2E Booklet Hill'")
sql "INSERT INTO topic_coverage (school_id, topic_id, status) VALUES ($SCHOOL, $TOPIC, 'covered')"
check "taught: the PDF"                    "200 application/pdf" "$(kind -b "$SJ" "$BASE/notes/$N/booklet.pdf")"
check "  never in a shared cache"          "private, no-cache" "$(curl -s -D - -o /dev/null -b "$SJ" "$BASE/notes/$N/booklet.pdf")"
check "  marked"                           "For</strong> SMART Circle students" "$(curl -s -b "$SJ" "$BASE/notes/$N/booklet")"
check "  offered at the end"               "/notes/$N/booklet.pdf" "$(curl -s -b "$SJ" "$BASE/notes/$N")"
post "$PJ" "$E/unpublish" >/dev/null; post "$PJ" "$E/checkpoint" >/dev/null; post "$PJ" "$E/text" --data-urlencode "body=E2E-LATER" >/dev/null
A=$(sql "SELECT assessment_id FROM note_blocks WHERE note_id=$N AND type='checkpoint'")
sql "INSERT INTO questions (form, subject, topic_id, type, prompt, marks) VALUES (2, 'physics', $TOPIC, 'short', 'E2E-BK why?', 1)"
sql "INSERT INTO assessment_questions (assessment_id, question_id, sort_order) SELECT $A, id, 1 FROM questions WHERE prompt='E2E-BK why?'"
post "$PJ" "$E/publish" >/dev/null
check "an exercise comes first"            "303" "$(kind -b "$SJ" "$BASE/notes/$N/booklet.pdf")"
check "  the page says so"                 "when you have finished" "$(curl -s -b "$SJ" "$BASE/notes/$N")"
H=$(curl -s -b "$PJ" "$BASE$E/booklet")
check "the tutor sees all of it"           "E2E-LATER" "$H"
refute "  but never the exercise"          "E2E-BK why" "$H"
check "  as a PDF too"                     "200 application/pdf" "$(kind -b "$PJ" "$BASE$E/booklet.pdf")"
check "  another subject does not"         "403" "$(code -b "$EJ" "$BASE$E/booklet")"

echo "Limits and cleaning up"
post "$PJ" "$E/library/on" >/dev/null
for i in $(seq 1 16); do sql "UPDATE notes SET summary='Version $i' WHERE id=$N"; R=$(kind "$BASE$L/booklet.pdf"); done
check "too many new ones: print instead"   "$L/print" "$R"
if [[ -n "${STORAGE_DIR:-}" ]]; then
    sql "UPDATE note_blocks SET assessment_id=NULL WHERE note_id=$N"
    post "$TJ" "$E/delete" >/dev/null
    check "deleted notes leave no files"   "0" "$(ls "$STORAGE_DIR/cache/booklets" | grep -c "^$N-" || true)"
fi

echo; echo "$PASS passed, $FAIL failed"
[[ $FAIL == 0 ]]
