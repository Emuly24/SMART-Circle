<?php

declare(strict_types=1);

namespace SmartCircle\Application\Lessons;

use SmartCircle\Application\Community\DiscussionService;
use SmartCircle\Data\Repositories\WatchRepository;

/** Everything around the replay: chapters, captions, who is speaking, and continuing where a student stopped. */
final class WatchService
{
    /** A lesson counts as watched to the end from here on (the last seconds are often silence). */
    private const DONE = 0.95;

    public function __construct(private readonly WatchRepository $repo)
    {
    }

    /**
     * What the player shows.
     * @return array{chapters: list<array<string, mixed>>, captions: list<array<string, mixed>>, speaker: ?array{id: int, name: string, full_name: string, at: ?string}, resume: int}
     */
    public function forPlayer(int $lessonId, ?int $studentId, int $durationMs): array
    {
        $speaker = $this->repo->speaker($lessonId);
        $progress = $studentId === null ? null : $this->repo->progress($studentId, $lessonId);
        $at = (int) ($progress['position_ms'] ?? 0);

        return [
            'chapters' => $this->repo->chapters($lessonId),
            'captions' => $this->captions($lessonId),
            'speaker' => $speaker === null ? null : ['id' => (int) $speaker['id'], 'name' => DiscussionService::displayName($speaker), 'full_name' => (string) $speaker['full_name'],
                'at' => $speaker['avatar_at'] === null ? null : (string) $speaker['avatar_at']],
            // Too near the start or the end, there is nothing to continue.
            'resume' => $at > 15000 && ($durationMs === 0 || $at < $durationMs * self::DONE) ? $at : 0,
        ];
    }

    /** @return list<array{t: int, end: int, text: string}> */
    public function captions(int $lessonId): array
    {
        $cues = json_decode((string) $this->repo->captions($lessonId), true);

        return is_array($cues) ? $cues : [];
    }

    /** @return array{chapters: string, captions: string} as text to edit */
    public function editable(int $lessonId): array
    {
        return ['chapters' => LessonTimeline::chaptersText($this->repo->chapters($lessonId)), 'captions' => LessonTimeline::captionsText($this->captions($lessonId))];
    }

    /** @return array<string, string> errors by field; empty when both were saved */
    public function save(int $lessonId, int $durationMs, string $chapters, string $captions): array
    {
        $c = LessonTimeline::parseChapters($chapters, $durationMs, $this->repo->chapters($lessonId));
        $t = LessonTimeline::parseCaptions($captions);
        $errors = array_filter(['chapters' => $c['error'], 'captions' => $t['error']]);
        if ($errors === []) {
            $this->repo->setChapters($lessonId, $c['chapters']);
            $this->repo->setCaptions($lessonId, $t['cues'] === [] ? null : json_encode($t['cues'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        }

        return $errors;
    }

    /** Remembers where a student is. The page that opened the lesson already checked access and made the row. */
    public function progress(int $userId, int $lessonId, int $durationMs, int $position, int $furthest): void
    {
        $most = max(0, $durationMs);
        $position = max(0, min($most, $position));
        $furthest = max($position, min($most, $furthest));
        $this->repo->saveProgress($userId, $lessonId, $position, $furthest, $most > 0 && $furthest >= $most * self::DONE);
    }

    /**
     * The moments of lessons that explain each part of some notes.
     * @param callable(?int): bool $open whether this reader may open lessons on a topic
     * @return array<int, array{url: string, title: string, clock: string}> by block of the notes; the newest lesson wins
     */
    public function momentsForNote(int $noteId, callable $open): array
    {
        $out = [];
        foreach ($this->repo->chaptersOfNote($noteId) as $c) {
            if ($open($c['topic_id'] === null ? null : (int) $c['topic_id'])) {
                $block = (int) $c['note_block_id'];
                if (($out[$block]['lesson'] ?? 0) !== (int) $c['lesson_id']) {
                    $out[$block] = ['lesson' => (int) $c['lesson_id'], 'url' => '/lessons/' . $c['lesson_id'] . '#t=' . intdiv((int) $c['at_ms'], 1000), 'title' => (string) $c['title'], 'clock' => LessonTimeline::clock((int) $c['at_ms'])];
                }
            }
        }

        return $out;
    }
}
