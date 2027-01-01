#!/usr/bin/env bash
# Makes the video files of the tour and the short film from the pages themselves. Only on a developer's computer:
# needs PHP, a running SMART Circle site, Node with Playwright, and FFmpeg. It never runs on the website.
#
#   tools/build_videos.sh --dry-run                       checks that the story is complete and up to date (CI does this)
#   BASE_URL=http://127.0.0.1:8100 EXPORT=1 tools/build_videos.sh [film:format[:lang] ...]
#
# film: tour | join    format: 16x9 | 9x16 | 1x1    lang: en | ny
# A voice for the English films: VOICE_MODEL (folder with model.onnx and voices.npz) and VOICE_PYTHON, see docs/story.md. Without it: silent.
# Settings: FPS (30), WORKERS (3), OUT (public/media), SITE_NAME (the address shown on the last card is that of BASE_URL's site).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
php "$ROOT/tools/build-characters.php" --check
[[ "${1:-}" == --dry-run ]] && exit 0
if [[ "${EXPORT:-}" != 1 ]] && ! php -r 'require $argv[1] . "/config/bootstrap.php"; exit((require $argv[1] . "/config/features.php")["flags"]["cartoon_video_export"]["default"] ?? false ? 0 : 1);' "$ROOT" 2>/dev/null; then
    echo "Making videos is switched off (flag cartoon_video_export). Start with EXPORT=1 to make them now." >&2; exit 2
fi
command -v ffmpeg >/dev/null || { echo "FFmpeg is missing." >&2; exit 2; }
OUT="${OUT:-$ROOT/public/media}"
JOBS=("$@"); [[ ${#JOBS[@]} -gt 0 ]] || JOBS=(join:9x16 join:1x1 tour:16x9 tour:9x16)
NODE_PATH="${NODE_PATH:-$(npm root -g)}" node "$ROOT/tools/build-videos.mjs" "${BASE_URL:?the address of a running site}" "$OUT" "$(IFS=,; echo "${JOBS[*]}")" "${FPS:-30}" "${WORKERS:-3}"
# InfinityFree refuses files over 10 MB.
find "$OUT" -name '*.mp4' -size +10000k -print | { ! grep . ; } || { echo "These files are too big for InfinityFree." >&2; exit 1; }
