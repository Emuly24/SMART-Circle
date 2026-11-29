<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Site visits (page_views): recording, and the counts for the activity report. Practice accounts are left out. */
final class VisitRepository
{
    private const REAL = '(u.id IS NULL OR u.is_practice = 0)';

    public function __construct(private readonly Database $db)
    {
    }

    /** Records a page; the visitor's previous page (within 30 minutes) gets its time on page. */
    public function record(string $visitor, ?int $userId, string $role, string $path, ?string $referrer, string $device): void
    {
        $this->db->run(
            'UPDATE page_views SET seconds = LEAST(1800, TIMESTAMPDIFF(SECOND, created_at, NOW()))
             WHERE visitor = ? AND seconds IS NULL AND created_at > NOW() - INTERVAL 30 MINUTE ORDER BY id DESC LIMIT 1',
            [$visitor]
        );
        $this->db->insert(
            'INSERT INTO page_views (visitor, user_id, role, path, referrer, device) VALUES (?, ?, ?, ?, ?, ?)',
            [$visitor, $userId, $role, mb_substr($path, 0, 190), $referrer !== null ? mb_substr($referrer, 0, 100) : null, $device]
        );
    }

    public function purgeOlderThan(int $days): void
    {
        $this->db->run('DELETE FROM page_views WHERE created_at < NOW() - INTERVAL ? DAY', [$days]);
    }

    /** @return array{views: int, visitors: int, visits: int, seconds: int, timed_views: int, members: int} */
    public function totals(string $from, string $to): array
    {
        $p = [$from, $to];
        $r = $this->db->one(
            'SELECT COUNT(*) AS views, COUNT(DISTINCT v.visitor) AS visitors, COALESCE(SUM(v.seconds), 0) AS seconds,
                    SUM(v.seconds IS NOT NULL) AS timed_views, COUNT(DISTINCT v.user_id) AS members
             FROM page_views v LEFT JOIN users u ON u.id = v.user_id WHERE v.created_at >= ? AND v.created_at < ? AND ' . self::REAL,
            $p
        ) ?? [];
        // A visit starts when a visitor arrives, or comes back after 30 minutes away.
        $visits = (int) $this->db->scalar(
            'SELECT COUNT(*) FROM (
                SELECT v.created_at, LAG(v.created_at) OVER (PARTITION BY v.visitor ORDER BY v.created_at, v.id) AS prev
                FROM page_views v LEFT JOIN users u ON u.id = v.user_id WHERE v.created_at >= ? AND v.created_at < ? AND ' . self::REAL . '
             ) t WHERE prev IS NULL OR prev < created_at - INTERVAL 30 MINUTE',
            $p
        );

        return ['views' => (int) ($r['views'] ?? 0), 'visitors' => (int) ($r['visitors'] ?? 0), 'visits' => $visits,
            'seconds' => (int) ($r['seconds'] ?? 0), 'timed_views' => (int) ($r['timed_views'] ?? 0), 'members' => (int) ($r['members'] ?? 0)];
    }

    /** @return list<array{label: string, views: int, visitors: int, seconds: ?float}> */
    public function by(string $column, string $from, string $to, int $limit = 10): array
    {
        if (!in_array($column, ['path', 'role', 'device', 'referrer'], true)) {
            return [];
        }
        $where = $column === 'referrer' ? ' AND v.referrer IS NOT NULL' : '';

        return array_map(static fn (array $r): array => ['label' => (string) $r['label'], 'views' => (int) $r['views'], 'visitors' => (int) $r['visitors'], 'seconds' => $r['seconds'] === null ? null : (float) $r['seconds']], $this->db->all(
            "SELECT v.$column AS label, COUNT(*) AS views, COUNT(DISTINCT v.visitor) AS visitors, AVG(v.seconds) AS seconds
             FROM page_views v LEFT JOIN users u ON u.id = v.user_id
             WHERE v.created_at >= ? AND v.created_at < ? AND " . self::REAL . "$where
             GROUP BY v.$column ORDER BY views DESC LIMIT " . max(1, min(50, $limit)),
            [$from, $to]
        ));
    }

    /** @return list<array{day: string, views: int, visitors: int}> */
    public function daily(string $from, string $to): array
    {
        return array_map(static fn (array $r): array => ['day' => (string) $r['day'], 'views' => (int) $r['views'], 'visitors' => (int) $r['visitors']], $this->db->all(
            'SELECT DATE(v.created_at) AS day, COUNT(*) AS views, COUNT(DISTINCT v.visitor) AS visitors
             FROM page_views v LEFT JOIN users u ON u.id = v.user_id WHERE v.created_at >= ? AND v.created_at < ? AND ' . self::REAL . '
             GROUP BY DATE(v.created_at) ORDER BY day',
            [$from, $to]
        ));
    }
}
