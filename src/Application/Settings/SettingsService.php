<?php

declare(strict_types=1);

namespace SmartCircle\Application\Settings;

use SmartCircle\Data\Repositories\SettingsRepository;
use SmartCircle\Support\PhoneNumber;

/** Programme settings the admin can change: the tutor's WhatsApp number and the WhatsApp community link. */
final class SettingsService
{
    public function __construct(private readonly SettingsRepository $settings)
    {
    }

    public function tutorWhatsapp(): ?string
    {
        $v = $this->settings->get('tutor_whatsapp');

        return $v !== null && $v !== '' ? $v : null;
    }

    public function community(): ?string
    {
        $v = $this->settings->get('whatsapp_community');

        return $v !== null && $v !== '' ? $v : null;
    }

    /** The Cloudflare share Worker's address (link previews on WhatsApp, Facebook ...), or null. */
    public function shareUrl(): ?string
    {
        $v = $this->settings->get('share_url');

        return $v !== null && $v !== '' ? $v : null;
    }

    /** The Najwa Zebian quotation for the philosophy page, exactly as the tutor typed it, or null (the page then shows none). */
    public function philosophyQuote(): ?string
    {
        $v = $this->settings->get('philosophy_quote');

        return $v !== null && $v !== '' ? $v : null;
    }

    /** Who looks after the alumni; "Maria" until the coordinator is chosen. */
    public function coordinator(): string
    {
        $v = trim((string) $this->settings->get('alumni_coordinator'));

        return $v !== '' ? $v : 'Maria';
    }

    /** Their team account, if they have one. */
    public function coordinatorId(): ?int
    {
        $v = (int) $this->settings->get('alumni_coordinator_id');

        return $v > 0 ? $v : null;
    }

    public function saveCoordinator(string $name, ?int $userId): void
    {
        $this->settings->set('alumni_coordinator', mb_substr(trim((string) preg_replace('/\s+/u', ' ', $name)), 0, 80));
        $this->settings->set('alumni_coordinator_id', (string) ($userId ?? ''));
    }

    /** A wa.me link to the tutor, optionally with a message. */
    public function tutorWhatsappLink(string $text = ''): ?string
    {
        $n = $this->tutorWhatsapp();

        return $n === null ? null : 'https://wa.me/' . ltrim($n, '+') . ($text !== '' ? '?text=' . rawurlencode($text) : '');
    }

    /**
     * Validates settings. Pure.
     * @param array<string, string> $in
     * @return array{errors: array<string, string>, clean: array<string, string>}
     */
    public static function validate(array $in): array
    {
        $errors = [];
        $phone = trim($in['tutor_whatsapp'] ?? '');
        $clean = ['tutor_whatsapp' => '', 'whatsapp_community' => '', 'share_url' => '', 'philosophy_quote' => ''];
        if ($phone !== '') {
            $n = PhoneNumber::normalize($phone);
            if ($n === null) {
                $errors['tutor_whatsapp'] = 'Use a Malawian number like 0881 193 707.';
            } else {
                $clean['tutor_whatsapp'] = $n;
            }
        }
        $url = trim($in['whatsapp_community'] ?? '');
        if ($url !== '') {
            if (!preg_match('#^https://(chat\.whatsapp\.com|whatsapp\.com/channel)/[A-Za-z0-9_-]+$#', $url)) {
                $errors['whatsapp_community'] = 'Paste the invite link WhatsApp gives you (it starts with https://chat.whatsapp.com/).';
            } else {
                $clean['whatsapp_community'] = $url;
            }
        }

        $share = rtrim(trim($in['share_url'] ?? ''), '/');
        if ($share !== '') {
            $host = strtolower((string) parse_url($share, PHP_URL_HOST));
            if (!preg_match('#^https://[a-z0-9.-]+$#i', $share) || $host === '' || !str_contains($host, '.')) {
                $errors['share_url'] = 'Paste only the Worker’s address, for example https://smart-circle.yourname.workers.dev';
            } elseif (isset($in['site_host']) && $host === strtolower((string) $in['site_host'])) {
                $errors['share_url'] = 'This must be the Worker’s address, not the site’s own address.';
            } else {
                $clean['share_url'] = $share;
            }
        }

        $quote = trim(str_replace("\r\n", "\n", $in['philosophy_quote'] ?? ''));
        if (mb_strlen($quote) > 3000) {
            $errors['philosophy_quote'] = 'Keep it to one passage (up to 3000 characters): the book belongs to its author.';
        } else {
            $clean['philosophy_quote'] = $quote;
        }

        return ['errors' => $errors, 'clean' => $clean];
    }

    /** @return array<string, string> errors */
    public function save(array $in): array
    {
        $v = self::validate($in);
        if ($v['errors'] === []) {
            foreach ($v['clean'] as $k => $val) {
                $this->settings->set($k, $val);
            }
        }

        return $v['errors'];
    }
}
