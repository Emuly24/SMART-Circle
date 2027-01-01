# Practice library and playground

One page for each topic of the six subjects, at `/playground/{topic}`: questions to learn from, words, steps to order, practicals, and a
playground made from the same material. Tutors write it at `/studio/playground` as plain text; there is nothing to click together.

## Who sees it

- **Students:** only topics that `AccessService` opens (the honesty rule). A closed topic answers 403 and sends nothing of its content.
- **Visitors:** only topics a tutor opened to everyone.
- **Tutors, team, partners, alumni:** every published topic. Only tutors of the subject write (`SubjectGuard`, and the controller checks again).
- A part with `Note: 12` or `Lesson: 3` stays out of the playground until the student has finished those notes or that lesson.

## Drafts

`database/practice/{form}-{subject}.txt` has a draft for each of the 243 main topics. `# Title` must be the title of a topic. Nobody but
tutors sees a draft until a tutor publishes it; after that, the text in the database counts and the file is no longer read for that topic.
`PracticeTest::testDrafts` reads every draft, marks its number answers, and fails when a topic has fewer than 8 questions, asks one twice or has no easy, steady or
hard ones. The part *The whole topic* goes once through everything a topic covers; together the drafts hold about 2,500 questions. `/studio/playground` publishes the
drafts of a class and subject together: tick the topics that were read. A topic published earlier keeps its own text; delete it there to get the new draft.

## The format

```
Q: A stone has a mass of 60 g and a volume of 24 cm³. Find its density. Write the unit. [2]
A: 2.5 g/cm³
Within: 5%
Simple: Density tells you how heavy one little cube of the stone is.
Hint: density = frac{mass}{volume}
Steps: 1. ρ = frac{m}{V}
2. = 2.5 g/cm³
Sample: ρ = frac{m}{V} // write the formula first
Mistake: Dividing volume by mass.
Level: 1
Drill: density

Words: Density
density = the mass of one unit of volume
float = stay on top, because the density is lower

Order: Separate sand and salt
Add water and stir
Filter
Heat the filtrate

Practical: The density of a stone
Aim: … Safety: … Apparatus: … Method: … Observations: mass (g) | volume (cm³)   Conclusion: …      (each on its own line)
```

- Questions are those of the question bank (`docs/authoring.md`): choices `a) b) c)` with `A: b`, a number with its unit, a gap `___`
  with answers separated by ` / `, or a written answer. `Paper: blank`, `grid` or `lines` makes it a drawing.
- A number is right within 1%; `Within:` changes that, from 0 to 20%.
- Up to three hints, shown one after the other. Hints cost no marks. Steps, sample and answer open after a try, or with "Show me how".
- `Level:` 1 First steps, 2 Steady, 3 Stretch.
- `Drill:` adds "Try one like it" with new numbers. The makers run on the device: `public/assets/js/practice/drills.js`, listed in
  `Support/PracticeDrills.php` (a test checks that both agree). Flag `practice_generators`.
- `## Heading` starts a part.

## The playground

Mastery (what was missed comes back), Find what they share, Match, Explore, and Exam sprint (a clock, answers at the end). The student
chooses how many questions. "Mixed practice" on a subject's page joins up to 8 open topics. After about 20 questions or words were read, a
small card offers a round; "Later" hides it for 20 minutes.

Marking runs in the browser (`practice/mark.js`) with the same rules as `Application/Assessments/Marker.php`; `tests/fixtures/marking.json` is read by both tests.
Written and drawn answers are compared with the sample by the student.

Results and practical tables stay on the device. Only "Save to my progress" sends something: four totals for the topic, which never go
down (`practice_progress`). "Save for offline" keeps the whole page, questions and scripts included.
