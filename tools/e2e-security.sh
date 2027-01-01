#!/usr/bin/env bash
# Security tests: tries what an attacker would against a running site and checks each attempt fails.
# Hidden files, security headers, forged forms (CSRF), script injection (XSS), SQL injection, logins
# (brute force, session fixation, cookies), access between roles and between students (IDOR), uploads,
# path tricks, open redirects, fake Host headers, error pages that leak details.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1), ideally Apache (it honours .htaccess):
#   BASE_URL=http://127.0.0.1:8097 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_apache" tools/e2e-security.sh
# Uses students +26599700000x.
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
oneof() { if [[ " $2 " == *" $3 "* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected one of '$2', got '$3')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="_token" value="[^"]+"' | head -1 | sed -E 's/.*value="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
login() { local T; T=$(token "$1" "$BASE/login"); curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$T" --data-urlencode "phone=$2" --data-urlencode "password=$3" "$BASE/login"; }
post() { local jar=$1 page=$2 action=$3 T; shift 3; T=$(token "$jar" "$BASE$page"); curl -s -o "$WORK/last.html" -w '%{http_code}' -b "$jar" -c "$jar" --data-urlencode "_token=$T" "$@" "$BASE$action"; }
headers() { curl -s -D - -o /dev/null "$@" | tr -d '\r'; }

sql "DELETE FROM login_attempts"
sql "DELETE FROM users WHERE phone LIKE '+26599700000%'"
HASH=$(php -r 'echo password_hash("student-pass-1", PASSWORD_DEFAULT);')
for n in 1 2; do
    sql "INSERT INTO users (role, full_name, phone, gender, password_hash, last_login_at) VALUES ('student', 'Sec Student$n', '+26599700000$n', 'female', '$HASH', NOW())"
    sql "INSERT INTO student_profiles (user_id, form, track, guardian_name, guardian_phone, agreement_accepted_at, guardian_confirmed_at) SELECT id, 2, 'general', 'Mrs Banda', '+265888000222', NOW(), NOW() FROM users WHERE phone='+26599700000$n'"
done
S1=$(sql "SELECT id FROM users WHERE phone='+265997000001'"); S2=$(sql "SELECT id FROM users WHERE phone='+265997000002'")
A="$WORK/a.txt"; B="$WORK/b.txt"; TJ="$WORK/t.txt"; G="$WORK/g.txt"

echo "Hidden files cannot be downloaded"
for path in /secrets.php /secrets.example.php /config/app.php /config/bootstrap.php /src/Presentation/App.php /database/schema.sql \
    /database/migrations/0001_init.sql /storage/logs/ /storage/sessions/ /storage/uploads/ /.git/config /.git/HEAD /.env /composer.json \
    /composer.lock /vendor/autoload.php /tools/fake-smtp.py /tests/ /.htaccess /public/.htaccess /wrangler.toml /CLAUDE.md /docs/; do
    B2=$(curl -s "$BASE$path")
    oneof "  $path" "403 404" "$(code "$BASE$path")"
    refute "    nothing secret shown" "<?php" "$B2"
done
refute "no directory listing" "Index of /" "$(curl -s "$BASE/assets/")"
refute "no server version in errors" "Apache/2" "$(curl -s "$BASE/secrets.php")"

echo "Security headers"
H=$(headers "$BASE/")
check "Content-Security-Policy, no inline scripts" "script-src 'self'" "$H"
check "  no plugins (object-src none)" "object-src 'none'" "$H"
check "cannot be framed (clickjacking)" "X-Frame-Options: DENY" "$H"
check "  frame-ancestors none" "frame-ancestors 'none'" "$H"
check "no MIME sniffing" "X-Content-Type-Options: nosniff" "$H"
check "referrer kept on this site" "Referrer-Policy: same-origin" "$H"
check "cross-origin opener isolated" "Cross-Origin-Opener-Policy: same-origin" "$H"
check "public pages are never reused unchecked" "$([[ "${FEATURES:-}" == on ]] && echo "Cache-Control: public, max-age=0" || echo "Cache-Control: private, no-")" "$H"
refute "PHP version not advertised" "X-Powered-By" "$H"
check "HSTS when served over https" "Strict-Transport-Security: max-age=31536000" "$(headers -H 'X-Forwarded-Proto: https' "$BASE/")"
refute "  not over plain http" "Strict-Transport-Security" "$H"

echo "Sessions and cookies"
CJ=$(headers "$BASE/login")
check "session cookie is HttpOnly" "HttpOnly" "$(grep -i '^set-cookie' <<<"$CJ")"
check "  and SameSite=Lax" "SameSite=Lax" "$(grep -i '^set-cookie' <<<"$CJ")"
token "$A" "$BASE/login" >/dev/null
BEFORE=$(grep smartcircle "$A" | awk '{print $7}')
login "$A" 0997000001 student-pass-1
AFTER=$(grep smartcircle "$A" | awk '{print $7}')
check "logged in" "action=\"/logout\"" "$(curl -s -b "$A" "$BASE/dashboard")"
for p in /dashboard /notes /library; do check "signed in, $p is never cached (shared phones)" "Cache-Control: private, no-store" "$(curl -s -D - -o /dev/null -b "$A" "$BASE$p")"; done
refute "session id changes at login (no fixation)" "$BEFORE" "$AFTER"
FIX="$WORK/fix.txt"
printf '127.0.0.1\tFALSE\t/\tFALSE\t0\tsmartcircle\tattackerchosen1234567890abcdef\n' > "$FIX"
curl -s -o /dev/null -b "$FIX" -c "$FIX" "$BASE/login"
refute "a session id chosen by an attacker is not accepted" "attackerchosen1234567890abcdef" "$(cat "$FIX")"
login "$B" 0997000002 student-pass-1
login "$TJ" 0999123456 correct-horse-1
T=$(token "$A" "$BASE/dashboard")
curl -s -o /dev/null -b "$A" -c "$A" --data-urlencode "_token=$T" "$BASE/logout"
check "logout really ends the session" "303" "$(code -b "$A" "$BASE/dashboard")"
login "$A" 0997000001 student-pass-1

echo "Forged forms (CSRF)"
oneof "POST without a token refused" "403 419" "$(code -b "$TJ" -X POST --data "email=x@example.com" "$BASE/profile/email")"
oneof "POST with a wrong token refused" "403 419" "$(code -b "$TJ" --data-urlencode "_token=0000000000000000000000000000000000000000000000000000000000000000" --data "title=Dr" "$BASE/profile/title")"
oneof "another person's token does not work" "403 419" "$(code -b "$TJ" --data-urlencode "_token=$(token "$B" "$BASE/dashboard")" --data "title=Dr" "$BASE/profile/title")"
check "  nothing was changed" "" "$(sql "SELECT COALESCE(honorific, '') FROM users WHERE phone='+265999123456'")"
oneof "data never changes on GET" "404 405" "$(code -b "$TJ" "$BASE/logout")"

echo "Script injection (XSS)"
XSS='<script>alert(1)</script>'
refute "search box does not echo scripts" "$XSS" "$(curl -s -G --data-urlencode "q=$XSS" "$BASE/library")"
refute "  nor in a page address" "<script>alert" "$(curl -s "$BASE/%3Cscript%3Ealert(1)%3C/script%3E")"
refute "  nor in the login form" "<script>alert" "$(T=$(token "$G" "$BASE/login"); curl -s -b "$G" -c "$G" --data-urlencode "_token=$T" --data-urlencode "phone=$XSS" --data-urlencode "password=x" "$BASE/login")"
post "$A" /messages/new /messages --data-urlencode to="$(sql "SELECT id FROM users WHERE phone='+265999123456'")" --data-urlencode "subject=E2E Sec $XSS" --data-urlencode "body=Hi $XSS <img src=x onerror=alert(2)>" >/dev/null
CONV=$(sql "SELECT id FROM conversations WHERE subject LIKE 'E2E Sec %' ORDER BY id DESC LIMIT 1")
TV=$(curl -s -b "$TJ" "$BASE/messages/$CONV")
refute "a message with a script is shown as text" "<script>alert(1)" "$TV"
refute "  and event handlers are not live" "<img src=x onerror" "$TV"
check "  it is escaped" "&lt;script&gt;alert(1)&lt;/script&gt;" "$TV"
post "$TJ" /profile /profile/email --data-urlencode "email=\"><script>alert(3)</script>@x.com" >/dev/null
refute "email field cannot store a script" "<script>alert(3)" "$(curl -s -b "$TJ" "$BASE/profile")"

echo "SQL injection"
for inj in "' OR '1'='1" "1; DROP TABLE users; --" "1' UNION SELECT password_hash FROM users -- " "\\' OR 1=1 #"; do
    oneof "  login with $inj" "200 303 422 429" "$(T=$(token "$G" "$BASE/login"); code -b "$G" -c "$G" --data-urlencode "_token=$T" --data-urlencode "phone=$inj" --data-urlencode "password=$inj" "$BASE/login")"
    oneof "  library filter with $inj" "200 404" "$(code -G --data-urlencode "form=$inj" --data-urlencode "subject=$inj" "$BASE/library")"
done
oneof "id with SQL in the path" "404" "$(code -b "$A" "$BASE/notes/1%20OR%201=1")"
check "users table still there" "1" "$(sql "SELECT COUNT(*) > 0 FROM users")"
refute "no password hash ever shown" "\$2y\$" "$(curl -s -b "$TJ" "$BASE/studio/students"; curl -s -b "$TJ" "$BASE/studio/report")"
refute "no SQL error shown" "SQLSTATE" "$(curl -s -G --data-urlencode "form=1'" "$BASE/library")"

echo "Logging in"
for i in 1 2 3 4 5 6; do T=$(token "$G" "$BASE/login"); curl -s -o "$WORK/bf.html" -b "$G" -c "$G" --data-urlencode "_token=$T" --data-urlencode "phone=0997000002" --data-urlencode "password=wrong-$i" "$BASE/login"; done
check "guessing passwords is blocked" "Too many attempts" "$(cat "$WORK/bf.html")"
T=$(token "$G" "$BASE/login")
check "  even with the right password" "Too many attempts" "$(curl -s -b "$G" -c "$G" --data-urlencode "_token=$T" --data-urlencode "phone=0997000002" --data-urlencode "password=student-pass-1" "$BASE/login")"
sql "DELETE FROM login_attempts"
T=$(token "$G" "$BASE/login")
R1=$(curl -s -b "$G" -c "$G" --data-urlencode "_token=$T" --data-urlencode "phone=0997000009" --data-urlencode "password=x" "$BASE/login" | grep -oE 'alert--error[^<]*<|role="alert">[^<]+' | head -1)
T=$(token "$G" "$BASE/login")
R2=$(curl -s -b "$G" -c "$G" --data-urlencode "_token=$T" --data-urlencode "phone=0997000002" --data-urlencode "password=x" "$BASE/login" | grep -oE 'alert--error[^<]*<|role="alert">[^<]+' | head -1)
check "unknown and known phones get the same message" "$R1" "$R2"
sql "DELETE FROM login_attempts"
T=$(token "$G" "$BASE/login")
check "no redirect to another site after login" "$BASE/" "$(curl -s -o /dev/null -w '%{redirect_url}' -b "$G" -c "$G" --data-urlencode "_token=$T" --data-urlencode "phone=0997000002" --data-urlencode "password=student-pass-1" --data-urlencode "next=https://evil.example/steal" "$BASE/login?next=https://evil.example/steal")"
refute "  not even protocol-relative" "evil.example" "$(T=$(token "$WORK/h.txt" "$BASE/login"); curl -s -o /dev/null -w '%{redirect_url}' -b "$WORK/h.txt" -c "$WORK/h.txt" --data-urlencode "_token=$T" --data-urlencode "phone=0997000002" --data-urlencode "password=student-pass-1" "$BASE/login?next=//evil.example")"
oneof "setup codes cannot be guessed forever" "422" "$(for i in 1 2 3 4 5 6; do T=$(token "$G" "$BASE/welcome"); curl -s -o /dev/null -b "$G" -c "$G" --data-urlencode "_token=$T" --data-urlencode "phone=0997000001" --data-urlencode "code=AAAA$i$i$i$i" "$BASE/welcome"; done; T=$(token "$G" "$BASE/welcome"); code -b "$G" -c "$G" --data-urlencode "_token=$T" --data-urlencode "phone=0997000001" --data-urlencode "code=AAAA1111" "$BASE/welcome")"

echo "Who can see what"
for path in /studio/report /studio/students /studio/mail /studio/settings /studio/admissions /studio/marking /studio/reference /studio/notes/board-list; do
    check "  guest sent to log in: $path" "303" "$(code "$BASE$path")"
    oneof "  student refused: $path" "403 404" "$(code -b "$A" "$BASE$path")"
done
oneof "student cannot open the backup download" "403 404 405" "$(code -b "$A" "$BASE/studio/backup")"
oneof "student cannot change another's title" "403 404" "$(post "$A" /dashboard "/studio/people/$S2/title" --data-urlencode title=Dr)"
post "$B" /messages/new /messages --data-urlencode to="$(sql "SELECT id FROM users WHERE phone='+265999123456'")" --data-urlencode "subject=E2E Sec private" --data-urlencode "body=my private question" >/dev/null
PRIV=$(sql "SELECT id FROM conversations WHERE subject='E2E Sec private'")
check "a student cannot read another student's messages" "404" "$(code -b "$A" "$BASE/messages/$PRIV")"
oneof "  nor reply into them" "404" "$(post "$A" /dashboard "/messages/$PRIV/reply" --data-urlencode "body=sneaky")"
check "  nothing added" "1" "$(sql "SELECT COUNT(*) FROM messages WHERE conversation_id=$PRIV")"
check "another student's avatar ids do not reveal files" "404" "$(code -b "$A" "$BASE/avatars/999999")"
oneof "install pages are closed after setup" "302 303 404" "$(code "$BASE/install")"

echo "Uploads"
printf '<?php echo "pwned"; ?>' > "$WORK/shell.php"
cp "$WORK/shell.php" "$WORK/shell.jpg"
T=$(token "$A" "$BASE/profile")
oneof "a PHP file named .jpg is refused as a photo" "422" "$(code -b "$A" -c "$A" -F "_token=$T" -F "photo=@$WORK/shell.jpg;type=image/jpeg" "$BASE/profile/photo")"
T=$(token "$A" "$BASE/profile")
oneof "  so is a .php file" "422" "$(code -b "$A" -c "$A" -F "_token=$T" -F "photo=@$WORK/shell.php;type=image/jpeg" "$BASE/profile/photo")"
check "  nothing stored" "0" "$(sql "SELECT avatar_at IS NOT NULL FROM users WHERE id=$S1")"

echo "Path tricks, fake hosts, error pages"
for p in "/notes/1/images/..%2F..%2F..%2Fsecrets.php" "/lessons/1/file?part=../../../secrets.php" "/avatars/..%2F..%2Fsecrets" "/assets/..%2f..%2fsecrets.php" "/public/../secrets.php"; do
    oneof "  $p" "400 403 404" "$(code -b "$TJ" --path-as-is "$BASE$p")"
done
refute "a faked Host header is not used in links" "evil.example" "$(curl -s -H 'Host: evil.example' "$BASE/")"
E=$(curl -s -b "$TJ" "$BASE/studio/notes/notanumber")
refute "error pages show no stack trace" "Stack trace" "$E"
refute "  nor file paths" "/var/www" "$E"
refute "  nor PHP errors" "Fatal error" "$E"

sql "DELETE FROM conversations WHERE subject LIKE 'E2E Sec %'"
sql "DELETE FROM users WHERE phone LIKE '+26599700000%'"
sql "UPDATE users SET email = NULL WHERE phone='+265999123456' AND email LIKE '%script%'"
sql "DELETE FROM login_attempts"

echo; echo "Security: $PASS passed, $FAIL failed"
[[ $FAIL -eq 0 ]]
