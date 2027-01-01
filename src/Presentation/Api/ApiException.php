<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Api;

use RuntimeException;
use SmartCircle\Presentation\Http\Response;

/** An answer that is not what was asked for: {"error": {"code", "message", "field"?}}. The code is for programs, the message for people. */
final class ApiException extends RuntimeException
{
    public function __construct(public readonly int $status, public readonly string $errorCode, string $message, public readonly ?string $field = null)
    {
        parent::__construct($message);
    }

    /** The first of a service's field errors. @param array<string, string> $errors */
    public static function invalid(array $errors): self
    {
        $field = (string) array_key_first($errors);

        return new self(422, 'invalid', (string) ($errors[$field] ?? 'Please check what you sent.'), $field === '' ? null : $field);
    }

    public static function gone(string $message = 'This was not found, or is not yours to see.'): self
    {
        return new self(404, 'not_found', $message);
    }

    public function response(): Response
    {
        return self::error($this->status, $this->errorCode, $this->getMessage(), $this->field);
    }

    public static function error(int $status, string $code, string $message, ?string $field = null): Response
    {
        return Response::json(['error' => ['code' => $code, 'message' => $message] + ($field === null ? [] : ['field' => $field])], $status)->withHeader('Cache-Control', 'no-store');
    }

    /** The same for an error that came from outside the API (a wrong address, a fault). */
    public static function forStatus(int $status, string $message): Response
    {
        $code = [400 => 'bad_request', 401 => 'sign_in', 403 => 'forbidden', 404 => 'not_found', 405 => 'method_not_allowed', 413 => 'too_large', 503 => 'updating'][$status] ?? 'server_error';

        return self::error($status, $code, $status === 404 ? 'There is nothing at this address.' : $message);
    }
}
