# The writing studio

`/english/writing`: ten kinds of writing. For each one a page to learn from (its parts, an example that explains itself, tone, mistakes,
tasks) and a page to write on. Everyone may use it; only students can keep drafts on the site and send a piece to a teacher.

## Changing or adding a kind

Each kind is one text file in `database/writing`. To add one, write a file and add its name to `WritingGuides::KINDS`.

```
name: Speech                     intro: one or two sentences
words: 200-350                   of the parts marked "body"
register: formal                 friendly | neutral | formal (formal: no short forms, no exclamation marks)
checks: address_listeners        more points for the checklist; see `own` in public/assets/js/writing/checks.js

## part: opening | Opening | body, long        key | name | body = counts as words, long = a big box
help: What belongs here.
starts: How many of you / Imagine that          ways to begin, which the student can tap

## tone            ## mistakes            ## prompts          lists with "- "
## model: the task of the example
@opening
The words of the example.
>> Why they work.
```

The tests make sure that every example has all its parts and passes its own checklist.

*Letter to a teacher* is the outreach letter: ready to use, with the subject named first (and changed everywhere at once), how students
join, what admitted and other students get, and a WhatsApp link to the tutor with the message already written. The tutor's number is given
to signed-in members only. Signed invitation letters with a code stay under *Dashboard > Invitation letters*.

## Drafts

A draft is saved on the device while the student types, and a few seconds later on the site (`writing_drafts`). Without internet it waits
in the outbox. Nobody but the student can read a draft; there is no page for it.

If two devices change the same draft, the second one to arrive is stored as a draft of its own. Nothing is merged or lost. The same device
always gets the same name for its copy (`WritingService::copyName()` and `copyName()` in `store.js`).

Logging out takes the drafts that are safe on the site off the device. What was not sent yet stays there for the same person.

## Answers

"Send to my teacher" puts a copy into `writing_pieces`; at most three may wait. The tutor and team tutors of English find it under
*Marking*. They answer five questions (layout, ideas, order, words, accuracy) with "Got it", "Partly there" or "Not yet", may write a note
beside each part, and say what went well and the next step. There are no marks out of ten. The student may improve the piece and send it
again, or ask for another look within 7 days; every decision is kept (`writing_rechecks`).

The checklist beside the writer finds only what a rule can find. It never says that a text is good.
