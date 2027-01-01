<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Api;

use SmartCircle\Application\Api\MemberFeed;
use SmartCircle\Application\Api\Shapes;
use SmartCircle\Application\Api\SyncService;
use SmartCircle\Application\Api\TokenService;
use SmartCircle\Application\Auth\AuthService;
use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Csrf;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;

/** Signing in, devices, notifications and sync. */
final class AccountApi
{
    private const STREAM_SECONDS = 25;

    /** @param \Closure(): void $letGo ends the session, so that a long answer does not hold up the person's other pages */
    public function __construct(
        private readonly AuthService $auth,
        private readonly TokenService $tokens,
        private readonly SyncService $sync,
        private readonly MemberFeed $feed,
        private readonly NotificationService $notifications,
        private readonly Context $context,
        private readonly Csrf $csrf,
        private readonly ?int $deviceId,
        private readonly int $keepFor,
        private readonly \Closure $letGo,
    ) {
    }

    private function uid(): int
    {
        return (int) $this->context->userId();
    }

    /** @return array<string, mixed> */
    public function login(Request $request): array
    {
        $in = new Body($request);
        $r = $this->auth->attempt($in->text('phone'), $in->text('password'), $request->ip());
        if (!$r->ok || $r->userId === null) {
            throw new ApiException(422, 'sign_in_failed', $r->error);
        }

        return ['data' => $this->tokens->open($r->userId, $in->text('device_name'), $in->text('platform')) + ['user' => Shapes::me((array) $this->auth->activeUser($r->userId))]];
    }

    /** @return array<string, mixed> */
    public function refresh(Request $request): array
    {
        return ['data' => $this->tokens->refresh((new Body($request))->text('refresh_token'), $request->ip())
            ?? throw new ApiException(401, 'sign_in', 'Please sign in again on this device.')];
    }

    /** @return array<string, mixed> */
    public function logout(Request $request): array
    {
        if ($this->deviceId === null) {
            throw new ApiException(422, 'use_the_site', 'In the browser, log out on the site.');
        }
        $this->tokens->close($this->uid(), $this->deviceId, 'logout');
        $this->auth->recordLogout($this->uid(), $request->ip());

        return ['data' => ['signed_out' => true]];
    }

    /** @return array<string, mixed> */
    public function me(Request $request): array
    {
        return ['data' => Shapes::me((array) $this->context->user()) + [
            'agreement_needed' => $this->context->needsOnboarding(),
            'subjects' => $this->context->subjects(),
            'school_id' => $this->context->schoolId(),
            'keep_for' => $this->keepFor,
        ] + ($this->deviceId === null ? ['csrf_token' => $this->csrf->token()] : [])];
    }

    /** @return array<string, mixed> */
    public function devices(Request $request): array
    {
        return Page::of(array_map(fn (array $d): array => Shapes::device($d, $this->deviceId), $this->tokens->devices($this->uid())), $request);
    }

    /** @return array<string, mixed> */
    public function closeDevice(Request $request): array
    {
        return $this->tokens->close($this->uid(), (int) $request->param('id')) ? ['data' => ['signed_out' => true]] : throw ApiException::gone();
    }

    /** @return array<string, mixed> */
    public function notifications(Request $request): array
    {
        $limit = Page::limit($request);
        $page = Page::cut($this->notifications->page($this->uid(), Page::after($request), $limit + 1), $limit);

        return ['data' => array_map(Shapes::notification(...), $page['data']), 'next_cursor' => $page['next_cursor'], 'unread' => $this->notifications->unreadCount($this->uid())];
    }

    /** @return array<string, mixed> */
    public function readAll(Request $request): array
    {
        $this->notifications->markAllRead($this->uid());

        return ['data' => ['unread' => 0]];
    }

    /** @return array<string, mixed> */
    public function sync(Request $request): array
    {
        $in = new Body($request);
        $client = $in->text('client');
        if (!SyncService::validClient($client)) {
            throw new ApiException(422, 'invalid', 'Send a random id of 8 to 40 letters, digits or dashes.', 'client');
        }
        $r = $this->sync->changes($this->uid(), $client, $in->text('cursor'), $this->feed->everything($this->uid(), (string) $this->context->role()));

        return ['data' => ['cursor' => $r['cursor'], 'full' => $r['full'], 'changed' => (object) $r['changed'], 'removed' => (object) $r['removed'], 'keep_for' => $this->keepFor]];
    }

    /** New notifications as they are made. Ends after 25 seconds; the app connects again with Last-Event-ID. */
    public function stream(Request $request): Response
    {
        $uid = $this->uid();
        $last = $request->header('Last-Event-ID');
        $after = ctype_digit($last) ? (int) $last : (int) ($this->notifications->page($uid, null, 1)[0]['id'] ?? 0);
        ($this->letGo)();

        return Response::stream(function () use ($uid, $after): void {
            $end = microtime(true) + self::STREAM_SECONDS;
            echo "retry: 3000\n\n";
            do {
                foreach ($this->notifications->since($uid, $after) as $n) {
                    $after = (int) $n['id'];
                    echo "id: $after\nevent: notification\ndata: " . json_encode(Shapes::notification($n), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n\n";
                }
                echo ": here\n\n";
                flush();
                if (connection_aborted() === 1) {
                    return;
                }
                sleep(2);
            } while (microtime(true) < $end);
        }, 'text/event-stream')->withHeader('X-Accel-Buffering', 'no');
    }
}
