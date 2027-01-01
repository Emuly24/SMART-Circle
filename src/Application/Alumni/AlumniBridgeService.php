<?php

declare(strict_types=1);

namespace SmartCircle\Application\Alumni;

use SmartCircle\Application\Notifications\NotificationService;
use SmartCircle\Data\Repositories\AlumniBridgeRepository;
use SmartCircle\Data\Repositories\AuditLogRepository;

/**
 * Alumni Bridge, in two directions (docs/alumni.md):
 *  1. SMART Circle first helps its alumni with their own applications, step by step, until they have settled in.
 *  2. Only then do they help students: answer questions, write guidance, tell their story.
 * Until the tutor marks them as settled, an alumnus gives no advice in their own words; they can point to guidance
 * that was checked and pinned. Every decision is audited, and the tutor can hide or mute anything at once.
 */
final class AlumniBridgeService
{
    /** stage => [label, what it means] */
    public const STAGES = [
        'not_started' => ['Not started', 'Nothing is decided yet. That is fine: start with what you like.'],
        'preparing' => ['Preparing', 'Choosing, collecting papers and writing a first copy.'],
        'submitted' => ['Submitted', 'The application is in. Keep a copy and the date.'],
        'waiting' => ['Waiting', 'The answer is not here yet. Use the time to prepare.'],
        'admitted' => ['Admitted', 'You have a place. Now the money, the room and the papers.'],
        'settling_in' => ['Settling in', 'You are there, finding your feet.'],
        'settled' => ['Settled in', 'Enrolled and at home. You can now help those coming after you.'],
    ];
    /** step => [label, what to do] */
    public const STEPS = [
        'choosing' => ['Choose what and where', 'List what you enjoy, what you are good at, and the places that teach it.'],
        'documents' => ['Prepare your papers', 'Certificate, proof of who you are, photos and copies.'],
        'forms' => ['Get the application forms', 'For universities, colleges and technical colleges, from the institution itself.'],
        'nche' => ['Apply through NCHE', 'For public universities. Follow the newest announcement.'],
        'loans' => ['Ask the loans board', 'If you need a loan or grant. Follow the newest announcement.'],
        'story' => ['Tell your story', 'Clearly and honestly, in your own words.'],
        'dates' => ['Keep the closing dates', 'Write down each closing date as you find it in the announcement.'],
        'follow_up' => ['Follow up', 'Ask politely whether your application arrived, and when answers come.'],
    ];
    public const STEP_STATES = ['todo' => 'Not yet', 'doing' => 'Busy with it', 'done' => 'Done'];
    public const TOPICS = [
        'forms' => 'Application forms', 'nche' => 'NCHE and selection', 'loans' => 'Student loans and grants', 'documents' => 'Papers to prepare',
        'choosing' => 'Choosing a course', 'story' => 'Telling your story', 'life' => 'Life at college or university', 'other' => 'Something else',
    ];

    public function __construct(
        private readonly AlumniBridgeRepository $bridge,
        private readonly NotificationService $notifications,
        private readonly AuditLogRepository $audit,
        /** @var (\Closure(): ?int)|null the coordinator's team account; asked only when needed */
        private readonly ?\Closure $coordinatorId = null,
    ) {
    }

    /* ---------- Rules ---------- */

    /** May this alumnus advise in their own words? Pure. @param array<string, mixed>|null $p */
    public static function mayAdvise(?array $p): bool
    {
        return $p !== null && $p['stage'] === 'settled' && $p['settled_in_at'] !== null && $p['muted_at'] === null;
    }

    public function isAdvisor(int $userId): bool
    {
        return self::mayAdvise($this->bridge->person($userId));
    }

    /** The tutor, or the team tutor who coordinates the alumni. */
    public function isStaff(string $role, int $userId): bool
    {
        return $role === 'tutor' || ($role === 'team' && $userId === $this->coordinator());
    }

    private function coordinator(): ?int
    {
        return $this->coordinatorId === null ? null : ($this->coordinatorId)();
    }

    /** What someone may do here: words (own advice), guides (point to checked guidance), or nothing. */
    public function voice(string $role, int $userId): string
    {
        if ($this->isStaff($role, $userId) || $role === 'partner') {
            return 'words';
        }
        $p = $role === 'alumni' ? $this->bridge->person($userId) : null;

        return match (true) {
            $p === null || $p['muted_at'] !== null => '',
            self::mayAdvise($p) => 'words',
            default => 'guides',
        };
    }

    /* ---------- Direction 1: their own applications ---------- */

    /** @return array<string, mixed>|null the person with steps and story */
    public function journey(int $userId): ?array
    {
        $p = $this->bridge->person($userId);

        return $p === null ? null : ['person' => $p, 'steps' => $this->bridge->steps($userId), 'story' => $this->bridge->storyOf($userId), 'may_advise' => self::mayAdvise($p)];
    }

    /** The alumnus moves their own stage; "settled in" is confirmed by the tutor. @return string error ('' when saved) */
    public function setStage(int $userId, string $stage): string
    {
        $p = $this->bridge->person($userId);
        if ($p === null || !isset(self::STAGES[$stage]) || $stage === 'settled') {
            return 'Choose where you are now.';
        }
        if ($p['stage'] === 'settled') {
            return 'You are marked as settled in. Write to the tutor if that has changed.';
        }
        if ($p['stage'] !== $stage) {
            $this->bridge->setStage($userId, $stage);
            $this->audit->record($userId, 'alumni_stage', $p['stage'] . ' -> ' . $stage);
        }

        return '';
    }

    public function askSettled(int $userId): string
    {
        $p = $this->bridge->person($userId);
        if ($p === null || $p['stage'] === 'settled') {
            return 'You are marked as settled in already.';
        }
        if (!in_array($p['stage'], ['admitted', 'settling_in'], true)) {
            return 'First choose “Admitted” or “Settling in”.';
        }
        if ($p['settled_asked_at'] === null) {
            $this->bridge->askSettled($userId);
            $this->tellStaff('alumni_settled', $p['full_name'] . ' has settled in', 'Confirm it, and they can start to help students.', '/studio/alumni-bridge/' . $userId);
        }

        return '';
    }

    /**
     * Saves the steps. Only staff writes who helped.
     * @param array<string, mixed> $posted step => [status, notes, helped_by]
     */
    public function saveSteps(int $userId, array $posted, int $by, bool $staff): void
    {
        $now = $this->bridge->steps($userId);
        $text = static fn (mixed $v, int $max): ?string => is_string($v) && trim($v) !== '' ? mb_substr(trim($v), 0, $max) : null;
        $changed = [];
        foreach (array_keys(self::STEPS) as $key) {
            $in = is_array($posted[$key] ?? null) ? $posted[$key] : null;
            if ($in === null) {
                continue;
            }
            $status = isset(self::STEP_STATES[(string) ($in['status'] ?? '')]) ? (string) $in['status'] : 'todo';
            $was = $now[$key] ?? ['status' => 'todo', 'notes' => null, 'helped_by' => null];
            $new = ['status' => $status, 'notes' => $text($in['notes'] ?? null, 500), 'helped_by' => $staff ? $text($in['helped_by'] ?? null, 150) : $was['helped_by']];
            if ($new !== ['status' => $was['status'], 'notes' => $was['notes'], 'helped_by' => $was['helped_by']]) {
                $this->bridge->saveStep($userId, $key, $new['status'], $new['notes'], $new['helped_by'], $by);
                $changed[] = $key . ': ' . $was['status'] . ' -> ' . $status;
            }
        }
        if ($changed !== []) {
            $this->audit->record($by, 'alumni_steps', 'Alumnus ' . $userId . '; ' . implode(', ', $changed));
            if ($staff && $by !== $userId) {
                $this->notifications->notify([$userId], 'alumni_steps', 'Your application steps were updated', null, '/alumni#journey');
            }
        }
    }

    /**
     * Staff: stage, next step, settled in since, muted.
     * @param array<string, string> $in
     * @return string error ('' when saved)
     */
    public function savePerson(int $userId, array $in, int $by): string
    {
        $p = $this->bridge->person($userId);
        $stage = $in['stage'] ?? '';
        if ($p === null || !isset(self::STAGES[$stage])) {
            return 'Choose a stage.';
        }
        $since = null;
        if ($stage === 'settled') {
            $since = ($in['settled_in_at'] ?? '') !== '' ? $in['settled_in_at'] : date('Y-m-d');
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $since);
            if ($d === false || $d->format('Y-m-d') !== $since || $since > date('Y-m-d')) {
                return 'Choose the day they settled in, not in the future.';
            }
        }
        $next = trim($in['next_step'] ?? '');
        $muted = ($in['muted'] ?? '') === '1';
        $this->bridge->savePerson($userId, ['stage' => $stage, 'next_step' => $next === '' ? null : mb_substr($next, 0, 300), 'settled_in_at' => $since,
            'verified_by' => $stage === 'settled' ? ($p['verified_by'] !== null ? (int) $p['verified_by'] : $by) : null, 'muted' => $muted]);
        $this->audit->record($by, 'alumni_person', 'Alumnus ' . $userId . ': ' . $p['stage'] . ' -> ' . $stage . ($muted !== ($p['muted_at'] !== null) ? ($muted ? ', muted' : ', may write again') : ''));
        if ($stage === 'settled' && $p['stage'] !== 'settled') {
            $this->notifications->notify([$userId], 'alumni_settled', 'You have settled in. Well done!', 'Students can now ask you about applications. You can also tell your story.', '/alumni');
        } elseif ($next !== '' && $next !== (string) $p['next_step']) {
            $this->notifications->notify([$userId], 'alumni_steps', 'Your next step: ' . $next, null, '/alumni#journey');
        }

        return '';
    }

    /** @return list<array<string, mixed>> */
    public function people(): array
    {
        return $this->bridge->people();
    }

    /* ---------- Guidance ---------- */

    /** @return list<array<string, mixed>> */
    public function guides(bool $staffView): array
    {
        return $this->bridge->guides($staffView ? 'all' : 'members');
    }

    /** @return array<string, mixed>|null a guide this person may open; $reviewer: partner teachers also see those that wait */
    public function guide(int $id, bool $staff, bool $reviewer): ?array
    {
        $g = $this->bridge->guide($id);

        return $g !== null && ($staff || $g['status'] === 'published' || ($reviewer && $g['status'] === 'pending')) ? $g : null;
    }

    /** @return list<array<string, mixed>> guidance that waits for a check */
    public function pendingGuides(): array
    {
        return array_values(array_filter($this->bridge->guides('all'), static fn (array $g): bool => $g['status'] === 'pending'));
    }

    /**
     * @param array<string, string> $in topic, title, body, link
     * @return array{errors: array<string, string>, clean: array{topic: string, title: string, body: string, link: ?string}}
     */
    public static function checkGuide(array $in): array
    {
        $c = ['topic' => $in['topic'] ?? '', 'title' => trim((string) preg_replace('/\s+/u', ' ', $in['title'] ?? '')), 'body' => trim(str_replace("\r\n", "\n", $in['body'] ?? '')), 'link' => trim($in['link'] ?? '')];
        $e = [];
        if (!isset(self::TOPICS[$c['topic']])) {
            $e['topic'] = 'Choose what it is about.';
        }
        if (mb_strlen($c['title']) < 5 || mb_strlen($c['title']) > 150) {
            $e['title'] = 'Give it a clear title (5 to 150 characters).';
        }
        if (mb_strlen($c['body']) < 40 || mb_strlen($c['body']) > 6000) {
            $e['body'] = 'Write the steps (40 to 6000 characters).';
        }
        if ($c['link'] !== '' && (mb_strlen($c['link']) > 300 || !preg_match('#^https://[a-z0-9.-]+\.[a-z]{2,}([/?\#][^\s<>"]*)?$#i', $c['link']))) {
            $e['link'] = 'Paste the full address of the official page; it starts with https://';
        }
        $c['link'] = $c['link'] === '' ? null : $c['link'];

        return ['errors' => $e, 'clean' => $c];
    }

    /** @param array<string, string> $in @return array<string, string> errors */
    public function proposeGuide(array $in, int $userId, string $role, string $name): array
    {
        if ($this->voice($role, $userId) !== 'words') {
            return ['body' => 'Guidance comes from alumni who have settled in, teachers and the tutor.'];
        }
        $v = self::checkGuide($in);
        if ($v['errors'] !== []) {
            return $v['errors'];
        }
        $id = $this->bridge->addGuide($v['clean'], $userId);
        $this->audit->record($userId, 'alumni_guide', 'Guide ' . $id . ' written: ' . $v['clean']['title']);
        if ($this->isStaff($role, $userId)) {
            $this->bridge->publishGuide($id, $userId);
        } else {
            $this->tellStaff('alumni_guide', $name . ' wrote guidance: ' . $v['clean']['title'], 'Check every step before students see it.', '/alumni/guides/' . $id);
        }

        return [];
    }

    /** Staff corrects a guide. @param array<string, string> $in @return array<string, string> errors */
    public function editGuide(int $id, array $in, int $userId): array
    {
        $v = self::checkGuide($in);
        $g = $this->bridge->guide($id);
        if ($v['errors'] === [] && $g !== null) {
            $this->bridge->editGuide($id, $v['clean']);
            if ($g['status'] === 'published') {
                $this->bridge->publishGuide($id, $userId); // whoever changed it has checked it
            }
            $was = array_intersect_key($g, $v['clean']);
            $this->audit->record($userId, 'alumni_guide_edit', mb_substr('Guide ' . $id . '; before: ' . json_encode(array_diff_assoc(array_map('strval', $was), array_map('strval', $v['clean'])), JSON_UNESCAPED_UNICODE), 0, 480));
        }

        return $v['errors'];
    }

    /** Publish, pin, hide or show to everyone. Teachers check what others wrote and pin; the tutor alone decides what is public. */
    public function reviewGuide(int $id, string $action, int $userId, string $role): bool
    {
        $g = $this->bridge->guide($id);
        $staff = $this->isStaff($role, $userId);
        $published = $g !== null && $g['status'] === 'published';
        $ok = $g !== null && match ($action) {
            'publish' => $staff || ($role === 'partner' && $g['status'] === 'pending' && (int) $g['author_id'] !== $userId),
            'pin', 'unpin' => $published && ($staff || $role === 'partner'),
            'hide' => $staff,
            'public', 'private' => $published && $role === 'tutor',
            default => false,
        };
        if (!$ok) {
            return false;
        }
        match ($action) {
            'publish' => $this->bridge->publishGuide($id, $userId),
            'pin' => $this->bridge->pinGuide($id, true),
            'unpin' => $this->bridge->pinGuide($id, false),
            'hide' => $this->bridge->hideGuide($id),
            'public' => $this->bridge->showGuideToAll($id, true),
            'private' => $this->bridge->showGuideToAll($id, false),
        };
        $this->audit->record($userId, 'alumni_guide_' . $action, 'Guide ' . $id . ' (was ' . $g['status'] . ')');
        if ($action === 'publish' && !$published && $g['author_id'] !== null && (int) $g['author_id'] !== $userId) {
            $this->notifications->notify([(int) $g['author_id']], 'alumni_guide', 'Checked and published: ' . $g['title'], 'Thank you for helping those coming after you.', '/alumni/guides/' . $id);
        }

        return true;
    }

    /* ---------- Story cards ---------- */

    /** @param array<string, mixed> $in @return array<string, string> errors */
    public function saveStory(int $userId, array $in): array
    {
        if (!$this->isAdvisor($userId)) {
            return ['headline' => 'You can tell your story once you have settled in.'];
        }
        $c = $e = [];
        foreach (['headline' => [5, 120], 'started' => [20, 600], 'helped' => [20, 600], 'now_text' => [20, 600]] as $f => [$min, $max]) {
            $c[$f] = trim(str_replace("\r\n", "\n", (string) ($in[$f] ?? '')));
            if (mb_strlen($c[$f]) < $min || mb_strlen($c[$f]) > $max) {
                $e[$f] = 'Write ' . $min . ' to ' . $max . ' characters.';
            }
        }
        if ($e === []) {
            $this->bridge->saveStory($userId, $c + ['on_public' => empty($in['on_public']) ? 0 : 1, 'show_photo' => empty($in['show_photo']) ? 0 : 1]);
            $this->audit->record($userId, 'alumni_story', 'Story saved: ' . $c['headline']);
            $this->tellStaff('alumni_story', 'A story to read: ' . $c['headline'], null, '/studio/alumni-bridge#stories');
        }

        return $e;
    }

    public function removeStory(int $userId): void
    {
        $this->bridge->removeStory($userId);
        $this->audit->record($userId, 'alumni_story', 'Story taken back');
    }

    /** approve | hide (staff), feature | unfeature (staff and partner teachers, approved stories only) */
    public function reviewStory(int $id, string $action, int $userId, string $role): bool
    {
        $s = $this->bridge->story($id);
        $staff = $this->isStaff($role, $userId);
        if ($s === null || !in_array($action, ['approve', 'hide', 'feature', 'unfeature'], true) || !($staff || ($role === 'partner' && in_array($action, ['feature', 'unfeature'], true))) || (str_ends_with($action, 'feature') && $s['status'] !== 'approved')) {
            return false;
        }
        match ($action) {
            'approve' => $this->bridge->setStory($id, 'approved', (bool) $s['featured'], $userId),
            'hide' => $this->bridge->setStory($id, 'hidden', false, null),
            'feature' => $this->bridge->setStory($id, 'approved', true, null),
            'unfeature' => $this->bridge->setStory($id, 'approved', false, null),
        };
        $this->audit->record($userId, 'alumni_story_' . mb_substr($action, 0, 10), 'Story ' . $id . ' (was ' . $s['status'] . ')');
        if ($action === 'approve' && $s['status'] !== 'approved') {
            $this->notifications->notify([(int) $s['user_id']], 'alumni_story', 'Your story is up', 'Thank you. It shows students what is possible.', '/alumni/stories');
        }

        return true;
    }

    /** @param 'members'|'public'|'all' $for @return list<array<string, mixed>> */
    public function stories(string $for): array
    {
        return $this->bridge->stories($for);
    }

    /** One featured story for the student dashboard; another one each week. @return array<string, mixed>|null */
    public function storyOfTheWeek(): ?array
    {
        $f = array_values(array_filter($this->bridge->stories('members'), static fn (array $s): bool => (bool) $s['featured']));

        return $f === [] ? null : $f[(int) date('W') % count($f)];
    }

    /** What everyone sees. @return array{guides: list<array<string, mixed>>, stories: list<array<string, mixed>>} */
    public function publicPage(): array
    {
        return ['guides' => $this->bridge->guides('public'), 'stories' => $this->bridge->stories('public')];
    }

    /** Whose photo a story may show to this reader: only with consent, and outside the members only on public stories. */
    public function storyPhoto(int $storyId, bool $member): ?int
    {
        $s = $this->bridge->story($storyId);

        return $s !== null && $s['status'] === 'approved' && ($member || (bool) $s['on_public']) && (bool) $s['show_photo'] && $s['avatar_at'] !== null ? (int) $s['user_id'] : null;
    }

    /* ---------- Questions ---------- */

    /** Students see students' questions; alumni, teachers and staff see all. @return list<array<string, mixed>> */
    public function questions(string $role, int $userId): array
    {
        $staff = $this->isStaff($role, $userId);

        return array_map(fn (array $q): array => $this->named($q, $staff, $userId), $this->bridge->questions($role === 'student' ? 'student' : null, $staff));
    }

    /** @return array{question: array<string, mixed>, answers: list<array<string, mixed>>, voice: string, staff: bool}|null */
    public function question(int $id, string $role, int $userId): ?array
    {
        $q = $this->bridge->question($id);
        $staff = $this->isStaff($role, $userId);
        if ($q === null || (!$staff && $q['status'] === 'hidden') || ($role === 'student' && $q['from_role'] !== 'student')) {
            return null;
        }

        return ['question' => $this->named($q, $staff, $userId), 'answers' => $this->bridge->answers($id, $staff),
            'voice' => $q['user_id'] !== null && (int) $q['user_id'] === $userId ? '' : $this->voice($role, $userId), 'staff' => $staff];
    }

    /** Students stay unnamed for everyone but staff. @param array<string, mixed> $q @return array<string, mixed> */
    private function named(array $q, bool $staff, int $userId): array
    {
        $q['who'] = match (true) {
            $q['user_id'] !== null && (int) $q['user_id'] === $userId => 'You',
            $q['from_role'] === 'student' && !$staff => 'A Form ' . $q['form'] . ' student',
            default => $q['full_name'] ?? 'Former member',
        };
        unset($q['full_name']);

        return $q;
    }

    /** @return array{error: string, id: int} */
    public function ask(int $userId, string $role, ?int $form, string $topic, string $question): array
    {
        $question = trim(str_replace("\r\n", "\n", $question));
        $error = match (true) {
            !in_array($role, ['student', 'alumni'], true) => 'Questions come from students and alumni.',
            !isset(self::TOPICS[$topic]) => 'Choose what it is about.',
            mb_strlen($question) < 10 || mb_strlen($question) > 1000 => 'Write your question (10 to 1000 characters).',
            $role === 'alumni' && ($this->bridge->person($userId)['muted_at'] ?? null) !== null => 'You cannot write here at the moment. Please message the tutor.',
            $this->bridge->askedToday($userId) >= 5 => 'That is five questions today. Please continue tomorrow.',
            default => '',
        };
        if ($error !== '') {
            return ['error' => $error, 'id' => 0];
        }
        $id = $this->bridge->ask($userId, $role, $role === 'student' ? $form : null, $topic, $question);
        $about = self::TOPICS[$topic];
        $this->tellStaff('alumni_question', ($role === 'student' ? 'A student' : 'An alumnus') . ' asks about ' . mb_strtolower($about), mb_substr($question, 0, 200), '/alumni/questions/' . $id);
        $this->notifications->notify(array_values(array_diff($this->bridge->helpers(), [$userId])), 'alumni_question', 'A question you may be able to answer: ' . $about, mb_substr($question, 0, 200), '/alumni/questions/' . $id);

        return ['error' => '', 'id' => $id];
    }

    /** @return string error ('' when added) */
    public function answer(int $id, string $body, int $guideId, int $userId, string $role): string
    {
        $q = $this->question($id, $role, $userId);
        if ($q === null || $q['voice'] === '' || $q['question']['status'] === 'hidden') {
            return 'You cannot answer here.';
        }
        $body = trim(str_replace("\r\n", "\n", $body));
        $guide = $guideId > 0 ? $this->bridge->guide($guideId) : null;
        if ($guideId > 0 && ($guide === null || $guide['status'] !== 'published' || ($q['voice'] === 'guides' && !(bool) $guide['pinned']))) {
            return 'Choose one of the checked guides.';
        }
        if ($q['voice'] === 'guides' && ($guide === null || $body !== '')) {
            return 'Until you have settled in, you can point to a checked guide. Your own advice comes later; first we help you.';
        }
        if ($guide === null && (mb_strlen($body) < 10 || mb_strlen($body) > 3000)) {
            return 'Write your answer (10 to 3000 characters), or choose a guide.';
        }
        if ($this->bridge->answeredToday($userId) >= 20) {
            return 'That is a lot for one day. Please continue tomorrow.';
        }
        $checked = $role !== 'alumni' || $body === '';
        $this->bridge->addAnswer($id, $userId, $body === '' ? null : mb_substr($body, 0, 3000), $guide === null ? null : $guideId, $role !== 'alumni' ? $userId : null);
        $this->audit->record($userId, 'alumni_answer', 'Question ' . $id);
        $asker = $this->bridge->question($id)['user_id'] ?? null;
        if ($asker !== null) {
            $this->notifications->notify([(int) $asker], 'alumni_answer', 'Your question has an answer', mb_substr((string) $q['question']['question'], 0, 120), '/alumni/questions/' . $id . '#answers');
        }
        if (!$checked) {
            $this->tellStaff('alumni_answer', 'An alumnus answered a question', 'Please check that it is right.', '/alumni/questions/' . $id . '#answers');
        }

        return '';
    }

    /** check | pin | unpin (staff and partner teachers), hide | show (staff). @return int|null the question */
    public function reviewAnswer(int $id, string $action, int $userId, string $role): ?int
    {
        $a = $this->bridge->answer($id);
        $staff = $this->isStaff($role, $userId);
        if ($a === null || !in_array($action, ['check', 'pin', 'unpin', 'hide', 'show'], true) || !($staff || ($role === 'partner' && in_array($action, ['check', 'pin', 'unpin'], true) && (int) $a['user_id'] !== $userId))) {
            return null;
        }
        $by = $a['verified_by'] !== null ? (int) $a['verified_by'] : null;
        match ($action) {
            'check' => $this->bridge->setAnswer($id, $a['status'], (bool) $a['pinned'], $userId),
            'pin' => $this->bridge->setAnswer($id, $a['status'], true, $by ?? $userId),
            'unpin' => $this->bridge->setAnswer($id, $a['status'], false, $by),
            'hide' => $this->bridge->setAnswer($id, 'hidden', false, $by),
            'show' => $this->bridge->setAnswer($id, 'visible', (bool) $a['pinned'], $by),
        };
        $this->bridge->recount((int) $a['request_id']);
        $this->audit->record($userId, 'alumni_answer_' . mb_substr($action, 0, 10), 'Answer ' . $id . ' (was ' . $a['status'] . ')');

        return (int) $a['request_id'];
    }

    public function showQuestion(int $id, bool $show, int $userId): void
    {
        $this->bridge->setQuestion($id, $show ? 'open' : 'hidden');
        $this->bridge->recount($id);
        $this->audit->record($userId, $show ? 'alumni_question_show' : 'alumni_question_hide', 'Question ' . $id);
    }

    /* ---------- */

    private function tellStaff(string $type, string $title, ?string $body, string $link): void
    {
        $c = $this->coordinator();
        $this->notifications->notify(array_values(array_unique(array_merge($this->notifications->tutorIds(), $c === null ? [] : [$c]))), $type, $title, $body, $link);
    }
}
