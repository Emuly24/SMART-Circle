<?php

declare(strict_types=1);

namespace SmartCircle\Application\Security;

use SmartCircle\Support\Signer;

/**
 * Protects every form that works without a login: a hidden field only robots fill in, a time trap, a limit per
 * connection, and Cloudflare Turnstile when it is switched on. Many students share one phone network address or
 * a school connection, so the limits are generous and the wording never accuses anyone.
 */
final class FormGuard
{
    public const TRAP = 'website';
    public const STAMP = '_at';

    /** form => [uses in a burst, seconds to refill completely, least seconds a person needs] */
    private const FORMS = [
        'apply' => [30, 3600, 0], // ApplicationService has its own, longer time trap and daily limit.
        'status' => [30, 3600, 1],
        'quiz' => [20, 3600, 0],
        'login' => [60, 900, 0], // A password manager is fast; AuthService also locks after wrong passwords.
        'code' => [30, 3600, 1],
        'guardian' => [30, 3600, 1],
    ];
    private const STAMP_LIFE = 14 * 86400;

    private bool $challengeShown = false;

    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly Turnstile $turnstile,
        private readonly Signer $signer,
        private readonly int $perIp = 1, // multiplies every limit (guard.per_ip)
    ) {
    }

    /** What the form must print. @param string $keep the stamp of a form shown again after a mistake @return array{stamp: string, site_key: string} */
    public function fields(string $form, string $keep = ''): array
    {
        $this->challengeShown = $this->challengeShown || $this->turnstile->active();

        return [
            'stamp' => $this->openedAt($form, $keep) !== null ? $keep : $this->signer->sign('form:' . $form, (string) time(), self::STAMP_LIFE),
            'site_key' => $this->turnstile->active() ? $this->turnstile->siteKey : '',
        ];
    }

    /** Does this page show Cloudflare's check? Only then may the page load it. */
    public function challengeShown(): bool
    {
        return $this->challengeShown;
    }

    /** @param array<string, mixed> $input @return string what to tell the person, or '' to go on */
    public function check(string $form, array $input, string $ip): string
    {
        [$capacity, $seconds, $least] = self::FORMS[$form];
        $opened = $this->openedAt($form, is_string($input[self::STAMP] ?? null) ? $input[self::STAMP] : '');
        // A form without its stamp is unusual (a very old page, or a program): allowed, but it uses up the limit faster.
        if (!$this->limiter->allow('form:' . $form, $ip, $capacity * max(1, $this->perIp), $seconds, $opened === null ? 3 : 1)) {
            return 'This form was used many times from this connection. Please wait a few minutes and try again.';
        }
        if (trim(is_string($input[self::TRAP] ?? null) ? $input[self::TRAP] : '') !== '' || ($opened !== null && time() - $opened < $least)) {
            return 'Please take a moment to check your answers, then send again.';
        }
        if (!$this->turnstile->passes(is_string($input[Turnstile::FIELD] ?? null) ? $input[Turnstile::FIELD] : '')) {
            return 'Please complete the quick check above the button, then send again. If it does not appear, reload the page.';
        }

        return '';
    }

    /** Seconds since the form was opened; 0 when that is not known. @param array<string, mixed> $input */
    public function secondsOpen(string $form, array $input): int
    {
        $opened = $this->openedAt($form, is_string($input[self::STAMP] ?? null) ? $input[self::STAMP] : '');

        return $opened === null ? 0 : max(0, time() - $opened);
    }

    private function openedAt(string $form, string $stamp): ?int
    {
        $v = $stamp !== '' ? $this->signer->verify('form:' . $form, $stamp) : null;

        return $v === null ? null : (int) $v;
    }
}
