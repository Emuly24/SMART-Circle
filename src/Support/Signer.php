<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/**
 * Short-lived signed values (a cookie or a link) that nobody else can make or change. The value itself is
 * readable, so never sign a secret. The purpose is part of the signature: a value signed for one use never
 * passes for another.
 */
final class Signer
{
    public function __construct(#[\SensitiveParameter] private readonly string $key)
    {
    }

    /** The key set in secrets.php, else one derived from the database password (which only the server knows). */
    public static function fromConfig(Config $config): self
    {
        $key = $config->string('security.app_key');

        return new self($key !== '' ? $key : hash('sha256', 'smart-circle|' . $config->string('db.name') . '|' . $config->string('db.password')));
    }

    public function sign(string $purpose, string $value, int $seconds, ?int $now = null): string
    {
        $body = self::encode($value) . '.' . (($now ?? time()) + $seconds);

        return $body . '.' . $this->mac($purpose, $body);
    }

    /** The signed value, or null when it was changed, is for another purpose, or has expired. */
    public function verify(string $purpose, string $token, ?int $now = null): ?string
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3 || !hash_equals($this->mac($purpose, $parts[0] . '.' . $parts[1]), $parts[2]) || (int) $parts[1] < ($now ?? time())) {
            return null;
        }
        $value = base64_decode(strtr($parts[0], '-_', '+/'), true);

        return $value === false ? null : $value;
    }

    /** A short key for a value that does not expire (a letter's private link). */
    public function code(string $purpose, string $value): string
    {
        return substr($this->mac($purpose . '|code', $value), 0, 20);
    }

    /** A key of its own for another signing method (the tokens of /api/v1). */
    public function derive(string $purpose): string
    {
        return $this->mac($purpose . '|key', '');
    }

    private function mac(string $purpose, string $body): string
    {
        return self::encode(hash_hmac('sha256', $purpose . '|' . $body, $this->key, true));
    }

    private static function encode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
