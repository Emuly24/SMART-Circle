<?php

declare(strict_types=1);

namespace SmartCircle\Application\Story;

/** The people of the SMART Circle story: the same names and looks on every page, in the videos and in brand/characters. */
final class Cast
{
    /**
     * look: height (1 = an adult), skin (1 light to 3 dark brown), hair, top (what they wear) and its colour role, glasses.
     * @var array<string, array{name: string, role: string, badge: string, about: string, look: array<string, string|float|bool>}>
     */
    public const PEOPLE = [
        'alice' => ['name' => 'Alice', 'role' => 'Student, Form 1', 'badge' => 'Form 1', 'about' => 'The youngest. She starts with what Standard 8 taught her and sees Form 1 only.',
            'look' => ['size' => .84, 'skin' => 2, 'hair' => 'puffs', 'top' => 'uniform', 'color' => 'blue']],
        'tadala' => ['name' => 'Tadala', 'role' => 'Student, Form 4 science', 'badge' => 'Form 4', 'about' => 'Was stuck on moles, quadratics and tenses. Not admitted in Form 3, kept learning, was admitted for Form 4, asked for help, and now explains it to others.',
            'look' => ['size' => .96, 'skin' => 3, 'hair' => 'braids', 'top' => 'uniform', 'color' => 'green']],
        'osman' => ['name' => 'Osman', 'role' => 'Tutor', 'badge' => 'Tutor', 'about' => 'Reads every application, teaches on the board and looks after everyone.',
            'look' => ['size' => 1, 'skin' => 2, 'hair' => 'short', 'top' => 'shirt', 'color' => 'navy', 'glasses' => true]],
        'maupo' => ['name' => 'Maupo', 'role' => 'Team tutor, Mathematics and Physics', 'badge' => 'Team', 'about' => 'A young volunteer who teaches and marks Mathematics and Physics only.',
            'look' => ['size' => 1, 'skin' => 3, 'hair' => 'flat', 'top' => 'tee', 'color' => 'orange']],
        'taina' => ['name' => 'Taina', 'role' => 'Team tutor, Chemistry', 'badge' => 'Team', 'about' => 'A young volunteer who teaches and marks Chemistry only.',
            'look' => ['size' => .97, 'skin' => 1, 'hair' => 'bun', 'top' => 'coat', 'color' => 'purple']],
        'sokoloku' => ['name' => 'Mrs. Sokoloku', 'role' => 'Partner teacher, Biology', 'badge' => 'Partner', 'about' => 'Ticks what her classes have covered, checks notes and presents a practical as a guest.',
            'look' => ['size' => .98, 'skin' => 2, 'hair' => 'wrap', 'top' => 'dress', 'color' => 'green']],
        'kanthuzi' => ['name' => 'Mr. Kanthuzi', 'role' => 'Partner teacher, English', 'badge' => 'Partner', 'about' => 'Checks the English notes and ticks the topics his classes have covered.',
            'look' => ['size' => 1, 'skin' => 3, 'hair' => 'grey', 'top' => 'shirt', 'color' => 'pink', 'glasses' => true]],
        'amayi' => ['name' => 'Amayi', 'role' => 'Alice’s mother', 'badge' => 'Guardian', 'about' => 'Gets a message in Chichewa and confirms with two taps.',
            'look' => ['size' => .96, 'skin' => 3, 'hair' => 'wrap', 'top' => 'chitenje', 'color' => 'amber']],
        'abambo' => ['name' => 'Abambo', 'role' => 'Alice’s father', 'badge' => 'Guardian', 'about' => 'Gives Alice a quiet hour in the evening.',
            'look' => ['size' => 1.02, 'skin' => 2, 'hair' => 'cap', 'top' => 'shirt', 'color' => 'olive']],
        'mphatso' => ['name' => 'Mphatso', 'role' => 'Head teacher', 'badge' => 'Head teacher', 'about' => 'Sees the whole school’s numbers and changes nothing.',
            'look' => ['size' => 1, 'skin' => 2, 'hair' => 'grey', 'top' => 'suit', 'color' => 'navy']],
        'esau' => ['name' => 'Esau', 'role' => 'Alumnus', 'badge' => 'Alumni', 'about' => 'Was helped with the application forms, and now explains them.',
            'look' => ['size' => 1, 'skin' => 3, 'hair' => 'short', 'top' => 'tee', 'color' => 'blue']],
        'tasneem' => ['name' => 'Tasneem', 'role' => 'Alumna', 'badge' => 'Alumni', 'about' => 'Was helped with NCHE and the loans board, and now explains them.',
            'look' => ['size' => .95, 'skin' => 1, 'hair' => 'scarf', 'top' => 'dress', 'color' => 'purple']],
        'angella' => ['name' => 'Angella', 'role' => 'Alumna', 'badge' => 'Alumni', 'about' => 'Shares how it went, so that others keep going.',
            'look' => ['size' => .96, 'skin' => 2, 'hair' => 'afro', 'top' => 'tee', 'color' => 'green']],
    ];

    public const POSES = ['rest' => 'Standing', 'wave' => 'Waving', 'phone' => 'With a phone', 'book' => 'Reading', 'write' => 'Writing', 'point' => 'Pointing', 'think' => 'Thinking', 'cheer' => 'Glad'];
    public const MOODS = ['calm' => 'Calm', 'smile' => 'Smiling', 'glad' => 'Very glad', 'think' => 'Thinking', 'kind' => 'Kind'];
}
