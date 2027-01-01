<?php

declare(strict_types=1);

namespace SmartCircle\Application\Reviews;

use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Data\Repositories\NoteCommentRepository;
use SmartCircle\Data\Repositories\ReviewRepository;

/**
 * The talk between partner teachers and tutors about a set of notes, in threads. It supports the decision
 * (NoteReviewService) but never replaces it. Students never see it. Comments are kept; a thread can be marked as done.
 */
final class NoteCommentService
{
    public const MAX = 2000;

    public function __construct(
        private readonly NoteCommentRepository $comments,
        private readonly ReviewRepository $reviews,
        private readonly NotificationService $notifications,
    ) {
    }

    /** @return list<array<string, mixed>> threads, open ones first, each with replies */
    public function threads(int $noteId): array
    {
        return self::thread($this->comments->forNote($noteId));
    }

    /** Pure. @param list<array<string, mixed>> $rows oldest first @return list<array<string, mixed>> */
    public static function thread(array $rows): array
    {
        $top = [];
        foreach ($rows as $r) {
            if ($r['parent_id'] === null) {
                $top[(int) $r['id']] = $r + ['replies' => []];
            }
        }
        foreach ($rows as $r) {
            if ($r['parent_id'] !== null && isset($top[(int) $r['parent_id']])) {
                $top[(int) $r['parent_id']]['replies'][] = $r;
            }
        }
        $top = array_values($top);
        usort($top, static fn (array $a, array $b): int => [$a['resolved_at'] !== null, (int) $a['id']] <=> [$b['resolved_at'] !== null, (int) $b['id']]);

        return $top;
    }

    /**
     * Adds a comment or an answer. The caller has checked that this person may work on these notes.
     * @return string error ('' when added)
     */
    public function add(int $noteId, int $userId, string $name, string $body, ?int $parentId): string
    {
        $body = trim(str_replace("\r\n", "\n", $body));
        if (mb_strlen($body) < 2) {
            return 'Write your comment first.';
        }
        if (mb_strlen($body) > self::MAX) {
            return 'Please keep a comment under ' . self::MAX . ' characters.';
        }
        $note = $this->reviews->note($noteId);
        $parent = $parentId !== null ? $this->comments->find($parentId) : null;
        if ($note === null || ($parentId !== null && ($parent === null || (int) $parent['note_id'] !== $noteId))) {
            return 'That comment is no longer there.';
        }
        // One level of answers: an answer to an answer joins the same thread.
        $thread = $parent === null ? null : (int) ($parent['parent_id'] ?? $parent['id']);
        $this->comments->add($noteId, $thread, $userId, $body);
        if ($thread !== null) {
            $this->comments->resolve($thread, null);
        }

        $tutors = $this->notifications->tutorIds();
        $staff = array_values(array_unique(array_merge($tutors, $note['created_by'] !== null ? [(int) $note['created_by']] : [])));
        $people = $this->comments->people($noteId, array_merge($staff, $this->reviews->reviewersFor((string) $note['subject'])));
        $mentioned = self::mentioned($body, $people, $tutors);
        $others = $thread !== null ? $this->comments->inThread($thread) : $staff;
        foreach ([[$mentioned, $name . ' mentioned you: '], [array_diff($others, $mentioned), $name . ' commented on: ']] as [$ids, $title]) {
            foreach (array_diff($ids, [$userId]) as $id) {
                $role = $people[$id]['role'] ?? 'tutor';
                $this->notifications->notify([$id], 'note_comment', $title . $note['title'], mb_substr($body, 0, 200),
                    ($role === 'partner' ? '/partner/reviews/' : '/studio/notes/') . $noteId . '#comments');
            }
        }

        return '';
    }

    /**
     * Who is meant by @Name (a first name, or @tutor). Pure.
     * @param array<int, array{full_name: string, role: string}> $people
     * @param list<int> $tutors
     * @return list<int>
     */
    public static function mentioned(string $body, array $people, array $tutors): array
    {
        preg_match_all('/(?:^|[\s(])@([\p{L}\'-]{2,30})/u', $body, $m);
        $wanted = array_map('mb_strtolower', $m[1]);
        $ids = in_array('tutor', $wanted, true) ? $tutors : [];
        foreach ($people as $id => $p) {
            if (in_array(mb_strtolower(explode(' ', trim($p['full_name']))[0]), $wanted, true)) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /** Marks a thread as done, or opens it again. Its author and the tutors may. @return bool whether it was allowed */
    public function resolve(int $noteId, int $commentId, int $userId, bool $isStaff, bool $done): bool
    {
        $c = $this->comments->find($commentId);
        if ($c === null || (int) $c['note_id'] !== $noteId || $c['parent_id'] !== null || (!$isStaff && (int) $c['user_id'] !== $userId)) {
            return false;
        }
        $this->comments->resolve($commentId, $done ? $userId : null);

        return true;
    }

    /** @return list<array<string, mixed>> this teacher's open threads, with the number of answers */
    public function mine(int $userId): array
    {
        return $this->comments->openFor($userId);
    }
}
