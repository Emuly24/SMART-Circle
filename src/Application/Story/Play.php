<?php

declare(strict_types=1);

namespace SmartCircle\Application\Story;

/**
 * The short film, as the founder approved it: who is in it and every word that is said, in order. Nothing in it may promise more than
 * the site has. How the people move is in tools/film/play.js; the pictures of the film show the site's own words.
 */
final class Play
{
    /** person => [full name for the name tag, job]. Keys are those of Cast::PEOPLE. @var array<string, array{0: string, 1: string}> */
    public const PEOPLE = [
        'maria' => ['Maria Mangani', 'student, Form 3'],
        'aaron' => ['Aaron Mwase', 'student, Form 3'],
        'alice' => ['Alice Chisale', 'student, Form 1'],
        'amayi' => ['Mrs. Mangani', 'Maria’s mother'],
        'abambo' => ['Mr. Mwase', 'Aaron’s father'],
        'lead' => ['Lead Tutor', 'lead tutor'],
        'taina' => ['Taina Afune', 'volunteer tutor, Chemistry'],
        'maupo' => ['Maupo Chitsulo', 'volunteer tutor, Maths and Physics'],
        'sokoloku' => ['Mrs. Sokoloku', 'Biology teacher'],
        'kanthuzi' => ['Mr. Kanthuzi', 'English teacher'],
        'nelson' => ['Mr. Nelson Osman', 'head teacher'],
        'francis' => ['Francis Esau', 'finished Form 4'],
        'tasneem' => ['Tasneem Osman', 'finished Form 4'],
        'angella' => ['Angella Bottoman', 'medical imaging, first year'],
    ];

    /** In this film these two are the parents of Maria and Aaron, not those of Alice; everyone else looks as in Cast::PEOPLE. @var array<string, array<string, string|int|float>> */
    public const LOOKS = [
        'amayi' => ['size' => .96, 'skin' => 3, 'hair' => 'wrap', 'top' => 'chitenje', 'color' => 'amber'],
        'abambo' => ['size' => 1.02, 'skin' => 2, 'hair' => 'cap', 'top' => 'shirt', 'color' => 'olive'],
    ];

    /**
     * scene => title, where it happens, and the lines: [who, or null for the storyteller; words; how fast it is said, 1 = normal].
     * @var array<string, array{title: string, where: string, lines: list<array{0: string|null, 1: string, 2: float}>}>
     */
    public const SCENES = [
        'torch' => ['title' => 'The torch', 'where' => 'Maria’s home, late evening', 'lines' => [
            ['maria', 'Twelve grams. How many moles? Five times we tried.', .9],
            ['aaron', 'We knew the formula for the test. Now it is gone.', .9],
        ]],
        'quiet' => ['title' => 'The quiet class', 'where' => 'School, next morning', 'lines' => [
            ['sokoloku', 'Any questions?', 1],
            ['aaron', 'Did you understand it?', .95],
            ['maria', 'No. And you?', .95],
            ['aaron', 'No. But everyone is quiet.', .92],
            [null, 'We have seen you. You are not the problem. And you are not the only one.', .92],
        ]],
        'why' => ['title' => 'Why we exist', 'where' => 'The same class', 'lines' => [
            ['lead', 'A formula you only memorise is soon gone. A formula you understand, you can build again.', .95],
            ['lead', 'That is why we exist: so that you understand what you learn, use it, and choose your own way of life.', .96],
            [null, 'This is SMART Circle. It began in 2018, before going digital.', .96],
        ]],
        'stand' => ['title' => 'What we stand for', 'where' => 'The field, the market, the village, the class', 'lines' => [
            ['maupo', 'We ask why, before we ask how.', .96],
            ['taina', 'And where you meet it: on the farm, at the market, in the clinic.', .97],
            ['kanthuzi', 'A mark is a photograph of one morning. What you understand stays with you for life.', .92],
            ['sokoloku', 'So nobody here is a red cross. “Not yet” is a place on the road.', .95],
        ]],
        'link' => ['title' => 'Alice brings the link', 'where' => 'The road home from school', 'lines' => [
            ['alice', 'There you are! Look. You say where you get lost, and they make a lesson for it.', 1.04],
            ['aaron', 'And what does it cost?', .96],
            ['alice', 'No money. We pay with discipline.', 1],
            ['maria', 'Then we start tonight.', 1],
        ]],
        'apply' => ['title' => 'They apply', 'where' => 'Maria’s home, the same evening', 'lines' => [
            [null, 'The form takes about fifteen minutes. Then a short quiz, only on work your class has covered.', 1],
            ['aaron', 'It asks: why do you go to school?', .96],
            ['maria', 'To understand how the world around us works.', .92],
            ['lead', 'We read every application ourselves.', .96],
        ]],
        'letters' => ['title' => 'Two letters', 'where' => 'Outside, some days later', 'lines' => [
            ['maria', 'It says yes! We have…', 1.08],
            ['aaron', 'This one says: not this time.', .86],
            ['lead', 'There are more students than places. But this door stays open.', .92],
            ['aaron', '“The library is open to everyone. You are welcome to apply again.”', .9],
        ]],
        'yes' => ['title' => 'A mother says yes', 'where' => 'Maria’s home', 'lines' => [
            ['lead', 'She needs a phone on some days, a little data and quiet time. There is nothing to pay.', .98],
            ['amayi', 'Inde! Yes, we know her, and we will stand behind her.', 1],
        ]],
        'lesson' => ['title' => 'The lesson', 'where' => 'Maria’s table and Taina’s board', 'lines' => [
            ['maria', 'I get lost when grams become moles.', .93],
            ['taina', 'A dozen is a number: twelve. A mole is a number too, only much, much bigger.', .96],
            ['taina', 'With it we measure fertiliser for the field, and medicine for the clinic.', .98],
            ['maria', 'Stop. Once more.', .95],
            ['taina', 'Not yet. Your idea is right. Look again at this one step.', .94],
            ['maria', 'Twelve divided by twenty-four. Half a mole. Got it! I got it!', 1],
        ]],
        'library' => ['title' => 'Not admitted, still learning', 'where' => 'Aaron’s home', 'lines' => [
            ['abambo', 'Take the phone, son. The calls can wait.', .94],
            ['aaron', 'No account. Nothing to pay. Notes, drawings, worked examples!', .98],
            [null, 'Admitted or not, the free library, free files, the English pages and the playground are open to you.', .98],
            ['lead', 'Welcome to the circle, Aaron.', .95],
            ['abambo', 'They said “not this time”. They never said “never”.', .96],
        ]],
        'beside' => ['title' => 'Who stands with you', 'where' => 'The school gate, then a college', 'lines' => [
            ['sokoloku', 'Teachers, join us as volunteer partners: check our notes, tick what your classes have covered, be our guest tutor.', 1],
            ['nelson', 'And schools are invited too. SMART Circle walks beside your school, never ahead of it.', .97],
            ['francis', 'After Form 4, SMART Circle helps us with college forms, and with whatever stands in the way of our ambition.', 1],
            ['tasneem', 'With the National Council for Higher Education, the loans board, and technical colleges too.', 1],
            ['angella', 'I started with one book, one heart and one ambition. Today I study medical imaging.', .94],
        ]],
        'homes' => ['title' => 'Two homes, one evening', 'where' => 'The same torch as in the first scene', 'lines' => [
            ['maria', 'Look, Mom. This is a dozen. And a mole is the same idea.', .97],
            ['amayi', 'So this is what you were fighting, all those nights!', .97],
            ['lead', 'Maria is working hard. Please tell her that we are proud.', .95],
            ['amayi', 'We gave a torch and a quiet hour. And look at her now!', .94],
            ['abambo', 'Our son used to hide his questions. Now he teaches all of us!', .97],
        ]],
        'hands' => ['title' => 'Every hand goes up', 'where' => 'The quiet class from before', 'lines' => [
            ['sokoloku', 'Any questions?', 1],
            ['aaron', 'Yes. I have one! How do hormones affect me, right here in this class?', 1],
            ['maria', 'I have been confused too. How do they work in us, in real life?', .98],
        ]],
        'turn' => ['title' => 'Your turn', 'where' => 'Everyone together, morning', 'lines' => [
            ['lead', 'Are you stuck tonight? Tell us exactly where. We are ready.', .94],
            ['alice', 'Do you know somebody who is stuck? Tell them about SMART Circle: a close friend for all your secondary school studies!', 1.02],
            [null, 'SMART Circle. Understanding first. Then everything else. Free, from Form 1 to Form 4.', .95],
        ]],
    ];
}
