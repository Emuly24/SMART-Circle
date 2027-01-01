<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use SmartCircle\Data\Database;

/** Signed-in devices, kept answers and sync states of /api/v1. */
final class ApiRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /* ---------- Devices ---------- */

    public function passwordHash(int $userId): string
    {
        return (string) $this->db->scalar('SELECT password_hash FROM users WHERE id = ?', [$userId]);
    }

    public function addDevice(int $userId, string $name, string $platform, string $tokenHash, string $passwordMark, int $seconds): int
    {
        return $this->db->insert(
            'INSERT INTO api_devices (user_id, name, platform, token_hash, password_mark, expires_at) VALUES (?, ?, ?, ?, ?, NOW() + INTERVAL ? SECOND)',
            [$userId, $name, $platform, $tokenHash, $passwordMark, $seconds]
        );
    }

    /** @return array<string, mixed>|null with the owner's password hash and "since": seconds since the token changed */
    public function device(int $id): ?array
    {
        return $this->db->one(
            'SELECT d.*, u.password_hash, TIMESTAMPDIFF(SECOND, d.rotated_at, NOW()) AS since, d.expires_at < NOW() AS expired,
                    d.last_seen_at < NOW() - INTERVAL 5 MINUTE AS unseen
             FROM api_devices d JOIN users u ON u.id = d.user_id WHERE d.id = ?',
            [$id]
        );
    }

    /** Only one of two requests at the same moment wins. */
    public function rotate(int $id, string $from, string $to, int $seconds): bool
    {
        return $this->db->run(
            'UPDATE api_devices SET previous_hash = token_hash, token_hash = ?, rotated_at = NOW(), last_seen_at = NOW(), expires_at = NOW() + INTERVAL ? SECOND
             WHERE id = ? AND token_hash = ? AND revoked_at IS NULL',
            [$to, $seconds, $id, $from]
        )->rowCount() === 1;
    }

    /** The answer with the new token was lost: another new one, once more for the old. */
    public function rotateAgain(int $id, string $previous, string $to, int $graceSeconds): bool
    {
        return $this->db->run(
            'UPDATE api_devices SET token_hash = ?, last_seen_at = NOW() WHERE id = ? AND previous_hash = ? AND revoked_at IS NULL AND rotated_at >= NOW() - INTERVAL ? SECOND',
            [$to, $id, $previous, $graceSeconds]
        )->rowCount() === 1;
    }

    public function seen(int $id): void
    {
        $this->db->run('UPDATE api_devices SET last_seen_at = NOW() WHERE id = ?', [$id]);
    }

    public function revoke(int $id, string $why): void
    {
        $this->db->run('UPDATE api_devices SET revoked_at = NOW(), revoked_why = ? WHERE id = ? AND revoked_at IS NULL', [$why, $id]);
    }

    /** @return list<array<string, mixed>> devices still signed in, newest first */
    public function devices(int $userId): array
    {
        return $this->db->all(
            'SELECT id, name, platform, last_seen_at, created_at FROM api_devices WHERE user_id = ? AND revoked_at IS NULL AND expires_at > NOW() ORDER BY last_seen_at DESC, id DESC',
            [$userId]
        );
    }

    /* ---------- Repeated requests ---------- */

    /** True when this request is the first with its key. A key whose work never ended (a minute ago) may be taken again. */
    public function claimKey(int $userId, string $keyHash, string $requestHash): bool
    {
        if (random_int(1, 100) === 1) {
            $this->db->run('DELETE FROM api_idempotency WHERE created_at < NOW() - INTERVAL 7 DAY LIMIT 500');
        }
        if ($this->db->run('INSERT IGNORE INTO api_idempotency (user_id, key_hash, request_hash) VALUES (?, ?, ?)', [$userId, $keyHash, $requestHash])->rowCount() === 1) {
            return true;
        }

        return $this->db->run(
            'UPDATE api_idempotency SET created_at = NOW() WHERE user_id = ? AND key_hash = ? AND request_hash = ? AND status = 0 AND created_at < NOW() - INTERVAL 1 MINUTE',
            [$userId, $keyHash, $requestHash]
        )->rowCount() === 1;
    }

    /** @return array<string, mixed>|null */
    public function keyed(int $userId, string $keyHash): ?array
    {
        return $this->db->one('SELECT request_hash, status, body FROM api_idempotency WHERE user_id = ? AND key_hash = ?', [$userId, $keyHash]);
    }

    public function keepAnswer(int $userId, string $keyHash, int $status, string $body): void
    {
        $this->db->run('UPDATE api_idempotency SET status = ?, body = ? WHERE user_id = ? AND key_hash = ?', [$status, $body, $userId, $keyHash]);
    }

    public function freeKey(int $userId, string $keyHash): void
    {
        $this->db->run('DELETE FROM api_idempotency WHERE user_id = ? AND key_hash = ? AND status = 0', [$userId, $keyHash]);
    }

    /* ---------- Sync ---------- */

    /** @return array<string, mixed>|null */
    public function syncState(int $userId, string $client): ?array
    {
        return $this->db->one('SELECT * FROM api_sync_states WHERE user_id = ? AND client = ?', [$userId, $client]);
    }

    public function saveSyncState(int $userId, string $client, string $cursor, string $state, ?string $previousCursor, ?string $previousState): void
    {
        $this->db->run(
            'INSERT INTO api_sync_states (user_id, client, cursor_id, state, previous_cursor, previous_state) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE cursor_id = VALUES(cursor_id), state = VALUES(state), previous_cursor = VALUES(previous_cursor), previous_state = VALUES(previous_state), updated_at = NOW()',
            [$userId, $client, $cursor, $state, $previousCursor, $previousState]
        );
    }

    /** Only the devices used last keep a state; any other simply gets everything again. */
    public function keepNewestStates(int $userId, int $keep): void
    {
        $old = $this->db->all('SELECT client FROM api_sync_states WHERE user_id = ? ORDER BY updated_at DESC, client LIMIT 100 OFFSET ' . max(1, $keep), [$userId]);
        foreach ($old as $o) {
            $this->db->run('DELETE FROM api_sync_states WHERE user_id = ? AND client = ?', [$userId, $o['client']]);
        }
    }
}
