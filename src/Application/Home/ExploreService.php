<?php

declare(strict_types=1);

namespace SmartCircle\Application\Home;

use SmartCircle\Application\Settings\SettingsService;

/** The Explore window: where a person could go next. The page itself adds its own headings (explore.js). */
final class ExploreService
{
    /** Pages where nothing should call for attention: logging in, forms that matter, tests, private talks, recording and editing. */
    private const QUIET = '#^/(join|login|password|welcome|install|apply|g|support|practice|safeguarding/report|team/agreement|partner/(join|agreement)|alumni/(join|welcome)|verify/)(/|$|\?)|^/assessments/\d++(?!/result)|^/studio/(lab|support|settings|backup)|^/studio/.+/(edit|new)$|^/studio/(notes|lessons|questions|playground|admissions)/.+|^/messages/|^/office-hours/|/present$#';

    private const EVERYONE = [
        '/library' => ['Free library', 'Notes, slides and handouts for everyone.'],
        '/playground' => ['Playground', 'Learn by doing: hints, worked samples and games.'],
        '/english' => ['English words', 'Idioms, tenses, question tags and more.'],
        '/philosophy' => ['Our philosophy', 'Why every lesson asks “where is this used?”'],
        '/tour' => ['See how it works', 'The story of Alice and Maria, as a film.'],
    ];
    /** role => address => [title, one line]; guests have '' */
    private const BY_ROLE = [
        '' => ['/apply' => ['Apply', 'Free support for Form 1–4, in about 15 minutes.'], '/alumni-bridge' => ['After Form 4', 'How our alumni are helped, and help others.'], '/team' => ['Our team', 'The people who teach here.']],
        'student' => ['/lessons' => ['Lessons', 'Replay any part as often as you need.'], '/quick5' => ['Quick 5', 'Five quick questions on topics you have met.'], '/topics' => ['Ask for a lesson', 'Stuck on something your school has taught?'], '/english/writing' => ['Writing studio', 'Letters, speeches and stories, part by part.'], '/office-hours' => ['Office hours', 'Book a call with the tutor.']],
        'tutor' => ['/studio/lab' => ['Recording studio', 'Teach on the board.'], '/studio/marking' => ['Marking', 'Work that waits for your comments.'], '/studio/requests' => ['Topic requests', 'What students ask for most.'], '/studio/report' => ['Activity report', 'A week, a month or a term at a glance.']],
        'team' => ['/studio/lab' => ['Recording studio', 'Teach on the board.'], '/studio/marking' => ['Marking', 'Work that waits for your comments.'], '/studio/asked' => ['Students’ questions', 'About an exact moment of a lesson.']],
        'partner' => ['/partner/coverage' => ['Topics taught', 'Tick what your classes have covered.'], '/partner/reviews' => ['Check notes', 'Read, comment and sign.'], '/partner/questions' => ['Suggest questions', 'Good ones join the question bank.']],
        'head_teacher' => ['/dashboard' => ['Your school', 'How your students take part.']],
        'alumni' => ['/alumni' => ['What I am doing now', 'Tell us, and say what help you need.'], '/alumni/community' => ['Community', 'Opportunities and stories.'], '/office-hours' => ['Office hours', 'Book a call about your next step.']],
    ];
    /** where someone is => what goes with it (the tutor adds more in Settings) */
    private const RELATED = [
        '/library' => ['/playground' => ['Practise what you read', 'Questions with hints, and worked samples.']],
        '/english' => ['/english/writing' => ['Use your words', 'Write a letter, a speech or a story.']],
        '/playground' => ['/library' => ['Read first', 'The notes behind the questions.']],
        '/about' => ['/philosophy' => ['Our philosophy', 'What we believe about learning.']],
        '/grades' => ['/journey' => ['My journey', 'Where you started, and how far you have come.']],
        '/results' => ['/revision' => ['Revision plan', 'For students in an examination form.']],
        '/notes' => ['/playground' => ['Practise what you read', 'Questions with hints, and worked samples.']],
        '/lessons' => ['/notes' => ['Read it too', 'Notes and slides at your own pace.'], '/playground' => ['Try it yourself', 'Questions on what you have watched.']],
    ];

    public function __construct(private readonly SettingsService $settings, private readonly bool $alumniBridge = true, private readonly bool $tour = true)
    {
    }

    /** @return array{related: array<string, array{0: string, 1: string}>, links: array<string, array{0: string, 1: string}>}|null null: nothing on this page */
    public function forPage(string $path, string $role): ?array
    {
        if (self::quiet($path)) {
            return null;
        }
        $related = [];
        foreach ([self::RELATED, self::parse((string) $this->settings->exploreLinks())['map']] as $map) {
            foreach ($map as $from => $links) {
                if ($path === $from || str_starts_with($path, $from . '/')) {
                    $related = $links + $related;
                }
            }
        }
        if ($role !== 'student') {
            unset($related['/revision']);
        }
        $links = (self::BY_ROLE[$role] ?? []) + self::EVERYONE;
        if (!$this->alumniBridge) {
            unset($links['/alumni-bridge']);
        }
        if (!$this->tour) {
            unset($links['/tour']);
        }
        unset($related[$path], $links[$path]);

        return ['related' => array_slice($related, 0, 4, true), 'links' => array_slice(array_diff_key($links, $related), 0, 7, true)];
    }

    /** Pure. */
    public static function quiet(string $path): bool
    {
        return preg_match(self::QUIET, $path) === 1;
    }

    /**
     * The tutor's own list, one on each line: page | address | title | one line about it. Pure.
     * @return array{map: array<string, array<string, array{0: string, 1: string}>>, error: ?string}
     */
    public static function parse(string $text): array
    {
        $map = [];
        foreach (array_filter(array_map('trim', explode("\n", $text))) as $n => $line) {
            $p = array_map('trim', explode('|', $line));
            $ok = count($p) === 4 && $p[2] !== '' && mb_strlen($p[2]) <= 60 && mb_strlen($p[3]) <= 120;
            foreach ([$p[0], $p[1] ?? ''] as $address) {
                $ok = $ok && preg_match('#^/(?!/)[A-Za-z0-9/_\-]*$#', $address) === 1;
            }
            if (!$ok) {
                return ['map' => [], 'error' => 'Line ' . ($n + 1) . ' is not complete. Write: /page | /address on this site | Title | One line about it'];
            }
            $map[rtrim($p[0], '/')][$p[1]] = [$p[2], $p[3]];
        }

        return ['map' => $map, 'error' => null];
    }
}
