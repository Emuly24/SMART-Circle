<?php

declare(strict_types=1);

namespace SmartCircle\Application\Partners;

use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Data\Repositories\AuditLogRepository;
use SmartCircle\Data\Repositories\GuestRepository;
use SmartCircle\Data\Repositories\TopicRepository;

/**
 * Guest Teacher: the tutor lets a partner teacher record lessons on the board, in the subjects they teach.
 * Their lessons stay drafts that only they (and the tutor) see; "publish" asks the tutor, who publishes.
 * Students see "Guest tutor: name, school" on the lesson.
 *
 * With the feature partner_guest_presenter the tutor can invite a teacher to present one requested lesson. Recording
 * then starts with GuestPresenterAgreement, ends by itself on the chosen day, and can be stopped earlier.
 */
final class GuestTeacherService
{
    public function __construct(
        private readonly GuestRepository $guests,
        private readonly NotificationService $notifications,
        private readonly bool $invitations = true,
        private readonly ?TopicRepository $topics = null,
        private readonly ?AuditLogRepository $audit = null,
    ) {
    }

    /** @return list<string>|null the subjects a guest teacher may record in; null when not a guest teacher */
    public function scope(int $userId): ?array
    {
        return $this->guests->guest($userId)['subjects'] ?? null;
    }

    /** @param int $days how long they may record; 0 = until the tutor stops it */
    public function setGuest(int $partnerId, bool $on, int $tutorId, int $days = 0): void
    {
        $until = $on && $this->invitations && $days > 0 ? date('Y-m-d', strtotime('+' . min(366, $days) . ' days')) : null;
        $this->guests->setGuest($partnerId, $on, $until);
        if (!$on) {
            $this->guests->revokeAll($partnerId);
        }
        $this->audit?->record($tutorId, 'guest_teacher', 'Partner ' . $partnerId . ($on ? ' may record' . ($until !== null ? ' until ' . $until : '') : ' may no longer record'));
        if ($on) {
            $this->notifications->notify([$partnerId], 'guest', 'You can now record lessons as a guest teacher',
                'Open "Record a lesson" from your dashboard. When a lesson is ready, send it to the tutor, who publishes it with your name on it.', '/dashboard');
        }
    }

    /** Must this guest still agree to GuestPresenterAgreement before recording? */
    public function needsAgreement(int $userId): bool
    {
        return $this->invitations && ($this->guests->access($userId)['guest_agreement'] ?? null) !== GuestPresenterAgreement::VERSION;
    }

    /** @return string error ('' when agreed) */
    public function agree(int $userId, bool $ticked, string $ip): string
    {
        if (!$ticked) {
            return 'Tick the box to agree, or go back to your dashboard. Both are fine.';
        }
        $this->guests->agree($userId, GuestPresenterAgreement::VERSION);
        $this->audit?->record($userId, 'guest_agreement', 'Version ' . GuestPresenterAgreement::VERSION, $ip);

        return '';
    }

    /* ---------- Invitations to present a lesson ---------- */

    /**
     * @param list<string> $subjects what the teacher teaches
     * @return string error ('' when invited)
     */
    public function invite(int $partnerId, array $subjects, int $topicId, string $untilDay, string $note, int $tutorId): string
    {
        $topic = $this->topics?->find($topicId);
        if ($topic === null || !(bool) $topic['is_active'] || !in_array($topic['subject'], $subjects, true)) {
            return 'Choose a topic in a subject this teacher teaches.';
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $untilDay);
        if ($d === false || $d->format('Y-m-d') !== $untilDay || $untilDay < date('Y-m-d') || $untilDay > date('Y-m-d', strtotime('+366 days'))) {
            return 'Choose the last day to record: today or later, within a year.';
        }
        foreach ($this->guests->invitations($partnerId) as $i) {
            if ((int) $i['topic_id'] === $topicId && in_array(self::stateOf($i), ['invited', 'accepted'], true)) {
                return 'They are already invited for this topic.';
            }
        }
        $note = trim($note);
        $this->guests->invite($partnerId, $topicId, $note === '' ? null : mb_substr($note, 0, 500), $untilDay, $tutorId);
        $this->audit?->record($tutorId, 'guest_invite', 'Partner ' . $partnerId . ', topic ' . $topicId . ', until ' . $untilDay);
        $this->notifications->notify([$partnerId], 'guest', 'Would you present a lesson? ' . $topic['title'],
            ($note === '' ? '' : $note . ' ') . 'Answer by ' . date('j F Y', (int) strtotime($untilDay)) . '.', '/dashboard#guest');

        return '';
    }

    /** invited | accepted | declined | revoked | over (its last day has passed). Pure. @param array<string, mixed> $i */
    public static function stateOf(array $i, ?string $today = null): string
    {
        return in_array($i['status'], ['invited', 'accepted'], true) && (string) $i['until_day'] < ($today ?? date('Y-m-d')) ? 'over' : (string) $i['status'];
    }

    /** @return list<array<string, mixed>> with state, newest first */
    public function invitations(int $partnerId): array
    {
        return array_map(static fn (array $i): array => $i + ['state' => self::stateOf($i)], $this->guests->invitations($partnerId));
    }

    /** The teacher answers. @return string error ('' when kept) */
    public function answer(int $id, int $partnerId, string $name, bool $accept, string $reply): string
    {
        $i = $this->guests->invitation($id);
        if ($i === null || (int) $i['user_id'] !== $partnerId || self::stateOf($i) !== 'invited') {
            return 'This invitation is no longer open.';
        }
        $reply = trim($reply) === '' ? null : mb_substr(trim($reply), 0, 500);
        $this->guests->answer($id, $accept ? 'accepted' : 'declined', $reply);
        if ($accept) {
            $now = $this->guests->access($partnerId);
            $running = (int) ($now['guest_teacher'] ?? 0) === 1;
            // Never shorten access that runs already: no end stays no end, and the later day wins.
            if (!$running || $now['guest_until'] !== null) {
                $this->guests->setGuest($partnerId, true, $running ? max(substr((string) $now['guest_until'], 0, 10), (string) $i['until_day']) : (string) $i['until_day']);
            }
        }
        $this->audit?->record($partnerId, 'guest_answer', 'Invitation ' . $id . ($accept ? ' accepted' : ' declined'));
        $this->notifications->notifyTutors('guest', $name . ($accept ? ' will present: ' : ' cannot present: ') . $i['title'], $reply, '/studio/partners/' . $partnerId . '#roles');

        return '';
    }

    /** The tutor takes back an invitation; when nothing else is open, recording stops too. */
    public function revoke(int $id, int $partnerId, int $tutorId): void
    {
        $i = $this->guests->invitation($id);
        if ($i === null || (int) $i['user_id'] !== $partnerId || !in_array(self::stateOf($i), ['invited', 'accepted'], true)) {
            return;
        }
        $this->guests->answer($id, 'revoked', null);
        $this->audit?->record($tutorId, 'guest_revoke', 'Invitation ' . $id . ', partner ' . $partnerId);
        $open = array_filter($this->invitations($partnerId), static fn (array $x): bool => $x['state'] === 'accepted');
        $now = $this->guests->access($partnerId);
        if ($i['status'] === 'accepted' && $open === [] && ($now['guest_until'] ?? null) !== null) {
            $this->guests->setGuest($partnerId, false);
        }
        $this->notifications->notify([$partnerId], 'guest', 'The invitation to present was taken back: ' . $i['title'], 'Thank you for being willing to help.', '/dashboard');
    }

    public function submit(int $lessonId, string $guestName, string $title): void
    {
        $this->guests->submit($lessonId);
        $this->notifications->notifyTutors('guest', 'Guest lesson ready to publish: ' . $title, 'Recorded by ' . $guestName . '.', '/studio/lessons/' . $lessonId);
    }

    /** After the tutor publishes a lesson: thank the guest teacher who recorded it. */
    public function published(int $lessonId, string $title): void
    {
        $guest = $this->guests->creatorOf($lessonId);
        if ($guest !== null) {
            $this->notifications->notify([$guest], 'guest', 'Your lesson is published: ' . $title, 'Students now see it with your name. Thank you for teaching!', '/studio/lessons/' . $lessonId);
        }
    }

    /** @return array{name: string, school: ?string}|null */
    public function credit(int $lessonId): ?array
    {
        return $this->guests->credit($lessonId);
    }

    /** @return array<int, array{name: string, submitted_at: ?string}> */
    public function guestLessons(): array
    {
        return $this->guests->guestLessons();
    }
}
