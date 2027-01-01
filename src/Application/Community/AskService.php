<?php

declare(strict_types=1);

namespace SmartCircle\Application\Community;

use SmartCircle\Application\Drawings\DrawingService;
use SmartCircle\Application\Topics\RequestService;
use SmartCircle\Application\Topics\TopicService;

/**
 * "Ask about this": a question on an exact moment of a lesson or an exact part of written notes. It goes into the
 * discussion there, and, when the student wants the topic explained again, also into the tutor's topic requests.
 */
final class AskService
{
    public function __construct(
        private readonly DiscussionService $discussion,
        private readonly RequestService $requests,
        private readonly TopicService $topics,
        private readonly ?DrawingService $drawings = null,
    ) {
    }

    /**
     * @param array<string, mixed> $in place (lesson | note), id, body, time_ms, quote, section, block, key, again, struggle_type, drawing (picture, strokes)
     * @return array{ok: bool, error: string, link: string, requested: bool}
     */
    public function ask(int $userId, string $role, string $name, array $in): array
    {
        $type = (string) ($in['place'] ?? '');
        $id = (int) ($in['id'] ?? 0);
        $place = $this->discussion->place($type, $id, $userId, $role);
        if ($place === null) {
            return ['ok' => false, 'error' => 'This page is not open to you any more. Go back and open it again.', 'link' => '', 'requested' => false];
        }
        $drawing = $this->drawings !== null && is_array($in['drawing'] ?? null) ? $this->drawings->read(array_diff_key($in['drawing'], ['key' => 1])) : null;
        if ($drawing !== null && $drawing['error'] !== '') {
            return ['ok' => false, 'error' => $drawing['error'], 'link' => '', 'requested' => false];
        }
        $r = $this->discussion->post($type, $id, $userId, $role, $name, $in);
        $requested = false;
        if ($r['new'] && $drawing !== null) {
            $this->drawings?->addToComment((int) $r['id'], $userId, $drawing);
        }
        if ($r['new'] && !empty($in['again']) && $role === 'student' && $place['topic_id'] !== null) {
            $about = DiscussionService::about($type, $in);
            $details = (isset($about['quote']) ? '“' . $about['quote'] . '” ' : '') . trim((string) ($in['body'] ?? ''));
            $profile = $this->topics->studentProfile($userId);
            $requested = $profile !== null && $this->requests->request($place['topic_id'], $userId, $profile, [
                'struggle_type' => (string) ($in['struggle_type'] ?? 'idea'),
                // A request needs at least a few words; a very short question is explained by where it was asked.
                'details' => mb_substr(mb_strlen($details) < 10 ? $details . ' (asked in “' . $place['title'] . '”)' : $details, 0, 1000),
            ])['errors'] === [];
        }

        return ['ok' => $r['error'] === '', 'error' => $r['error'], 'link' => $r['link'], 'requested' => $requested];
    }
}
