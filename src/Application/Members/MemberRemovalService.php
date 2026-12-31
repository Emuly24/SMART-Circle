<?php

declare(strict_types=1);

namespace SmartCircle\Application\Members;

use SmartCircle\Data\Repositories\AuditLogRepository;
use SmartCircle\Data\Repositories\MemberRepository;

/**
 * The admin removes a member in two separate steps:
 *   1. Remove: the account closes and the name is hidden everywhere. It can be undone.
 *   2. Erase for good: only from the list of removed members (or straight away for a practice account).
 * Each step asks for typed words, says what goes and what stays, and is written to the audit log.
 */
final class MemberRemovalService
{
    public const ERASE_WORDS = 'erase for good';

    /** counts() key => what the page calls it */
    private const LABELS = [
        'submissions' => 'exercise and exam answers, with their marks',
        'views' => 'lesson viewing records',
        'requests' => 'topic requests',
        'messages' => 'messages',
        'comments' => 'comments and community posts',
        'photos' => 'wall photos',
        'lessons' => 'lessons they recorded',
        'notes' => 'notes they wrote',
        'reviews' => 'checks of notes and lessons',
        'documents' => 'letters and certificates',
    ];

    public function __construct(
        private readonly MemberRepository $members,
        private readonly AuditLogRepository $audit,
        private readonly string $storageRoot,
    ) {
    }

    /** @return array<string, mixed>|null the member, with "name" (the real one, also after removal) and "removed" */
    public function find(int $id): ?array
    {
        $u = $this->members->find($id);
        if ($u === null || $u['role'] === 'tutor') {
            return null; // An admin account is never removed here.
        }
        $snapshot = $u['snapshot'] !== null ? (array) json_decode((string) $u['snapshot'], true) : null;
        $u['removed'] = $snapshot !== null;
        $u['snapshot'] = $snapshot;
        $u['name'] = (string) ($snapshot['user']['full_name'] ?? $u['full_name']);

        return $u;
    }

    /** @return array{hidden: list<string>, kept: list<string>} what the first step does */
    public function removalSummary(int $id, string $role): array
    {
        $hidden = ['Their name, photo, phone number and email, everywhere on the site (shown as “Former member”)', 'Their way in: they are signed out and cannot log in'];
        if ($role === 'student') {
            $hidden[] = 'Their guardian’s details, and their place, which opens for someone else';
        }
        if ($role === 'team') {
            $hidden[] = 'Their place on the Team page';
        }

        return ['hidden' => $hidden, 'kept' => self::describe($this->members->counts($id), array_keys(self::LABELS))];
    }

    /** @return array{erased: list<string>, anonymous: list<string>} what the second step does */
    public function eraseSummary(int $id): array
    {
        $n = $this->members->counts($id);

        return [
            'erased' => ['Their account, profile, application and guardian’s details', ...self::describe($n, ['submissions', 'views', 'requests', 'messages', 'comments', 'photos', 'documents'])],
            'anonymous' => self::describe($n, ['lessons', 'notes', 'reviews']),
        ];
    }

    /** "3 topic requests" for everything that is not zero. Pure. @param array<string, int> $counts @param list<string> $keys @return list<string> */
    public static function describe(array $counts, array $keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            if (($counts[$k] ?? 0) > 0) {
                $out[] = $counts[$k] . ' ' . self::LABELS[$k];
            }
        }

        return $out;
    }

    /** Do the typed words match, ignoring capitals and extra spaces? Pure. */
    public static function matches(string $typed, string $expected): bool
    {
        $clean = static fn (string $s): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $s)));

        return $clean($expected) !== '' && $clean($typed) === $clean($expected);
    }

    /** @return array<string, string> errors; empty = removed */
    public function remove(int $id, string $typedName, string $reason, int $adminId, string $ip): array
    {
        $u = $this->find($id);
        if ($u === null || $u['removed']) {
            return ['name' => 'This account cannot be removed.'];
        }
        $errors = [];
        if (!self::matches($typedName, $u['name'])) {
            $errors['name'] = 'Type the full name exactly as it is shown: ' . $u['name'] . '.';
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            $errors['reason'] = 'Please write why. It is kept with the record.';
        }
        if ($errors === []) {
            $this->members->close($u, mb_substr($reason, 0, 500), $adminId);
            $this->audit->record($adminId, 'member_removed', 'Member ' . $id . ' (' . $u['role'] . '): ' . mb_substr($reason, 0, 200), $ip);
        }

        return $errors;
    }

    /** @return string error ('' when the account is open again) */
    public function restore(int $id, int $adminId, string $ip): string
    {
        $u = $this->find($id);
        if ($u === null || !$u['removed']) {
            return 'This account was not removed.';
        }
        if ($this->members->phoneTaken((string) $u['snapshot']['user']['phone'])) {
            return 'Someone has a new account with this phone number, so the old one cannot be opened again.';
        }
        $this->members->reopen($id, $u['snapshot']);
        $this->audit->record($adminId, 'member_restored', 'Member ' . $id, $ip);

        return '';
    }

    public function mayErase(array $member): bool
    {
        return $member['removed'] || (int) $member['is_practice'] === 1;
    }

    /** @return array<string, string> errors; empty = erased */
    public function erase(int $id, string $typed, bool $understood, int $adminId, string $ip): array
    {
        $u = $this->find($id);
        if ($u === null || !$this->mayErase($u)) {
            return ['words' => 'Remove the member first. Erasing for good is a second, separate step.'];
        }
        $errors = [];
        if (!self::matches($typed, self::ERASE_WORDS)) {
            $errors['words'] = 'Type the words: ' . self::ERASE_WORDS . '.';
        }
        if (!$understood) {
            $errors['understood'] = 'Please tick this to go on.';
        }
        if ($errors !== []) {
            return $errors;
        }
        $was = $u['snapshot']['user'] ?? $u;
        $files = $this->members->files($id);
        $this->members->erase($id, (string) $u['name'], (string) $was['phone'], $was['email'] ?? null);
        foreach ([...$files, 'avatars/' . $id . '.jpg'] as $f) {
            $path = rtrim($this->storageRoot, '/') . '/' . $f;
            if (!str_contains($f, '..') && is_file($path)) {
                @unlink($path);
            }
        }
        $this->audit->record($adminId, 'member_erased', 'Member ' . $id . ' (' . $u['role'] . ')', $ip);

        return [];
    }

    /** @return list<array<string, mixed>> */
    public function removed(): array
    {
        return array_map(static function (array $r): array {
            $r['name'] = (string) (json_decode((string) $r['snapshot'], true)['user']['full_name'] ?? '');

            return $r;
        }, $this->members->removed());
    }
}
