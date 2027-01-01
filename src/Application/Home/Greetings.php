<?php

declare(strict_types=1);

namespace SmartCircle\Application\Home;

/**
 * The words that greet people on their dashboard. {name} is filled in by the page.
 * The Chichewa lines are drafts to be checked by a fluent speaker. Never add a line that makes someone feel guilty.
 */
final class Greetings
{
    public const LANGUAGES = ['mixed' => 'English and Chichewa', 'en' => 'English', 'ny' => 'Chichewa'];

    /** part of the day => language => greetings; at least six in each, so that five can be avoided */
    public const HELLO = [
        'morning' => [
            'en' => ['Good morning, {name}', 'Morning, {name}', 'A good morning to you, {name}', 'Hello {name}, good morning', 'Good to see you this morning, {name}', 'A new day, {name}'],
            'ny' => ['Mwadzuka bwanji, {name}?', 'M’mawa wabwino, {name}', 'Moni {name}, mwadzuka bwanji?', 'Takulandirani m’mawa uno, {name}', 'Mwadzuka bwino, {name}?', 'Moni m’mawa uno, {name}'],
        ],
        'afternoon' => [
            'en' => ['Good afternoon, {name}', 'Afternoon, {name}', 'Hello {name}, good afternoon', 'Good to see you this afternoon, {name}', 'A good afternoon to you, {name}', 'Welcome back this afternoon, {name}'],
            'ny' => ['Mwaswera bwanji, {name}?', 'Masana abwino, {name}', 'Moni {name}, mwaswera bwanji?', 'Takulandirani masana ano, {name}', 'Mwaswera bwino, {name}?', 'Moni masana ano, {name}'],
        ],
        'evening' => [
            'en' => ['Good evening, {name}', 'Evening, {name}', 'Hello {name}, good evening', 'Good to see you this evening, {name}', 'A good evening to you, {name}', 'Welcome back this evening, {name}'],
            'ny' => ['Madzulo abwino, {name}', 'Moni {name}, madzulo abwino', 'Takulandirani madzulo ano, {name}', 'Moni madzulo ano, {name}', 'Muli bwanji madzulo ano, {name}?', 'Tsiku layenda bwanji, {name}?'],
        ],
        'night' => [
            'en' => ['Hello, {name}', 'A quiet hour, {name}', 'Hello {name}, good to see you', 'Still here with you, {name}', 'A calm night to you, {name}', 'Welcome back, {name}'],
            'ny' => ['Moni, {name}', 'Muli bwanji, {name}?', 'Takulandirani, {name}', 'Moni {name}, muli bwanji usiku uno?', 'Moni usiku uno, {name}', 'Takulandiraninso, {name}'],
        ],
    ];

    /** role => language => one line under the greeting */
    public const LINES = [
        'student' => [
            'en' => ['Your lessons, topic requests, exams and assignments are here.', 'A few minutes on one idea is a good start.', 'Questions are welcome here, small ones too.', 'Replay any part as often as you need.', 'Understand it first. Speed comes later.', 'Where could you use today’s topic at home?', 'Explaining something to a friend is a fine way to learn it.', 'Mistakes show us where to look next.'],
            'ny' => ['Pang’ono pang’ono ndi mtolo.', 'Tiyeni tiphunzire limodzi.', 'Funso lililonse ndi lofunika.', 'Mutu umodzi susenza denga: funsani, tithandizane.', 'Kuphunzira sikutha.', 'Mwachita bwino kubwera.'],
        ],
        'tutor' => [
            'en' => ['Everything you look after is here.', 'One clear example can open a whole topic.', 'Thank you for the time you give.', 'Your students can replay what you explain today.', 'What waits for you is at the top.', 'Why does it matter? Start the next lesson there.'],
            'ny' => ['Zikomo chifukwa cha ntchito yanu.', 'Pang’ono pang’ono ndi mtolo.', 'Tiyeni tigwire ntchito limodzi.', 'Mutu umodzi susenza denga.', 'Ana akuphunzira chifukwa cha inu.', 'Ntchito zanu zonse zili pano.'],
        ],
        'team' => [
            'en' => ['Thank you for teaching with us.', 'Your subjects, your lessons, your students’ questions.', 'A short, clear answer can make someone’s day.', 'Teach it the way you wish you had been taught.', 'Encourage first, then show the next step.', 'Everything in your subjects is here.'],
            'ny' => ['Zikomo chifukwa chophunzitsa nafe.', 'Mutu umodzi susenza denga.', 'Pang’ono pang’ono ndi mtolo.', 'Tiyeni tithandize ophunzira limodzi.', 'Ntchito yanu ndi yofunika.', 'Takulandirani ku gulu lathu.'],
        ],
        'partner' => [
            'en' => ['Thank you for supporting your students here.', 'A topic ticked today opens a lesson today.', 'Lessons here follow your teaching.', 'Your knowledge of the class guides us.', 'Your comments make the notes better.', 'Good to work with you and your school.'],
            'ny' => ['Zikomo chifukwa chothandiza ophunzira anu.', 'Mutu umodzi susenza denga.', 'Ntchito yanu ndi yofunika.', 'Tiyeni tithandize ophunzira limodzi.', 'Zikomo chifukwa chogwira ntchito nafe.', 'Pang’ono pang’ono ndi mtolo.'],
        ],
        'head_teacher' => [
            'en' => ['Your school, in numbers.', 'Thank you for opening the door to this work.', 'See how your students are taking part.', 'What the school can help with is listed here.', 'Good to work with your school.', 'Your teachers’ reports keep the lessons honest.'],
            'ny' => ['Zikomo chifukwa chothandiza ophunzira anu.', 'Mutu umodzi susenza denga.', 'Zikomo chifukwa chogwira ntchito nafe.', 'Tiyeni tithandize ophunzira limodzi.', 'Ntchito yanu ndi yofunika.', 'Takulandirani.'],
        ],
        'alumni' => [
            'en' => ['You are part of SMART Circle for good.', 'Tell us how you are doing.', 'What is your next step? We can look at it together.', 'Your story can help someone who was where you were.', 'Ask us about applications, loans and courses.', 'Good to have you with us again.'],
            'ny' => ['Takulandiraninso kunyumba.', 'Mutu umodzi susenza denga: tithandizane.', 'Pang’ono pang’ono ndi mtolo.', 'Tiuzeni mmene mukuyendera.', 'Funso lililonse ndi lofunika.', 'Ndife okondwa kukuonaninso.'],
        ],
    ];

    /** On the morning of a school day, before lessons at school. */
    public const SCHOOL_MORNING = [
        'en' => ['Have a good day at school.', 'Listen out today for one thing to ask about.', 'School first. We are here when you are back.', 'Which topic will your class do today?', 'May today’s lessons go well.', 'Note one new idea at school and replay it here.'],
        'ny' => ['Mukhale ndi tsiku labwino kusukulu.', 'Mupite bwino kusukulu.', 'Sukulu poyamba; tili pano mukabwera.', 'Muphunzire bwino lero.', 'Tsiku labwino kusukulu.', 'Mukabwera, tiphunzire limodzi.'],
    ];

    public static function part(int $hour): string
    {
        return match (true) {
            $hour >= 5 && $hour < 12 => 'morning',
            $hour >= 12 && $hour < 17 => 'afternoon',
            $hour >= 17 && $hour < 21 => 'evening',
            default => 'night',
        };
    }

    /**
     * One of a pool that is not among the recent ones. Pure, but for $random.
     * @param array<string, list<string>> $pool language => lines
     * @param list<string> $recent ids, newest first
     * @param callable(int): int $random a number from 0 to n-1
     */
    public static function pick(array $pool, string $key, string $language, array $recent, callable $random): string
    {
        $ids = [];
        foreach ($pool as $lang => $lines) {
            if ($language === 'mixed' || $language === $lang) {
                foreach (array_keys($lines) as $i) {
                    $ids[] = $key . '.' . $lang . '.' . $i;
                }
            }
        }
        $free = array_values(array_diff($ids, array_slice($recent, 0, 5))) ?: $ids;

        return $free[$random(count($free))];
    }

    /** The words of an id ("" when it is no longer in the pool). @return array{text: string, lang: string} */
    public static function words(string $id): array
    {
        [$key, $lang, $i] = array_pad(explode('.', $id), 3, '');
        $pool = self::HELLO[$key] ?? ($key === 'school' ? self::SCHOOL_MORNING : (self::LINES[$key] ?? []));

        return ['text' => $pool[$lang][(int) $i] ?? '', 'lang' => $lang];
    }
}
