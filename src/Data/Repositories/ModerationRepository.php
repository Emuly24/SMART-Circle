<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/**
 * Removing and restoring messages of every kind. The text leaves the message itself and is kept in
 * moderation_log, so no page, quotation, preview or search can show it by mistake.
 */
final class ModerationRepository
{
    /** type => [table, columns that hold its words, has a status column] */
    private const TARGETS = [
        'message' => ['messages', ['body'], false],
        'comment' => ['comments', ['body'], true],
        'community_post' => ['community_posts', ['title', 'body'], true],
        'community_reply' => ['community_replies', ['body'], true],
        'wall_post' => ['wall_posts', ['caption'], true],
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null the message, whatever its kind */
    public function find(string $type, int $id): ?array
    {
        return isset(self::TARGETS[$type]) ? $this->db->one('SELECT * FROM ' . self::TARGETS[$type][0] . ' WHERE id = ?', [$id]) : null;
    }

    /** @param array<string, mixed> $row as returned by find() */
    public function remove(string $type, array $row, string $link, string $reason, int $by): void
    {
        [$table, $columns, $hasStatus] = self::TARGETS[$type];
        $id = (int) $row['id'];
        $this->db->transaction(function (Database $db) use ($type, $row, $link, $reason, $by, $table, $columns, $hasStatus, $id): void {
            $keep = array_intersect_key($row, array_flip($hasStatus ? [...$columns, 'status'] : $columns));
            $db->run(
                'INSERT INTO moderation_log (target_type, target_id, author_id, original, link, reason, removed_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$type, $id, $row['user_id'], json_encode($keep, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $link, $reason, $by]
            );
            $set = array_map(static fn (string $c): string => $c . " = ''", $columns);
            if ($hasStatus) {
                $set[] = "status = 'removed'";
            }
            $db->run('UPDATE ' . $table . ' SET ' . implode(', ', $set) . ' WHERE id = ?', [$id]);
            if ($type === 'comment') {
                // Notifications quote the start of a comment.
                $db->run('UPDATE notifications SET body = NULL WHERE link = ?', ['/lessons/' . (int) $row['target_id'] . '#comment-' . $id]);
                $db->run("DELETE FROM taggings WHERE target_type = 'comment' AND target_id = ?", [$id]);
            }
            $db->run("UPDATE content_reports SET status = 'resolved', resolved_by = ? WHERE target_type = ? AND target_id = ? AND status = 'open'", [$by, $type, $id]);
        });
    }

    /** @param array<string, mixed> $entry a log entry that has not been restored */
    public function restore(array $entry, int $by): void
    {
        [$table, $columns, $hasStatus] = self::TARGETS[(string) $entry['target_type']];
        $was = (array) json_decode((string) $entry['original'], true);
        $this->db->transaction(function (Database $db) use ($entry, $by, $table, $columns, $hasStatus, $was): void {
            $fields = $hasStatus ? [...$columns, 'status'] : $columns;
            $db->run(
                'UPDATE ' . $table . ' SET ' . implode(', ', array_map(static fn (string $c): string => $c . ' = ?', $fields)) . ' WHERE id = ?',
                [...array_map(static fn (string $c): string => (string) ($was[$c] ?? ($c === 'status' ? 'visible' : '')), $fields), (int) $entry['target_id']]
            );
            $db->run('UPDATE moderation_log SET restored_by = ?, restored_at = NOW() WHERE id = ?', [$by, (int) $entry['id']]);
        });
    }

    /** @return array<string, mixed>|null */
    public function entry(int $id): ?array
    {
        return $this->db->one('SELECT * FROM moderation_log WHERE id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> newest first, with who wrote and who removed each message */
    public function entries(int $limit = 100): array
    {
        return $this->db->all(
            'SELECT m.*, a.full_name AS author, r.full_name AS remover FROM moderation_log m
             LEFT JOIN users a ON a.id = m.author_id LEFT JOIN users r ON r.id = m.removed_by ORDER BY m.id DESC LIMIT ' . max(1, min(500, $limit))
        );
    }
}
