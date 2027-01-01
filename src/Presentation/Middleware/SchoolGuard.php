<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Middleware;

use SmartCircle\Presentation\Http\Context;
use SmartCircle\Presentation\Http\HttpException;
use SmartCircle\Presentation\Http\Request;
use SmartCircle\Presentation\Http\Response;

/**
 * School people (partner teachers, head teachers) work only inside their own school. They must belong to one, and an
 * item in the address ({class} ...) must belong to the same one; otherwise it does not exist for them. The admin passes.
 */
final class SchoolGuard implements Middleware
{
    /** @param (\Closure(int): ?int)|null $schoolOf the school an item belongs to */
    public function __construct(
        private readonly Context $context,
        private readonly ?\Closure $schoolOf = null,
        private readonly string $param = 'id',
    ) {
    }

    public function handle(Request $request, callable $next): Response
    {
        if ($this->context->isAdmin()) {
            return $next($request);
        }
        $school = $this->context->schoolId();
        if ($school === null) {
            throw new HttpException(403, 'Your account is not linked to a school yet. Please contact the tutor.');
        }
        if ($this->schoolOf !== null && ($this->schoolOf)((int) $request->param($this->param)) !== $school) {
            throw new HttpException(404);
        }

        return $next($request);
    }
}
