<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Http;

use SmartCircle\Support\Signer;

/**
 * Brings people back to the page they were on after they log in again (their session ran out, or they opened a
 * link while signed out). The page address travels in a signed cookie for one hour, so it survives a lost session.
 * Only pages are remembered: never a form being sent, a file, or another website.
 */
final class ReturnTo
{
    public const COOKIE = 'sc_return';
    private const PURPOSE = 'return-to';
    private const MINUTES = 60;

    public function __construct(private readonly Signer $signer, private readonly Session $session)
    {
    }

    /** Sends a signed-out visitor to the login page, remembering where they were. */
    public function login(Request $request, string $message = 'Please log in to continue.'): Response
    {
        $this->session->flash('info', $message);
        $response = Response::redirect('/login');
        $page = self::pageOf($request);

        return $page === null ? $response
            : $response->withCookie(self::COOKIE, $this->signer->sign(self::PURPOSE, $page, self::MINUTES * 60), self::MINUTES, $request->isHttps());
    }

    /** Where to go after logging in: the remembered page (with the part of it they were at), else the dashboard. */
    public function target(Request $request, string $anchor = ''): string
    {
        $page = $this->signer->verify(self::PURPOSE, $request->cookie(self::COOKIE));
        if ($page === null || !self::isPage($page)) {
            return '/dashboard';
        }

        return $page . (preg_match('/^#[A-Za-z0-9_-]{1,80}$/', $anchor) ? $anchor : '');
    }

    /** The redirect after logging in; the cookie has done its job and is removed. */
    public function back(Request $request, string $anchor = ''): Response
    {
        return Response::redirect($this->target($request, $anchor))->withCookie(self::COOKIE, '', -1, $request->isHttps());
    }

    /** The page this request belongs to: itself for a page view, the page the form was on for a POST. */
    public static function pageOf(Request $request): ?string
    {
        if ($request->method === 'GET') {
            $dest = $request->header('Sec-Fetch-Dest');
            $accept = $request->header('Accept');
            $isPage = $dest !== '' ? $dest === 'document' : ($accept === '' || $accept === '*/*' || str_contains($accept, 'text/html'));
            $page = $request->path . ($request->queryString() !== '' ? '?' . $request->queryString() : '');
        } else {
            $from = parse_url($request->header('Referer')) ?: [];
            $isPage = isset($from['path']) && self::isFromHere($request);
            $page = ($from['path'] ?? '') . (isset($from['query']) ? '?' . $from['query'] : '');
        }

        return $isPage && self::isPage($page) ? $page : null;
    }

    /** A page on this site that makes sense to return to. */
    private static function isPage(string $page): bool
    {
        // "//host" and "/\host" are other websites to a browser; control characters could split a header.
        return strlen($page) <= 1000 && preg_match('#^/(?![/\\\\])[^\x00-\x20\x7F\\\\]*$#', $page) === 1
            && preg_match('#^/(login|logout|install|welcome|g)(/|\?|$)#', $page) !== 1;
    }

    /** Was the form that sent this request on a page of this site? */
    public static function isFromHere(Request $request): bool
    {
        $url = parse_url($request->header('Referer')) ?: [];
        $from = strtolower((string) ($url['host'] ?? '')) . (isset($url['port']) ? ':' . $url['port'] : '');

        return $from !== '' && $from === strtolower($request->header('Host'));
    }
}
