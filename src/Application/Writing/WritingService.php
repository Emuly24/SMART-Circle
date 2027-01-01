<?php

declare(strict_types=1);

namespace SmartCircle\Application\Writing;

use SmartCircle\Application\Assessments\Feedback;
use SmartCircle\Application\Assessments\RecheckService;
use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Data\Repositories\WritingRepository;
use SmartCircle\Data\WritingGuides;

/**
 * The writing studio. Everyone may read the guides and write on their own device. Students' drafts are also kept here, seen by
 * nobody else, until they choose to send a piece; then a teacher of English says "Got it", "Partly there" or "Not yet" to five
 * questions, with what went well and the next step. Within 7 days a student may ask for another look.
 */
final class WritingService
{
    public const MAX_DRAFTS = 60;
    public const MAX_WAITING = 3;
    private const MAX_CHARACTERS = 30000;
    /** What a teacher looks at. */
    public const CRITERIA = [
        'layout' => ['Layout', 'Are all the parts there, and in the right place?'],
        'ideas' => ['Ideas', 'Is there enough to say, and does it answer the task?'],
        'order' => ['Order', 'Is there one idea in each paragraph, in an order that is easy to follow?'],
        'words' => ['Words and tone', 'Do the words suit the reader, and is there variety?'],
        'accuracy' => ['Grammar, spelling and punctuation', 'Can everything be read without stopping?'],
    ];

    public function __construct(private readonly WritingGuides $guides, private readonly WritingRepository $repo, private readonly NotificationService $notifications)
    {
    }

    /** @return array<string, array<string, mixed>> */
    public function kinds(): array
    {
        return $this->guides->all();
    }

    /** @return array<string, mixed>|null */
    public function kind(string $kind): ?array
    {
        return $this->guides->find($kind) ?: null;
    }

    /* ---------- Drafts ---------- */

    /** @return array{drafts: list<array<string, mixed>>, sent: list<array<string, mixed>>} what a device needs to catch up */
    public function mine(int $userId): array
    {
        return ['drafts' => $this->repo->drafts($userId), 'sent' => array_map(static fn (array $p): array => [
            'id' => (int) $p['id'], 'key' => $p['send_key'], 'uid' => $p['draft_uid'], 'kind' => $p['kind'], 'title' => $p['title'], 'marked' => $p['marked_at'] !== null,
        ], $this->repo->piecesOf($userId))];
    }

    /**
     * Saves a draft. When another device changed it in the meantime, nothing is lost: this version becomes a draft of its own.
     *
     * @param array<string, mixed> $in uid, device, rev (the one this version was made from), kind, title, prompt, parts, edited
     * @return array{error?: string, uid?: string, rev?: int}
     */
    public function saveDraft(int $userId, array $in): array
    {
        $d = $this->clean($in);
        $device = self::uuid($in['device'] ?? null);
        if ($d === null || $device === null) {
            return ['error' => 'This draft could not be saved. Copy your words, and reload the page.'];
        }
        if (self::characters($d['parts']) > self::MAX_CHARACTERS) {
            return ['error' => 'This is too long to keep on the site. It stays on this device.'];
        }
        $d += ['device' => $device, 'copy_of' => null, 'edited_at' => max(0, min((int) (microtime(true) * 1000) + 86400000, is_numeric($in['edited'] ?? null) ? (int) $in['edited'] : 0))];
        $was = $this->repo->draft($userId, $d['uid']);
        $rev = is_numeric($in['rev'] ?? null) ? (int) $in['rev'] : 0;
        if ($was !== null && (int) $was['rev'] !== $rev && $was['device'] !== $device && $was['parts'] != $d['parts']) {
            // Always the same new name for the same device, so that saving again changes the copy and makes no second one.
            $d['copy_of'] = $d['uid'];
            $d['uid'] = self::copyName($d['uid'], $device);
            $was = $this->repo->draft($userId, $d['uid']);
        }
        if ($was !== null && $was['kind'] !== $d['kind']) {
            return ['error' => 'This draft could not be saved.'];
        }
        // What waited on the device may arrive after something newer from it.
        if ($was !== null && $was['device'] === $device && (int) $was['edited_at'] > $d['edited_at']) {
            return ['uid' => $d['uid'], 'rev' => (int) $was['rev']];
        }
        if ($was === null && $this->repo->countDrafts($userId) >= self::MAX_DRAFTS) {
            return ['error' => 'You have ' . self::MAX_DRAFTS . ' drafts. Delete some that you no longer need; this one stays on this device.'];
        }
        $d['rev'] = (int) ($was['rev'] ?? 0) + 1;
        $this->repo->saveDraft($userId, $d);

        return ['uid' => $d['uid'], 'rev' => $d['rev']];
    }

    public function deleteDraft(int $userId, mixed $uid): bool
    {
        $uid = self::uuid($uid);
        if ($uid !== null) {
            $this->repo->deleteDraft($userId, $uid);
        }

        return $uid !== null;
    }

    /** The copy that a device gets when its draft was also changed elsewhere. The same rule is in public/assets/js/writing/store.js. Pure. */
    public static function copyName(string $uid, string $device): string
    {
        $h = '';
        $hex = str_replace('-', '', $device);
        foreach (str_split(str_replace('-', '', $uid)) as $i => $c) {
            $h .= dechex(hexdec($c) ^ hexdec($hex[$i]));
        }

        return preg_replace('/^(.{8})(.{4})(.{4})(.{4})(.{12})$/', '$1-$2-$3-$4-$5', $h);
    }

    /* ---------- Sending, and the answer ---------- */

    /** @param array<string, mixed> $in key, uid, kind, title, prompt, parts @return array{error?: string, id?: int} */
    public function send(int $userId, string $name, array $in): array
    {
        $p = $this->clean($in);
        $key = self::uuid($in['key'] ?? null);
        if ($p === null || $key === null) {
            return ['error' => 'This could not be sent. Reload the page and try again; your words are kept.'];
        }
        $before = $this->repo->pieceByKey($userId, $key);
        if ($before !== null) {
            return ['id' => $before];
        }
        $guide = (array) $this->kind($p['kind']);
        $words = self::words($p['parts']);
        if (self::characters($p['parts']) > self::MAX_CHARACTERS) {
            return ['error' => 'This is too long to send. Keep it under ' . $guide['max'] * 2 . ' words.'];
        }
        if ($words < (int) ($guide['min'] / 2)) {
            return ['error' => 'Write a little more first: at least ' . (int) ($guide['min'] / 2) . ' words, so that your teacher can help you.'];
        }
        if ($this->repo->countWaiting($userId) >= self::MAX_WAITING) {
            return ['error' => 'You have ' . self::MAX_WAITING . ' pieces waiting to be read. Send this one when one of them comes back.'];
        }
        $id = $this->repo->addPiece($userId, $p + ['key' => $key, 'words' => $words]);
        if ($id > 0) {
            $this->notifications->notifyTutors('to_mark', 'To read: ' . ($p['title'] !== '' ? $p['title'] : $guide['name']), $name . ' sent a ' . mb_strtolower((string) $guide['name']) . '.', '/studio/writing/' . $id);
        }

        return ['id' => $id ?: (int) $this->repo->pieceByKey($userId, $key)];
    }

    /** @return list<array<string, mixed>> */
    public function sent(int $userId): array
    {
        return $this->repo->piecesOf($userId);
    }

    /** @return array<string, mixed>|null a piece with its guide and re-checks; only its own student may see it through here */
    public function piece(int $id, ?int $userId = null): ?array
    {
        $p = $this->repo->piece($id);
        if ($p === null || ($userId !== null && (int) $p['user_id'] !== $userId)) {
            return null;
        }
        $guide = $this->kind((string) $p['kind']);

        return $guide === null ? null : $p + ['guide' => $guide, 'rechecks' => $this->repo->rechecksOf($id)];
    }

    /** @return list<array<string, mixed>> */
    public function toMark(): array
    {
        return $this->repo->toMark();
    }

    public function countToMark(): int
    {
        return $this->repo->countWaiting();
    }

    /** @param array<string, mixed> $in marks, part_notes, did_well, off_track, next_step @return array<string, string> errors; empty when saved */
    public function mark(int $id, array $in, int $teacherId): array
    {
        $p = $this->piece($id);
        if ($p === null) {
            return ['marks' => 'This piece is no longer there.'];
        }
        $v = self::checkMarks($in, array_keys($p['guide']['parts']));
        if ($v['errors'] !== []) {
            return $v['errors'];
        }
        if (self::isOpen($p['rechecks'])) {
            return ['marks' => 'The student asked for a re-check. Answer that first, below.'];
        }
        $this->repo->mark($id, $v['clean'], $teacherId);
        if ($p['marked_at'] === null) {
            $this->notifications->notify([(int) $p['user_id']], 'results_released', 'Your teacher read your ' . mb_strtolower((string) $p['guide']['name']),
                'See what went well and your next step.', '/english/writing/sent/' . $id);
        }

        return [];
    }

    /** @param array<string, mixed> $in @param list<string> $parts @return array{errors: array<string, string>, clean: array<string, mixed>} Pure. */
    public static function checkMarks(array $in, array $parts): array
    {
        $errors = [];
        $marks = [];
        foreach (self::CRITERIA as $k => [$label]) {
            $m = is_array($in['marks'] ?? null) ? ($in['marks'][$k] ?? '') : '';
            if (!is_string($m) || !isset(Feedback::STATUSES[$m])) {
                $errors[$k] = 'Choose one.';
            } else {
                $marks[$k] = $m;
            }
        }
        $text = static fn (mixed $v, int $max): string => is_string($v) ? trim(mb_substr(str_replace("\r\n", "\n", $v), 0, $max)) : '';
        $clean = ['marks' => $marks, 'part_notes' => [], 'did_well' => $text($in['did_well'] ?? '', 2000), 'off_track' => $text($in['off_track'] ?? '', 2000), 'next_step' => $text($in['next_step'] ?? '', 2000)];
        foreach ($parts as $part) {
            $note = $text(is_array($in['part_notes'] ?? null) ? ($in['part_notes'][$part] ?? '') : '', 1000);
            if ($note !== '') {
                $clean['part_notes'][$part] = $note;
            }
        }
        if ($clean['did_well'] === '') {
            $errors['did_well'] = 'Name at least one thing that went well.';
        }
        if ($clean['next_step'] === '' && array_diff($marks, ['got_it']) !== []) {
            $errors['next_step'] = 'Give the next step, so that the student knows what to do.';
        }

        return ['errors' => $errors, 'clean' => $clean];
    }

    /* ---------- Re-checks ---------- */

    /** @param array<string, mixed> $p */
    public static function mayAskRecheck(array $p, ?int $now = null): bool
    {
        return array_diff($p['marks'], ['got_it']) !== [] && RecheckService::windowOpen($p['marked_at'], $now) && !self::isOpen($p['rechecks']);
    }

    public function askRecheck(int $id, int $userId, string $reason): string
    {
        $p = $this->piece($id, $userId);
        if ($p === null) {
            return 'Not found.';
        }
        $reason = trim(mb_substr($reason, 0, 2000));
        if (!self::mayAskRecheck($p)) {
            return 'You can ask once at a time, within ' . RecheckService::WINDOW_DAYS . ' days of getting your answer.';
        }
        if (mb_strlen($reason) < 15) {
            return 'Explain clearly what your teacher should look at again.';
        }
        $this->repo->askRecheck($id, $reason, $p['marks']);
        $this->notifications->notifyTutors('recheck', 'Re-check asked: ' . ($p['title'] !== '' ? $p['title'] : $p['guide']['name']), $p['full_name'] . ': ' . $reason, '/studio/writing/' . $id . '#recheck');

        return '';
    }

    /** @return list<array<string, mixed>> */
    public function rechecks(): array
    {
        $kinds = $this->kinds();

        return array_map(static fn (array $r): array => $r + ['name' => $kinds[$r['kind']]['name'] ?? $r['kind']], $this->repo->rechecks());
    }

    public function countOpenRechecks(): int
    {
        return $this->repo->countOpenRechecks();
    }

    /** @param array<string, mixed> $marks @return array<string, string> */
    public function decideRecheck(int $id, array $marks, string $reply, int $teacherId): array
    {
        $p = $this->piece($id);
        if ($p === null || !self::isOpen($p['rechecks'])) {
            return ['reply' => 'This was answered already.'];
        }
        $new = [];
        foreach (array_keys(self::CRITERIA) as $k) {
            $m = $marks[$k] ?? '';
            $new[$k] = is_string($m) && isset(Feedback::STATUSES[$m]) ? $m : (string) ($p['marks'][$k] ?? 'not_yet');
        }
        $reply = trim(mb_substr($reply, 0, 2000));
        if (mb_strlen($reply) < 5) {
            return ['reply' => 'Explain your decision to the student.'];
        }
        $status = $new === array_merge($new, $p['marks']) ? 'upheld' : 'changed';
        if ($this->repo->decideRecheck($id, $status, $reply, $new, $teacherId)) {
            $this->notifications->notify([(int) $p['user_id']], 'recheck_answered', $status === 'changed' ? 'Your re-check changed something' : 'Your re-check was answered', $reply, '/english/writing/sent/' . $id);
        }

        return [];
    }

    /** @param list<array<string, mixed>> $rechecks */
    public static function isOpen(array $rechecks): bool
    {
        return in_array('open', array_column($rechecks, 'status'), true);
    }

    /* ---------- */

    /** @param array<string, mixed> $in @return array{uid: string, kind: string, title: string, prompt: string, parts: array<string, string>}|null */
    private function clean(array $in): ?array
    {
        $uid = self::uuid($in['uid'] ?? null);
        $guide = is_string($in['kind'] ?? null) ? $this->kind($in['kind']) : null;
        if ($uid === null || $guide === null || !is_array($in['parts'] ?? null)) {
            return null;
        }
        $parts = [];
        foreach (array_keys($guide['parts']) as $k) {
            $v = $in['parts'][$k] ?? '';
            if (is_string($v) && trim($v) !== '') {
                $parts[$k] = str_replace("\r\n", "\n", $v);
            }
        }
        $line = static fn (mixed $v, int $max): string => is_string($v) ? mb_substr(trim((string) preg_replace('/\s+/u', ' ', $v)), 0, $max) : '';

        return ['uid' => $uid, 'kind' => (string) $in['kind'], 'title' => $line($in['title'] ?? '', 150), 'prompt' => $line($in['prompt'] ?? '', 500), 'parts' => $parts];
    }

    private static function uuid(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', $v) ? $v : null;
    }

    /** @param array<string, string> $parts */
    private static function characters(array $parts): int
    {
        return array_sum(array_map(mb_strlen(...), $parts));
    }

    /** @param array<string, string> $parts Words of the whole piece. */
    public static function words(array $parts): int
    {
        return array_sum(array_map(static fn (string $t): int => (int) preg_match_all("/[\p{L}\p{N}]+(?:['’.,-][\p{L}\p{N}]+)*/u", $t), $parts));
    }
}
