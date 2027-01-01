#!/usr/bin/env bash
# End-to-end test of the tutor's signature (printed on letters) and About photo, uploaded in Settings.
#
# Needs an INSTALLED server (tutor 0999123456 / correct-horse-1) and a mysql client:
#   BASE_URL=http://127.0.0.1:8098 MYSQL="mariadb -h127.0.0.1 -P3307 -usc -pscpw sc_e2e" tools/e2e-site.sh
# Removes any signature or photo already uploaded on that server.
set -euo pipefail

BASE="${BASE_URL:?}"; MYSQL="${MYSQL:?}"
WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT
PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:300}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
token() { curl -s -b "$1" -c "$1" "$2" | grep -oE 'name="_token" value="[^"]+"' | head -1 | sed -E 's/.*value="//;s/"//'; }
sql() { $MYSQL -N -e "$1" | tr '\t' ' '; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
login() { local T; T=$(token "$1" "$BASE/login"); curl -s -o /dev/null -b "$1" -c "$1" --data-urlencode "_token=$T" --data-urlencode "phone=$2" --data-urlencode "password=$3" "$BASE/login"; }
upload() { local T; T=$(token "$1" "$BASE/studio/settings"); curl -s -o /dev/null -w '%{http_code}' -b "$1" -c "$1" --form-string "_token=$T" -F "picture=@$3" "$BASE/studio/settings/$2/upload"; }
post() { local T; T=$(token "$1" "$BASE/studio/settings"); curl -s -o /dev/null -w '%{http_code}' -b "$1" -c "$1" --data-urlencode "_token=$T" "$BASE$2"; }

sql "DELETE FROM login_attempts"
TJ="$WORK/t.txt"; login "$TJ" 0999123456 correct-horse-1
post "$TJ" /studio/settings/signature/remove >/dev/null; post "$TJ" /studio/settings/photo/remove >/dev/null
php -r '$i = imagecreatetruecolor(1200, 500); imagefill($i, 0, 0, imagecolorallocate($i, 248, 248, 245)); imagesetthickness($i, 6); imageline($i, 200, 300, 1000, 200, imagecolorallocate($i, 15, 15, 30)); imagejpeg($i, $argv[1], 90);' "$WORK/sig.jpg"
php -r '$i = imagecreatetruecolor(1500, 2000); imagefill($i, 0, 0, imagecolorallocate($i, 30, 80, 140)); imagejpeg($i, $argv[1], 90);' "$WORK/me.jpg"
printf 'not a picture' > "$WORK/fake.jpg"
# A letter of this suite's own, so it never depends on what other suites left behind.
T=$(token "$TJ" "$BASE/studio/invitations")
curl -s -o /dev/null -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" -d type=tutor_invitation --data-urlencode "full_name=E2E Site Letter" -d 'subjects[]=physics' "$BASE/studio/invitations"
CODE=$(sql "SELECT code FROM issued_documents WHERE data LIKE '%E2E Site Letter%' ORDER BY id DESC LIMIT 1")
check "a letter to test with"              "L" "$CODE"

echo "Before uploading"
check "settings offers a signature"        "Sign with your finger, pencil or mouse" "$(curl -s -b "$TJ" "$BASE/studio/settings")"
check "no signature yet (404)"             "404" "$(code "$BASE/site/signature")"
check "About shows initials"               'class="story__photo" aria-hidden="true"><span>BE' "$(curl -s "$BASE/about")"
if [[ -n "$CODE" ]]; then check "letter has a blank signing line" 'class="letter__signature"' "$(curl -s -b "$TJ" "$BASE/letters/$CODE")"; fi

echo "Uploading"
check "fake picture refused"               "303" "$(upload "$TJ" signature "$WORK/fake.jpg")"
check "  explained"                        "Use a JPG, PNG or WebP" "$(curl -s -b "$TJ" "$BASE/studio/settings")"
check "unknown kind (404)"                 "404" "$(upload "$TJ" logo "$WORK/sig.jpg")"
check "signature saved"                    "303" "$(upload "$TJ" signature "$WORK/sig.jpg")"
check "  served as PNG"                    "image/png" "$(curl -s -D - -o /dev/null "$BASE/site/signature")"
check "  background removed (has alpha)"   "RGBA" "$(curl -s "$BASE/site/signature" | php -r '$s = stream_get_contents(STDIN); echo ord($s[25]) === 6 ? "RGBA" : "no";')"
check "  kept outside the web root"        "uploads/site/signature-" "$(sql "SELECT value FROM settings WHERE name='tutor_signature'")"
check "photo saved"                        "303" "$(upload "$TJ" photo "$WORK/me.jpg")"
check "  resized to 900 px"                "900" "$(curl -s "$BASE/site/photo" | php -r 'echo getimagesizefromstring(stream_get_contents(STDIN))[0];')"
check "About shows the photo"              'src="/site/photo?v=' "$(curl -s "$BASE/about")"
if [[ -n "$CODE" ]]; then
    L=$(curl -s -b "$TJ" "$BASE/letters/$CODE")
    check "letter prints the signature"    'src="/site/signature?v=' "$L"
    check "  signed by name"               "Blessings Emulyn" "$L"
fi

echo "Only the admin"
SJ="$WORK/s.txt"
HASH=$(php -r 'echo password_hash("site-pass-1", PASSWORD_DEFAULT);')
sql "DELETE FROM users WHERE phone='+265997900001'"
sql "INSERT INTO users (role, full_name, phone, gender, password_hash) VALUES ('alumni', 'Site Alum', '+265997900001', 'female', '$HASH')"
login "$SJ" 0997900001 site-pass-1
check "others cannot upload (403)"         "403" "$(curl -s -o /dev/null -w '%{http_code}' -b "$SJ" -X POST "$BASE/studio/settings/signature/upload")"
check "  or remove (403)"                  "403" "$(curl -s -o /dev/null -w '%{http_code}' -b "$SJ" -X POST "$BASE/studio/settings/signature/remove")"
sql "DELETE FROM users WHERE phone='+265997900001'"

echo "Removing"
OLD=$(sql "SELECT value FROM settings WHERE name='about_photo'")
post "$TJ" /studio/settings/photo/remove >/dev/null
check "photo removed (404)"                "404" "$(code "$BASE/site/photo")"
if [[ -n "${STORAGE_DIR:-}" ]]; then check "  file deleted" "gone" "$([[ -f "$STORAGE_DIR/$OLD" ]] && echo there || echo gone)"; fi
check "About back to initials"             '<span>BE</span>' "$(curl -s "$BASE/about")"

echo "Activity report"
R=$(curl -s -b "$TJ" "$BASE/studio/report?period=week")
check "report opens"                        "Activity report" "$R"
check "  with sections"                     "Exercises and marking" "$R"
check "  students by form"                  "Students by form" "$R"
check "  dashboard links to it"             'href="/studio/report"' "$(curl -s -b "$TJ" "$BASE/dashboard")"
check "custom dates"                        "1 Jan 2026 – 31 Jan 2026" "$(curl -s -b "$TJ" "$BASE/studio/report?period=custom&from=2026-01-01&to=2026-01-31")"
check "  bad dates fall back to 30 days"    "Last 30 days" "$(curl -s -b "$TJ" "$BASE/studio/report?period=custom&from=2026-13-01&to=x")"
CSV=$(curl -s -D - -b "$TJ" "$BASE/studio/report.csv?period=month")
check "spreadsheet download"                "text/csv" "$CSV"
check "  with rows"                         'People,"Active students"' "$CSV"
check "guests kept out"                     "303" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/studio/report")"

echo "Drawn signatures"
SIGDATA=$(php -r '$i = imagecreatetruecolor(600, 220); imagesavealpha($i, true); imagefill($i, 0, 0, imagecolorallocatealpha($i, 0, 0, 0, 127)); imagesetthickness($i, 5); imageline($i, 40, 180, 560, 40, imagecolorallocate($i, 29, 78, 137)); ob_start(); imagepng($i); echo "data:image/png;base64," . base64_encode(ob_get_clean());')
T=$(token "$TJ" "$BASE/studio/settings")
curl -s -o /dev/null -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" --data-urlencode "signature_data=$SIGDATA" "$BASE/studio/settings/signature/upload"
check "a drawn signature is saved"          "Your signature" "$(curl -s -b "$TJ" "$BASE/studio/settings" | grep -o 'alt="Your signature"' | head -1 | sed 's/alt="//;s/"//')"
SIGPNG="$WORK/sig.png"; curl -s -b "$TJ" -o "$SIGPNG" "$BASE/site/signature"
check "  in brand blue on transparent"      "29 78 137 127" "$(php -r '$i = imagecreatefrompng($argv[1]); $w = imagesx($i); $h = imagesy($i); $mid = imagecolorsforindex($i, imagecolorat($i, intdiv($w, 2), intdiv($h, 2))); $c = imagecolorsforindex($i, imagecolorat($i, 0, 0)); echo $mid["red"], " ", $mid["green"], " ", $mid["blue"], " ", $c["alpha"];' "$SIGPNG")"
check "letters carry the Digitally signed seal" "Digitally signed" "$(curl -s -b "$TJ" "$BASE/letters/$CODE")"

echo "Our philosophy"
PH=$(curl -s "$BASE/philosophy")
check "page opens"                          "Understanding first" "$PH"
check "  the passage as verses"             '<span class="verse__refrain">Educate me</span>' "$PH"
check "  key words underlined"              "<strong>read between the lines</strong>" "$PH"
check "  in the footer"                     'href="/philosophy"' "$(curl -s "$BASE/")"
T=$(token "$TJ" "$BASE/studio/settings")
curl -s -o /dev/null -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" --data-urlencode "philosophy_quote=E2E <b>words</b>" "$BASE/studio/settings"
PH=$(curl -s "$BASE/philosophy")
check "  the tutor's words, escaped"        "E2E &lt;b&gt;words" "$PH"
refute "  in place of the passage"          "Educate me" "$PH"
check "  credited to author and book"       "<cite>Mind Platter</cite>" "$PH"
T=$(token "$TJ" "$BASE/studio/settings")
curl -s -o /dev/null -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" --data-urlencode "philosophy_quote=" "$BASE/studio/settings"
refute "  taken away when left empty"       "Najwa Zebian" "$(curl -s "$BASE/philosophy")"

echo "Our story and the Team page"
AB=$(curl -s "$BASE/about")
check "About shows Our story"               "<h2>Our story</h2>" "$AB"
refute "  not My story"                      "<h2>My story</h2>" "$AB"
check "  the wider circle is named"         "Partner teachers</strong>" "$AB"
check "  links to the team"                 'href="/team"' "$AB"
TP=$(curl -s "$BASE/team")
check "Team page for everyone"              "The people behind SMART Circle" "$TP"
check "  the founder"                       "Founder and lead tutor" "$TP"
check "  a place for new tutors"            "This place is for you" "$TP"
check "  the wider circle in numbers"       "The wider circle" "$TP"
check "  how to join"                       'id="join"' "$TP"
check "  in the menu"                       'href="/team"' "$(curl -s "$BASE/")"
TID=$(sql "SELECT id FROM users WHERE phone='+265999123456'")
SID=$(sql "SELECT id FROM users WHERE role='student' LIMIT 1")
check "photos only of people on the page"   "404" "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/team/photo/${SID:-999999}")"
T=$(token "$TJ" "$BASE/profile")
curl -s -o /dev/null -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" --data-urlencode "bio=E2E I teach because <b>everyone</b> can understand science." --data-urlencode "on_team_page=1" "$BASE/profile/bio"
TP=$(curl -s "$BASE/team")
check "  the founder's introduction"        "E2E I teach because &lt;b&gt;everyone&lt;/b&gt;" "$TP"
T=$(token "$TJ" "$BASE/profile")
curl -s -o /dev/null -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" --data-urlencode "bio=" "$BASE/profile/bio"
refute "  can be hidden from the page"      "Founder and lead tutor" "$(curl -s "$BASE/team")"
T=$(token "$TJ" "$BASE/profile")
curl -s -o /dev/null -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" --data-urlencode "bio=" --data-urlencode "on_team_page=1" "$BASE/profile/bio"

echo "Site visits"
UA="Mozilla/5.0 (Linux; Android 13; TECNO) AppleWebKit/537.36 Chrome/120 Mobile Safari/537.36"
sql "DELETE FROM page_views"
VJ="$WORK/v.txt"
# With edge_cache a public page carries no cookie, so the visitor is counted from the first page with a form on.
if [[ "${FEATURES:-}" == on ]]; then H=$(curl -s -D - -o /dev/null -A "$UA" -c "$VJ" "$BASE/login" | tr -d '\r'); sleep 0.2; sql "DELETE FROM page_views"
    curl -s -o /dev/null -A "$UA" -b "$VJ" -e "https://www.facebook.com/somepost" "$BASE/library"
else H=$(curl -s -D - -o /dev/null -A "$UA" -c "$VJ" -e "https://www.facebook.com/somepost" "$BASE/library" | tr -d '\r'); fi
check "a visitor cookie is set"             "sc_v=" "$H"
check "  HttpOnly"                          "HttpOnly" "$(grep -i 'sc_v' <<<"$H")"
curl -s -o /dev/null -A "$UA" -b "$VJ" -c "$VJ" "$BASE/about"
curl -s -o /dev/null -A "$UA" -b "$VJ" -c "$VJ" "$BASE/letters/ABCD2345XYZ"
curl -s -o /dev/null -A "WhatsApp/2.23" "$BASE/about"
curl -s -o /dev/null -A "$UA" -b "$VJ" "$BASE/assets/css/app.css"
check "pages are counted (robots and files are not)" "2" "$(sql "SELECT COUNT(*) FROM page_views WHERE path IN ('/library', '/about')")"
check "  one visitor"                       "1" "$(sql "SELECT COUNT(DISTINCT visitor) FROM page_views")"
check "  where they came from"              "facebook.com" "$(sql "SELECT referrer FROM page_views WHERE path='/library'")"
check "  phone"                             "mobile" "$(sql "SELECT device FROM page_views WHERE path='/library'")"
check "  time on the first page measured"   "1" "$(sql "SELECT seconds IS NOT NULL FROM page_views WHERE path='/library'")"
refute "  no IP address stored"             "127.0.0.1" "$(sql "SELECT * FROM page_views")"
refute "  secret codes left out of addresses" "ABCD2345XYZ" "$(sql "SELECT GROUP_CONCAT(path) FROM page_views")"
RV=$(curl -s -b "$TJ" "$BASE/studio/report?period=week")
check "report shows site visits"            "Site visits" "$RV"
check "  time on the site"                  "Time on the site per visit" "$RV"
check "  most visited pages"                "<code>/library</code>" "$RV"
check "  came from other sites"             "facebook.com" "$RV"

echo "Share link (Cloudflare Worker) and the story photo"
check "settings has the share link field"  'name="share_url"' "$(curl -s -b "$TJ" "$BASE/studio/settings")"
T=$(token "$TJ" "$BASE/studio/settings")
curl -s -o "$WORK/set.html" -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" --data-urlencode "share_url=http://not-https.example" "$BASE/studio/settings"
check "  only an https Worker address"     "Paste only the Worker" "$(cat "$WORK/set.html")"
T=$(token "$TJ" "$BASE/studio/settings")
curl -s -o /dev/null -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" --data-urlencode "share_url=https://smart-circle.e2e.workers.dev/" "$BASE/studio/settings"
check "  saved without the slash"          "https://smart-circle.e2e.workers.dev" "$(sql "SELECT value FROM settings WHERE name='share_url'")"
check "  test links shown"                 "Facebook preview test" "$(curl -s -b "$TJ" "$BASE/studio/settings")"
check "share buttons go through the Worker" "https%3A%2F%2Fsmart-circle.e2e.workers.dev%2Fabout" "$(curl -s "$BASE/about")"
check "  and the Team page"                 "smart-circle.e2e.workers.dev%2Fteam" "$(curl -s "$BASE/team")"
T=$(token "$TJ" "$BASE/studio/settings")
curl -s -o /dev/null -b "$TJ" -c "$TJ" --data-urlencode "_token=$T" --data-urlencode "share_url=" "$BASE/studio/settings"
check "  back to the site's own address"    "%2Fabout" "$(curl -s "$BASE/about" | grep -o 'wa.me/?text=[^"]*' | head -1)"
refute "  no Worker once cleared"           "workers.dev" "$(curl -s "$BASE/about")"
check "the admin can change the story photo in My profile" 'action="/studio/settings/photo/upload"' "$(curl -s -b "$TJ" "$BASE/profile")"

echo; echo "Site: $PASS passed, $FAIL failed"
[[ $FAIL -eq 0 ]]
