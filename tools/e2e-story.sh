#!/usr/bin/env bash
# End-to-end test of the story: /tour and /join in both languages, the map, the links to them, and the people on empty pages.
#   BASE_URL=... MYSQL="..." tools/e2e-story.sh      Needs an installed server; changes nothing. Follows FEATURES.
set -euo pipefail
BASE="${BASE_URL:?}"; PASS=0; FAIL=0
check() { if [[ "$3" == *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (expected '$2', got '${3:0:200}')"; fi; }
refute() { if [[ "$3" != *"$2"* ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (did not expect '$2')"; fi; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

if [[ "${FEATURES:-}" == off ]]; then
    check "no tour" 404 "$(code "$BASE/tour")"; check "no join page" 404 "$(code "$BASE/join")"; check "no map" 404 "$(code "$BASE/tour/map.pdf")"
    H=$(curl -s "$BASE/"); refute "no links to them" 'href="/tour"' "$H"; refute "  nor to join" 'href="/join"' "$H"
    refute "errors without a picture" 'class="figure"' "$(curl -s "$BASE/nowhere")"
else
    P=$(curl -s "$BASE/tour"); check "the tour" "See how it works" "$P"; check "  first why we exist" 'id="scene-why"' "$P"; check "  last scene" 'id="scene-share"' "$P"
    check "  49 scenes" "49" "$(grep -o 'id="scene-[a-z_0-9]*"' <<<"$P" | grep -vc 'scene-end')"
    check "  why it exists" "That is why we exist." "$P"; check "  who it is" "And who are we?" "$P"; check "  Angella tells it herself" "We started with one book" "$P"
    check "  the code to join" "/join" "$P"; refute "  no inline styles" ' style="' "$P"; check "  Maria asks for help in her own words" "We get lost when grams become moles" "$P"
    check "in Chichewa" "Onani mmene zimayendera" "$(curl -s "$BASE/tour?lang=ny")"; check "  another language: English" "See how it works" "$(curl -s "$BASE/tour?lang=xx")"
    J=$(curl -s "$BASE/join"); check "the join page" "What parents should know" "$J"; check "  says what matters" "no strangers can message your child" "$J"; check "  in Chichewa" "Zimene makolo ayenera kudziwa" "$(curl -s "$BASE/join?lang=ny")"
    check "the map" "How SMART Circle fits together" "$(curl -s "$BASE/tour/map")"; check "  as a PDF" "%PDF" "$(curl -s "$BASE/tour/map.pdf" | head -c 4)"; check "  again, from the kept copy" "%PDF" "$(curl -s "$BASE/tour/map.pdf" | head -c 4)"
    H=$(curl -s "$BASE/"); check "the home page leads to the tour" 'href="/tour"' "$H"; check "  and to the join page" 'href="/join"' "$H"
    check "a wrong address: the lead tutor thinks along" 'class="figure"' "$(curl -s "$BASE/nowhere")"
    F=$(grep -o '/media/[^"]*\.mp4' <<<"$P$J" | head -1 || true)
    if [[ -n "$F" ]]; then
        check "the film can be downloaded" 200 "$(code "$BASE$F")"; check "  it plays on the tour" 'id="film"' "$P"; check "  and on the join page" '<video' "$J"; check "  nothing is loaded before play" 'preload="none"' "$P$J"
        for U in $(grep -oE '/media/[^"?]*\.(mp4|jpg|vtt)' <<<"$P$J" | sort -u); do [[ "$(code "$BASE$U")" == 200 ]] || { check "  $U is there" 200 missing; }; done
        check "  the new short film" "/media/reel/smartcircle-film-9x16.mp4" "$J"; check "  its script to read" "This one says: not this time." "$J"; refute "  and not the earlier story" 'data-scene="stuck"' "$J"
        check "  in Chichewa the page plays the story itself" "js-film-frame" "$(curl -s "$BASE/join?lang=ny")"
    fi
fi
echo; echo "$PASS passed, $FAIL failed"; [[ $FAIL == 0 ]]
