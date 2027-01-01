<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Api;

use SmartCircle\Presentation\Http\Request;

/** The JSON that was sent, read safely: a missing or wrong kind of value becomes an empty one. */
final class Body
{
    /** @var array<string, mixed> */
    private array $data;

    public function __construct(Request $request)
    {
        $raw = trim($request->body());
        $this->data = $request->json();
        if ($raw !== '' && json_decode($raw, true) === null) {
            throw new ApiException(400, 'not_json', 'Send JSON.');
        }
    }

    public function text(string $key): string
    {
        $v = $this->data[$key] ?? '';

        return is_scalar($v) && !is_bool($v) ? (string) $v : '';
    }

    public function int(string $key): int
    {
        return is_numeric($this->data[$key] ?? null) ? (int) $this->data[$key] : 0;
    }

    public function bool(string $key): ?bool
    {
        return is_bool($this->data[$key] ?? null) ? $this->data[$key] : null;
    }

    /** @return array<array-key, mixed> */
    public function object(string $key): array
    {
        return is_array($this->data[$key] ?? null) ? $this->data[$key] : [];
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->data;
    }
}
