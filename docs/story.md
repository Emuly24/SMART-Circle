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
- **Maria's road.** She is stuck, tells a friend, asks for help in her own words, gets a lesson for exactly that step, tries again, and explains it to her class.
- **Aaron's road.** Her classmate is not admitted the first time, keeps learning with what is open to everyone, and applies again. It is the same in the new short film.
  She looks worried or puzzled, never ashamed, and nobody laughs at her.
- **Made like an advertisement.** First why we exist (the problem that a student knows), then who we are, then everyone by name with a role (`learners`, `teachers`,
  `school`, `road`), then one student's way from stuck to "Got it", then Angella, the facts for parents, and one thing to do: apply, or send it to a student who is stuck.
- **We, not I.** Everyone in the story speaks as "we"; a test looks for "I", "me" and "my". Next to the name of who speaks stands the role (`Cast::PEOPLE`, `job`).
- **Why and who.** Each chapter starts with something we stand for (`VALUES`), and every film
  ends with the promise. The words come from the About page and `Identity`. The tour is cut where a chapter starts, so each part that is shared alone says it too.
- **One person, one voice.** People say only what they would say about themselves. What SMART Circle promises is said by the storyteller, whose voice nobody in the
  story has, or by somebody whose work it is (`SAYS`). While one speaks, all other mouths stay closed.
- **Nothing is cut off.** The camera comes only a little closer to a speaker: the screen and the listeners stay whole. Angella's scene does not move at all.
- **Things are used as in real life.** A phone is turned to the one who holds it, a finger draws, a pen writes on paper that lies on something.
- **Alumni are helped first.** They guide students only after they have settled in.
- **Nothing is missing.** A test fails when a point of `Coverage` is shown by no scene.
- **Nothing the site does not have.** Fingerprint unlock and the phone apps join the story when they exist.
- The pages are complete without scripts, and still for people who chose less movement. The words of a scene always stand beside the picture.
- The Chichewa texts are drafts: a fluent speaker should read them before they are shared widely.

## Changing it

Edit the lists, then run `php tools/build-characters.php`. It checks the story and writes the two sheets again. `tools/build_videos.sh --dry-run` only checks (CI does this).

## The animated films

The films tell the same story as the pages, but everyone walks, talks, blinks and points, and the screens draw themselves. Nothing in them is a still
picture. They are made only on a developer's computer, with PHP, Node with Playwright, and FFmpeg; no running site is needed:

```
SITE=https://example.org EXPORT=1 tools/build_videos.sh                    # the films on the site
SITE=https://example.org EXPORT=1 tools/build_videos.sh join:9x16          # one: film, format
SITE=https://example.org EXPORT=1 ONLY=40-64 OUT=/tmp/look tools/build_videos.sh join:9x16   # only these seconds, to look at a change
```

| What | Where |
|---|---|
| The words, who says them (`talk`), and the order | `Scenes.php`, read through `tools/film-script.php` |
| The people: joints, hands, poses, each person's own way to stand and to speak (`POSES`, `WAYS`), faces, mouths | `tools/film/rig.js` |
| Rooms, country, things | `tools/film/places.js` |
| Who does what in each scene (`DIRECTION`), the camera, words on the picture | `tools/film/film.js` |
| Voices, and how names are said | `tools/film-voice.py` |
| Real voices: cuts a recording into lines (`VOICE_RECORDED=folder` uses them; never commit the recordings) | `tools/film-record.py` |
| Music and effects, made by calculation | `tools/film-sound.py` |
| Pictures, sound and files put together | `tools/build-videos.mjs` |

A new scene needs an entry in `DIRECTION`; a test fails without one. Every picture depends on the time alone, so each run gives the same film.

**Files.** They go to `public/media/`: the film, its words (`.srt`, `.vtt`), a poster, and a small `.json` that says which chapters are in which part. The host
takes files up to 10 MB, so the tour is cut into parts where a chapter ends; the whole tour in one piece stays in `storage/cache/films/whole/`, for YouTube or
Facebook. `/tour` and `/join` play the parts they find and offer them for download. Without files the pages play the story themselves, in words.
The short film takes five minutes: longer than one WhatsApp status (90 seconds), which takes it in parts cut where a scene ends.

**Voices.** Each person has a voice and the mouth follows it; a scene waits until its sentence is finished. Tell the builder where the voices are:
`VOICE_MODEL=folder VOICE_PYTHON=python3`. The folder holds `model.onnx` and `voices.npz` of Kokoro-82M (Apache-2.0, free to use and share), and Python needs
`kokoro-onnx`, `soundfile` and `numpy`. Without these settings the films are silent. There is no natural Chichewa voice, so Chichewa films (`join:9x16:ny`) stay
silent until people record them, and the site does not ship them. These are computer voices: say so when somebody asks who is speaking.

## The new short film

`src/Application/Story/Play.php` holds the script that the lead tutor wrote and approved: 14 scenes, every word, who says it and how fast. Change words only there.
Its people have their real or chosen names (`Play::PEOPLE`); the keys are the same as in `Cast`, so names and looks agree with the tour. Only the mother and the father differ: here they are Maria's and Aaron's, in the tour Alice's (`Play::LOOKS`).
The lead tutor has no name in the films and on the tour, only the label "Lead Tutor", and speaks with the storyteller's voice: both are the founder. Unlike the older films, people here say "I" about themselves.

`tools/film/play.js` stages it like a play. Each *set* is a place with some of the lines, and says what people do, when the camera cuts to whom, and which phone screen
or page fills the picture. Times are tied to the lines and to single words, so a new voice moves everything with it. Who is not told otherwise turns to whoever speaks.
Things and screens are in `tools/film/things.js`; the screens show only words that the site has.

```
SITE=https://example.org EXPORT=1 tools/build_videos.sh play:9x16    # also play:16x9 and play:1x1
```

`/join` plays it in one piece, so the builder makes a copy under 10 MB for the website and keeps the better one in `storage/cache/films/whole/`, for WhatsApp and YouTube.
Below the film stands its whole script, to read. In Chichewa, and without the files, the page plays the earlier story in words.

`tests/js/play.test.mjs` checks that every line is there once and in order, that whoever speaks is in the picture, that no hand jumps, and that each screen stays long enough to read.
Real people speak their own part: record with their permission (for anyone under 18, a parent's too), cut with `tools/film-record.py`, and set `VOICE_RECORDED`.

## Practice accounts

With the flag `youth_cast`, *Try as* lets the tutor enter as Alice, Maria, Mrs. Sokoloku and the others, at a practice school with two classes, notes to check, an
invitation and a story that waits for approval. None of it reaches real students. To get the new names, press *Reset practice data* once.
