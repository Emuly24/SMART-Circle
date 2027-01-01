<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Api;

use SmartCircle\Application\Api\WriteLog;
use SmartCircle\Application\Security\RateLimiter;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Csrf;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;

/**
 * What every request to /api/v1 passes: how often, who, for which role, no forged requests, nothing done twice, a line in the
 * audit log for each change, and "not changed" (304) for what the device already has.
 */
final class ApiGate
{
    private const MOST_BYTES = 262144;

    public function __construct(
        private readonly Context $context,
        private readonly Csrf $csrf,
        private readonly RateLimiter $limits,
        private readonly WriteLog $writes,
        private readonly bool $withToken,
        private readonly int $perIp = 1,
    ) {
    }

    /**
     * @param array<int|string, mixed> $route a line of ApiRoutes::ALL
     * @param \Closure(Request): (Response|array<string, mixed>) $work
     */
    public function run(array $route, Request $request, \Closure $work): Response
    {
        try {
            return $this->pass($route, $request, $work);
        } catch (ApiException $e) {
            return $e->response();
        }
    }

    /** @param array<int|string, mixed> $route @param \Closure(Request): (Response|array<string, mixed>) $work */
    private function pass(array $route, Request $request, \Closure $work): Response
    {
        $uid = $this->context->userId();
        $this->limit($request, $uid, str_starts_with((string) $route[1], '/auth/log') || str_starts_with((string) $route[1], '/auth/ref'));
        $this->admit($route, $request, $uid);
        if ($request->isPost() && strlen($request->body()) > self::MOST_BYTES) {
            throw new ApiException(413, 'too_large', 'That is too much at once.');
        }
        if (!$request->isPost()) {
            return $this->fresh($request, $this->answer($work($request)));
        }
        if (!ApiRoutes::needsKey($route) || $uid === null) {
            return $this->logged($request, $uid, $this->answer($work($request)));
        }

        return $this->once($request, $uid, $work);
    }

    /** @param array<int|string, mixed> $route */
    private function admit(array $route, Request $request, ?int $uid): void
    {
        if ($route[3] === 'public') {
            return;
        }
        if ($uid === null) {
            throw new ApiException(401, $this->withToken ? 'token_expired' : 'sign_in', $this->withToken ? 'Use your refresh token to get a new access token.' : 'Please sign in.');
        }
        if (is_array($route[3]) && !in_array($this->context->role(), $route[3], true)) {
            throw new ApiException(403, 'forbidden', 'This is not for your kind of account.');
        }
        if ($this->context->needsOnboarding() && !str_starts_with((string) $route[1], '/auth/') && $route[1] !== '/me') {
            throw new ApiException(403, 'agreement_needed', 'Please accept the agreement first: open the site and sign in.');
        }
        if (($route['school'] ?? false) && $this->context->schoolId() === null) {
            throw new ApiException(403, 'no_school', 'Your account is not linked to a school yet. Please contact the tutor.');
        }
        // A browser adds its cookie to forged requests too; an app's token it never adds.
        if ($request->isPost() && !$this->withToken && !$this->csrf->isValid($request->header('X-CSRF-Token'))) {
            throw new ApiException(403, 'form_expired', 'The page was open for a long time. Please load it again.');
        }
    }

    private function limit(Request $request, ?int $uid, bool $signIn): void
    {
        [$what, $who, $most, $seconds] = match (true) {
            // A whole school may share one address: the lock on a phone number (AuthService) is the strict one.
            $signIn => ['api_sign_in', $request->ip(), 60 * $this->perIp, 600],
            $uid === null => ['api_guest', $request->ip(), 120 * $this->perIp, 60],
            $request->isPost() => ['api_write', (string) $uid, 60, 60],
            default => ['api_read', (string) $uid, 180, 60],
        };
        if (!$this->limits->allow($what, $who, $most, $seconds)) {
            throw new ApiException(429, 'slow_down', 'That is very fast. Please wait a little.');
        }
    }

    /** The same key again gets the same answer, and nothing is done twice. @param \Closure(Request): (Response|array<string, mixed>) $work */
    private function once(Request $request, int $uid, \Closure $work): Response
    {
        $key = $request->header('Idempotency-Key');
        if (!WriteLog::validKey($key)) {
            throw new ApiException(400, 'key_needed', 'Send an Idempotency-Key header (a new UUID for each thing you send).');
        }
        $was = $this->writes->begin($uid, $key, $request->path . "\n" . $request->body());
        if ($was['state'] === WriteLog::OTHER) {
            throw new ApiException(422, 'key_reused', 'This Idempotency-Key was used for something else.');
        }
        if ($was['state'] === WriteLog::BUSY) {
            throw new ApiException(409, 'in_progress', 'The first try is still being worked on. Please ask again in a moment.');
        }
        if ($was['state'] === WriteLog::DONE) {
            return new Response($was['body'], $was['status'], ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store', 'Idempotent-Replay' => 'true']);
        }
        try {
            $response = $this->answer($work($request));
        } catch (\Throwable $e) {
            $this->writes->release($uid, $key);

            throw $e;
        }
        $this->writes->finish($uid, $key, $response->status, $response->body);

        return $this->logged($request, $uid, $response);
    }

    private function logged(Request $request, ?int $uid, Response $response): Response
    {
        if ($uid !== null && !str_ends_with($request->path, '/sync') && !str_ends_with($request->path, '/progress')) {
            $this->writes->record($uid, $request->path, $request->ip());
        }

        return $response->withHeader('Cache-Control', 'no-store');
    }

    /** @param Response|array<string, mixed> $result */
    private function answer(Response|array $result): Response
    {
        return $result instanceof Response ? $result : Response::json($result);
    }

    private function fresh(Request $request, Response $response): Response
    {
        if ($response->status !== 200 || $response->body === '') {
            return $response;
        }
        $tag = substr(hash('sha256', $response->body), 0, 24);
        $response = $response->withHeader('Cache-Control', 'private, no-cache')->withHeader('Vary', 'Authorization, Cookie')->withHeader('ETag', 'W/"' . $tag . '"');

        return str_contains($request->header('If-None-Match'), $tag) ? $response->notModified() : $response;
    }
}
