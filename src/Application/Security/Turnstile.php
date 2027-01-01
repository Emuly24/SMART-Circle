<?php

declare(strict_types=1);

namespace SmartCircle\Application\Security;

use Closure;

/**
 * Cloudflare Turnstile, checked on the server (feature flag "turnstile"). When Cloudflare cannot be reached or
 * the keys are wrong, the form goes on with the built-in checks: students are never locked out by an outage.
 */
final class Turnstile
{
    public const FIELD = 'cf-turnstile-response';
    private const URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** @var Closure(string, array<string, string>): ?string posts a form and returns the answer, or null */
    private readonly Closure $send;

    /** @param Closure(string): void $log */
    public function __construct(
        private readonly bool $on,
        public readonly string $siteKey,
        #[\SensitiveParameter] private readonly string $secretKey,
        private readonly Closure $log,
        ?Closure $send = null,
    ) {
        $this->send = $send ?? self::post(...);
    }

    public function active(): bool
    {
        return $this->on && $this->siteKey !== '' && $this->secretKey !== '';
    }

    public function passes(string $token): bool
    {
        if (!$this->active()) {
            return true;
        }
        if ($token === '' || strlen($token) > 2048) {
            return false;
        }
        // The visitor's address is not sent: Cloudflare does not need it to answer.
        $answer = json_decode((string) ($this->send)(self::URL, ['secret' => $this->secretKey, 'response' => $token]), true);
        if (!is_array($answer) || !isset($answer['success'])) {
            ($this->log)('Turnstile could not be reached; the form was accepted on the built-in checks.');

            return true;
        }
        $codes = array_map('strval', (array) ($answer['error-codes'] ?? []));
        if ($answer['success'] !== true && array_intersect($codes, ['missing-input-secret', 'invalid-input-secret', 'internal-error', 'bad-request']) !== []) {
            ($this->log)('Turnstile is not working (' . implode(', ', $codes) . '); check turnstile.secret_key in secrets.php.');

            return true;
        }

        return $answer['success'] === true;
    }

    /** @param array<string, string> $fields */
    private static function post(string $url, array $fields): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($fields), CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5]);
        $answer = curl_exec($c);

        return is_string($answer) ? $answer : null;
    }
}
