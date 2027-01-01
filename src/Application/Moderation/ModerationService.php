<?php

declare(strict_types=1);

namespace SmartCircle\Application\Moderation;

use SmartCircle\Data\Repositories\AuditLogRepository;
use SmartCircle\Data\Repositories\ModerationRepository;

/**
 * The admin removes a message anywhere on the site: a line "removed by the admin" takes its place, the reason
 * and the original words are kept for the admin, and it can be put back.
 */
final class ModerationService
{
    public const TYPES = [
        'message' => 'Message',
        'comment' => 'Lesson comment or answer',
        'community_post' => 'Alumni post',
        'community_reply' => 'Alumni reply',
        'wall_post' => 'Wall photo',
    ];
    public const TOMBSTONE = 'Message removed by the admin.';

    public function __construct(
        private readonly ModerationRepository $repo,
        private readonly AuditLogRepository $audit,
    ) {
    }

    /** @return array{error: string, link: string} the page the message is on, so the admin returns to it */
    public function remove(string $type, int $id, string $reason, int $adminId, string $ip): array
    {
        $row = $this->repo->find($type, $id);
        if ($row === null) {
            return ['error' => 'That message was not found.', 'link' => ''];
        }
        $link = self::link($type, $row);
        if (self::isRemoved($type, $row)) {
            return ['error' => 'That message was already removed.', 'link' => $link];
        }
        $reason = trim((string) preg_replace('/\s+/u', ' ', $reason));
        if (mb_strlen($reason) < 3) {
            return ['error' => 'Please write briefly why it is being removed.', 'link' => $link];
        }
        $this->repo->remove($type, $row, $link, mb_substr($reason, 0, 500), $adminId);
        $this->audit->record($adminId, 'message_removed', $type . ' ' . $id . ': ' . mb_substr($reason, 0, 200), $ip);

        return ['error' => '', 'link' => $link];
    }

    /** @return array{error: string, link: string} */
    public function restore(int $entryId, int $adminId, string $ip): array
    {
        $e = $this->repo->entry($entryId);
        $row = $e !== null ? $this->repo->find((string) $e['target_type'], (int) $e['target_id']) : null;
        if ($e === null || $row === null || $e['restored_at'] !== null || !self::isRemoved((string) $e['target_type'], $row)) {
            return ['error' => 'That message can no longer be put back.', 'link' => ''];
        }
        $this->repo->restore($e, $adminId);
        $this->audit->record($adminId, 'message_restored', $e['target_type'] . ' ' . $e['target_id'], $ip);

        return ['error' => '', 'link' => (string) $e['link']];
    }

    /** @return list<array<string, mixed>> what was removed, with the original words */
    public function log(): array
    {
        return array_map(static function (array $e): array {
            $was = (array) json_decode((string) $e['original'], true);
            $e['text'] = trim(implode("\n", array_filter([(string) ($was['title'] ?? ''), (string) ($was['body'] ?? $was['caption'] ?? '')])));

            return $e;
        }, $this->repo->entries());
    }

    /** @param array<string, mixed> $row Pure. */
    public static function isRemoved(string $type, array $row): bool
    {
        // An ordinary message can never be empty, so an empty one was removed.
        return $type === 'message' ? (string) $row['body'] === '' : ($row['status'] ?? '') === 'removed';
    }

    /** Where a message is shown. Pure. @param array<string, mixed> $row */
    public static function link(string $type, array $row): string
    {
        return match ($type) {
            'message' => '/messages/' . (int) $row['conversation_id'],
            'comment' => match ($row['target_type']) {
                'lesson' => '/lessons/' . (int) $row['target_id'] . '#comment-' . (int) $row['id'],
                'note' => '/notes/' . (int) $row['target_id'] . '#comment-' . (int) $row['id'],
                default => '/community/challenges/' . (int) $row['target_id'],
            },
            'community_post' => '/alumni/community/' . (int) $row['id'],
            'community_reply' => '/alumni/community/' . (int) $row['post_id'],
            default => '/community/wall',
        };
    }
}
