<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

final class NotificationRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @param list<int> $userIds */
    public function createMany(array $userIds, string $type, string $title, ?string $body, ?string $link): void
    {
        foreach (array_unique($userIds) as $userId) {
            $this->db->run(
                'INSERT INTO notifications (user_id, type, title, body, link) VALUES (?, ?, ?, ?, ?)',
                [$userId, $type, $title, $body, $link]
            );
        }
    }

    public function unreadCount(int $userId): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    /** @return list<array<string, mixed>> */
    public function recent(int $userId, int $limit = 50): array
    {
        return $this->db->all(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(200, $limit)),
            [$userId]
        );
    }

    /** One page, newest first, below an id. @return list<array<string, mixed>> */
    public function page(int $userId, ?int $below, int $limit): array
    {
        return $this->db->all(
            'SELECT * FROM notifications WHERE user_id = ?' . ($below === null ? '' : ' AND id < ?') . ' ORDER BY id DESC LIMIT ' . max(1, min(201, $limit)),
            $below === null ? [$userId] : [$userId, $below]
        );
    }

    /** What came after an id, oldest first. @return list<array<string, mixed>> */
    public function since(int $userId, int $after): array
    {
        return $this->db->all('SELECT * FROM notifications WHERE user_id = ? AND id > ? ORDER BY id LIMIT 50', [$userId, $after]);
    }

    public function markAllRead(int $userId): void
    {
        $this->db->run('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }
}
