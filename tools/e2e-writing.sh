#!/usr/bin/env bash
# End-to-end test of the writing studio: guides, private drafts on two devices, sending, a teacher's answer, and re-checks.
# The checklist and the joining of drafts on the device are tested in tests/js/writing.test.mjs.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client; see tools/e2e-all.sh.
# Uses people +26599880000x.
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="(_token|csrf-token)" (value|content)="[^"]+"' | head -1 | sed -E 's/.*(value|content)="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
login() { local T; T=$(token "$1" "$BASE/login"); curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$T" --data-urlencode "phone=$2" --data-urlencode "password=$3" "$BASE/login"; }
post() { local jar=$1 action=$2 T; shift 2; T=$(token "$jar" "$BASE/dashboard"); curl -s -o "$WORK/last.html" -w '%{http_code} %{redirect_url}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }
json() { local T; T=$(token "$1" "$BASE/dashboard"); curl -s -w '\n%{http_code}' -b "$1" -c "$1" -H "X-CSRF-Token: $T" -H 'Content-Type: application/json' --data-binary "$3" "$BASE$2"; }

sql "DELETE FROM login_attempts"
HASH=$(php -r 'echo password_hash("student-pass-1", PASSWORD_DEFAULT);')
sql "INSERT INTO schools (name, district) VALUES ('E2E Writing Hill', 'Mzimba')"
sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', 'Wezi Writer', '+265998800001', 'female', '$HASH'), ('student', 'Oscar Other', '+265998800004', 'male', '$HASH'), ('team', 'Ella English', '+265998800002', 'female', '$HASH'), ('team', 'Paul Physics', '+265998800003', 'male', '$HASH')"
sql "INSERT INTO student_profiles (user_id, form, track, school_id, agreement_accepted_at, guardian_confirmed_at) SELECT id, 1, 'general', (SELECT id FROM schools WHERE name='E2E Writing Hill'), NOW(), NOW() FROM users WHERE phone IN ('+265998800001', '+265998800004')"
sql "INSERT INTO team_profiles (user_id, subjects, status, agreement_version, agreed_at) SELECT id, IF(full_name LIKE 'Ella%', 'english', 'physics'), 'active', '2026-11', NOW() FROM users WHERE phone IN ('+265998800002', '+265998800003')"
S="$WORK/s.txt"; O="$WORK/o.txt"; E="$WORK/e.txt"; P="$WORK/p.txt"; TJ="$WORK/t.txt"
login "$S" 0998800001 student-pass-1; login "$O" 0998800004 student-pass-1; login "$E" 0998800002 student-pass-1; login "$P" 0998800003 student-pass-1; login "$TJ" 0999123456 correct-horse-1

echo "Guides, without an account"
check "English leads here"                 'href="/english/writing"' "$(curl -s "$BASE/english")"
H=$(curl -s "$BASE/english/writing")
for k in casual-letter business-letter speech composition short-story article report debate dialogue letter-to-a-teacher; do
    check "$k: listed, explained, written" "yes200200" "$([[ "$H" == *"/english/writing/$k\""* ]] && echo yes)$(code "$BASE/english/writing/$k")$(code "$BASE/english/writing/$k/write")"
done
check "the example explains itself"        "The name is not known, so this greeting is right." "$(curl -s "$BASE/english/writing/business-letter")"
check "no such kind"                       "404404" "$(code "$BASE/english/writing/poem")$(code "$BASE/english/writing/poem/write")"
check "visitors have no drafts here"       "303" "$(code "$BASE/english/writing/drafts")"
refute "  and nobody to send to"           "Send to my teacher" "$(curl -s "$BASE/english/writing/speech/write")"
sql "REPLACE INTO settings (name, value) VALUES ('tutor_whatsapp', '+265991234567')"
U=/english/writing/letter-to-a-teacher/write
check "members get the tutor's number"     "265991234567" "$(curl -s -b "$S" "$BASE$U")"
refute "  visitors do not"                 "265991234567" "$(curl -s "$BASE$U" | grep data-guide)"

echo "Drafts"
A=01900000-0000-7000-8000-00000000000a; D1=01911111-1111-7111-8111-111111111111; D2=01922222-2222-7222-8222-222222222222
draft() { echo "{\"uid\":\"$A\",\"device\":\"$1\",\"rev\":$2,\"kind\":\"speech\",\"title\":\" My   speech \",\"prompt\":\"\",\"edited\":$3,\"parts\":{\"opening\":\"$4\",\"strange\":\"x\"}}"; }
check "saved"                              "{\"uid\":\"$A\",\"rev\":1}" "$(json "$S" /english/writing/drafts "$(draft $D1 0 1000 one)")"
check "  clean"                            'My speech {"opening":"one"}' "$(sql "SELECT title, parts FROM writing_drafts")"
check "saved again by the same device"     '"rev":2' "$(json "$S" /english/writing/drafts "$(draft $D1 0 2000 two)")"
json "$S" /english/writing/drafts "$(draft $D1 1 1500 late)" >/dev/null
check "  something older changes nothing"  '{"opening":"two"}' "$(sql "SELECT parts FROM writing_drafts")"
check "another device that has seen it"    "{\"uid\":\"$A\",\"rev\":3}" "$(json "$S" /english/writing/drafts "$(draft $D2 2 3000 three)")"
R=$(json "$S" /english/writing/drafts "$(draft $D1 2 4000 mine)")
refute "changed on both: a name of its own" "$A" "$R"
check "  nothing is lost"                  '{"opening":"mine"} {"opening":"three"}' "$(sql "SELECT GROUP_CONCAT(parts ORDER BY id DESC SEPARATOR ' ') FROM writing_drafts")"
check "  once, however often it is sent"   "2" "$(json "$S" /english/writing/drafts "$(draft $D1 2 5000 mine2)" >/dev/null; sql "SELECT COUNT(*) FROM writing_drafts")"
check "the other device gets them all"     'mine2' "$(curl -s -b "$S" "$BASE/english/writing/drafts")"
check "another student sees none"          '{"drafts":[],"sent":[]}' "$(curl -s -b "$O" "$BASE/english/writing/drafts")"
check "  and has the same number of their own" "{\"uid\":\"$A\",\"rev\":1}" "$(json "$O" /english/writing/drafts "$(draft $D1 0 1000 other)")"
check "a tutor cannot ask for them"        "403" "$(code -b "$TJ" "$BASE/english/writing/drafts")"
check "a strange draft"                    "422" "$(json "$S" /english/writing/drafts '{"uid":"x","kind":"speech","parts":{}}' | tail -1)"
check "  too long"                         "too long" "$(json "$S" /english/writing/drafts "$(draft $D1 0 6000 "$(head -c 31000 /dev/zero | tr '\0' a)")")"
check "no form token"                      "403" "$(code -b "$S" -H 'Content-Type: application/json' --data-binary '{}' "$BASE/english/writing/drafts")"
json "$O" /english/writing/drafts/delete "{\"uid\":\"$A\"}" >/dev/null
check "deleting takes only one's own"      "2" "$(sql "SELECT COUNT(*) FROM writing_drafts")"
check "never on GET"                       "405" "$(code -b "$S" "$BASE/english/writing/drafts/delete")"

echo "Sending"
LONG=$(for i in $(seq 1 30); do printf 'We need more trees here. '; done)
piece() { echo "{\"key\":\"01933333-3333-7333-8333-33333333333$1\",\"uid\":\"$A\",\"kind\":\"speech\",\"title\":\"Trees <b>\",\"prompt\":\"Speak\",\"parts\":{\"greeting\":\"Good morning.\",\"middle\":\"$2\"}}"; }
check "too short"                          "at least 100 words" "$(json "$S" /english/writing/send "$(piece 1 Short.)")"
R=$(json "$S" /english/writing/send "$(piece 1 "$LONG")"); ID=$(grep -oE '"id":[0-9]+' <<<"$R" | grep -oE '[0-9]+')
check "sent"                               "200" "$R"
check "  the same one again: still one"    "\"id\":$ID" "$(json "$S" /english/writing/send "$(piece 1 "$LONG")")"
check "  the tutor hears of it"            "1" "$(sql "SELECT COUNT(*) FROM notifications WHERE type='to_mark' AND title='To read: Trees <b>'")"
json "$S" /english/writing/send "$(piece 2 "$LONG")" >/dev/null; json "$S" /english/writing/send "$(piece 3 "$LONG")" >/dev/null
check "three may wait, not four"           "3 pieces waiting" "$(json "$S" /english/writing/send "$(piece 4 "$LONG")")"
check "the student sees it"                "Your teacher will read it" "$(curl -s -b "$S" "$BASE/english/writing/sent/$ID")"
check "  another student does not"         "404" "$(code -b "$O" "$BASE/english/writing/sent/$ID")"

echo "A teacher's answer"
check "in the marking list"                "/studio/writing/$ID" "$(curl -s -b "$E" "$BASE/studio/marking")"
refute "  not of other subjects"           "/studio/writing/$ID" "$(curl -s -b "$P" "$BASE/studio/marking")"
check "  who may not open it"              "403 403" "$(code -b "$P" "$BASE/studio/writing/$ID") $(post "$P" "/studio/writing/$ID" -d did_well=x)"
check "  nor may students"                 "403" "$(code -b "$S" "$BASE/studio/writing/$ID")"
check "escaped"                            "Trees &lt;b&gt;" "$(curl -s -b "$E" "$BASE/studio/writing/$ID")"
M=(-d 'marks[layout]=got_it' -d 'marks[ideas]=got_it' -d 'marks[order]=not_yet' -d 'marks[words]=partly' -d 'marks[accuracy]=got_it')
check "needs something that went well"     "422" "$(post "$E" "/studio/writing/$ID" "${M[@]}" -d 'next_step=Plan first.')"
check "  and a next step"                  "Give the next step" "$(post "$E" "/studio/writing/$ID" "${M[@]}" -d 'did_well=Clear.' >/dev/null; cat "$WORK/last.html")"
check "answered"                           "303" "$(post "$E" "/studio/writing/$ID" "${M[@]}" -d 'did_well=Clear voice.' -d 'next_step=Plan first.' -d 'part_notes[middle]=Say it once.')"
H=$(curl -s -b "$S" "$BASE/english/writing/sent/$ID")
check "the student reads it"               "Clear voice." "$H"
check "  with the note beside the part"    "Say it once." "$H"
check "  encouraging words"                "Not yet" "$H"
check "  and may send it again"            "#draft=$A" "$H"
check "  was told once"                    "1" "$(post "$E" "/studio/writing/$ID" "${M[@]}" -d 'did_well=Clear voice!' -d 'next_step=Plan first.' >/dev/null; sql "SELECT COUNT(*) FROM notifications WHERE link='/english/writing/sent/$ID'")"

echo "Re-checks"
check "needs a reason"                     "422" "$(post "$S" "/english/writing/sent/$ID/recheck" -d reason=why)"
check "only one's own"                     "404" "$(post "$O" "/english/writing/sent/$ID/recheck" -d 'reason=Please look at the order again.')"
check "asked"                              "303" "$(post "$S" "/english/writing/sent/$ID/recheck" -d 'reason=Please look at the order again.')"
check "  once at a time"                   "422" "$(post "$S" "/english/writing/sent/$ID/recheck" -d 'reason=Please look at the order again.')"
check "in the teacher's list"              "/studio/writing/$ID#recheck" "$(curl -s -b "$E" "$BASE/studio/rechecks")"
check "  answer that before anything else" "Answer that first" "$(post "$E" "/studio/writing/$ID" "${M[@]}" -d did_well=x -d next_step=y >/dev/null; cat "$WORK/last.html")"
check "  another subject may not"          "403" "$(post "$P" "/studio/writing/$ID/recheck" -d 'reply=No, it stays.')"
check "changed"                            "303" "$(post "$E" "/studio/writing/$ID/recheck" "${M[@]}" -d 'marks[order]=partly' -d 'reply=You are right, there is an order.')"
H=$(curl -s -b "$S" "$BASE/english/writing/sent/$ID")
check "  the student sees what"            "Changed: Order" "$H"
check "  every decision is kept"           "not_yet partly changed" "$(sql "SELECT JSON_UNQUOTE(JSON_EXTRACT(old_marks, '\$.order')), JSON_UNQUOTE(JSON_EXTRACT(new_marks, '\$.order')), status FROM writing_rechecks")"
sql "UPDATE writing_pieces SET marked_at = NOW() - INTERVAL 8 DAY WHERE id = $ID"
check "after 7 days no more"               "422" "$(post "$S" "/english/writing/sent/$ID/recheck" -d 'reason=Please look at the words again.')"
sql "DELETE FROM users WHERE phone = '+265998800001'"
check "nothing stays of a deleted student" "0 0 0" "$(sql "SELECT (SELECT COUNT(*) FROM writing_drafts), (SELECT COUNT(*) FROM writing_pieces), (SELECT COUNT(*) FROM writing_rechecks)")"

echo; echo "$PASS passed, $FAIL failed"
[[ $FAIL == 0 ]]
