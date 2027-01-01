<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Controllers;

use SmartCircle\Application\Notifications\PushService;
use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;

/** Switching messages on this phone on and off (profile page). */
final class PushController
{
    public function __construct(private readonly PushService $push, private readonly Context $context)
    {
    }

    public function add(Request $request): Response
    {
        $ok = $this->context->practiceAdmin() === null
            && $this->push->add((int) $this->context->userId(), $request->input('endpoint'), $request->input('key'), $request->input('auth'));

        return Response::json(['ok' => $ok], $ok ? 200 : 422);
    }

    /** The address itself is the proof: only that browser knows it. Works after signing out too. */
    public function remove(Request $request): Response
    {
        $this->push->remove($request->input('endpoint'));

        return Response::json(['ok' => true]);
    }
}
