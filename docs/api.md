# The interface for apps: `/api/v1`

Phone and desktop apps talk to SMART Circle through `/api/v1` (flag `api_v1`). It has no rules of its own: each address calls the same service as
the page on the site, so what is closed on the site is closed here. All addresses stand in one list, `src/Presentation/Api/ApiRoutes.php`; the
router, the access rules, this page and the machine-readable description (`GET /api/v1/openapi.json`, OpenAPI 3.1) come from it.
After changing that list, run `php tools/build-api-docs.php`.

## Signing in

1. `POST /auth/login` with phone and password gives an **access token** (15 minutes) and a **refresh token** (30 days).
2. Send the access token with each request: `Authorization: Bearer …` (or `X-Access-Token`, for servers that remove the first one).
3. On `401 token_expired`, send the refresh token to `POST /auth/refresh`. You get two new tokens; the old refresh token is used up.

Rules for an app: keep the refresh token in the phone's safe storage, never in a log. Refresh **one at a time**. If an answer got lost, trying again
within 30 seconds works. After that, a used refresh token means that somebody copied it: the device is signed out and the audit log says so.
A new password signs all devices out, and so does "Sign out" under *Devices* on the profile page. A person can have 10 devices.

Our own pages may also use `/api/v1` with the normal login (session cookie). They then send `X-CSRF-Token` with each POST (from `GET /me`).

## Answers

- One thing: `{"data": {…}}`. A list: `{"data": […], "next_cursor": "…"}`; ask for the next page with `?cursor=…`, and `?limit=` up to 200. `null` is the end.
- An error: `{"error": {"code": "not_open_yet", "message": "…", "field": "…"}}`. Use the code in the program and show the message to the person.
- Times are in UTC: `2027-01-31T08:00:00Z`.
- Every GET has an `ETag`. Send it back in `If-None-Match`, and an unchanged answer is an empty `304`.
- Only GET and POST are used: InfinityFree refuses other methods.

| Code | Status | Meaning |
|---|---|---|
| `sign_in`, `token_expired` | 401 | Log in, or refresh |
| `not_open_yet` | 403 | The honesty rule: the student's school has not taught it. Delete any copy on the device |
| `forbidden`, `agreement_needed`, `no_school`, `form_expired` | 403 | Not for this account, or something must be done on the site first |
| `not_found` | 404 | Not there, or not yours |
| `in_progress` | 409 | The first try with this key is not finished |
| `invalid`, `not_possible`, `key_reused` | 422 | Look at `field` and `message` |
| `slow_down` | 429 | Wait a little (180 reads and 60 writes a minute for each person) |
| `updating` | 503 | The tutor must press "Update database"; try again in a few minutes |

## Nothing twice

Requests marked **key** below need the header `Idempotency-Key`: a new UUID (version 7 is best) for each thing a person sends, and the **same** one on
every retry. The second time, the first answer comes back with `Idempotent-Replay: true`. So an app can keep what was written
without internet and send it later, as often as needed. A try that failed frees its key. Answers are kept for 7 days.

## Sync

`POST /sync` with a random `client` id (one for each installation) and the last `cursor` gives only what changed: `changed` and `removed`, by collection
(topics, lessons, notes, assessments, requests, notifications). The site remembers what each installation has, so a topic that closed again is
always reported. `full: true` means: throw away what you have and take this.

`keep_for` is how many seconds the app may show what was open without asking again (as long as a login on the site). **After that, hide it until the next sync.**

Who wins when two versions differ: for access, marks and decisions always the site; for a person's own text the later one, and the other is kept as a copy.

## All addresses

<!-- routes -->
| Request | For | What it does | Send |
|---|---|---|---|
| `GET /openapi.json` | everyone | Describes this interface (OpenAPI 3.1) |  |
| `POST /auth/login` | everyone | Sign a device in | `phone`, `password`, `device_name` (optional), `platform` (optional) |
| `POST /auth/refresh` | everyone | Swap a refresh token for new tokens | `refresh_token` |
| `POST /auth/logout` | members | Sign this device out |  |
| `GET /me` | members | Who is signed in, and what they may use |  |
| `GET /devices` | members | Devices that are signed in |  |
| `POST /devices/{id}/sign-out` | members | Sign one of your devices out |  |
| `GET /notifications` | members | Notifications, newest first |  |
| `POST /notifications/read` | members | Mark all notifications as read |  |
| `POST /sync` | members | What changed since last time | `client`, `cursor` (optional) |
| `GET /stream` | members | New notifications as they come (server-sent events, 25 seconds at a time) |  |
| `GET /topics` | student | The syllabus of your form and subjects, and what is open |  |
| `GET /topics/{id}` | student | One topic with its lessons |  |
| `GET /requests` | student | Topics you asked for |  |
| `POST /requests` | student | Ask for a topic, or join classmates who did | `topic_id`, `struggle_type`, `details` (optional), `exception_reason` (optional); key |
| `GET /lessons` | student, tutor | Lessons |  |
| `GET /lessons/{id}` | student, tutor | One lesson with its chapters and captions |  |
| `GET /lessons/{id}/file` | student, tutor | The lesson file; give a Range header to fetch a part of it |  |
| `POST /lessons/{id}/progress` | student | Remember how far you watched | `position`, `furthest` |
| `GET /notes` | student | Notes and slides |  |
| `GET /notes/{id}` | student | Notes up to the exercise you are on |  |
| `GET /notes/{id}/images/{block}` | student | A picture in the notes |  |
| `POST /notes/{id}/exercises/{block}` | student | Hand in the exercise you are on | `answers`; key |
| `GET /assessments` | student | Exams and assignments |  |
| `GET /assessments/{id}` | student | One of them; questions come after you start |  |
| `POST /assessments/{id}/start` | student | Start; the site keeps the time |  |
| `POST /assessments/{id}/answers` | student | Save answers, or hand in | `answers`, `hand_in` (optional); key |
| `GET /assessments/{id}/result` | student | Your marked work |  |
| `POST /assessments/{id}/recheck` | student | Ask the tutor to look at an answer again | `question_id`, `reason`; key |
| `GET /search` | student | Find topics, lessons and notes | `q` |
| `GET /library` | everyone | Free notes for everyone | `form` (optional), `subject` (optional) |
| `GET /library/{id}` | everyone | One set of free notes |  |
| `GET /guardians/{token}` | everyone | What a guardian is asked to confirm |  |
| `POST /guardians/{token}` | everyone | The guardian answers | `knows` |
| `GET /partner/coverage` | partner | What your school has taught | `form`, `subject` |
| `POST /partner/coverage` | partner | Tell what your school has taught | `form`, `subject`, `topics`, `reason` (optional); key |
| `GET /partner/classes` | partner | Your classes |  |
| `GET /school/summary` | head teacher | Your school in numbers (no names) |  |
| `GET /alumni/guides` | members | Checked guides about applying |  |
| `GET /alumni/stories` | members | Stories of former students |  |
| `GET /alumni/questions` | members | Questions about applying |  |
| `GET /alumni/questions/{id}` | members | One question with its answers |  |
| `POST /alumni/questions` | student, alumni | Ask a question | `topic`, `question`; key |
| `POST /alumni/questions/{id}/answers` | alumni, partner, team, tutor | Answer, or point to a guide | `body` (optional), `guide_id` (optional); key |
| `GET /admin/actions` | tutor | What waits for the tutor |  |
| `POST /admin/actions/{id}/done` | tutor | Tick one off |  |
| `GET /admin/requests` | tutor | Requested topics, most wanted first |  |
| `POST /admin/requests/{id}/status` | tutor | Plan, close or reopen a request | `status` |
| `GET /members` | tutor | Students with figures and friendly warnings |  |
| `POST /members/{id}/contacts` | tutor | Write down a talk with a student or guardian | `who`, `channel`, `summary`; key |
| `GET /moderation` | tutor | Messages that were removed |  |
| `POST /moderation` | tutor | Remove a message | `type`, `id`, `reason`; key |
| `POST /moderation/{id}/restore` | tutor | Put a message back | key |
<!-- /routes -->

## Files

`GET /lessons/{id}/file` follows `Range: bytes=…` (and `If-Range`), so a broken download goes on where it stopped. Compare the finished file with
`sha256` from the lesson.

## On InfinityFree

InfinityFree answers programs with a small page that checks for a browser. Our own pages pass it; phone apps do not. The interface is complete and tested,
but apps need the site on another host first ([roadmap.md](roadmap.md)). `GET /stream` (flag `realtime_stream`, off) also needs such a host.
