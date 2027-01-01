<?php

declare(strict_types=1);

namespace SmartCircle\Application\Home;

use SmartCircle\Application\Settings\SettingsService;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Data\Repositories\GreetingRepository;

/** The top of a dashboard: a greeting for the time of day, and what a person may want to go on with. */
final class HomeService
{
    public function __construct(private readonly GreetingRepository $repo, private readonly SettingsService $settings, private readonly AccessService $access)
    {
    }

    /**
     * The greeting stays the same during one part of the day, and none of the last five comes back.
     * @param array<string, mixed>|null $today from the calendar: in_term
     * @return array{hello: string, hello_lang: string, line: string, line_lang: string, notes: list<array{text: string, link: string, label: string}>}
     */
    public function greeting(int $userId, string $role, string $name, ?array $today, ?int $now = null): array
    {
        $now ??= time();
        $part = Greetings::part((int) date('G', $now));
        $state = $this->repo->state($userId) ?? ['language' => 'mixed', 'slot' => '', 'hello' => '', 'recent' => ''];
        $slot = date('Y-m-d', $now) . ' ' . $part;
        [$hello, $line] = array_pad(explode('|', (string) $state['hello']), 2, '');
        if ($state['slot'] !== $slot || Greetings::words($hello)['text'] === '' || Greetings::words($line)['text'] === '') {
            [$h, $l] = array_map(static fn (string $s): array => array_values(array_filter(explode(',', $s))), array_pad(explode('|', (string) $state['recent']), 2, ''));
            $random = static fn (int $n): int => random_int(0, $n - 1);
            $school = $part === 'morning' && !empty($today['in_term']) && (int) date('N', $now) <= 5 && $role === 'student';
            $role = isset(Greetings::LINES[$role]) ? $role : 'student';
            $hello = Greetings::pick(Greetings::HELLO[$part], $part, (string) $state['language'], $h, $random);
            $line = Greetings::pick($school ? Greetings::SCHOOL_MORNING : Greetings::LINES[$role], $school ? 'school' : $role, (string) $state['language'], $l, $random);
            $this->repo->show($userId, $slot, $hello . '|' . $line, implode(',', array_slice([$hello, ...$h], 0, 5)) . '|' . implode(',', array_slice([$line, ...$l], 0, 5)));
        }
        $a = Greetings::words($hello);
        $b = Greetings::words($line);

        return ['hello' => str_replace('{name}', $name, $a['text']), 'hello_lang' => $a['lang'], 'line' => $b['text'], 'line_lang' => $b['lang'], 'notes' => $role === 'student' ? $this->notes($userId) : []];
    }

    public function language(int $userId): string
    {
        return (string) ($this->repo->state($userId)['language'] ?? 'mixed');
    }

    public function setLanguage(int $userId, string $language): bool
    {
        if (!isset(Greetings::LANGUAGES[$language])) {
            return false;
        }
        $this->repo->setLanguage($userId, $language);

        return true;
    }

    /** What the tutor wants to say, a lesson left half-way (only if it is open to them now), a re-check on its way. @return list<array{text: string, link: string, label: string}> */
    private function notes(int $userId): array
    {
        $out = [];
        $word = $this->settings->studentNudge();
        if ($word !== null) {
            $out[] = ['text' => $word, 'link' => '', 'label' => 'From your tutor'];
        }
        $begun = $this->repo->begun($userId);
        if ($begun !== [] && ($open = $this->access->forStudent($userId)) !== null) {
            foreach ($begun as $l) {
                if ($l['topic_id'] !== null && $open((int) $l['topic_id'])['open']) {
                    $out[] = ['text' => (string) $l['title'], 'link' => '/lessons/' . $l['id'], 'label' => 'Go on watching'];
                    break;
                }
            }
        }
        $r = $this->repo->openRecheck($userId);
        if ($r !== null) {
            $out[] = ['text' => (string) $r['title'], 'link' => '/assessments/' . $r['id'] . '/result', 'label' => 'The tutor is looking at your re-check'];
        }

        return $out;
    }
}
