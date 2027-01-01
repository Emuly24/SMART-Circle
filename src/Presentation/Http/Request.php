<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Http;

final class Request
{
    /** @var array<string, string> route parameters, filled by the router */
    private array $params = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $post
     * @param array<string, mixed> $server
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query = [],
        private readonly array $post = [],
        private readonly array $server = [],
        private ?string $rawBody = null,
        private readonly array $files = [],
        private readonly array $cookies = [],
    ) {
    }

    /** A cookie sent by the browser ('' when absent). */
    public function cookie(string $name): string
    {
        $v = $this->cookies[$name] ?? '';

        return is_string($v) ? $v : '';
    }

    /** A file sent with a multipart form, or null if none was chosen. */
    public function file(string $key): ?\SmartCircle\Support\UploadedFile
    {
        $file = $this->files[$key] ?? null;

        return is_array($file) ? \SmartCircle\Support\UploadedFile::fromArray($file) : null;
    }

    /** @return list<string> all values of a checkbox group such as subjects[] */
    public function inputList(string $key): array
    {
        $value = $this->post[$key] ?? [];

        return is_array($value) ? array_values(array_map('strval', array_filter($value, 'is_scalar'))) : [];
    }

    /** @return array<string, mixed> all posted fields */
    public function allInput(): array
    {
        return $this->post;
    }

    /** Raw request body (uploads send file pieces this way). */
    public function body(): string
    {
        return $this->rawBody ??= (string) file_get_contents('php://input');
    }

    /** @return array<string, mixed> the body decoded as JSON (empty array if not JSON) */
    public function json(): array
    {
        $data = json_decode($this->body(), true);

        return is_array($data) ? $data : [];
    }

    public static function fromGlobals(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        // Requests rewritten from the root .htaccess may arrive as /public/...
        if ($path === '/public' || str_starts_with($path, '/public/')) {
            $path = substr($path, strlen('/public')) ?: '/';
        }
        $path = '/' . trim($path, '/');

        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $path,
            $_GET,
            $_POST,
            $_SERVER,
            null,
            $_FILES,
            $_COOKIE,
        );
    }

    public function query(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }

    /** The whole query string as sent ('' when there is none). */
    public function queryString(): string
    {
        return (string) parse_url((string) ($this->server['REQUEST_URI'] ?? ''), PHP_URL_QUERY);
    }

    public function input(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '');
    }

    public function header(string $name): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

        return (string) ($this->server[$key] ?? '');
    }

    /**
     * The access token of an app. Some servers keep "Authorization" from PHP or rename it, so the same value is also
     * taken from X-Access-Token.
     */
    public function bearer(): string
    {
        foreach (['HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION', 'REDIRECT_REDIRECT_HTTP_AUTHORIZATION'] as $k) {
            if (preg_match('/^Bearer\s+(\S+)$/i', (string) ($this->server[$k] ?? ''), $m) === 1) {
                return $m[1];
            }
        }

        return trim($this->header('X-Access-Token'));
    }

    public function isHttps(): bool
    {
        $https = (string) ($this->server['HTTPS'] ?? '');

        return ($https !== '' && strtolower($https) !== 'off')
            || strtolower($this->header('X-Forwarded-Proto')) === 'https';
    }

    /** @param array<string, string> $params */
    public function withParams(array $params): self
    {
        $clone = clone $this;
        $clone->params = $params;

        return $clone;
    }

    public function param(string $key): string
    {
        return $this->params[$key] ?? '';
    }
}
