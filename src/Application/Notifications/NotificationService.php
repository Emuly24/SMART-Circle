<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notifications;

use SmartCircle\Application\Mail\MailService;
use SmartCircle\Data\Repositories\NotificationRepository;
use SmartCircle\Data\Repositories\UserRepository;

/** In-app notifications (the bell). No polling: the count is read on normal page loads. */
final class NotificationService
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly UserRepository $users,
        private readonly ?MailService $mail = null,
        /** The address that gets the emails about waiting work, and the kinds those emails cover (TutorActionNotifier). */
        private readonly string $actionEmail = '',
        /** @var list<string> */
        private readonly array $covered = [],
    ) {
    }

    /** @param list<int> $userIds */
    public function notify(array $userIds, string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        if ($userIds === []) {
            return;
        }
        $this->notifications->createMany(
            $userIds,
            $type,
            mb_substr($title, 0, 200),
            $body === null ? null : mb_substr($body, 0, 500),
            $link
        );
        // Also by email, to those who have an address and want it (queued; sent after the page).
        $this->mail?->notifyUsers($userIds, mb_substr($title, 0, 200), $body === null ? null : mb_substr($body, 0, 500), $link, in_array($type, $this->covered, true) ? $this->actionEmail : '');
        $this->told = $this->told || in_array($type, $this->covered, true);
    }

    private bool $told = false;

    /** Did this request make something that may be urgent for the tutor? */
    public function toldUrgent(): bool
    {
        return $this->told;
    }

    /** @return list<int> */
    public function tutorIds(): array
    {
        return $this->users->idsByRole('tutor');
    }

    public function notifyTutors(string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        $this->notify($this->users->idsByRole('tutor'), $type, $title, $body, $link);
    }

    public function unreadCount(int $userId): int
    {
        return $this->notifications->unreadCount($userId);
    }

    /** @return list<array<string, mixed>> */
    public function recent(int $userId): array
    {
        return $this->notifications->recent($userId);
    }

    /** @return list<array<string, mixed>> one page, newest first */
    public function page(int $userId, ?int $below, int $limit): array
    {
        return $this->notifications->page($userId, $below, $limit);
    }

    /** @return list<array<string, mixed>> what came after that one, oldest first */
    public function since(int $userId, int $after): array
    {
        return $this->notifications->since($userId, $after);
    }

    public function markAllRead(int $userId): void
    {
        $this->notifications->markAllRead($userId);
    }
}
