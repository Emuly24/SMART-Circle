<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Drafts, sent pieces and re-checks of the writing studio. */
final class WritingRepository
{
    private const PIECE = 'SELECT p.*, u.full_name, m.full_name AS marker FROM writing_pieces p JOIN users u ON u.id = p.user_id LEFT JOIN users m ON m.id = p.marked_by';

    public function __construct(private readonly Database $db)
    {
    }

    /* ---------- Drafts: always asked for with their owner ---------- */

    /** @return list<array<string, mixed>> newest first */
    public function drafts(int $userId): array
    {
        return array_map(self::open(...), $this->db->all('SELECT uid, copy_of, device, rev, kind, title, prompt, parts, edited_at FROM writing_drafts WHERE user_id = ? ORDER BY edited_at DESC', [$userId]));
    }

    /** @return array<string, mixed>|null */
    public function draft(int $userId, string $uid): ?array
    {
        $r = $this->db->one('SELECT uid, copy_of, device, rev, kind, title, prompt, parts, edited_at FROM writing_drafts WHERE user_id = ? AND uid = ?', [$userId, $uid]);

        return $r === null ? null : self::open($r);
    }

    public function countDrafts(int $userId): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM writing_drafts WHERE user_id = ?', [$userId]);
    }

    /** @param array<string, mixed> $d */
    public function saveDraft(int $userId, array $d): void
    {
        $this->db->run('INSERT INTO writing_drafts (user_id, uid, copy_of, device, rev, kind, title, prompt, parts, edited_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE device = VALUES(device), rev = VALUES(rev), title = VALUES(title), prompt = VALUES(prompt), parts = VALUES(parts), edited_at = VALUES(edited_at)',
            [$userId, $d['uid'], $d['copy_of'], $d['device'], $d['rev'], $d['kind'], $d['title'], $d['prompt'], self::json($d['parts']), $d['edited_at']]);
    }

    public function deleteDraft(int $userId, string $uid): void
    {
        $this->db->run('DELETE FROM writing_drafts WHERE user_id = ? AND uid = ?', [$userId, $uid]);
    }

    /* ---------- Sent pieces ---------- */

    /** @param array<string, mixed> $p @return int its number; 0 when it was stored before */
    public function addPiece(int $userId, array $p): int
    {
        $sent = $this->db->run('INSERT IGNORE INTO writing_pieces (user_id, send_key, draft_uid, kind, title, prompt, parts, words) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $p['key'], $p['uid'], $p['kind'], $p['title'], $p['prompt'], self::json($p['parts']), $p['words']]);

        return $sent->rowCount() === 1 ? (int) $this->db->scalar('SELECT id FROM writing_pieces WHERE user_id = ? AND send_key = ?', [$userId, $p['key']]) : 0;
    }

    public function pieceByKey(int $userId, string $key): ?int
    {
        $id = $this->db->scalar('SELECT id FROM writing_pieces WHERE user_id = ? AND send_key = ?', [$userId, $key]);

        return $id === null || $id === false ? null : (int) $id;
    }

    /** @return array<string, mixed>|null */
    public function piece(int $id): ?array
    {
        $r = $this->db->one(self::PIECE . ' WHERE p.id = ?', [$id]);

        return $r === null ? null : self::open($r);
    }

    /** @return list<array<string, mixed>> newest first */
    public function piecesOf(int $userId): array
    {
        return array_map(self::open(...), $this->db->all(self::PIECE . ' WHERE p.user_id = ? ORDER BY p.id DESC LIMIT 100', [$userId]));
    }

    public function countWaiting(?int $userId = null): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM writing_pieces WHERE marked_at IS NULL' . ($userId === null ? '' : ' AND user_id = ?'), $userId === null ? [] : [$userId]);
    }

    /** @return list<array<string, mixed>> oldest first */
    public function toMark(): array
    {
        return array_map(self::open(...), $this->db->all(self::PIECE . ' WHERE p.marked_at IS NULL ORDER BY p.submitted_at, p.id'));
    }

    /** @param array<string, mixed> $m */
    public function mark(int $id, array $m, int $by): void
    {
        $this->db->run('UPDATE writing_pieces SET marks = ?, part_notes = ?, did_well = ?, off_track = ?, next_step = ?, marked_by = ?, marked_at = COALESCE(marked_at, NOW()) WHERE id = ?',
            [self::json($m['marks']), self::json($m['part_notes']), $m['did_well'], $m['off_track'], $m['next_step'], $by, $id]);
    }

    /* ---------- Re-checks ---------- */

    /** @return list<array<string, mixed>> */
    public function rechecksOf(int $pieceId): array
    {
        return array_map(self::open(...), $this->db->all('SELECT r.*, u.full_name AS decider FROM writing_rechecks r LEFT JOIN users u ON u.id = r.decided_by WHERE r.piece_id = ? ORDER BY r.id', [$pieceId]));
    }

    /** @return list<array<string, mixed>> open ones first */
    public function rechecks(): array
    {
        return $this->db->all("SELECT r.id, r.piece_id, r.reason, r.status, r.created_at, p.kind, p.title, u.full_name FROM writing_rechecks r JOIN writing_pieces p ON p.id = r.piece_id JOIN users u ON u.id = p.user_id
            ORDER BY r.status = 'open' DESC, r.created_at DESC LIMIT 100");
    }

    public function countOpenRechecks(): int
    {
        return (int) $this->db->scalar("SELECT COUNT(*) FROM writing_rechecks WHERE status = 'open'");
    }

    /** @param array<string, string> $marks */
    public function askRecheck(int $pieceId, string $reason, array $marks): void
    {
        $this->db->run('INSERT INTO writing_rechecks (piece_id, reason, old_marks) VALUES (?, ?, ?)', [$pieceId, $reason, self::json($marks)]);
    }

    /** @param array<string, string> $marks @return bool false when somebody decided it before */
    public function decideRecheck(int $pieceId, string $status, string $reply, array $marks, int $by): bool
    {
        return $this->db->transaction(function () use ($pieceId, $status, $reply, $marks, $by): bool {
            $done = $this->db->run("UPDATE writing_rechecks SET status = ?, reply = ?, new_marks = ?, decided_by = ?, decided_at = NOW() WHERE piece_id = ? AND status = 'open'",
                [$status, $reply, self::json($marks), $by, $pieceId])->rowCount() > 0;
            if ($done && $status === 'changed') {
                $this->db->run('UPDATE writing_pieces SET marks = ? WHERE id = ?', [self::json($marks), $pieceId]);
            }

            return $done;
        });
    }

    /* ---------- */

    /** @param array<string, mixed> $r @return array<string, mixed> with the JSON read */
    private static function open(array $r): array
    {
        foreach (['parts', 'marks', 'part_notes', 'old_marks', 'new_marks'] as $k) {
            if (array_key_exists($k, $r)) {
                $r[$k] = $r[$k] === null ? [] : (array) json_decode((string) $r[$k], true);
            }
        }

        return $r;
    }

    /** @param array<string, mixed> $a */
    private static function json(array $a): string
    {
        return json_encode((object) $a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }
}
