<?php

declare(strict_types=1);

namespace SmartCircle\Application\Actions;

use SmartCircle\Application\Mail\MailService;
use SmartCircle\Application\Security\RateLimiter;
use SmartCircle\Data\Repositories\AuditLogRepository;
use SmartCircle\Data\Repositories\SettingsRepository;
use SmartCircle\Data\Repositories\TutorActionRepository;
use SmartCircle\Support\Signer;

/**
 * The only place that decides what is time-sensitive for the tutor, and when it is emailed.
 *
 * It reads what is waiting from where it lives (an application without a decision, an open re-check ...), so nothing can be
 * forgotten and an item closes by itself once the work is done. Items wait 10 minutes and go out together; urgent kinds
 * go at once. Each item is emailed once at most. Emails hold a name and a reference, never what someone wrote.
 */
final class TutorActionNotifier
{
    /** kind => [label, urgent unless the tutor changes it] */
    public const TYPES = [
        'report' => ['Something was reported', true],
        'private' => ['A student in a private room', true],
        'migration' => ['A database update is ready', true],
        'application' => ['New applications', false],
        'recheck' => ['Re-checks of marks', false],
        'writing' => ['Re-checks of writing', false],
        'correction' => ['Mistakes that students found', false],
        'guardian' => ['Guardians to follow up', false],
        'join' => ['Teachers who want to join', false],
        'lesson' => ['Lessons ready to publish', false],
        'alumni' => ['Alumni Bridge', false],
    ];
    /** Notification kinds that these emails already cover, so the same address is not told twice. */
    public const COVERS = ['recheck', 'correction', 'report', 'support', 'alumni_question', 'alumni_settled', 'alumni_guide', 'alumni_story'];
    public const WAIT_MINUTES = 10;
    public const MUTE_HOURS = 24;
    private const IN_ONE_EMAIL = 12;
    private const LINK_SECONDS = 3 * 86400;

    public function __construct(
        private readonly TutorActionRepository $actions,
        private readonly SettingsRepository $settings,
        private readonly MailService $mail,
        private readonly RateLimiter $limiter,
        private readonly AuditLogRepository $audit,
        private readonly Signer $signer,
        private readonly string $recipient,
        private readonly string $siteUrl,
        private readonly bool $emails = true,
        private readonly int $dailyCap = 12,
    ) {
    }

    /* ---------- The queue ---------- */

    /** Brings the queue in line with what is waiting. @param list<string> $pendingUpdates migrations that wait */
    public function sync(array $pendingUpdates = []): void
    {
        $known = $this->actions->openKeys();
        $last = $pendingUpdates === [] ? null : (string) end($pendingUpdates);
        foreach (array_keys(self::TYPES) as $type) {
            $rows = $type === 'migration'
                ? ($last === null ? [] : [['ref' => mb_substr($last, 0, 60), 'title' => 'The site waits for “Update database”', 'link' => '/dashboard']])
                : ($last === null ? $this->actions->waiting($type) : null);
            if ($rows === null) {
                continue; // new code before the update: the tables may not be there yet
            }
            $now = [];
            foreach ($rows as $r) {
                $now[(string) $r['ref']] = (string) $r['title'];
            }
            $open = array_filter($known, static fn (array $k): bool => $k['type'] === $type);
            $seen = array_column($open, 'title', 'ref');
            foreach ($rows as $r) {
                if (($seen[(string) $r['ref']] ?? null) !== mb_substr((string) $r['title'], 0, 200)) {
                    $this->actions->raise($type, (string) $r['ref'], (string) $r['title'], (string) $r['link']);
                }
            }
            if (count($rows) < TutorActionRepository::LIMIT) {
                $this->actions->close(array_keys(array_filter($open, static fn (array $k): bool => !isset($now[$k['ref']]))), null);
            }
        }
    }

    /** @return array{items: list<array<string, mixed>>, muted: int, troubled: int} for the dashboard, urgent first */
    public function card(): array
    {
        $this->sync();
        $mutes = $this->actions->mutes();
        $all = $this->actions->open();
        $shown = array_values(array_filter($all, static fn (array $a): bool => !isset($mutes[$a['type']])));

        return ['items' => $this->sorted($shown), 'muted' => count($all) - count($shown), 'troubled' => $this->actions->troubled()];
    }

    /** @return array<string, mixed> for the queue page */
    public function page(): array
    {
        $this->sync();

        return ['items' => $this->sorted($this->actions->open()), 'mutes' => $this->actions->mutes(), 'urgent' => $this->urgentTypes(), 'emails' => $this->actions->emails(),
            'troubled' => $this->actions->troubled(), 'today' => $this->actions->emailsToday(), 'cap' => $this->dailyCap, 'recipient' => $this->recipient, 'emailsOn' => $this->emails, 'mailReady' => $this->mail->enabled()];
    }

    /** @param list<array<string, mixed>> $items @return list<array<string, mixed>> */
    private function sorted(array $items): array
    {
        $urgent = $this->urgentTypes();
        foreach ($items as &$i) {
            $i['urgent'] = in_array($i['type'], $urgent, true);
        }
        unset($i);
        usort($items, static fn (array $a, array $b): int => [$b['urgent'], $a['raised_at'], $a['id']] <=> [$a['urgent'], $b['raised_at'], $b['id']]);

        return $items;
    }

    public function done(int $id, int $by): void
    {
        $a = $this->actions->find($id);
        if ($a !== null && $a['status'] === 'open') {
            $this->actions->close([$id], $by);
            $this->audit->record($by, 'action_done', $a['type'] . ' ' . $a['ref']);
        }
    }

    public function allDone(int $by): int
    {
        $ids = array_keys($this->actions->openKeys());
        $this->actions->close($ids, $by);
        $this->audit->record($by, 'action_done', 'All: ' . count($ids));

        return count($ids);
    }

    public function mute(string $type, bool $on, int $by): bool
    {
        if (!isset(self::TYPES[$type])) {
            return false;
        }
        $on ? $this->actions->mute($type, self::MUTE_HOURS, $by) : $this->actions->unmute($type);
        $this->audit->record($by, $on ? 'action_mute' : 'action_unmute', $type);

        return true;
    }

    /** @return list<string> */
    public function urgentTypes(): array
    {
        $v = $this->settings->get('urgent_actions');

        return $v === null ? array_keys(array_filter(self::TYPES, static fn (array $t): bool => $t[1])) : array_values(array_intersect(array_keys(self::TYPES), explode(',', $v)));
    }

    /** @param list<string> $types */
    public function setUrgent(array $types, int $by): void
    {
        $types = array_values(array_intersect(array_keys(self::TYPES), $types));
        $this->settings->set('urgent_actions', implode(',', $types));
        $this->audit->record($by, 'action_urgent', implode(', ', $types));
    }

    /** Where a link from an email leads, or null when it is old or changed. It opens no login. */
    public function target(string $token): ?string
    {
        $id = $this->signer->verify('tutor-action', $token);
        $a = $id === null ? null : $this->actions->find((int) $id);

        return $a === null ? null : (string) $a['link'];
    }

    /* ---------- Emails ---------- */

    /** After a page has been sent: look at what is waiting and email what is due. @param list<string> $pendingUpdates */
    public function run(array $pendingUpdates = []): int
    {
        $this->sync($pendingUpdates);

        return $this->flush();
    }

    /** @return int how many items went into an email */
    public function flush(?int $now = null): int
    {
        if (!$this->emails || filter_var($this->recipient, FILTER_VALIDATE_EMAIL) === false) {
            return 0;
        }
        $mutes = $this->actions->mutes();
        $fresh = array_values(array_filter($this->actions->open(), static fn (array $a): bool => $a['emailed_at'] === null && !isset($mutes[$a['type']])));
        $due = self::due($fresh, $this->urgentTypes(), $now ?? time());
        if ($due === '' || $this->actions->emailsToday() >= ($due === 'urgent' ? 2 * $this->dailyCap : $this->dailyCap)
            || !$this->limiter->allow('tutor_action_' . $due, $this->recipient, $due === 'urgent' ? 10 : 5, 3600)) {
            return 0;
        }
        $batch = bin2hex(random_bytes(8));
        $items = $this->sorted($this->actions->claim(array_map(static fn (array $a): int => (int) $a['id'], $fresh), $batch));
        if ($items === []) {
            return 0; // another request was first
        }
        $base = rtrim($this->siteUrl, '/');
        $mail = self::compose($items, $base, fn (array $a): string => $base . '/go/action?k=' . $this->signer->sign('tutor-action', (string) $a['id'], self::LINK_SECONDS));
        if (!$this->mail->queue($this->recipient, 'SMART Circle', $mail['subject'], $mail['text'], 'tutor_action', null, null, null, $mail['buttons'])) {
            $this->actions->release($batch);

            return 0;
        }

        return count($items);
    }

    /** '' (nothing yet), 'batch' or 'urgent'. Pure. @param list<array<string, mixed>> $fresh @param list<string> $urgent */
    public static function due(array $fresh, array $urgent, int $now): string
    {
        $due = '';
        foreach ($fresh as $a) {
            if (in_array($a['type'], $urgent, true)) {
                return 'urgent';
            }
            if ((int) strtotime((string) $a['raised_at']) <= $now - self::WAIT_MINUTES * 60) {
                $due = 'batch';
            }
        }

        return $due;
    }

    /**
     * The email: how many, the most urgent first, a link to each. Pure.
     * @param list<array<string, mixed>> $items sorted
     * @param \Closure(array<string, mixed>): string $link
     * @return array{subject: string, text: string, buttons: array<string, string>}
     */
    public static function compose(array $items, string $site, \Closure $link): array
    {
        $n = count($items);
        $buttons = [];
        $text = ($n === 1 ? 'One thing is' : $n . ' things are') . ' waiting for you.';
        foreach (array_slice($items, 0, self::IN_ONE_EMAIL) as $i => $a) {
            $url = $link($a);
            $buttons[$url] = 'Open it';
            $text .= "\n\n" . ($i + 1) . '. ' . $a['title'] . (!empty($a['urgent']) ? ' · urgent' : '') . "\nSince " . date('j M, H:i', (int) strtotime((string) $a['raised_at'])) . "\n" . $url;
        }
        if ($n > self::IN_ONE_EMAIL) {
            $text .= "\n\n… and " . ($n - self::IN_ONE_EMAIL) . ' more: ' . $site . '/studio/actions';
        }
        $text .= "\n\nWhy you got this: this address is set for work that cannot wait. Mark things done, or pause a kind for a day, on this page:\n" . $site . '/studio/actions' . "\nThe links work for 3 days, and you log in as always.";

        return ['subject' => ($n === 1 ? '' : $n . ' waiting: ') . $items[0]['title'], 'text' => $text, 'buttons' => $buttons];
    }

    /** Is this call from our own timer? The signature covers the time; five minutes of difference at most. Pure. */
    public static function signedCall(#[\SensitiveParameter] string $key, string $time, string $signature, int $now): bool
    {
        return strlen($key) >= 24 && ctype_digit($time) && abs($now - (int) $time) <= 300 && hash_equals(hash_hmac('sha256', 'actions|' . $time, $key), $signature);
    }
}
