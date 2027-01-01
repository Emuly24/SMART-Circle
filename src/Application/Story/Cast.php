<?php

declare(strict_types=1);

namespace SmartCircle\Application\Story;

/** The people of the SMART Circle story: the same names and looks on every page, in the videos and in brand/characters. */
final class Cast
{
    /**
     * full: the name on the name tags of the films, where it is longer. job: the role in a few words, in English and Chichewa, shown next to the name of who speaks in the films.
     * look: height (1 = an adult), skin (1 light to 3 dark brown), hair, top (what they wear) and its colour role, glasses.
     * @var array<string, array{name: string, full?: string, role: string, job: array{0: string, 1: string}, badge: string, about: string, look: array<string, string|float|bool>}>
     */
    public const PEOPLE = [
        'alice' => ['name' => 'Alice', 'full' => 'Alice Chisale', 'role' => 'Student, Form 1', 'job' => ['student, Form 1', 'wa Form 1'], 'badge' => 'Form 1', 'about' => 'The youngest. She starts with what Standard 8 taught her and sees Form 1 only.',
            'look' => ['size' => .84, 'skin' => 2, 'hair' => 'puffs', 'top' => 'uniform', 'color' => 'blue']],
        'maria' => ['name' => 'Maria', 'full' => 'Maria Mangani', 'role' => 'Student, Form 3 science', 'job' => ['student', 'wophunzira'], 'badge' => 'Form 3', 'about' => 'Was stuck on moles, quadratics and tenses. Asked for help with one step, and now explains it to others.',
            'look' => ['size' => .96, 'skin' => 3, 'hair' => 'braids', 'top' => 'uniform', 'color' => 'green']],
        'aaron' => ['name' => 'Aaron', 'full' => 'Aaron Mwase', 'role' => 'Student, Form 3', 'job' => ['student', 'wophunzira'], 'badge' => 'Form 3', 'about' => 'Maria’s classmate. Not admitted the first time, kept learning with the free library, and applied again.',
            'look' => ['size' => .98, 'skin' => 2, 'hair' => 'short', 'top' => 'boy', 'color' => 'green']],
        'lead' => ['name' => 'Lead Tutor', 'role' => 'Lead tutor', 'job' => ['lead tutor', 'lead tutor'], 'badge' => 'Tutor', 'about' => 'Reads every application, teaches on the board and looks after everyone.',
            'look' => ['size' => 1, 'skin' => 2, 'hair' => 'short', 'top' => 'shirt', 'color' => 'navy', 'glasses' => true]],
        'maupo' => ['name' => 'Maupo', 'full' => 'Maupo Chitsulo', 'role' => 'Team tutor, Mathematics and Physics', 'job' => ['Maths and Physics tutor', 'Maths ndi Physics'], 'badge' => 'Team', 'about' => 'A young volunteer who teaches and marks Mathematics and Physics only.',
            'look' => ['size' => 1, 'skin' => 3, 'hair' => 'flat', 'top' => 'tee', 'color' => 'orange']],
        'taina' => ['name' => 'Taina', 'full' => 'Taina Afune', 'role' => 'Team tutor, Chemistry', 'job' => ['Chemistry tutor', 'Chemistry'], 'badge' => 'Team', 'about' => 'A young volunteer who teaches and marks Chemistry only.',
            'look' => ['size' => .97, 'skin' => 1, 'hair' => 'bun', 'top' => 'coat', 'color' => 'purple']],
        'sokoloku' => ['name' => 'Mrs. Sokoloku', 'role' => 'Partner teacher, Biology', 'job' => ['Biology teacher', 'Biology'], 'badge' => 'Partner', 'about' => 'Ticks what her classes have covered, checks notes and presents a practical as a guest.',
            'look' => ['size' => .98, 'skin' => 2, 'hair' => 'wrap', 'top' => 'dress', 'color' => 'green']],
        'kanthuzi' => ['name' => 'Mr. Kanthuzi', 'role' => 'Partner teacher, English', 'job' => ['English teacher', 'Chingerezi'], 'badge' => 'Partner', 'about' => 'Checks the English notes and ticks the topics his classes have covered.',
            'look' => ['size' => 1, 'skin' => 3, 'hair' => 'grey', 'top' => 'shirt', 'color' => 'pink', 'glasses' => true]],
        'amayi' => ['name' => 'Mrs. Chisale', 'role' => 'Alice’s mother', 'job' => ['Alice’s mother', 'amayi a Alice'], 'badge' => 'Guardian', 'about' => 'Gets a message in Chichewa and confirms with two taps.',
            'look' => ['size' => .96, 'skin' => 2, 'hair' => 'wrap', 'top' => 'chitenje', 'color' => 'pink']],
        'abambo' => ['name' => 'Mr. Chisale', 'role' => 'Alice’s father', 'job' => ['Alice’s father', 'abambo a Alice'], 'badge' => 'Guardian', 'about' => 'Gives Alice a quiet hour in the evening.',
            'look' => ['size' => 1.02, 'skin' => 3, 'hair' => 'flat', 'top' => 'shirt', 'color' => 'blue']],
        'nelson' => ['name' => 'Mr. Osman', 'full' => 'Mr. Nelson Osman', 'role' => 'Head teacher', 'job' => ['head teacher', 'mphunzitsi wamkulu'], 'badge' => 'Head teacher', 'about' => 'Sees the whole school’s numbers and changes nothing.',
            'look' => ['size' => 1, 'skin' => 2, 'hair' => 'grey', 'top' => 'suit', 'color' => 'navy']],
        'francis' => ['name' => 'Francis', 'full' => 'Francis Esau', 'role' => 'Alumnus, helps with college forms', 'job' => ['helps with college forms', 'mafomu a koleji'], 'badge' => 'Alumni', 'about' => 'Was helped with the application forms, and now explains them.',
            'look' => ['size' => 1, 'skin' => 3, 'hair' => 'short', 'top' => 'tee', 'color' => 'blue']],
        'tasneem' => ['name' => 'Tasneem', 'full' => 'Tasneem Osman', 'role' => 'Alumna, helps with NCHE and the loans board', 'job' => ['helps with NCHE and loans', 'NCHE ndi loans board'], 'badge' => 'Alumni', 'about' => 'Was helped with NCHE and the loans board, and now explains them.',
            'look' => ['size' => .95, 'skin' => 1, 'hair' => 'scarf', 'top' => 'dress', 'color' => 'purple']],
        'angella' => ['name' => 'Angella', 'full' => 'Angella Bottoman', 'role' => 'Alumna, first year of medical imaging', 'job' => ['medical imaging, first year', 'medical imaging, chaka choyamba'], 'badge' => 'Alumni', 'about' => 'Shares how it went, so that others keep going.',
            'look' => ['size' => .96, 'skin' => 2, 'hair' => 'afro', 'top' => 'tee', 'color' => 'green']],
    ];

    public const POSES = ['rest' => 'Standing', 'wave' => 'Waving', 'phone' => 'With a phone', 'book' => 'Reading', 'write' => 'Writing', 'point' => 'Pointing', 'think' => 'Thinking', 'cheer' => 'Glad'];
    public const MOODS = ['calm' => 'Calm', 'smile' => 'Smiling', 'glad' => 'Very glad', 'think' => 'Thinking', 'kind' => 'Kind'];
}
