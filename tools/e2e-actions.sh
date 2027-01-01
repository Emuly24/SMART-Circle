#!/usr/bin/env bash
# End-to-end test of work that waits for the tutor: the queue fills and empties by itself, urgent work is emailed at once
# and the rest together, each thing once; pausing, marking done, limits, the links, and failed sends.
#
# Needs an INSTALLED server with a test SMTP server, like tools/e2e-email.sh:
#   BASE_URL=... MYSQL="..." MAILBOX=/tmp/mailbox tools/e2e-actions.sh
# Makes its own people (phones +26599740000x). Follows FEATURES (on | off | empty).
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"; BOX="${MAILBOX:?}"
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
# A visitor opens a page; what runs after the page is given a moment to finish.
visit() { sql "UPDATE scheduled_jobs SET last_run_at = NULL WHERE name IN ('actions', 'mail')"; curl -s -o /dev/null "$BASE/about"; }
mails() { sql "SELECT COUNT(*) FROM mail_queue WHERE template_key='tutor_action'"; }
inbox() { { grep -l "X-Rcpt: smartcircle@zohomail.com" "$BOX"/*.eml 2>/dev/null || true; } | wc -l | tr -d ' '; }
text() { sql "SELECT text_body FROM mail_queue WHERE template_key='tutor_action' ORDER BY id DESC LIMIT 1"; }
subject() { sql "SELECT subject FROM mail_queue WHERE template_key='tutor_action' ORDER BY id DESC LIMIT 1"; }
cleanup() { sql "DELETE FROM conversations WHERE student_id IN (SELECT id FROM users WHERE phone LIKE '+26599740000%'); DELETE FROM applications WHERE reference LIKE 'SC-ACT%'; DELETE FROM users WHERE phone LIKE '+26599740000%'; DELETE FROM tutor_actions; DELETE FROM tutor_action_mutes; DELETE FROM rate_limits; DELETE FROM settings WHERE name='urgent_actions'; DELETE FROM mail_queue"; }
trap 'cleanup; rm -rf "$WORK"' EXIT
cleanup; rm -f "${BOX:?}"/*.eml
sql "DELETE FROM login_attempts"
TJ="$WORK/t"; SJ="$WORK/s"
login "$TJ" 0999123456 correct-horse-1
INTAKE=$(sql "SELECT id FROM intakes ORDER BY id DESC LIMIT 1")
apply() { sql "INSERT INTO applications (intake_id, reference, full_name, gender, form, track, phone, motivation, guardian_name, guardian_phone) VALUES ($INTAKE, 'SC-ACT$1', '$2', 'female', 2, 'general', '+26599740001$1', 'PRIVATE WORDS', 'Mayi', '+265888000999')"; }

if [[ "${FEATURES:-}" == off ]]; then
    echo "Flags off: nothing is queued or emailed"
    apply 1 'Act Alice'; visit
    check "no emails" "0" "$(mails)"; check "no rows" "0" "$(sql "SELECT COUNT(*) FROM tutor_actions")"
    refute "no card" 'id="actions"' "$(get "$TJ" /dashboard)"
    check "the page leads to the dashboard" "303" "$(code "$BASE/studio/actions")"
    check "no timer" "404" "$(code -X POST "$BASE/hooks/actions")"
    echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]; exit
fi

visit; sql "UPDATE tutor_actions SET status='done', done_by=1, emailed_at=NOW()"; sql "DELETE FROM mail_queue" # whatever the base data holds

echo "The queue fills by itself"
apply 1 'Act Alice'; visit
check "a new application is in the queue"  "New application: Act Alice (SC-ACT1)" "$(sql "SELECT title FROM tutor_actions WHERE type='application' AND status='open'")"
check "  not emailed yet"                  "0" "$(mails)"
check "  on the dashboard"                 "Waiting for you (1)" "$(get "$TJ" /dashboard)"
apply 2 'Act Esnart'; visit
sql "UPDATE tutor_actions SET raised_at = raised_at - INTERVAL 11 MINUTE WHERE ref=(SELECT id FROM applications WHERE reference='SC-ACT1')"
visit
check "after ten minutes, one email"       "1" "$(mails)"
check "  with both"                        "2 waiting: New application: Act Alice (SC-ACT1)" "$(subject)"
check "  delivered to the mailbox"         "1" "$(inbox)"
M=$(text); check "  says why" "Why you got this" "$M"; refute "  never their own words" "PRIVATE WORDS" "$M"
visit; visit
check "  never again"                      "1" "$(mails)"

echo "The link in the email"
K=$(grep -oE 'go/action\?k=[A-Za-z0-9._-]+' <<<"$M" | head -1)
A1=$(sql "SELECT id FROM applications WHERE reference='SC-ACT1'")
check "leads to the exact page"            "/studio/admissions/$A1" "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/$K")"
check "  which still asks for the login"   "/login" "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/studio/admissions/$A1")"
check "a changed link leads to the queue"  "/studio/actions" "$(curl -s -o /dev/null -w '%{redirect_url}' "$BASE/${K}x")"

echo "It empties by itself"
post "$TJ" "/studio/admissions/$A1" "/studio/admissions/$A1/decision" --data-urlencode decision=decline >/dev/null
refute "a decided application is gone"     "href=\"/studio/admissions/$A1\"" "$(get "$TJ" /studio/actions)"
check "  closed without anyone"            "done NULL" "$(sql "SELECT status, done_by FROM tutor_actions WHERE type='application' AND ref='$A1'")"
ID=$(sql "SELECT id FROM tutor_actions WHERE status='open' AND type='application'")
check "mark done"                          "303" "$(post "$TJ" /studio/actions "/studio/actions/$ID/done")"
refute "  stays done"                      "Act Esnart" "$(get "$TJ" /studio/actions)"
check "  in the audit log"                 "1" "$(sql "SELECT COUNT(*) FROM audit_log WHERE action='action_done'")"

echo "Urgent work"
HASH=$(php -r 'echo password_hash("act-pass-1", PASSWORD_DEFAULT);')
sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('student', 'Act Tadala', '+265997400001', 'female', '$HASH')"
S=$(sql "SELECT id FROM users WHERE phone='+265997400001'")
sql "INSERT INTO student_profiles (user_id, form, track, agreement_accepted_at, guardian_confirmed_at) VALUES ($S, 2, 'general', NOW(), NOW())"
login "$SJ" 0997400001 act-pass-1
sql "UPDATE scheduled_jobs SET last_run_at = NOW() WHERE name = 'actions'" # not due: urgent work does not wait for the clock
check "a student opens a private room"     "303" "$(post "$SJ" /support /support --data-urlencode "body=SECRET trouble at home")"
check "emailed at once"                    "2" "$(mails)"
check "  says only that"                   "A student wrote in a private room" "$(subject)"
M=$(text); refute "  not who" "Tadala" "$M"; refute "  not what" "SECRET" "$M"

echo "Pausing and choosing"
check "pause a kind"                       "303" "$(post "$TJ" /studio/actions /studio/actions/mute -d type=application)"
apply 3 'Act Paused'; visit; sql "UPDATE tutor_actions SET raised_at = raised_at - INTERVAL 20 MINUTE WHERE emailed_at IS NULL"; visit
check "  no email"                         "2" "$(mails)"
refute "  not on the card"                 "Act Paused" "$(get "$TJ" /dashboard)"
check "  still on the page"                "Act Paused" "$(get "$TJ" /studio/actions)"
check "  on again"                         "303" "$(post "$TJ" /studio/actions /studio/actions/mute -d type=application -d on=0)"
visit; check "  then it is emailed"        "3" "$(mails)"
check "unknown kinds refused"              "404" "$(post "$TJ" /studio/actions /studio/actions/mute -d type=nonsense)"
check "make applications urgent"           "303" "$(post "$TJ" /studio/actions /studio/actions/urgent -d 'urgent[]=application' -d 'urgent[]=nonsense')"
check "  saved"                            "application" "$(sql "SELECT value FROM settings WHERE name='urgent_actions'")"
apply 4 'Act Urgent'; visit; check "  emailed at once" "4" "$(mails)"

echo "Limits and failures"
sql "INSERT INTO mail_queue (to_email, subject, html_body, text_body, template_key, status) SELECT 'x@example.com', 'x', '', '', 'tutor_action', 'sent' FROM topics LIMIT 30"
apply 5 'Act Capped'; visit; check "the daily cap holds" "34" "$(mails)"
check "  nothing is lost"                  "1" "$(sql "SELECT COUNT(*) FROM tutor_actions WHERE title LIKE '%Act Capped%' AND emailed_at IS NULL AND status='open'")"
sql "DELETE FROM mail_queue; INSERT INTO mail_queue (to_email, subject, html_body, text_body, template_key, status, attempts, last_error) VALUES ('x@example.com', 'x', '', '', 'tutor_action', 'failed', 5, 'E2E refused')"
check "failed sends are on the dashboard"  "could not be sent" "$(get "$TJ" /dashboard)"
check "  with the reason"                  "E2E refused" "$(get "$TJ" /studio/actions)"

echo "Access"
check "students kept out"                  "403" "$(code -b "$SJ" "$BASE/studio/actions")"
check "no token, no change"                "403" "$(code -b "$TJ" -X POST "$BASE/studio/actions/done")"
if [[ "${FEATURES:-}" == on ]]; then
    N=$(date +%s); sig() { printf 'actions|%s' "$1" | openssl dgst -sha256 -hmac 'e2e-timer-key-for-tests-only-0001' -r | cut -d' ' -f1; }
    check "the timer: unsigned refused"    "403" "$(code -X POST "$BASE/hooks/actions")"
    check "  old signature refused"        "403" "$(code -X POST -H "X-Actions-Time: $((N-900))" -H "X-Actions-Signature: $(sig $((N-900)))" "$BASE/hooks/actions")"
    check "  signed works"                 '"emailed":' "$(curl -s -X POST -H "X-Actions-Time: $N" -H "X-Actions-Signature: $(sig "$N")" "$BASE/hooks/actions")"
else check "no timer by default"           "404" "$(code -X POST "$BASE/hooks/actions")"; fi

echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
