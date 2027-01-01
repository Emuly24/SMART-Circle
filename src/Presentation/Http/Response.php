<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Http;

final class Response
{
    /** @var (\Closure(): void)|null writes the body itself (large files) */
    private ?\Closure $stream = null;

    /** @var array<string, array{value: string, minutes: int, secure: bool}> */
    private array $cookies = [];

    /** @param array<string, string> $headers */
    public function __construct(
        public readonly string $body = '',
        public readonly int $status = 200,
        private array $headers = [],
    ) {
    }

    /**
     * Stream files one after another without loading them into memory.
     * @param list<string> $paths
     */
    public static function files(array $paths, string $contentType, int $totalBytes, string $downloadName = ''): self
    {
        $response = new self('', 200, [
            'Content-Type' => $contentType,
            'Content-Length' => (string) $totalBytes,
            'Cache-Control' => 'private, max-age=86400',
        ]);
        if ($downloadName !== '') {
            $response->headers['Content-Disposition'] = 'attachment; filename="' . str_replace('"', '', $downloadName) . '"';
        }
        $response->stream = static function () use ($paths): void {
            foreach ($paths as $path) {
                readfile($path);
            }
        };

        return $response;
    }

    /**
     * A stretch of bytes out of files that follow one another (answers "Range" requests).
     * @param list<string> $paths
     */
    public static function range(array $paths, string $contentType, int $total, int $from, int $to): self
    {
        $response = new self('', 206, [
            'Content-Type' => $contentType,
            'Content-Length' => (string) ($to - $from + 1),
            'Content-Range' => "bytes $from-$to/$total",
            'Accept-Ranges' => 'bytes',
        ]);
        $response->stream = static function () use ($paths, $from, $to): void {
            $at = 0;
            foreach ($paths as $path) {
                $size = (int) filesize($path);
                $start = max(0, $from - $at);
                $left = min($size, $to - $at + 1) - $start;
                $at += $size;
                if ($left <= 0) {
                    continue;
                }
                $f = fopen($path, 'rb');
                if ($f === false) {
                    return;
                }
                fseek($f, $start);
                while ($left > 0 && ($piece = fread($f, max(1, min(65536, $left)))) !== false && $piece !== '') {
                    echo $piece;
                    $left -= strlen($piece);
                }
                fclose($f);
            }
        };

        return $response;
    }

    /** @param \Closure(): void $write writes the body itself, piece by piece */
    public static function stream(\Closure $write, string $contentType): self
    {
        $response = new self('', 200, ['Content-Type' => $contentType, 'Cache-Control' => 'no-cache']);
        $response->stream = $write;

        return $response;
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    /** @param array<mixed> $data */
    public static function json(array $data, int $status = 200): self
    {
        return new self(
            (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    public static function redirect(string $location, int $status = 303): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    /** The same headers without the page: the browser has it already. */
    public function notModified(): self
    {
        $clone = new self('', 304, $this->headers);
        $clone->cookies = $this->cookies;

        return $clone;
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    /** A first-party cookie (HttpOnly, SameSite=Lax; negative minutes remove it), sent with setcookie so the session cookie is kept. */
    public function withCookie(string $name, string $value, int $minutes, bool $secure): self
    {
        $clone = clone $this;
        $clone->cookies[$name] = ['value' => $value, 'minutes' => $minutes, 'secure' => $secure];

        return $clone;
    }

    public function header(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            header_remove('X-Powered-By'); // never advertise the PHP version
            http_response_code($this->status);
            if (str_starts_with($this->headers['Cache-Control'] ?? '', 'public') && $this->cookies === []) {
                // Shared caches may keep this: it carries nobody's session, and PHP's own "do not cache" headers go.
                header_remove('Set-Cookie');
                header_remove('Pragma');
                header_remove('Expires');
            }
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
            foreach ($this->cookies as $name => $c) {
                setcookie($name, $c['value'], ['expires' => time() + $c['minutes'] * 60, 'path' => '/', 'secure' => $c['secure'], 'httponly' => true, 'samesite' => 'Lax']);
            }
        }
        if ($this->stream !== null) {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            ($this->stream)();
            return;
        }
        echo $this->body;
    }
}
