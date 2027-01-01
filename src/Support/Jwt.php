<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/** JSON Web Tokens signed with HMAC-SHA256. One algorithm only: what the token says about its algorithm is checked, never followed. */
final class Jwt
{
    private const HEADER = ['alg' => 'HS256', 'typ' => 'JWT'];

    /** @param array<string, int|string> $claims */
    public static function make(array $claims, #[\SensitiveParameter] string $key): string
    {
        $body = self::encode((string) json_encode(self::HEADER)) . '.' . self::encode((string) json_encode($claims, JSON_UNESCAPED_SLASHES));

        return $body . '.' . self::encode(hash_hmac('sha256', $body, $key, true));
    }

    /** @return array<string, mixed>|null the claims; null when changed, for another use ("typ" claim), or too old */
    public static function read(string $token, string $use, #[\SensitiveParameter] string $key, ?int $now = null): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3 || !hash_equals(self::encode(hash_hmac('sha256', $parts[0] . '.' . $parts[1], $key, true)), $parts[2])) {
            return null;
        }
        $header = json_decode(self::decode($parts[0]), true);
        $claims = json_decode(self::decode($parts[1]), true);

        return is_array($header) && ($header['alg'] ?? '') === 'HS256' && is_array($claims) && ($claims['use'] ?? '') === $use
            && is_int($claims['exp'] ?? null) && $claims['exp'] >= ($now ?? time()) ? $claims : null;
    }

    private static function encode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private static function decode(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/'), true);
    }
}
