<?php

declare(strict_types=1);

namespace SmartCircle\Application\Community;

use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Data\Repositories\CorrectionRepository;

/**
 * "I think something is wrong here": tutors make mistakes too, and students are invited to say so. Only a student who may
 * open the lesson or the notes can send one (the honesty rule). Each is answered with a reason, by the tutor or a team
 * tutor of the subject. When the student was right, the page says what was put right, thanking a student without a name.
 */
final class CorrectionService
{
    public const MAX_PER_DAY = 10;
    public const DECISIONS = ['fixed' => 'You were right. Thank you!', 'kept' => 'It is correct as it is'];

    public function __construct(
        private readonly CorrectionRepository $repo,
        private readonly DiscussionService $discussion,
        private readonly NotificationService $notifications,
    ) {
    }

    public function ready(): bool
    {
        return $this->repo->ready();
    }

    /**
     * @param array<string, mixed> $in body, and for a lesson perhaps time ("4:30")
     * @return string error ('' when it was sent)
     */
    public function send(string $type, int $id, int $userId, string $name, array $in): string
    {
        $place = $this->discussion->place($type, $id, $userId, 'student');
        if ($place === null || !$this->ready()) {
            return 'This is not open to you.';
        }
        $body = self::clean($in['body'] ?? '');
        $error = self::problem($body);
        if ($error === '' && $this->repo->countToday($userId) >= self::MAX_PER_DAY) {
            $error = 'You have sent many today, thank you. Please send the rest tomorrow.';
        }
        if ($error !== '') {
            return $error;
        }
        $new = $this->repo->add($type, $id, $userId, $body, DiscussionService::about($type, ['time' => $in['time'] ?? ''])['time_ms'] ?? null);
        $owner = (int) ($this->repo->find($new)['owner'] ?? 0);
        $tutors = $this->notifications->tutorIds();
        $this->notifications->notify(
            array_values(array_unique(array_filter([...$tutors, $owner]))),
            'correction',
            'Something may be wrong: ' . $place['title'],
            explode(' ', trim($name))[0] . ': ' . mb_substr($body, 0, 200),
            '/studio/corrections#correction-' . $new
        );

        return '';
    }

    /** What is wrong with the words themselves. Pure. */
    public static function problem(string $body): string
    {
        return match (true) {
            mb_strlen($body) < 10 => 'Please say in a few words what looks wrong, and why you think so.',
            mb_strlen($body) > 1000 => 'Please keep it under 1000 characters.',
            default => '',
        };
    }

    private static function clean(mixed $text): string
    {
        return is_string($text) ? trim(str_replace("\r\n", "\n", $text)) : '';
    }

    /**
     * For the page of a lesson or notes, when this person may see it.
     * @return array{mine: list<array<string, mixed>>, fixed: list<array<string, mixed>>}|null null: switched off until the database is updated
     */
    public function forPage(string $type, int $id, int $userId): ?array
    {
        return $this->ready() ? ['mine' => $this->repo->mine($type, $id, $userId), 'fixed' => $this->repo->putRight($type, $id)] : null;
    }

    /* ---------- Those who answer ---------- */

    /** @param callable(string): bool $teaches @return list<array<string, mixed>> */
    public function waiting(callable $teaches, bool $all = false): array
    {
        $rows = $this->ready() ? array_filter($this->repo->all($all), static fn (array $c): bool => $teaches((string) $c['subject'])) : [];

        return array_values(array_map(static fn (array $c): array => [
            'author' => explode(' ', trim((string) $c['full_name']))[0] . ($c['author_form'] !== null ? ', Form ' . $c['author_form'] : ''),
            'edit_url' => '/studio/' . $c['target_type'] . 's/' . $c['target_id'],
        ] + $c, $rows));
    }

    /**
     * @param callable(string): bool $teaches
     * @return string error
     */
    public function answer(int $id, string $decision, string $reply, int $userId, callable $teaches): string
    {
        $c = $this->ready() ? $this->repo->find($id) : null;
        if ($c === null || !$teaches((string) $c['subject'])) {
            return 'That is not here any more.';
        }
        if (!isset(self::DECISIONS[$decision])) {
            return 'Choose whether the student was right.';
        }
        $reply = self::clean($reply);
        if (mb_strlen($reply) < 5 || mb_strlen($reply) > 1000) {
            return 'Please explain it in a few words (5 to 1000 characters). Your answer teaches, too.';
        }
        if (!$this->repo->answer($id, $decision, $reply, $userId)) {
            return 'This one has already been answered.';
        }
        $this->notifications->notify(
            [(int) $c['user_id']],
            'correction',
            $decision === 'fixed' ? 'You were right. Thank you for looking closely!' : 'We looked again at what you wrote. Thank you for asking',
            mb_substr($reply, 0, 300),
            '/' . $c['target_type'] . 's/' . $c['target_id'] . '#corrections'
        );

        return '';
    }
}
