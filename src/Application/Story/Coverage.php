<?php

declare(strict_types=1);

namespace SmartCircle\Application\Story;

/** Everything the tour must show. A unit test and tools/build_videos.sh fail when something is missing. */
final class Coverage
{
    /** @var array<string, string> */
    public const MUST_SHOW = [
        'identity' => 'Why SMART Circle exists, and who it is',
        'roles' => 'Everyone by name, and what each one does',
        'struggle' => 'A student who is stuck, asks for help, tries again and ends up glad',
        'application' => 'Applying, with the message that fits whether an email was given',
        'decision' => 'Admission letters, and a kind letter that says what a student keeps',
        'guardian' => 'The guardian’s ready-made message and two-tap confirmation',
        'account' => 'Setup code, login, and returning to the same page',
        'honesty' => 'The honesty rule: topics open when the school has taught them',
        'own_form' => 'Each student sees their own form only',
        'entry_quiz' => 'The entry quiz, from what the class has covered, never the same twice',
        'lesson_player' => 'Lessons with a pointer and chapters, and asking about one moment',
        'playground' => 'The playground: subject, lesson, part, and ways to practise',
        'drawing' => 'Drawing an answer: shapes snap clean and go into the answer',
        'marking' => 'Encouraging marking and a re-check within 7 days',
        'offline' => 'Reading without internet and sending later',
        'english' => 'The English pages: words, guides and practice',
        'writing' => 'The writing studio',
        'booklet' => 'The booklet checklist, publishing, and booklets to print',
        'board' => 'The smart board: handwriting, shapes, symbols and templates',
        'chemistry' => 'A chemistry equation that counts atoms',
        'add_content' => 'Adding notes while recording, with a silent pause',
        'presenting' => 'Slides, the speaking pointer and erasing a page',
        'dashboard' => 'A home page that remembers, explains and greets',
        'action_email' => 'The “Action needed” email to the tutor',
        'moderation' => 'Removing a message with a reason, and closing an account',
        'team' => 'Team tutors: the agreement and only their own subjects',
        'partner_syllabus' => 'Partner teachers suggest syllabus topics',
        'partner_review' => 'Partner teachers check and approve notes',
        'partner_ticks' => 'Partner teachers tick covered topics and see progress',
        'guest' => 'A guest presenter, published by the tutor',
        'head_teacher' => 'The head teacher’s view, school booklet and needs card',
        'alumni_helped' => 'Alumni are helped first, until they are settled in',
        'alumni_help' => 'Settled alumni guide students; the guide is checked and pinned',
        'alumni_stories' => 'Success stories',
        'sharing' => 'Sharing the tour with a new student',
        'trust' => 'Quiet safety: who did what is kept, nothing is sent twice, limits',
        'installable' => 'The site on the home screen',
    ];
}
