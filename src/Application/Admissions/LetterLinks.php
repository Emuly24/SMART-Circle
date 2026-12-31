<?php

declare(strict_types=1);

namespace SmartCircle\Application\Admissions;

use SmartCircle\Support\Signer;

/**
 * Links to a personal letter that open without signing in, for the email or WhatsApp message that delivers it.
 * The key in the link belongs to that one letter, so knowing a letter's code (printed on it for anyone to verify)
 * is not enough to read it.
 */
final class LetterLinks
{
    public function __construct(private readonly Signer $signer, private readonly string $siteUrl)
    {
    }

    public function url(string $code): string
    {
        return rtrim($this->siteUrl, '/') . '/letters/' . $code . '?k=' . $this->signer->code('letter', $code);
    }

    public function opens(string $code, string $key): bool
    {
        return $key !== '' && hash_equals($this->signer->code('letter', $code), $key);
    }
}
