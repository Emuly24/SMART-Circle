# Roadmap: SMART Circle for every device

What was asked for, what was decided, and what is done. Update the status here in the same commit as the work.

## Decisions

| # | Question | Decision |
|---|---|---|
| 1 | Phone and desktop apps | Installable website (PWA) first; Flutter apps after a move to a stronger host |
| 2 | Emails that need the tutor's action | Sent through Zoho, to the address in `tutor_action_email` (`secrets.php`) |
| 3 | Agriculture | A sixth subject for every form and both tracks. Its topic list comes from the tutor |
| 4 | Entry quiz | Applicants tick what their class has covered; questions come only from that and earlier forms |
| 5 | Forms 2 and 3 quiz | All of the previous form plus the covered early topics of their own. The rule is not explained to applicants |
| 6 | Quiz variety | More questions, including Standard 8, drafted for the tutor to approve |
| 7 | Coverage ticks | A teacher may tick for one class; schools that do not use classes keep school-wide ticks |
| 8 | "Malawi" | Removed only from "real application" lines; "Form 1–4 students in Malawi" stays |
| 9 | Alumni | Until settled in they are helped first and cannot advise students. Coordinator: "Maria", a placeholder kept in Settings |
| 10 | Seat numbers | Shown only to the tutor |
| 11 | Demo people | Practice accounts, never migrations (migrations run on the live site) |

## Stages

Never start a stage on a failing suite (`tools/e2e-all.sh`).

1. **Foundations** (done): green suites that do not depend on each other, a parallel runner, end-to-end tests in CI with flags at
   default, on and off, feature flags with `docs/upgrades.md`.
2. **Site fixes** (done): return to the same page after signing in again; admission messages that say email or WhatsApp correctly;
   email identity `smartcircle@zohomail.com`; "real applications in everyday life"; seats hidden; teacher letters and letter
   templates; philosophy page; removing members; removing messages; spam protection.
3. **Subjects, notes and quiz** (done; the notes-to-slides step comes with presentation mode in stage 4): Agriculture; topic choice filtered by form and subject on the server; notes editor (boxes, lists, bold,
   images, links, contents, insert and move sections, batch questions with instructions, formatting guide, "send me your notes");
   honest, random entry quiz.
4. **Board, player and student canvas:** one block renderer for notes and board; pause that never splits a part; discard; optional noise
   reduction; page erase as an event; persistent highlights; speaking pointer; adding content while recording; ink engine;
   shape and handwriting suggestions; maths, geometry, chemistry and practical templates; presentation mode; player with chapters and
   questions tied to a moment; drawing answers with tutor feedback on a separate layer.
   Handwriting is read by comparing point clouds on the device; a trained model (`ink_ml`) was considered and left out: megabytes to
   download for little gain.
5. **Practice:** PDF booklets with details page and QR code; practice library and playground; English pages and writing studio.
   Includes the writing templates (casual and business letter, speech, short story, composition) with models and exercises.
   Booklets are done (`docs/authoring.md`). The writing studio is done (`docs/writing.md`). Its text is typed; the drawing canvas was left out there, because a teacher answers part by part.
   The practice library and the playground are done (`docs/practice.md`), with a draft for each of the 243 main topics that covers the whole topic (8 questions or more, about 2,500 in all).
   32 ready-made sets of notes are done: one for each subject in each form, and eight that were asked for (`docs/authoring.md`).
   The English pages and their playground are done (`docs/english.md`; the tutor approved the design).
6. **People:** partner teachers are done: classes and ticks per class, syllabus suggestions with versions, comments on notes, progress as numbers, guest invitations (flags `partner_*` in `docs/upgrades.md`). The head teacher view is done (`head_teacher_view`). The Alumni Bridge is done (`alumni_bridge`, `docs/alumni.md`). Action emails are done (`tutor_action_email`, `action_queue_admin`, `docs/email.md`).
7. **Everywhere:** livelier dashboards, greetings and Explore are done (`greeting_pool`, `dashboard_adaptive`, `explore_popup`, `docs/ux.md`). The installable site with offline reading is done (`offline_app`, `docs/offline.md`). The interface for apps is done (`api_v1`, [api.md](api.md)); the apps themselves wait for another host.
8. **Story** (done, [story.md](story.md)): characters, `/tour` and `/join` in English and Chichewa, the map, the video builder, practice accounts with the names of the story. One flag, `cartoon_video_export`, stands for the three export flags that were asked for.
9. **For a stronger host** (done, [upgrades.md](upgrades.md)): shared copies of public pages, the server's own timer, messages to phones, the live bell, a search index; sums of visits by month on any host.
10. **After the move:** the Flutter apps, on `/api/v1`.

## Needed from the tutor

A check of the 32 ready-made sets of notes against the syllabus · a check of the 32 draft Agriculture topics and the 208 draft entry quiz questions · the drafted English topics (collocations, confusable words, tenses, question tags, order of adjectives) · the exact Najwa Zebian quotation · verified NCHE and loans
board guidance · the display name and mail settings in Zoho and the live `secrets.php` · the alumni coordinator.
