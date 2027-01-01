# Alumni Bridge

SMART Circle helps its alumni first; then they help the students. Flag: `alumni_bridge`.

## The two directions

1. **We help them.** An alumnus moves through: not started, preparing, submitted, waiting, admitted, settling in. Eight
   steps (choosing, papers, forms, NCHE, loans, telling their story, closing dates, following up) each have a state, notes
   and who helped. The tutor or the coordinator agrees a next step with them; they are told when it changes.
2. **They help students.** Only the tutor or the coordinator confirms **settled in**, with a date. From then on the alumnus
   carries the mark "Alumnus, settled in since ..." and may answer in their own words, write guides and tell their story.

## Who may do what

| | Ask | Point to a pinned guide | Answer in own words | Write a guide | Check, pin | Hide, mute, settled in | Make public |
|---|---|---|---|---|---|---|---|
| Student, Form 3-4 | yes | | | | | | |
| Alumnus, not settled in | yes | yes | | | | | |
| Alumnus, settled in | yes | yes | yes | waits for a check | | | |
| Alumnus, muted | | | | | | | |
| Partner teacher | | yes | yes | waits for a check | yes, others' work | | |
| Coordinator (team account) | | yes | yes | yes | yes | yes | |
| Tutor | | yes | yes | yes | yes | yes | yes |

The community board follows the same rule: until settled in, alumni post questions and reply only under their own posts.
The rule lives in one place, `AlumniBridgeService::voice()`.

## Privacy

- A student who asks is "A Form 3 student" to everyone but the tutor and the coordinator. There is no direct line between
  alumni and students.
- A story is shown to members only after approval, and on the public page only with the alumnus's own consent: first name,
  course and place of study. The photo has its own consent. A changed story waits for approval again.
- Every change of stage, check, pin, hide and mute is in the audit log.

## The coordinator

`/studio/alumni-bridge` has the name that alumni see ("Maria" until you choose someone) and, if they have a team account,
the account that opens these pages.

## Guides that come with the site

Five drafts about forms, NCHE, loans, papers and telling your story. Nobody but staff sees them. They contain no dates,
fees or figures on purpose: check each step against the newest official notice, add the official link, then publish.
