<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notifications;

use SmartCircle\Data\Repositories\PushRepository;
use SmartCircle\Support\WebPush;

/**
 * Tells people on their phone or computer that there is something new, also while the site is closed.
 * Phones are shared, so a message holds only the title of the newest notification and the page to open, never the text.
 */
final class PushService
{
    /** @var \Closure(string, array<string, string>, string): int answers with the HTTP status; 0 = not reached */
    private readonly \Closure $post;

    public function __construct(
        private readonly PushRepository $browsers,
        private readonly bool $on,
        private readonly string $publicKey,
        #[\SensitiveParameter] private readonly string $privateKey,
        private readonly string $contact,
        ?\Closure $post = null,
    ) {
        $this->post = $post ?? self::curl(...);
    }

    /** The key for browsers; '' while this is switched off or has no keys. */
    public function key(): string
    {
        return $this->on && $this->privateKey !== '' && function_exists('openssl_pkey_derive') ? $this->publicKey : '';
    }

    public function add(int $userId, string $endpoint, string $publicKey, string $authSecret): bool
    {
        if ($this->key() === '' || !WebPush::knownService($endpoint) || strlen(WebPush::decode($publicKey)) !== 65 || strlen(WebPush::decode($authSecret)) !== 16) {
            return false;
        }
        $this->browsers->save($userId, $endpoint, $publicKey, $authSecret);

        return true;
    }

    public function remove(string $endpoint): void
    {
        $this->browsers->removeEndpoint($endpoint);
    }

    /** Sends what is new, for a few seconds at most; the rest goes next time. Returns how many browsers were told. */
    public function run(int $limit = 20, float $seconds = 6.0): int
    {
        if ($this->key() === '') {
            return 0;
        }
        $told = 0;
        $end = microtime(true) + $seconds;
        foreach ($this->browsers->due($limit) as $b) {
            if (microtime(true) > $end) {
                break;
            }
            $more = (int) $b['n'] - 1;
            $text = (string) json_encode(['title' => $b['title'] . ($more > 0 ? " (and $more more)" : ''), 'link' => $b['link'] ?: '/notifications'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $status = ($this->post)((string) $b['endpoint'], [
                'Authorization' => WebPush::authorization((string) $b['endpoint'], $this->publicKey, $this->privateKey, $this->contact),
                'Content-Encoding' => 'aes128gcm',
                'Content-Type' => 'application/octet-stream',
                'TTL' => '86400',
            ], WebPush::encrypt($text, (string) $b['public_key'], (string) $b['auth_secret']));
            if ($status === 404 || $status === 410) {
                $this->browsers->remove((int) $b['id']); // this browser does not want them any more
            } elseif ($status === 0 || $status === 429 || $status >= 500) {
                continue; // later
            } else {
                // Also after a refusal: the same message would be refused again.
                $this->browsers->sent((int) $b['id'], (int) $b['newest']);
                $told += $status < 300 ? 1 : 0;
            }
        }

        return $told;
    }

    /** @param array<string, string> $headers */
    private static function curl(string $url, array $headers, string $body): int
    {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 5,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_HTTPHEADER => array_map(static fn (string $k, string $v): string => "$k: $v", array_keys($headers), $headers)]);
        curl_exec($c);

        return (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
    }
}
