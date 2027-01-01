<?php

declare(strict_types=1);

namespace SmartCircle\Application\Api;

use SmartCircle\Data\Repositories\ApiRepository;
use SmartCircle\Data\Repositories\AuditLogRepository;
use SmartCircle\Support\Jwt;

/**
 * Signing in from an app. A device gets an access token (15 minutes) and a refresh token (30 days) that changes each time it is
 * used. When an old refresh token comes back, somebody has a copy of it: that device is signed out. Only tokens this site
 * really made count, so nobody can sign others out by guessing. A new password signs all devices out.
 */
final class TokenService
{
    public const ACCESS_SECONDS = 900;
    public const REFRESH_SECONDS = 30 * 86400;
    /** An answer can get lost on a bad line: for this long the token before the last one still works. */
    private const GRACE_SECONDS = 30;
    private const MOST_DEVICES = 10;
    public const PLATFORMS = ['android', 'ios', 'windows', 'macos', 'web', 'other'];

    public function __construct(
        private readonly ApiRepository $repo,
        private readonly AuditLogRepository $audit,
        #[\SensitiveParameter] private readonly string $key,
    ) {
    }

    /** @return array<string, mixed> tokens for a device that just signed in */
    public function open(int $userId, string $name, string $platform): array
    {
        $name = mb_substr(trim((string) preg_replace('/[\p{C}\s]+/u', ' ', $name)), 0, 80);
        $secret = bin2hex(random_bytes(16));
        $id = $this->repo->addDevice($userId, $name === '' ? 'A device' : $name, in_array($platform, self::PLATFORMS, true) ? $platform : 'other',
            hash('sha256', $secret), self::mark($this->repo->passwordHash($userId)), self::REFRESH_SECONDS);
        foreach (array_slice($this->repo->devices($userId), self::MOST_DEVICES) as $old) {
            $this->repo->revoke((int) $old['id'], 'too_many');
        }

        return $this->tokens($userId, $id, $secret);
    }

    /** @return array<string, mixed>|null new tokens; null when the device must sign in again */
    public function refresh(string $token, string $ip): ?array
    {
        $claims = Jwt::read($token, 'refresh', $this->key);
        $d = $claims === null ? null : $this->repo->device((int) $claims['dev']);
        if ($claims === null || $d === null || $d['revoked_at'] !== null || (bool) $d['expired'] || !hash_equals((string) $d['password_mark'], self::mark((string) $d['password_hash']))) {
            return null;
        }
        $old = hash('sha256', (string) $claims['jti']);
        $secret = bin2hex(random_bytes(16));
        $new = hash('sha256', $secret);
        if ($this->repo->rotate((int) $d['id'], $old, $new, self::REFRESH_SECONDS) || $this->repo->rotateAgain((int) $d['id'], $old, $new, self::GRACE_SECONDS)) {
            return $this->tokens((int) $d['user_id'], (int) $d['id'], $secret);
        }
        $this->repo->revoke((int) $d['id'], 'reuse');
        $this->audit->record((int) $d['user_id'], 'api_token_reuse', 'Device ' . $d['id'] . ' signed out', $ip);

        return null;
    }

    /** Whose access token this is. @return array{user: int, device: int}|null */
    public function who(string $token): ?array
    {
        $claims = Jwt::read($token, 'access', $this->key);
        $d = $claims === null ? null : $this->repo->device((int) $claims['dev']);
        if ($d === null || $d['revoked_at'] !== null || (int) $d['user_id'] !== (int) ($claims['sub'] ?? 0) || !hash_equals((string) $d['password_mark'], self::mark((string) $d['password_hash']))) {
            return null;
        }
        if ((bool) $d['unseen']) {
            $this->repo->seen((int) $d['id']);
        }

        return ['user' => (int) $d['user_id'], 'device' => (int) $d['id']];
    }

    /** @return list<array<string, mixed>> */
    public function devices(int $userId): array
    {
        return $this->repo->devices($userId);
    }

    /** A member signs out one of their own devices. */
    public function close(int $userId, int $deviceId, string $why = 'member'): bool
    {
        $d = $this->repo->device($deviceId);
        if ($d === null || (int) $d['user_id'] !== $userId || $d['revoked_at'] !== null) {
            return false;
        }
        $this->repo->revoke($deviceId, $why);

        return true;
    }

    /** @return array<string, mixed> */
    private function tokens(int $userId, int $deviceId, string $secret): array
    {
        $now = time();

        return [
            'token_type' => 'Bearer',
            'access_token' => Jwt::make(['use' => 'access', 'sub' => $userId, 'dev' => $deviceId, 'iat' => $now, 'exp' => $now + self::ACCESS_SECONDS], $this->key),
            'expires_in' => self::ACCESS_SECONDS,
            'refresh_token' => Jwt::make(['use' => 'refresh', 'dev' => $deviceId, 'jti' => $secret, 'iat' => $now, 'exp' => $now + self::REFRESH_SECONDS], $this->key),
            'refresh_expires_in' => self::REFRESH_SECONDS,
            'device_id' => $deviceId,
        ];
    }

    private static function mark(#[\SensitiveParameter] string $passwordHash): string
    {
        return substr(hash('sha256', 'device|' . $passwordHash), 0, 16);
    }
}
