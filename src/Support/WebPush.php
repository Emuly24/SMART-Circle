<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/**
 * Messages to a browser that is not on the site, as the standards say: the text is encrypted for that browser alone (RFC 8291,
 * aes128gcm), and the site signs who it is (VAPID, RFC 8292). Needs only PHP's openssl. Pure: nothing is sent here.
 */
final class WebPush
{
    /** What comes before the 65 bytes of a P-256 public key in the SPKI form that openssl reads. */
    private const SPKI = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    /** The push services of Chrome, Edge, Firefox and Safari. Nothing is ever sent to another address. */
    public static function knownService(string $endpoint): bool
    {
        $u = parse_url($endpoint);

        return is_array($u) && ($u['scheme'] ?? '') === 'https' && !isset($u['user']) && !isset($u['port']) && strlen($endpoint) <= 500
            && preg_match('/^(fcm\.googleapis\.com|updates\.push\.services\.mozilla\.com|[a-z0-9-]+\.push\.apple\.com|([a-z0-9-]+\.)+notify\.windows\.com)$/', (string) ($u['host'] ?? '')) === 1;
    }

    /** @return array{public: string, private: string} a new pair for secrets.php, base64url */
    public static function newKeys(): array
    {
        $d = self::details(self::newKey());

        return ['public' => self::encode($d['point']), 'private' => self::encode($d['d'])];
    }

    /** The body of the request. $salt and $own are only given by tests. */
    public static function encrypt(string $text, string $browserKey, string $authSecret, ?string $salt = null, ?\OpenSSLAsymmetricKey $own = null): string
    {
        $theirs = self::decode($browserKey);
        $auth = self::decode($authSecret);
        $peer = strlen($theirs) === 65 && $theirs[0] === "\x04" && strlen($auth) === 16 ? openssl_pkey_get_public(self::pem('PUBLIC KEY', hex2bin(self::SPKI) . $theirs)) : false;
        if ($peer === false) {
            throw new \InvalidArgumentException('Not the keys of a browser');
        }
        $own ??= self::newKey();
        $point = self::details($own)['point'];
        $salt ??= random_bytes(16);
        $shared = openssl_pkey_derive($peer, $own, 32);
        if ($shared === false) {
            throw new \RuntimeException('Could not agree on a key');
        }
        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $theirs . $point, $auth);
        $key = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $sealed = openssl_encrypt($text . "\x02", 'aes-128-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);

        return $salt . pack('N', 4096) . chr(65) . $point . $sealed . $tag;
    }

    /** The Authorization header: who sends this, for 12 hours, and only to this service. */
    public static function authorization(string $endpoint, string $publicKey, #[\SensitiveParameter] string $privateKey, string $contact, ?int $now = null): string
    {
        $claims = ['aud' => 'https://' . parse_url($endpoint, PHP_URL_HOST), 'exp' => ($now ?? time()) + 43200, 'sub' => $contact];
        $body = self::encode('{"typ":"JWT","alg":"ES256"}') . '.' . self::encode((string) json_encode($claims, JSON_UNESCAPED_SLASHES));
        // SEC1: version 1, the 32 secret bytes, the curve, the public point.
        $pem = self::pem('EC PRIVATE KEY', hex2bin('30770201010420') . self::decode($privateKey) . hex2bin('a00a06082a8648ce3d030107a14403420004') . substr(self::decode($publicKey), 1));
        $key = openssl_pkey_get_private($pem);
        if ($key === false || !openssl_sign($body, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('push.private_key in secrets.php is not valid');
        }

        return 'vapid t=' . $body . '.' . self::encode(self::rawSignature($der)) . ', k=' . $publicKey;
    }

    /** openssl answers in DER; the standard wants the two numbers, 32 bytes each. */
    private static function rawSignature(string $der): string
    {
        $r = substr($der, 4, ord($der[3]));
        $s = substr($der, 6 + strlen($r), ord($der[5 + strlen($r)]));

        return str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT) . str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    }

    private static function newKey(): \OpenSSLAsymmetricKey
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($key === false) {
            throw new \RuntimeException('openssl cannot make keys here');
        }

        return $key;
    }

    /** @return array{point: string, d: string} */
    private static function details(\OpenSSLAsymmetricKey $key): array
    {
        $ec = openssl_pkey_get_details($key)['ec'] ?? throw new \RuntimeException('Not a P-256 key');
        $pad = static fn (string $n): string => str_pad($n, 32, "\0", STR_PAD_LEFT);

        return ['point' => "\x04" . $pad($ec['x']) . $pad($ec['y']), 'd' => $pad($ec['d'] ?? '')];
    }

    private static function pem(string $what, string $der): string
    {
        return "-----BEGIN $what-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END $what-----\n";
    }

    public static function encode(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    public static function decode(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/'), true);
    }
}
