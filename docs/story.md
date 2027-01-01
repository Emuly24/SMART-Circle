# The story: characters, the tour and the short film

One story explains SMART Circle everywhere: on `/tour`, on `/join`, on empty pages, and in the video files. It is written once.

| What | Where |
|---|---|
| The people, their looks, poses and faces | `src/Application/Story/Cast.php` |
| The scenes, texts (English and Chichewa), cards and chapters | `src/Application/Story/Scenes.php` |
| What the story must show | `src/Application/Story/Coverage.php` |
| Drawing people, screens and places | `src/Presentation/Story/` (`Figures`, `Panels`, `Stage`) |
| Colours | roles in `app.css` (people) and `story.css` (places, screens) |
| Movement and the film | `story.css` (CSS only) and `public/assets/js/story.js` |
| Everything on one sheet, to check | `brand/characters/index.html` and `chain.html` (open them in a browser) |

## Rules

- **One chain.** Every scene takes a card that an earlier scene handed on, and the last one leads back to the first. Cards show real things on the site.
- **Alumni are helped first.** They guide students only after they have settled in.
- **Nothing is missing.** A test fails when a point of `Coverage` is shown by no scene.
- **Nothing the site does not have.** Fingerprint unlock and the phone apps join the story when they exist.
- The pages are complete without scripts, and still for people who chose less movement. The words of a scene always stand beside the picture.
- The Chichewa texts are drafts: a fluent speaker should read them before they are shared widely.

## Changing it

Edit the lists, then run `php tools/build-characters.php`. It checks the story and writes the two sheets again. `tools/build_videos.sh --dry-run` only checks (CI does this).

## Video files

Only on a developer's computer, with PHP, Node with Playwright, and FFmpeg:

```
BASE_URL=http://127.0.0.1:8100 EXPORT=1 tools/build_videos.sh                 # all four files
BASE_URL=http://127.0.0.1:8100 EXPORT=1 tools/build_videos.sh join:9x16:ny    # one: film, format, language
```

The address on the last card and in its code is the `app.url` of the site you point at, so set that to the real address. The film is a clock over the page: every run
gives the same pictures. The files go to `public/media/`, with subtitles (`.srt`, `.vtt`) and a poster. `/tour` and `/join` offer each file they find there.

**The voice.** English films have a narrator who reads the words of each scene; a scene waits until its sentence is finished. Tell the builder where the voice is:
`VOICE_MODEL=folder VOICE_PYTHON=python3`. The folder holds `model.onnx` and `voices.npz` of Kokoro-82M (Apache-2.0, free to use and share), and Python needs
`kokoro-onnx` and `soundfile`. Without these settings the films are silent. How names and Chichewa words are said stands at the top of `tools/film-voice.py`. There is no
natural Chichewa voice, so the Chichewa films stay silent until a person records them. It is a computer voice: say so when somebody asks who is speaking.

Each must stay under 10 MB. Share them on WhatsApp or YouTube; the pages themselves play the film without downloading a video.

## Practice accounts

With the flag `youth_cast`, *Try as* lets the tutor enter as Alice, Tadala, Mrs. Sokoloku and the others, at a practice school with two classes, notes to check, an
invitation and a story that waits for approval. None of it reaches real students. To get the new names, press *Reset practice data* once.
