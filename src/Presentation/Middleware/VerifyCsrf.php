<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Middleware;

use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\Csrf;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;
use SmartCircle\Presentation\Http\ReturnTo;

/** Rejects any POST without the session's form token. */
final class VerifyCsrf implements Middleware
{
    /** Forms that anyone may use: an expired one is not a reason to ask for a login. */
    private const PUBLIC_FORMS = '#^/(apply|welcome|g|install|verify)(/|$)#';

    /** Of those, the ones whose controller shows the form again with what was typed (Context::isFormExpired). */
    private const KEEPS_ANSWERS = '#^/(apply|apply/status|welcome|g/[a-f0-9]{24})$#';

    public function __construct(
        private readonly Csrf $csrf,
        private readonly Context $context,
        private readonly ReturnTo $returnTo,
    ) {
    }

    public function handle(Request $request, callable $next): Response
    {
        if ($request->isPost()) {
            $token = $request->input(Csrf::FIELD);
            if ($token === '') {
                $token = $request->header('X-CSRF-Token');
            }
            if (!$this->csrf->isValid($token)) {
                // A login page left open too long: show it again, ready to use.
                if ($request->path === '/login' && ReturnTo::isFromHere($request)) {
                    return $this->returnTo->login($request, 'The page had been open for a long time. Please log in again.');
                }
                // The session ran out while a member's page was open: log in, then back to that page. Nothing is saved.
                if ($this->context->isGuest() && $request->header('X-CSRF-Token') === '' && ReturnTo::pageOf($request) !== null
                    && preg_match(self::PUBLIC_FORMS, $request->path) !== 1) {
                    return $this->returnTo->login($request, 'You were signed out after a long time without activity. Log in to go back to your page; what you last sent was not saved, so please send it again.');
                }
                if (preg_match(self::KEEPS_ANSWERS, $request->path) === 1 && ReturnTo::isFromHere($request)) {
                    $this->context->setFormExpired();

                    return $next($request);
                }
                // 403, not the non-standard 419: Apache turns unknown status codes into 500 errors.
                throw new HttpException(403, HttpException::FORM_EXPIRED);
            }
        }

        return $next($request);
    }
}
