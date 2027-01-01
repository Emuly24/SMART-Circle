<?php

declare(strict_types=1);

namespace SmartCircle\Application\Api;

use SmartCircle\Data\Repositories\ApiRepository;
use SmartCircle\Data\Repositories\AuditLogRepository;

/** What apps change through /api/v1: nothing twice (one key, one result), and each change in the audit log. */
final class WriteLog
{
    public const NEW = 'new';
    public const BUSY = 'busy';
    public const OTHER = 'other';
    public const DONE = 'done';

    public function __construct(private readonly ApiRepository $repo, private readonly AuditLogRepository $audit)
    {
    }

    public static function validKey(string $key): bool
    {
        return preg_match('/^[A-Za-z0-9_-]{8,64}$/', $key) === 1;
    }

    /**
     * @return array{state: string, status: int, body: string} NEW: do it, then finish() or release(). DONE: send this answer again.
     *   BUSY: the first try is not ready. OTHER: the key belongs to something else.
     */
    public function begin(int $userId, string $key, string $what): array
    {
        $keyHash = hash('sha256', $key);
        $asked = hash('sha256', $what);
        if ($this->repo->claimKey($userId, $keyHash, $asked)) {
            return ['state' => self::NEW, 'status' => 0, 'body' => ''];
        }
        $was = $this->repo->keyed($userId, $keyHash);
        $state = match (true) {
            $was === null => self::BUSY,
            !hash_equals((string) $was['request_hash'], $asked) => self::OTHER,
            (int) $was['status'] === 0 => self::BUSY,
            default => self::DONE,
        };

        return ['state' => $state, 'status' => (int) ($was['status'] ?? 0), 'body' => (string) ($was['body'] ?? '')];
    }

    public function finish(int $userId, string $key, int $status, string $body): void
    {
        $this->repo->keepAnswer($userId, hash('sha256', $key), $status, $body);
    }

    /** It was not done after all: the same key may try again. */
    public function release(int $userId, string $key): void
    {
        $this->repo->freeKey($userId, hash('sha256', $key));
    }

    public function record(int $userId, string $path, string $ip): void
    {
        $this->audit->record($userId, 'api_write', mb_substr($path, 0, 200), $ip);
    }
}
