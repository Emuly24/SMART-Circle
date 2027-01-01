<?php

declare(strict_types=1);

namespace SmartCircle\Application\Jobs;

use SmartCircle\Application\Actions\TutorActionNotifier;
use SmartCircle\Application\Mail\MailService;
use SmartCircle\Application\Notifications\PushService;
use SmartCircle\Application\Students\DigestService;
use SmartCircle\Application\Students\SeatCheckService;
use SmartCircle\Data\Repositories\MailRepository;
use SmartCircle\Data\Repositories\VisitRepository;

/**
 * Scheduled work without cron: after a page has been sent, whichever job is due runs once
 * (one request wins the claim). The digest goes out on Mondays; seat checks once a day; email every few minutes.
 */
final class JobRunner
{
    public function __construct(
        private readonly MailRepository $jobs,
        private readonly SeatCheckService $seats,
        private readonly DigestService $digest,
        private readonly MailService $mail,
        private readonly ?TutorActionNotifier $actions = null,
        private readonly ?PushService $push = null,
        private readonly ?VisitRepository $visits = null,
    ) {
    }

    /** $somethingNew: this request may have made urgent work, so the tutor's queue is looked at now. */
    public function runDue(?int $now = null, bool $somethingNew = false): void
    {
        $now ??= time();
        if (date('N', $now) === '1' && (int) date('G', $now) >= 6 && $this->jobs->claimJob('digest')) {
            $r = $this->digest->send();
            $this->jobs->jobResult('digest', 'Sent to ' . $r['students'] . ' students and the tutor');
        }
        if ($this->jobs->claimJob('seat_checks')) {
            $n = $this->seats->autoNudge($now);
            $this->jobs->jobResult('seat_checks', 'Nudged ' . $n . ' quiet student' . ($n === 1 ? '' : 's'));
        }
        if ($this->actions !== null && ($this->jobs->claimJob('actions') || $somethingNew)) {
            $n = $this->actions->run();
            if ($n > 0) {
                $this->jobs->jobResult('actions', 'Emailed ' . $n . ' waiting item' . ($n === 1 ? '' : 's'));
            }
        }
        if ($this->visits !== null && $this->jobs->claimJob('visit_days')) {
            $this->jobs->jobResult('visit_days', 'Added up ' . $this->visits->addUpDays() . ' days');
        }
        $this->mail->runIfDue();
        if ($this->push !== null && $this->push->key() !== '' && ($this->jobs->claimJob('push') || $somethingNew)) {
            $n = $this->push->run();
            if ($n > 0) {
                $this->jobs->jobResult('push', 'Told ' . $n . ' device' . ($n === 1 ? '' : 's'));
            }
        }
    }

    /** From bin/jobs.php, the server's own timer. */
    public function runFromTimer(): void
    {
        $this->jobs->touchJob('worker');
        $this->runDue();
    }

    /** Does the server's own timer do the work? When it has been silent for 10 minutes, visits start it again. */
    public function timerRuns(): bool
    {
        return $this->jobs->ranWithin('worker', 10);
    }

    /** @return array<string, mixed>|null */
    public function job(string $name): ?array
    {
        return $this->jobs->job($name);
    }

    /** "Send the digest now" from the admin page. */
    public function digestNow(): int
    {
        $r = $this->digest->send();
        $this->jobs->touchJob('digest');
        $this->jobs->jobResult('digest', 'Sent to ' . $r['students'] . ' students and the tutor (by hand)');

        return $r['students'];
    }
}
