<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Browsers that want messages while the site is closed. */
final class PushRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** A browser belongs to one person: whoever asked last. Only news from now on is sent. */
    public function save(int $userId, string $endpoint, string $publicKey, string $authSecret): void
    {
        $this->db->run(
            'INSERT INTO push_subscriptions (user_id, endpoint, endpoint_hash, public_key, auth_secret, last_id)
             VALUES (?, ?, ?, ?, ?, (SELECT COALESCE(MAX(id), 0) FROM notifications))
             ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), public_key = VALUES(public_key), auth_secret = VALUES(auth_secret), last_id = VALUES(last_id)',
            [$userId, $endpoint, hash('sha256', $endpoint), $publicKey, $authSecret]
        );
        // At most 10 browsers for one person: the oldest go.
        $keep = array_column($this->db->all('SELECT id FROM push_subscriptions WHERE user_id = ? ORDER BY id DESC LIMIT 10', [$userId]), 'id');
        $this->db->run('DELETE FROM push_subscriptions WHERE user_id = ? AND id < ?', [$userId, min($keep)]);
    }

    public function removeEndpoint(string $endpoint): void
    {
        $this->db->run('DELETE FROM push_subscriptions WHERE endpoint_hash = ?', [hash('sha256', $endpoint)]);
    }

    /** Browsers with news: the newest unread notification, and how many there are. @return list<array<string, mixed>> */
    public function due(int $limit): array
    {
        return $this->db->all(
            "SELECT s.id, s.endpoint, s.public_key, s.auth_secret, x.newest, x.n, n.title, n.link
             FROM push_subscriptions s JOIN users u ON u.id = s.user_id AND u.status = 'active'
             JOIN (SELECT s2.id AS sid, MAX(n2.id) AS newest, COUNT(*) AS n FROM push_subscriptions s2
                   JOIN notifications n2 ON n2.user_id = s2.user_id AND n2.id > s2.last_id AND n2.read_at IS NULL GROUP BY s2.id) x ON x.sid = s.id
             JOIN notifications n ON n.id = x.newest ORDER BY x.newest LIMIT " . max(1, min(100, $limit))
        );
    }

    public function sent(int $id, int $newest): void
    {
        $this->db->run('UPDATE push_subscriptions SET last_id = ? WHERE id = ?', [$newest, $id]);
    }

    public function remove(int $id): void
    {
        $this->db->run('DELETE FROM push_subscriptions WHERE id = ?', [$id]);
    }
}
