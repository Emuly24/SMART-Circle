# Characters

Open [characters/index.html](characters/index.html) for everyone in colour and grey, the poses, the faces and the cards, and
[characters/chain.html](characters/chain.html) for the whole story. Both are written by `php tools/build-characters.php`.

- Use the names and looks as they are. Partner teachers keep "Mrs." and "Mr."; young tutors and alumni use first names.
  Name tags in the films show the full name (`full` in `Cast`). The new short film and the tour have the same people.
- The lead tutor has no name: the label is "Lead Tutor". His voice is the storyteller's.
- Two families, two looks: Mr. and Mrs. Chisale are Alice's parents (the tour); Mrs. Mangani is Maria's mother and Mr. Mwase is Aaron's father (the short film).
- Faces are calm, kind or glad. Nobody scolds, cries or is laughed at, also on error pages.
- Draw with `Figures::picture('alice', 'book', 'smile')`; in templates: `<?= $figure('alice', 'book', 'smile') ?>`.
- Everything is original and drawn by code: no outside pictures. How it works: [../docs/story.md](../docs/story.md).
