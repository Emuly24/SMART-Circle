<?php

declare(strict_types=1);

namespace SmartCircle\Application\Home;

/**
 * Which pages a device may keep to read without internet, and for how long.
 * Public pages: a month. What a signed-in person may open: as long as a login lasts, so that nobody keeps reading on an old
 * "allowed". Never kept: private talks, marks, profiles, tests, forms and everything of the studio.
 */
final class OfflineRules
{
    private const PUBLIC = '#^/($|about$|tour(/map)?$|join$|philosophy$|team$|alumni-bridge$|library(/|$)|playground(/|$)|results$|safeguarding$|english($|/(?!writing/mine)))#';
    private const MEMBERS = '#^/(notes|lessons|topics)($|/\d+$)#';
    private const MONTH = 30 * 86400;

    /** Seconds, or 0 for "do not keep". Pure. */
    public static function keepFor(string $path, string $role, int $loginSeconds): int
    {
        if (preg_match(self::PUBLIC, $path) === 1) {
            return $role === '' ? self::MONTH : max(0, $loginSeconds);
        }

        return $role !== '' && preg_match(self::MEMBERS, $path) === 1 ? max(0, $loginSeconds) : 0;
    }
}
