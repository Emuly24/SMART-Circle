#!/usr/bin/env bash
# End-to-end test of what a stronger host can switch on, and of what runs without it: shared copies of public pages, the server's own
# timer, messages to phones, the live bell, search through whole notes, sums of visits, ready-made drawings.
#
#   BASE_URL=... MYSQL="..." STORAGE_DIR=... tools/e2e-host.sh
# Makes its own notes ("E2E Host ...") and student (+265997600001). Follows FEATURES (on | off | empty). Sends nothing to a real push service.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"; F="${FEATURES:-default}"; SECRETS="$(dirname "${STORAGE_DIR:?}")/secrets.php"
WORK="$(mktemp -d)"; PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="(_token|csrf-token)" (value|content)="[^"]+"' | head -1 | sed -E 's/.*(value|content)="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
login() { curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$(token "$1" "$BASE/login")" --data-urlencode "phone=$2" --data-urlencode "password=$3" "$BASE/login"; }
post() { local jar=$1 action=$2 T; shift 2; T=$(token "$jar" "$BASE/profile"); curl -s -w ' %{http_code}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }
site() { SMARTCIRCLE_SECRETS="$SECRETS" php "$@"; }
trap 'rm -rf "$WORK"' EXIT
on() { [[ "$F" == on ]]; }

sql "DELETE FROM login_attempts; DELETE FROM notes WHERE title LIKE 'E2E Host%'; DELETE FROM users WHERE phone='+265997600001'"
sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', 'Host Student', '+265997600001', 'female', '$(php -r 'echo password_hash("host-pass-1", PASSWORD_DEFAULT);')')"
ME=$(sql "SELECT id FROM users WHERE phone='+265997600001'")
sql "INSERT INTO student_profiles (user_id, form, track, agreement_accepted_at, guardian_confirmed_at) VALUES ($ME, 1, 'general', NOW(), NOW())"
SJ="$WORK/s.txt"; TJ="$WORK/t.txt"; login "$SJ" 0997600001 host-pass-1; login "$TJ" 0999123456 correct-horse-1
check "signed in" "My profile" "$(curl -s -b "$SJ" "$BASE/profile")"

echo "Public pages for a shared copy"
H=$(curl -s -D - -o /dev/null "$BASE/library")
if on; then
    check "may be shared" "Cache-Control: public, max-age=0, s-maxage=300" "$H"; refute "  without any cookie" "Set-Cookie" "$H"
    check "  a form is not shared" "private" "$(curl -s -D - -o /dev/null "$BASE/login")"
    check "  with our cookie it is private" "private" "$(curl -s -b "sc_v=$(printf 'a%.0s' {1..32})" -D - -o /dev/null "$BASE/library")"
    T=$(curl -s -D - -o /dev/null "$BASE/library" | grep -i '^etag' | cut -d' ' -f2 | tr -d '\r'); check "  unchanged: not sent again" 304 "$(code -H "If-None-Match: $T" "$BASE/library")"
else refute "private" "Cache-Control: public" "$H"; fi
check "a member's page is never shared" "private" "$(curl -s -b "$SJ" -D - -o /dev/null "$BASE/library")"
check "  nor one without cookies that needs signing in" "303" "$(code "$BASE/dashboard")"

echo "Search through whole notes"
TOPIC=$(sql "SELECT id FROM topics WHERE form=1 AND subject='biology' AND parent_id IS NULL ORDER BY sort_order LIMIT 1")
sql "INSERT INTO notes (title, form, subject, topic_id, created_by) VALUES ('E2E Host cells', 1, 'biology', $TOPIC, 1)"; NOTE=$(sql "SELECT id FROM notes WHERE title='E2E Host cells'")
sql "INSERT INTO note_blocks (note_id, sort_order, type, body) VALUES ($NOTE, 10, 'text', '# First part'), ($NOTE, 20, 'text', CONCAT('# Second part\n', REPEAT('plain words here. ', 60), 'Zygomorphic flowers, at the very end.'))"
LIST=$(curl -s -b "$TJ" "$BASE/studio/notes/board-list"); refute "the picker's own copy stops before it" "Zygomorphic" "$LIST"
check "the site finds it" "{\"found\":[{\"id\":$NOTE,\"parts\":[1]}]}" "$(curl -s -b "$TJ" "$BASE/studio/notes/board-search?q=zygomorph")"
check "  both words needed" '{"found":[]}' "$(curl -s -b "$TJ" "$BASE/studio/notes/board-search?q=zygomorph+volcanoes")"
check "  signs are only signs" '{"found":[]}' "$(curl -s -b "$TJ" -G --data-urlencode 'q=%"*+-(' "$BASE/studio/notes/board-search")"
check "  not for students" 403 "$(code -b "$SJ" "$BASE/studio/notes/board-search?q=zygomorph")"
check "  the index" "$(on && echo 1 || echo 0)" "$(sql "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND INDEX_NAME='ft_note_blocks_body'")"

echo "Sums of visits"
sql "DELETE FROM visit_days; INSERT INTO page_views (visitor, role, path, seconds, created_at) VALUES ('hosttest00000001', 'guest', '/', 30, NOW() - INTERVAL 40 DAY), ('hosttest00000001', 'guest', '/about', 30, NOW() - INTERVAL 40 DAY), ('hosttest00000002', 'guest', '/', NULL, NOW() - INTERVAL 40 DAY)"
sql "UPDATE scheduled_jobs SET last_run_at=NULL WHERE name='visit_days'"; curl -s -o /dev/null "$BASE/about"; sleep 0.3
if [[ "$F" == off ]]; then
    check "not added up" "0" "$(sql "SELECT COUNT(*) FROM visit_days")"; refute "  nor shown" "Month by month" "$(curl -s -b "$TJ" "$BASE/studio/report")"
else
    check "added up by day" "3 2 60" "$(sql "SELECT views, visitors, seconds FROM visit_days WHERE day = DATE(NOW() - INTERVAL 40 DAY)")"
    check "  never today, which is not over" "0" "$(sql "SELECT COUNT(*) FROM visit_days WHERE day >= CURDATE()")"
    check "  month by month in the report" "Month by month" "$(curl -s -b "$TJ" "$BASE/studio/report")"
fi

echo "The server's own timer"
if on; then
    sql "UPDATE scheduled_jobs SET last_run_at=NULL WHERE name='seat_checks'"; curl -s -o /dev/null "$BASE/about"; sleep 0.3
    refute "without a timer, visits do the work" "NULL" "$(sql "SELECT last_run_at FROM scheduled_jobs WHERE name='seat_checks'")"
    site "$ROOT/bin/jobs.php" && R=0 || R=$?; check "the timer runs" 0 "$R"
    sql "UPDATE scheduled_jobs SET last_run_at=NULL WHERE name='seat_checks'"; curl -s -o /dev/null "$BASE/about"; sleep 0.3
    check "  then visits leave it alone" "NULL" "$(sql "SELECT last_run_at FROM scheduled_jobs WHERE name='seat_checks'")"
    site "$ROOT/bin/jobs.php"; refute "  and the timer does it" "NULL" "$(sql "SELECT last_run_at FROM scheduled_jobs WHERE name='seat_checks'")"
    sql "UPDATE scheduled_jobs SET last_run_at=NOW() - INTERVAL 11 MINUTE WHERE name='worker'; UPDATE scheduled_jobs SET last_run_at=NULL WHERE name='seat_checks'"; curl -s -o /dev/null "$BASE/about"; sleep 0.3
    refute "  a timer that stopped: visits again" "NULL" "$(sql "SELECT last_run_at FROM scheduled_jobs WHERE name='seat_checks'")"
else check "switched off: says so" "background_jobs is off" "$(site "$ROOT/bin/jobs.php" 2>&1 || true)"; fi
check "not reachable from the web" 404 "$(code "$BASE/bin/jobs.php")"

echo "Messages to phones, and the live bell"
KEY=BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4; AUTH=BTBZMqHH6r4Tts7J_aSIgg; URL=https://fcm.googleapis.com/fcm/send/e2e-host
if on; then
    check "the switch on the profile page" 'id="push"' "$(curl -s -b "$SJ" "$BASE/profile")"
    check "another address is refused" "422" "$(post "$SJ" /push -d "endpoint=https://127.0.0.1/x&key=$KEY&auth=$AUTH")"
    sql "INSERT INTO notifications (user_id, type, title) VALUES ($ME, 'x', 'Old news')"
    check "switched on" '{"ok":true} 200' "$(post "$SJ" /push -d "endpoint=$URL&key=$KEY&auth=$AUTH")"
    check "  not signed in: no" 303 "$(G="$WORK/g.txt"; T=$(token "$G" "$BASE/login"); code -b "$G" -d "_token=$T&endpoint=$URL&key=$KEY&auth=$AUTH" "$BASE/push")"
    # The sending itself, with a push service that only writes down what it gets.
    cat > "$WORK/push.php" <<'PHP'
<?php
$c = require $argv[1] . '/config/bootstrap.php';
$db = new SmartCircle\Data\Database($c->string('db.host'), $c->int('db.port'), $c->string('db.name'), $c->string('db.user'), $c->string('db.password'));
$seen = [];
$push = new SmartCircle\Application\Notifications\PushService(new SmartCircle\Data\Repositories\PushRepository($db), true, $c->string('push.public_key'), $c->string('push.private_key'), 'mailto:x@example.org',
    function (string $url, array $h, string $body) use (&$seen, $argv): int { $seen[] = [$url, substr($h['Authorization'], 0, 8), strlen($body) > 100, str_contains($body, 'lesson')]; return (int) $argv[2]; });
echo $push->run(), ' ', json_encode($seen, JSON_UNESCAPED_SLASHES);
PHP
    check "nothing new: nothing sent" "0 []" "$(site "$WORK/push.php" "$ROOT" 201)"
    sql "INSERT INTO notifications (user_id, type, title, link) VALUES ($ME, 'x', 'A new lesson', '/lessons')"
    check "service busy: kept for later" "0 [[" "$(site "$WORK/push.php" "$ROOT" 503)"
    check "sent, signed and unreadable on the way" "1 [[\"$URL\",\"vapid t=\",true,false]]" "$(site "$WORK/push.php" "$ROOT" 201)"
    check "  once" "0 []" "$(site "$WORK/push.php" "$ROOT" 201)"
    sql "INSERT INTO notifications (user_id, type, title) VALUES ($ME, 'x', 'More')"; site "$WORK/push.php" "$ROOT" 410 >/dev/null
    check "a browser that left is forgotten" 0 "$(sql "SELECT COUNT(*) FROM push_subscriptions")"
    post "$SJ" /push -d "endpoint=$URL&key=$KEY&auth=$AUTH" >/dev/null; post "$SJ" /push/remove -d "endpoint=$URL" >/dev/null; check "switched off" 0 "$(sql "SELECT COUNT(*) FROM push_subscriptions")"
    (curl -s -N -m 5 -b "$SJ" "$BASE/notifications/stream" > "$WORK/stream.txt" || true) & sleep 1.2; sql "INSERT INTO notifications (user_id, type, title) VALUES ($ME, 'x', 'Live news')"; wait
    check "the bell hears at once" "Live news" "$(cat "$WORK/stream.txt")"; refute "  only what is new" "Old news" "$(cat "$WORK/stream.txt")"
    check "  on every page" "js/live.js" "$(curl -s -b "$SJ" "$BASE/dashboard")"
else
    refute "no switch on the profile page" 'id="push"' "$(curl -s -b "$SJ" "$BASE/profile")"
    check "  and none accepted" "422" "$(post "$SJ" /push -d "endpoint=$URL&key=$KEY&auth=$AUTH")"
    check "no stream" 404 "$(code -b "$SJ" "$BASE/notifications/stream")"; refute "  and no script for it" "js/live.js" "$(curl -s -b "$SJ" "$BASE/dashboard")"
fi

echo "Ready-made drawings"
L=$(curl -s -b "$TJ" "$BASE/studio/lab" | grep -o 'id="shapes-open"[^>]*')
if [[ "$F" == off ]]; then check "hidden" " hidden" "$L"; else refute "in the Draw menu" " hidden" "$L"; fi

sql "DELETE FROM notes WHERE title LIKE 'E2E Host%'; DELETE FROM users WHERE id=$ME; DELETE FROM page_views WHERE visitor LIKE 'hosttest%'; DELETE FROM visit_days"
echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
