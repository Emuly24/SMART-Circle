<?php

declare(strict_types=1);

namespace SmartCircle\Application\Board;

use Closure;

/**
 * Fetches a picture from an address the teacher typed, for the lesson board. Only public http(s) sites are reached:
 * the name is looked up first, every address must be a public one, and the request goes to exactly that address, so
 * a link can never be used to look at the hosting's own network. Redirects are not followed.
 */
final class RemotePicture
{
    public const MAX_BYTES = 5_000_000;
    private const TYPES = [IMAGETYPE_PNG => 'image/png', IMAGETYPE_JPEG => 'image/jpeg', IMAGETYPE_GIF => 'image/gif', IMAGETYPE_WEBP => 'image/webp'];
    private const SAVE_IT = 'Please open the picture in another tab, save it to this device, then choose it with “From this device”.';

    /**
     * @param Closure(string): list<string>|null $lookup host => its addresses
     * @param Closure(string, string, int, string): ?string|null $fetch (url, host, port, address) => bytes
     */
    public function __construct(private readonly ?Closure $lookup = null, private readonly ?Closure $fetch = null)
    {
    }

    /** @return array{picture?: string, error?: string} picture is a data: address */
    public function get(string $url): array
    {
        $url = trim($url);
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || strlen($url) > 2000 || preg_match('/[\s\x00-\x1f]/', $url) === 1) {
            return ['error' => 'Please type the full address of a picture, starting with https://'];
        }
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : ($this->lookup ?? self::addresses(...))($host);
        if ($addresses === [] || !in_array($port, [80, 443], true) || array_filter($addresses, static fn (string $a): bool => !self::isPublic($a)) !== []) {
            return ['error' => 'That address could not be opened from here. ' . self::SAVE_IT];
        }
        $bytes = ($this->fetch ?? self::download(...))($url, $host, $port, $addresses[0]);
        if ($bytes === null || $bytes === '') {
            return ['error' => 'That website does not let us fetch the picture. ' . self::SAVE_IT];
        }
        $info = strlen($bytes) <= self::MAX_BYTES ? @getimagesizefromstring($bytes) : false;
        $type = $info === false ? null : (self::TYPES[$info[2]] ?? null);
        if ($type === null || $info[0] * $info[1] > 40_000_000) {
            return ['error' => 'That address is not a picture we can use (PNG, JPEG, GIF or WebP, up to 5 MB). It may be a web page with the picture on it. ' . self::SAVE_IT];
        }

        return ['picture' => 'data:' . $type . ';base64,' . base64_encode($bytes)];
    }

    public static function isPublic(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
        if (str_contains($ip, ':')) {
            // IPv6 can carry an IPv4 address inside it, so only ordinary global addresses are used.
            $first = ord(inet_pton($ip)[0]);

            return $first >= 0x20 && $first <= 0x3f && !str_starts_with(strtolower($ip), '2002:') && !str_starts_with(strtolower($ip), '64:');
        }
        $n = ip2long($ip);

        return $n !== false && ($n >> 22) !== (ip2long('100.64.0.0') >> 22) && ($n >> 28) !== 0xE; // shared (carrier) and multicast ranges
    }

    /** @return list<string> */
    private static function addresses(string $host): array
    {
        return gethostbynamel($host) ?: [];
    }

    private static function download(string $url, string $host, int $port, string $address): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $bytes = '';
        $c = curl_init($url);
        curl_setopt_array($c, [
            CURLOPT_RESOLVE => ["$host:$port:$address"],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; picture fetch)',
            CURLOPT_HTTPHEADER => ['Accept: image/*'],
            CURLOPT_WRITEFUNCTION => static function ($c, string $data) use (&$bytes): int {
                $bytes .= $data;

                return strlen($bytes) > self::MAX_BYTES ? 0 : strlen($data); // 0 stops the download
            },
        ]);
        $ok = curl_exec($c);

        return $ok !== false && curl_getinfo($c, CURLINFO_RESPONSE_CODE) === 200 ? $bytes : null;
    }
}
