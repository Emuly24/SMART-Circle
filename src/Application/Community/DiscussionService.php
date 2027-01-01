<?php

declare(strict_types=1);

namespace SmartCircle\Application\Community;

use SmartCircle\Application\Lessons\LessonService;
use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Data\Repositories\DiscussionRepository;
use SmartCircle\Data\Repositories\DrawingRepository;
use SmartCircle\Data\Repositories\MemberRepository;
use SmartCircle\Data\Repositories\NoteRepository;

/**
 * Questions and comments under a lesson or under written notes. Only people who may open that lesson or those
 * notes take part (the honesty rule applies). A question can carry the exact moment, section and words it is about. Students appear by first name and form. @Name mentions someone already in the
 * discussion (or @tutor); #words become tags. Anyone can report a comment; the tutor can hide it or
 * mark an answer "Tutor approved". Everyone who comments follows the discussion.
 */
final class DiscussionService
{
    public const MAX_PER_DAY = 30;
    public const REACTIONS = ['same_question' => 'Same question', 'thanks' => 'Thanks'];

    public function __construct(
        private readonly DiscussionRepository $repo,
        private readonly LessonService $lessons,
        private readonly AccessService $access,
        private readonly TopicService $topics,
        private readonly NotificationService $notifications,
        private readonly ?NoteRepository $notes = null,
        private readonly ?DrawingRepository $drawings = null,
    ) {
    }

    /**
     * Where a discussion belongs, when this person may take part in it.
     * @return array{type: string, id: int, title: string, url: string, topic_id: ?int, subject: string}|null
     */
    public function place(string $type, int $id, int $userId, string $role): ?array
    {
        if ($type === 'lesson') {
            $row = $this->lessonFor($id, $userId, $role);
        } else {
            $row = $type === 'note' ? $this->notes?->find($id) : null;
            if ($row !== null && $role !== 'tutor') {
                $topic = $row['status'] === 'published' && $role === 'student' ? $this->topics->find((int) $row['topic_id']) : null;
                $row = $topic !== null && $this->access->check($userId, $role, $topic)['open'] ? $row : null;
            }
        }

        return $row === null ? null : self::placeFrom($type, $id, $row);
    }

    /** Whether a student may open lessons on a topic (the honesty rule). */
    public function topicOpen(int $topicId, int $studentId): bool
    {
        $topic = $this->topics->find($topicId);

        return $topic !== null && $this->access->check($studentId, 'student', $topic)['open'];
    }

    /** @param array<string, mixed> $row @return array{type: string, id: int, title: string, url: string, topic_id: ?int, subject: string} */
    private static function placeFrom(string $type, int $id, array $row): array
    {
        return ['type' => $type, 'id' => $id, 'title' => (string) $row['title'], 'url' => ($type === 'note' ? '/notes/' : '/lessons/') . $id,
            'topic_id' => empty($row['topic_id']) ? null : (int) $row['topic_id'], 'subject' => (string) ($row['subject'] ?? '')];
    }

    /** @return array<string, mixed>|null the lesson, when this person may take part in its discussion */
    public function lessonFor(int $lessonId, int $userId, string $role): ?array
    {
        $lesson = $this->lessons->find($lessonId);
        if ($lesson === null || !$this->lessons->canWatch($lesson, $role)) {
            return null;
        }
        if ($role !== 'tutor' && !empty($lesson['topic_id'])) {
            $topic = $this->topics->find((int) $lesson['topic_id']);
            if ($topic !== null && !$this->access->check($userId, $role, $topic)['open']) {
                return null;
            }
        }

        return $lesson;
    }

    /** @return array{comments: list<array<string, mixed>>, mine: list<string>, following: bool} */
    public function thread(int $id, int $userId, string $role, string $type = 'lesson'): array
    {
        $rows = $this->repo->thread($type, $id, $role === 'tutor');
        $drawings = $this->drawingsOf($rows);
        $byParent = [];
        foreach ($rows as $r) {
            $r['author'] = self::displayName($r);
            $r['html'] = self::format((string) $r['body']);
            $r['drawing'] = $drawings[(int) $r['id']] ?? null;
            $byParent[(int) ($r['parent_id'] ?? 0)][] = $r;
        }
        $top = [];
        foreach ($byParent[0] ?? [] as $c) {
            $c['replies'] = $byParent[(int) $c['id']] ?? [];
            $top[] = $c;
        }

        return ['comments' => $top, 'mine' => $this->repo->myReactions($type, $id, $userId), 'following' => $this->repo->follows($userId, $type, (string) $id)];
    }

    /**
     * @param array<string, mixed> $in body; and optionally parent_id, time ("4:30") or time_ms, quote, section, block, key
     * @return array{error: string, id: ?int, link: string, new: bool}
     */
    public function post(string $type, int $placeId, int $userId, string $role, string $name, array $in): array
    {
        $place = $this->place($type, $placeId, $userId, $role);

        return $place === null ? self::refuse('You cannot take part in this discussion.') : $this->store($place, $userId, $role, $name, $in);
    }

    /**
     * A tutor or team tutor answers a question from the list of questions.
     * @param callable(string): bool $teaches whether they teach a subject
     * @return array{error: string, id: ?int, link: string, new: bool}
     */
    public function answer(int $commentId, int $userId, string $role, string $name, string $body, callable $teaches): array
    {
        $c = $this->repo->comment($commentId);
        $type = (string) ($c['target_type'] ?? '');
        $row = $c === null ? null : ($type === 'note' ? $this->notes?->find((int) $c['target_id']) : ($type === 'lesson' ? $this->lessons->find((int) $c['target_id']) : null));
        if ($row === null || ($role !== 'tutor' && !$teaches((string) ($row['subject'] ?? '')))) {
            return self::refuse('That question is not here any more.');
        }

        return $this->store(self::placeFrom($type, (int) $c['target_id'], $row), $userId, $role, $name, ['body' => $body, 'parent_id' => $commentId]);
    }

    /** @return array{error: string, id: ?int, link: string, new: bool} */
    private static function refuse(string $error): array
    {
        return ['error' => $error, 'id' => null, 'link' => '', 'new' => false];
    }

    /**
     * @param array{type: string, id: int, title: string, url: string, topic_id: ?int, subject: string} $place
     * @param array<string, mixed> $in
     * @return array{error: string, id: ?int, link: string, new: bool}
     */
    private function store(array $place, int $userId, string $role, string $name, array $in): array
    {
        $key = is_string($in['key'] ?? null) && preg_match('/^[0-9a-f-]{36}$/', $in['key']) === 1 ? $in['key'] : null;
        $before = $key === null ? null : $this->repo->byKey($userId, $key);
        if ($before !== null) {
            // The device sent it again because the first reply was lost.
            return ['error' => '', 'id' => $before, 'link' => $place['url'] . '#comment-' . $before, 'new' => false];
        }
        $body = trim(str_replace("\r\n", "\n", (string) ($in['body'] ?? '')));
        if (mb_strlen($body) < 2) {
            return self::refuse('Write your question or comment first.');
        }
        if (mb_strlen($body) > 2000) {
            return self::refuse('Please keep it under 2000 characters.');
        }
        if (!in_array($role, ['tutor', 'team'], true) && $this->repo->countToday($userId) >= self::MAX_PER_DAY) {
            return self::refuse('That is a lot of comments for one day. Please come back tomorrow.');
        }
        $parentId = (int) ($in['parent_id'] ?? 0) ?: null;
        if ($parentId !== null) {
            $parent = $this->repo->comment($parentId);
            if ($parent === null || $parent['target_type'] !== $place['type'] || (int) $parent['target_id'] !== $place['id'] || $parent['parent_id'] !== null || $parent['status'] !== 'visible') {
                return self::refuse('That comment is not in this discussion.');
            }
        }
        $about = $parentId !== null ? [] : self::about($place['type'], $in);
        $id = $this->repo->add($place['type'], $place['id'], $parentId, $userId, $body, $about, $key);
        $this->repo->tag('comment', $id, self::hashtags($body));
        $this->repo->follow($userId, $place['type'], (string) $place['id'], true);

        // Who hears about it: the tutor (new questions), people mentioned, and followers of the discussion.
        $first = explode(' ', trim($name))[0];
        $link = $place['url'] . '#comment-' . $id;
        // The reading page of notes is for students; tutors answer from the list of questions.
        $tutorLink = $place['type'] === 'note' ? '/studio/asked#question-' . ($parentId ?? $id) : $link;
        $tutors = $this->notifications->tutorIds();
        $tell = function (array $people, string $type, string $title, string $text) use ($tutors, $link, $tutorLink): void {
            $this->notifications->notify(array_values(array_diff($people, $tutors)), $type, $title, $text, $link);
            $this->notifications->notify(array_values(array_intersect($people, $tutors)), $type, $title, $text, $tutorLink);
        };
        $mentioned = $this->mentions($place['type'], $place['id'], $body, $userId);
        foreach ($mentioned as $m) {
            $this->repo->addMention($id, $m);
        }
        $tell($mentioned, 'mention', $first . ' mentioned you: ' . $place['title'], mb_substr($body, 0, 200));
        $newQuestion = $parentId === null && !in_array($role, ['tutor', 'team'], true);
        $followers = array_values(array_diff($this->repo->followers($place['type'], (string) $place['id']), [$userId], $mentioned, $newQuestion ? $tutors : []));
        $tell($followers, 'discussion', 'New in the discussion: ' . $place['title'], $first . ': ' . mb_substr($body, 0, 160));
        if ($newQuestion) {
            $where = isset($about['quote']) ? ' (about “' . mb_substr($about['quote'], 0, 60) . '”)' : '';
            $this->notifications->notify(array_values(array_diff($tutors, $mentioned)), 'discussion', 'New question on ' . $place['title'], $first . ': ' . mb_substr($body, 0, 160) . $where, $tutorLink);
        }

        return ['error' => '', 'id' => $id, 'link' => $link, 'new' => true];
    }

    /**
     * What a question is about, from what the page sent. Pure.
     * @param array<string, mixed> $in
     * @return array{time_ms?: int, quote?: string, section?: string, block?: int}
     */
    public static function about(string $type, array $in): array
    {
        $out = [];
        $time = is_numeric($in['time_ms'] ?? null) ? min(86400000, max(0, (int) $in['time_ms'])) : self::parseTime((string) ($in['time'] ?? ''));
        if ($type === 'lesson' && $time !== null) {
            $out['time_ms'] = $time;
        }
        foreach (['quote' => 500, 'section' => 120] as $field => $max) {
            $text = trim((string) preg_replace('/[\p{Cc}\s]+/u', ' ', is_string($in[$field] ?? null) ? $in[$field] : ''));
            if ($text !== '') {
                $out[$field] = mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . '…' : $text;
            }
        }
        if ($type === 'note' && (int) ($in['block'] ?? 0) > 0) {
            $out['block'] = (int) $in['block'];
        }

        return $out;
    }

    /** @return string error */
    public function react(int $commentId, int $userId, string $role, string $kind): string
    {
        $c = $this->repo->comment($commentId);
        if (!isset(self::REACTIONS[$kind]) || $c === null || $this->place((string) $c['target_type'], (int) $c['target_id'], $userId, $role) === null) {
            return 'Not possible.';
        }
        $this->repo->toggleReaction($commentId, $userId, $kind);

        return '';
    }

    /** @return string error */
    public function report(int $commentId, int $userId, string $role, string $reason): string
    {
        $c = $this->repo->comment($commentId);
        if ($c === null || $this->place((string) $c['target_type'], (int) $c['target_id'], $userId, $role) === null) {
            return 'Not possible.';
        }
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            return 'Please say briefly what is wrong.';
        }
        $this->repo->report('comment', $commentId, $userId, mb_substr($reason, 0, 255));
        $this->notifications->notifyTutors('report', 'A comment was reported', mb_substr($reason, 0, 200), '/studio/community');

        return '';
    }

    public function follow(string $type, int $id, int $userId, string $role, bool $on): bool
    {
        if ($this->place($type, $id, $userId, $role) === null) {
            return false;
        }
        $this->repo->follow($userId, $type, (string) $id, $on);

        return true;
    }

    /* ---------- The tutor ---------- */

    /** @return string|null where the discussion is, for the tutor */
    public function setHidden(int $commentId, bool $hidden, int $tutorId): ?string
    {
        $c = $this->repo->comment($commentId);
        if ($c === null || $c['status'] === 'removed') {
            return null;
        }
        $this->repo->setStatus($commentId, $hidden ? 'hidden' : 'visible');
        $this->repo->resolveReports('comment', $commentId, $tutorId);

        return self::tutorPlace($c);
    }

    /** @return string|null where the discussion is, for the tutor */
    public function approve(int $commentId, bool $on): ?string
    {
        $c = $this->repo->comment($commentId);
        if ($c === null || $c['parent_id'] === null || $c['status'] === 'removed') {
            return null;
        }
        $this->repo->setApproved($commentId, $on);
        if ($on) {
            $this->notifications->notify([(int) $c['user_id']], 'discussion', 'The tutor approved your answer. Well done!', mb_substr((string) $c['body'], 0, 160),
                ($c['target_type'] === 'note' ? '/notes/' : '/lessons/') . $c['target_id'] . '#comment-' . $commentId);
        }

        return self::tutorPlace($c);
    }

    /** @param array<string, mixed> $c a comment */
    private static function tutorPlace(array $c): string
    {
        return $c['target_type'] === 'note' ? '/studio/asked#question-' . ($c['parent_id'] ?? $c['id']) : '/lessons/' . $c['target_id'] . '#comment-' . $c['id'];
    }

    /**
     * Students' questions about lessons and notes, for those who answer them.
     * @param callable(string): bool $teaches
     * @return list<array<string, mixed>> newest first; each with author, html, replies, answered, place_title, place_url
     */
    public function questions(callable $teaches, bool $all = false, ?int $topicId = null): array
    {
        $rows = array_values(array_filter($this->repo->questions($all, $topicId), static fn (array $c): bool => $teaches((string) $c['subject'])));
        $replies = [];
        foreach ($this->repo->replies(array_map(static fn (array $c): int => (int) $c['id'], $rows)) as $r) {
            $replies[(int) $r['parent_id']][] = $r + ['author' => self::displayName($r), 'html' => self::format((string) $r['body'])];
        }

        $drawings = $this->drawingsOf($rows);

        return array_map(static fn (array $c): array => ['author' => self::displayName($c), 'html' => self::format((string) $c['body']), 'drawing' => $drawings[(int) $c['id']] ?? null, 'replies' => $replies[(int) $c['id']] ?? [],
            'moment_url' => self::momentUrl($c)] + $c, $rows);
    }

    /** @param list<array<string, mixed>> $comments @return array<int, array<string, mixed>> comment id => the drawing added to it */
    private function drawingsOf(array $comments): array
    {
        return array_column($this->drawings?->forComments(array_map(static fn (array $c): int => (int) $c['id'], $comments)) ?? [], null, 'comment_id');
    }

    /** The exact place a question is about, as someone who teaches opens it. Pure. @param array<string, mixed> $c */
    public static function momentUrl(array $c): string
    {
        return $c['target_type'] === 'note'
            ? '/studio/notes/' . (int) $c['target_id'] . (empty($c['note_block_id']) ? '' : '#block-' . (int) $c['note_block_id'])
            : '/lessons/' . (int) $c['target_id'] . ($c['lesson_time_ms'] === null ? '' : '#t=' . intdiv((int) $c['lesson_time_ms'], 1000));
    }

    /** @return list<array<string, mixed>> */
    public function openReports(): array
    {
        return $this->repo->openReports();
    }

    public function keep(int $reportId, int $tutorId): void
    {
        $r = $this->repo->findReport($reportId);
        if ($r !== null) {
            $this->repo->resolveReports((string) $r['target_type'], (int) $r['target_id'], $tutorId);
        }
    }

    /** @return list<array<string, mixed>> comments with a tag, only from lessons this person may open */
    public function tagged(string $tag, int $userId, string $role): array
    {
        $out = [];
        foreach ($this->repo->tagged(mb_strtolower($tag)) as $c) {
            if ($this->lessonFor((int) $c['target_id'], $userId, $role) !== null) {
                $c['author'] = self::displayName($c + ['author_form' => null]);
                $c['html'] = self::format((string) $c['body']);
                $out[] = $c;
            }
        }

        return $out;
    }

    /* ---------- Pure helpers ---------- */

    /** "Chikondi (Form 2)", "Tutor", "Teacher Grace". Pure. @param array<string, mixed> $r */
    public static function displayName(array $r): string
    {
        if (($r['full_name'] ?? null) === null || $r['full_name'] === MemberRepository::FORMER) {
            return MemberRepository::FORMER;
        }
        $first = explode(' ', trim((string) $r['full_name']))[0];

        return match ($r['role'] ?? '') {
            'tutor' => 'Tutor',
            'team' => $first . ' (SMART Circle Team)',
            'partner' => 'Teacher ' . $first,
            default => $first . (!empty($r['author_form']) ? ' (Form ' . $r['author_form'] . ')' : ''),
        };
    }

    /** Escaped text with #tags linked and @mentions highlighted. Pure. */
    public static function format(string $body): string
    {
        $s = htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $s = (string) preg_replace('/(^|\s)#([a-z0-9_]{2,30})\b/iu', '$1<a class="tag-link" href="/community/tags/$2">#$2</a>', $s);
        $s = (string) preg_replace('/(^|\s)@([\p{L}\'-]{2,30})/u', '$1<strong class="mention">@$2</strong>', $s);

        return nl2br($s, false);
    }

    /** @return list<string> lowercase tags in a text. Pure. */
    public static function hashtags(string $body): array
    {
        preg_match_all('/(?:^|\s)#([a-z0-9_]{2,30})\b/iu', $body, $m);

        return array_values(array_unique(array_map('mb_strtolower', $m[1])));
    }

    /** "12:30" or "750" (seconds) to milliseconds; empty or bad = null. Pure. */
    public static function parseTime(string $time): ?int
    {
        $time = trim($time);
        if (preg_match('/^(\d{1,3}):([0-5]\d)$/', $time, $m)) {
            return ((int) $m[1] * 60 + (int) $m[2]) * 1000;
        }

        return null;
    }

    /** @return list<int> users mentioned with @FirstName (people in the discussion) or @tutor */
    private function mentions(string $type, int $placeId, string $body, int $author): array
    {
        preg_match_all('/(?:^|\s)@([\p{L}\'-]{2,30})/u', $body, $m);
        if ($m[1] === []) {
            return [];
        }
        $wanted = array_map('mb_strtolower', $m[1]);
        $ids = [];
        foreach ($this->repo->participants($type, $placeId) as $p) {
            if (in_array(mb_strtolower(explode(' ', trim((string) $p['full_name']))[0]), $wanted, true)) {
                $ids[] = (int) $p['id'];
            }
        }
        if (in_array('tutor', $wanted, true)) {
            $ids = array_merge($ids, $this->notifications->tutorIds());
        }

        return array_values(array_diff(array_unique($ids), [$author]));
    }
}
