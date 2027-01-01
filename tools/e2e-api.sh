#!/usr/bin/env bash
# End-to-end test of /api/v1: signing in with tokens that change, the honesty rule, nothing done twice, sync, files in parts,
# roles, and our own pages with the normal login.
#
# Needs an INSTALLED server and database access:
#   BASE_URL=... MYSQL="..." tools/e2e-api.sh
# Makes its own people (phones +26599750000x). Follows FEATURES (on | off | empty).
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"; API="$BASE/api/v1"
WORK="$(mktemp -d)"
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="(_token|csrf-token)" (value|content)="[^"]+"' | head -1 | sed -E 's/.*(value|content)="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
# J path.to.value <<< json
J() { php -r '$v = json_decode(stream_get_contents(STDIN), true); foreach (explode(".", $argv[1]) as $k) { $v = $v[$k] ?? null; } echo is_scalar($v) ? var_export($v, true) === "true" ? "true" : (string) $v : json_encode($v);' "$1"; }
get() { curl -s -H "Authorization: Bearer $1" "$API$2"; }
send() { local t=$1 p=$2 d=$3; shift 3; curl -s -H "Authorization: Bearer $t" -H 'Content-Type: application/json' -d "$d" "$@" "$API$p"; }
login() { curl -s -H 'Content-Type: application/json' -d "{\"phone\":\"$1\",\"password\":\"$2\",\"device_name\":\"Test phone\",\"platform\":\"android\"}" "$API/auth/login"; }
LESSONS=""
cleanup() { sql "DELETE FROM notes WHERE title LIKE 'E2E Api%'; DELETE FROM lessons WHERE title LIKE 'E2E Api%'; DELETE FROM users WHERE phone LIKE '+26599750000%'; DELETE FROM schools WHERE name='E2E Api School'"; }
trap 'cleanup; rm -rf "${DIR:-$WORK/none}"; rm -rf "$WORK"' EXIT
cleanup; sql "DELETE FROM login_attempts; DELETE FROM rate_limits"

if [[ "${FEATURES:-}" == off ]]; then
    echo "Flag off"
    check "nothing there, said in JSON" '"code":"not_found"' "$(curl -s "$API/me")"
    check "  nor signing in" '"code":"not_found"' "$(login 0999123456 correct-horse-1)"
    echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]; exit
fi

HASH=$(php -r 'echo password_hash("api-pass-1", PASSWORD_DEFAULT);')
TUTOR=$(sql "SELECT id FROM users WHERE phone='+265999123456'")
sql "INSERT INTO schools (name) VALUES ('E2E Api School')"; SCHOOL=$(sql "SELECT id FROM schools WHERE name='E2E Api School'")
i=0; for who in "student Api Learner" "head_teacher Api Head" "student Api New" "alumni Api Alum" "partner Api Partner"; do i=$((i+1))
    sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('${who%% *}', '${who#* }', '+26599750000$i', 'female', '$HASH')"; done
S=$(sql "SELECT id FROM users WHERE phone='+265997500001'"); N=$(sql "SELECT id FROM users WHERE phone='+265997500003'")
sql "INSERT INTO student_profiles (user_id, school_id, form, track, agreement_accepted_at, guardian_confirmed_at) VALUES ($S, $SCHOOL, 2, 'general', NOW(), NOW())"
sql "INSERT INTO student_profiles (user_id, school_id, form, track) VALUES ($N, $SCHOOL, 2, 'general')"
T1=$(sql "SELECT id FROM topics WHERE form=2 AND subject='biology' AND parent_id IS NULL ORDER BY id LIMIT 1")
T2=$(sql "SELECT id FROM topics WHERE form=2 AND subject='biology' AND parent_id IS NULL ORDER BY id LIMIT 1 OFFSET 1")
sql "INSERT INTO topic_coverage (school_id, topic_id, status) VALUES ($SCHOOL, $T1, 'covered')"
SHA=$(printf 'abcdefghij' | sha256sum | cut -d' ' -f1)
for n in 1 2; do t=T$n
    sql "INSERT INTO lessons (title, summary, subject, form, topic_id, status, published_at, duration_ms, size_bytes, created_by, sha256) VALUES ('E2E Api lesson $n', 'WORDS$n', 'biology', 2, ${!t}, 'published', NOW(), 600000, 10, $TUTOR, '$SHA')"
    sql "INSERT INTO notes (title, summary, subject, form, topic_id, status, published_at, created_by) VALUES ('E2E Api notes $n', 'NOTEWORDS$n', 'biology', 2, ${!t}, 'published', NOW(), $TUTOR)"
    sql "INSERT INTO note_blocks (note_id, type, body, sort_order) SELECT id, 'text', 'BLOCK$n', 1 FROM notes WHERE title='E2E Api notes $n'"
done
L1=$(sql "SELECT id FROM lessons WHERE title='E2E Api lesson 1'"); L2=$(sql "SELECT id FROM lessons WHERE title='E2E Api lesson 2'")
N1=$(sql "SELECT id FROM notes WHERE title='E2E Api notes 1'"); N2=$(sql "SELECT id FROM notes WHERE title='E2E Api notes 2'")

echo "Signing in"
check "no token" '"code":"sign_in"' "$(curl -s "$API/me")"; check "  is 401" 401 "$(code "$API/me")"
refute "  and makes no session" "Set-Cookie" "$(curl -s -D - -o /dev/null "$API/me")"
check "a wrong password" '"code":"sign_in_failed"' "$(login 0997500001 wrong)"
R=$(login 0997500001 api-pass-1); A=$(J data.access_token <<<"$R"); F=$(J data.refresh_token <<<"$R")
check "tokens" "900" "$(J data.expires_in <<<"$R")"; refute "  no password in it" "password_hash" "$R"
check "who am I" "Api Learner" "$(get "$A" /me)"
check "a changed token is refused" '"code":"token_expired"' "$(get "${A}x" /me)"
check "a refresh token does not open pages" 401 "$(code -H "Authorization: Bearer $F" "$API/me")"
check "the other header works too" "Api Learner" "$(curl -s -H "X-Access-Token: $A" "$API/me")"
R2=$(curl -s -d "{\"refresh_token\":\"$F\"}" "$API/auth/refresh"); A=$(J data.access_token <<<"$R2"); F2=$(J data.refresh_token <<<"$R2")
check "refreshed" "Api Learner" "$(get "$A" /me)"
R3=$(curl -s -d "{\"refresh_token\":\"$F\"}" "$API/auth/refresh"); A=$(J data.access_token <<<"$R3"); F3=$(J data.refresh_token <<<"$R3")
check "a lost answer: once more within seconds" "Api Learner" "$(get "$A" /me)"
sql "UPDATE api_devices SET rotated_at = NOW() - INTERVAL 1 HOUR WHERE user_id=$S"
check "a guess signs nobody out" '"code":"sign_in"' "$(curl -s -d '{"refresh_token":"a.b.c"}' "$API/auth/refresh")"; check "  still in" 200 "$(code -H "Authorization: Bearer $A" "$API/me")"
check "an old token used later" '"code":"sign_in"' "$(curl -s -d "{\"refresh_token\":\"$F2\"}" "$API/auth/refresh")"
check "  signs the device out" 401 "$(code -H "Authorization: Bearer $A" "$API/me")"
check "  the newest one too" '"code":"sign_in"' "$(curl -s -d "{\"refresh_token\":\"$F3\"}" "$API/auth/refresh")"
check "  and is written down" "1" "$(sql "SELECT COUNT(*) FROM audit_log WHERE action='api_token_reuse' AND user_id=$S")"
A=$(login 0997500001 api-pass-1 | J data.access_token); OLD=$(login 0997500001 api-pass-1 | J data.access_token)
check "two devices" "2" "$(get "$A" /devices | grep -o '"platform"' | wc -l)"
D=$(get "$OLD" /devices | php -r 'foreach (json_decode(stream_get_contents(STDIN), true)["data"] as $d) { if ($d["this_device"]) { echo $d["id"]; } }')
check "sign the other out" "true" "$(send "$A" "/devices/$D/sign-out" '{}' | J data.signed_out)"; check "  done" 401 "$(code -H "Authorization: Bearer $OLD" "$API/me")"
AT=$(login 0999123456 correct-horse-1 | J data.access_token)
DT=$(get "$AT" /devices | J data.0.id)
check "nobody else's device" '"code":"not_found"' "$(send "$A" "/devices/$DT/sign-out" '{}')"
AN=$(login 0997500003 api-pass-1 | J data.access_token)
check "the agreement comes first" '"code":"agreement_needed"' "$(get "$AN" /notes)"; check "  but they may see who they are" "true" "$(get "$AN" /me | J data.agreement_needed)"

echo "The honesty rule"
Q=$(get "$A" "/lessons?limit=200")
check "taught: open" "WORDS1" "$Q"; check "not taught: the title" "E2E Api lesson 2" "$Q"; refute "  and nothing else" "WORDS2" "$Q"
check "the closed lesson" '"code":"not_open_yet"' "$(get "$A" "/lessons/$L2")"; check "  nor its file" 403 "$(code -H "Authorization: Bearer $A" "$API/lessons/$L2/file")"
check "  nor its progress" '"code":"not_open_yet"' "$(send "$A" "/lessons/$L2/progress" '{"position":5}')"
check "the closed notes" '"code":"not_open_yet"' "$(get "$A" "/notes/$N2")"; check "the open notes" "BLOCK1" "$(get "$A" "/notes/$N1")"
Q=$(get "$A" "/search?q=E2E%20Api"); check "search finds both" "E2E Api notes 2" "$Q"; refute "closed words are not searched" "E2E" "$(get "$A" "/search?q=NOTEWORDS2")"
check "the topic list says so" '"state"' "$(get "$A" "/topics/$T2" | J data.access)"

echo "Files in parts"
check "a missing file is said" '"code":"not_found"' "$(get "$A" "/lessons/$L1/file")"
DIR="${STORAGE_DIR:?}/lessons/$L1"; mkdir -p "$DIR"; printf abcde >"$DIR/part-000.bin"; printf fghij >"$DIR/part-001.bin"
check "the whole file" "abcdefghij" "$(get "$A" "/lessons/$L1/file")"
H=$(curl -s -i -H "Authorization: Bearer $A" -H 'Range: bytes=3-6' "$API/lessons/$L1/file")
check "a part" "206" "$H"; check "  which one" "Content-Range: bytes 3-6/10" "$H"; check "  across two files" "defg" "$(tail -1 <<<"$H")"
check "beyond the end" 416 "$(code -H "Authorization: Bearer $A" -H 'Range: bytes=50-' "$API/lessons/$L1/file")"
check "the details" "WORDS1" "$(get "$A" "/lessons/$L1")"; check "keeps the place" "true" "$(send "$A" "/lessons/$L1/progress" '{"position":60000,"furthest":60000}' | J data.saved)"
check "  and gives it back" "60000" "$(get "$A" "/lessons/$L1" | J data.resume_at)"

echo "Nothing twice"
ASK="{\"topic_id\":$T1,\"struggle_type\":\"idea\",\"details\":\"I get lost at the beginning\"}"
check "a key is needed" '"code":"key_needed"' "$(send "$A" /requests "$ASK")"
check "a mistake" '"field":"struggle_type"' "$(send "$A" /requests "{\"topic_id\":$T1}" -H 'Idempotency-Key: e2e-key-0001')"
check "  frees the key" '"outcome":"requested"' "$(send "$A" /requests "$ASK" -H 'Idempotency-Key: e2e-key-0001')"
H=$(send "$A" /requests "$ASK" -H 'Idempotency-Key: e2e-key-0001' -D -)
check "again: the same answer" '"outcome":"requested"' "$H"; check "  marked as such" "Idempotent-Replay: true" "$H"
check "  one request" "1" "$(sql "SELECT COUNT(*) FROM topic_requests WHERE user_id=$S")"
check "the key for something else" '"code":"key_reused"' "$(send "$A" /requests "{\"topic_id\":$T2}" -H 'Idempotency-Key: e2e-key-0001')"
check "my requests" '"status":"open"' "$(get "$A" /requests)"
check "in the audit log" "1" "$(sql "SELECT COUNT(*) FROM audit_log WHERE user_id=$S AND action='api_write' AND details='/api/v1/requests'")"

echo "Saving data"
TAG=$(curl -s -D - -o /dev/null -H "Authorization: Bearer $A" "$API/topics" | tr -d '\r' | grep -i '^etag' | cut -d' ' -f2)
check "unchanged: 304" 304 "$(code -H "Authorization: Bearer $A" -H "If-None-Match: $TAG" "$API/topics")"
P=$(get "$A" "/topics?limit=2"); C=$(J next_cursor <<<"$P"); check "pages" "2" "$(grep -o '"objectives"' <<<"$P" | wc -l)"
refute "  the next one is another" "$(J data.0.id <<<"$P")," "$(get "$A" "/topics?limit=2&cursor=$C" | J data.0.id),"
check "  a wrong cursor" '"code":"bad_cursor"' "$(get "$A" "/topics?cursor=zzz")"

echo "Sync"
Y=$(send "$A" /sync '{"client":"e2e-client-1"}'); C=$(J data.cursor <<<"$Y")
check "everything first" "true" "$(J data.full <<<"$Y")"; check "  with the notes" "E2E Api notes 1" "$Y"; refute "  without closed words" "NOTEWORDS2" "$Y"
Y=$(send "$A" /sync "{\"client\":\"e2e-client-1\",\"cursor\":\"$C\"}"); check "then nothing" '"changed":{},"removed":{}' "$Y"
sql "DELETE FROM topic_coverage WHERE school_id=$SCHOOL; DELETE FROM notes WHERE id=$N2"
Y=$(send "$A" /sync "{\"client\":\"e2e-client-1\",\"cursor\":\"$C\"}")
check "closed again: the device is told" "\"id\":$T1," "$Y"; refute "  and loses the words" "NOTEWORDS1" "$Y"; check "  what is gone" "\"notes\":[$N2]" "$Y"
check "the answer was lost: told again" "\"notes\":[$N2]" "$(send "$A" /sync "{\"client\":\"e2e-client-1\",\"cursor\":\"$C\"}")"
check "an unknown cursor: everything" "true" "$(send "$A" /sync '{"client":"e2e-client-1","cursor":"x"}' | J data.full)"

echo "Roles"
AH=$(login 0997500002 api-pass-1 | J data.access_token); AL=$(login 0997500004 api-pass-1 | J data.access_token)
check "a student sees no members" '"code":"forbidden"' "$(get "$A" /members)"; check "  nor moderation" '"code":"forbidden"' "$(get "$A" /moderation)"
check "the tutor does" "Api Learner" "$(get "$AT" "/members?limit=200")"
check "the tutor's queue" '"data"' "$(get "$AT" /admin/actions)"; check "the requests" '"struggles"' "$(get "$AT" /admin/requests)"
RID=$(sql "SELECT id FROM topic_requests WHERE user_id=$S"); check "plan one" "true" "$(send "$AT" "/admin/requests/$RID/status" '{"status":"planned"}' | J data.saved)"
check "a head teacher without a school" '"code":"no_school"' "$(get "$AH" /school/summary)"
K='Idempotency-Key: e2e-key-0002'
check "a student asks the alumni" '"id"' "$(send "$A" /alumni/questions '{"topic":"loans","question":"How do I apply for a loan?"}' -H "$K")"
Q=$(get "$AL" /alumni/questions); check "an alumnus sees it" "A Form 2 student" "$Q"; refute "  without the name" "Learner" "$Q"
check "  and may not advise yet" '"code":"invalid"' "$(send "$AL" "/alumni/questions/$(J data.0.id <<<"$Q")/answers" '{"body":"Just do as I say, it works."}' -H "$K")"
check "guests read the library" '"next_cursor"' "$(curl -s "$API/library")"; check "a wrong guardian link" '"code":"not_found"' "$(curl -s "$API/guardians/abc")"
check "notifications" '"unread"' "$(get "$A" /notifications)"
check "described for programmers" '"openapi":"3.1.0"' "$(curl -s "$API/openapi.json")"
check "nothing at a wrong address" '"code":"not_found"' "$(get "$A" /nowhere)"; check "  or with a wrong method" '"code":"method_not_allowed"' "$(send "$A" /topics '{}')"
check "not JSON" '"code":"not_json"' "$(send "$A" /sync '{oops')"
if [[ "${FEATURES:-}" == on ]]; then
    (sleep 1; sql "INSERT INTO notifications (user_id, type, title) VALUES ($S, 'test', 'E2E live news')") &
    check "news at once" "E2E live news" "$(curl -s -N -m 5 -H "Authorization: Bearer $A" "$API/stream" || true)"; wait
else
    check "no live stream here" '"code":"not_found"' "$(get "$A" /stream)"
fi

echo "Our own pages, with the normal login"
CJ="$WORK/c"; T=$(token "$CJ" "$BASE/login"); curl -s -o /dev/null -b "$CJ" -c "$CJ" --data-urlencode "_token=$T" -d phone=0997500001 -d password=api-pass-1 "$BASE/login"
M=$(curl -s -b "$CJ" "$API/me"); check "the session works" "Api Learner" "$M"
check "a forged request does not" '"code":"form_expired"' "$(curl -s -b "$CJ" -d '{}' "$API/notifications/read")"
check "  with the page's token it does" '"unread":0' "$(curl -s -b "$CJ" -H "X-CSRF-Token: $(J data.csrf_token <<<"$M")" -d '{}' "$API/notifications/read")"
check "the profile lists the phone" "Test phone" "$(curl -s -b "$CJ" "$BASE/profile")"
T=$(token "$CJ" "$BASE/profile"); D=$(get "$A" /devices | J data.0.id)
curl -s -o /dev/null -b "$CJ" -c "$CJ" --data-urlencode "_token=$T" "$BASE/profile/devices/$D/sign-out"; check "  and signs it out" 401 "$(code -H "Authorization: Bearer $A" "$API/me")"
A=$(login 0997500001 api-pass-1 | J data.access_token); sql "UPDATE users SET password_hash='$HASH ' WHERE id=$S"
check "a new password signs devices out" 401 "$(code -H "Authorization: Bearer $A" "$API/me")"

echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
