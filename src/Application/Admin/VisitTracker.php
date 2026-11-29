<?php

declare(strict_types=1);

namespace SmartCircle\Application\Admin;

use SmartCircle\Data\Repositories\VisitRepository;

/**
 * Counts site visits for the activity report, privately: no IP address, no fingerprint, no outside service.
 * Robots and link-preview fetchers are not counted. Page addresses lose their ids and secret codes.
 */
final class VisitTracker
{
    public const KEEP_DAYS = 180;

    private const ROBOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|discord|slack|twitter|linkedin|embed|curl|wget|python|java\/|go-http|okhttp|headless|lighthouse|pingdom|uptime|monitor|scan|php\//i';

    /** Second path parts that are secret codes (guardian links, letters, setup ...). */
    private const CODE_PREFIXES = ['g', 'verify', 'letters', 'documents', 'c', 'invite', 'share'];

    public function __construct(private readonly VisitRepository $visits)
    {
    }

    public static function isRobot(string $userAgent): bool
    {
        return trim($userAgent) === '' || (bool) preg_match(self::ROBOTS, $userAgent);
    }

    public static function device(string $userAgent): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $userAgent)) {
            return 'tablet';
        }

        return preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|windows phone/i', $userAgent) ? 'mobile' : 'desktop';
    }

    /** /notes/12/images/3 → /notes/{id}/images/{id}; /g/abc123… → /g/{code}. Pure. */
    public static function normalizePath(string $path): string
    {
        $parts = array_values(array_filter(explode('/', $path), static fn (string $p): bool => $p !== ''));
        foreach ($parts as $i => $p) {
            if (preg_match('/^\d+$/', $p)) {
                $parts[$i] = '{id}';
            } elseif (($i === 1 && in_array($parts[0], self::CODE_PREFIXES, true)) || (strlen($p) >= 8 && preg_match('/\d/', $p) && preg_match('/^[A-Za-z0-9_-]+$/', $p))) {
                $parts[$i] = '{code}';
            } elseif (mb_strlen($p) > 60) {
                $parts[$i] = '{…}';
            }
        }

        return mb_substr('/' . implode('/', $parts), 0, 190);
    }

    /** The other site that sent the visitor, or null for this site, apps and hidden referrers. Pure. */
    public static function referrerHost(string $referer, string $siteHost): ?string
    {
        $host = strtolower((string) parse_url($referer, PHP_URL_HOST));
        $host = (string) preg_replace('/^www\./', '', $host);
        $site = (string) preg_replace('/^www\./', '', strtolower($siteHost));

        return $host === '' || $host === $site || str_ends_with($host, '.' . $site) ? null : mb_substr($host, 0, 100);
    }

    /** A new random visitor cookie value. */
    public static function newVisitorId(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function validVisitorId(string $id): bool
    {
        return (bool) preg_match('/^[a-f0-9]{32}$/', $id);
    }

    public function track(string $visitorId, ?int $userId, string $role, string $path, string $userAgent, string $referer, string $siteHost): void
    {
        if (self::isRobot($userAgent)) {
            return;
        }
        $this->visits->record(substr(hash('sha256', 'sc-visit|' . $visitorId), 0, 16), $userId, $role, self::normalizePath($path),
            self::referrerHost($referer, $siteHost), self::device($userAgent));
        if (random_int(1, 200) === 1) {
            $this->visits->purgeOlderThan(self::KEEP_DAYS);
        }
    }
}
