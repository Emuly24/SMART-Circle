<?php

declare(strict_types=1);

namespace SmartCircle\Application\Api;

use SmartCircle\Application\Assessments\ExamService;
use SmartCircle\Application\Lessons\LessonService;
use SmartCircle\Application\Notes\NoteService;
use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Application\Topics\AccessService;
use SmartCircle\Application\Topics\RequestService;
use SmartCircle\Application\Topics\TopicService;
use SmartCircle\Support\Subjects;

/** What a member has on the site, in the form /api/v1 sends. Whether something is open is asked of AccessService, each time. */
final class MemberFeed
{
    private const NO_TOPIC = ['open' => true, 'basis' => 'untagged', 'state' => 'school'];

    public function __construct(
        private readonly TopicService $topics,
        private readonly AccessService $access,
        private readonly RequestService $requests,
        private readonly LessonService $lessons,
        private readonly NoteService $notes,
        private readonly ExamService $exams,
        private readonly NotificationService $notifications,
    ) {
    }

    /** Everything a device keeps, by collection. @return array<string, list<array<string, mixed>>> */
    public function everything(int $userId, string $role): array
    {
        $out = ['notifications' => array_map(Shapes::notification(...), $this->notifications->page($userId, null, 50))];
        if ($role === 'student') {
            $out += ['topics' => $this->topics($userId), 'lessons' => $this->lessons($userId, $role), 'notes' => $this->notes($userId), 'assessments' => $this->assessments($userId),
                'requests' => $this->requests($userId)];
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    public function topics(int $userId): array
    {
        $profile = $this->topics->studentProfile($userId);
        $decide = $this->access->forStudent($userId);
        if ($profile === null || $decide === null) {
            return [];
        }
        $out = [];
        foreach ($profile['forms'] ?? [(int) $profile['form']] as $form) {
            foreach (Subjects::forTrack((string) $profile['track']) as $subject) {
                foreach ($this->topics->tree((int) $form, $subject) as $t) {
                    foreach ([$t, ...$t['children']] as $row) {
                        $out[] = Shapes::topic($row, $decide((int) $row['id']));
                    }
                }
            }
        }

        return self::byId($out);
    }

    /** @return list<array<string, mixed>> */
    public function lessons(int $userId, string $role): array
    {
        $all = $this->lessons->publishedForForm(null);
        if ($role === 'tutor') {
            return self::byId(array_map(static fn (array $l): array => Shapes::lesson($l, self::NO_TOPIC), $all));
        }
        $profile = $this->topics->studentProfile($userId);
        $decide = $this->access->forStudent($userId);
        $out = [];
        foreach ($profile === null || $decide === null ? [] : $all as $l) {
            if (TopicService::mayBrowse($profile, (int) $l['form'], (string) $l['subject'])) {
                $out[] = Shapes::lesson($l, $l['topic_id'] === null ? self::NO_TOPIC : $decide((int) $l['topic_id']));
            }
        }

        return self::byId($out);
    }

    /**
     * A published lesson and whether it is open to this person; null when there is none, or it is for another form or track.
     * @return array{lesson: array<string, mixed>, access: array<string, mixed>}|null
     */
    public function lesson(int $id, int $userId, string $role): ?array
    {
        $l = $this->lessons->find($id);
        if ($l === null || $l['status'] !== 'published') {
            return null;
        }
        if ($role === 'tutor') {
            return ['lesson' => $l, 'access' => self::NO_TOPIC];
        }
        $profile = $this->topics->studentProfile($userId);
        $decide = $this->access->forStudent($userId);
        if ($profile === null || $decide === null || !TopicService::mayBrowse($profile, (int) $l['form'], (string) $l['subject'])) {
            return null;
        }

        return ['lesson' => $l, 'access' => $l['topic_id'] === null ? self::NO_TOPIC : $decide((int) $l['topic_id'])];
    }

    /** @return list<array<string, mixed>> */
    public function notes(int $userId): array
    {
        return self::byId(array_map(Shapes::note(...), $this->notes->listFor($userId)));
    }

    /** @return list<array<string, mixed>> */
    public function assessments(int $userId): array
    {
        return self::byId(array_map(Shapes::assessment(...), $this->exams->listFor($userId)));
    }

    /** @return list<array<string, mixed>> */
    public function requests(int $userId): array
    {
        return self::byId(array_map(Shapes::request(...), $this->requests->ofStudent($userId)));
    }

    /**
     * Finds words in the titles and summaries of what the student may see. What is closed is found by its title only.
     * @return list<array{kind: string, id: int, title: string, subject: ?string, open: bool}>
     */
    public function search(int $userId, string $words): array
    {
        $out = [];
        foreach (['topic' => $this->topics($userId), 'lesson' => $this->lessons($userId, 'student'), 'notes' => $this->notes($userId)] as $kind => $items) {
            foreach ($items as $i) {
                if (self::matches($words, $i['title'] . ' ' . ($i['access']['open'] ? ($i['summary'] ?? $i['objectives'] ?? '') : ''))) {
                    $out[] = ['kind' => $kind, 'id' => $i['id'], 'title' => $i['title'], 'subject' => $i['subject'], 'open' => $i['access']['open']];
                }
            }
        }

        return array_slice($out, 0, 50);
    }

    /** Pure: every word is in the text, in any order. */
    public static function matches(string $words, string $text): bool
    {
        $list = preg_split('/\s+/u', mb_strtolower(trim($words)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $text = mb_strtolower($text);
        foreach ($list as $w) {
            if (!str_contains($text, $w)) {
                return false;
            }
        }

        return $list !== [];
    }

    /** @param list<array<string, mixed>> $items @return list<array<string, mixed>> */
    private static function byId(array $items): array
    {
        usort($items, static fn (array $a, array $b): int => $a['id'] <=> $b['id']);

        return $items;
    }
}
