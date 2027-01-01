<?php

declare(strict_types=1);

namespace SmartCircle\Application\Api;

/**
 * What leaves the site through /api/v1. Every field is named here, so a new column in the database never slips out by itself.
 * Pure. Times are written in UTC (ISO 8601).
 */
final class Shapes
{
    private const REAL_LIFE = ['why_it_matters', 'where_in_malawi', 'careers', 'try_at_home'];

    public static function time(mixed $v): ?string
    {
        $t = $v === null || $v === '' ? false : strtotime((string) $v);

        return $t === false ? null : gmdate('Y-m-d\TH:i:s\Z', $t);
    }

    private static function int(mixed $v): ?int
    {
        return $v === null ? null : (int) $v;
    }

    /** @param array<string, mixed> $u @return array<string, mixed> */
    public static function me(array $u): array
    {
        return ['id' => (int) $u['id'], 'name' => (string) $u['full_name'], 'role' => (string) $u['role'], 'must_change_password' => (bool) $u['must_change_password']];
    }

    /** @param array<string, mixed> $d @return array<string, mixed> */
    public static function device(array $d, ?int $this_one): array
    {
        return ['id' => (int) $d['id'], 'name' => (string) $d['name'], 'platform' => (string) $d['platform'], 'last_seen_at' => self::time($d['last_seen_at']),
            'signed_in_at' => self::time($d['created_at']), 'this_device' => (int) $d['id'] === $this_one];
    }

    /** @param array<string, mixed> $n @return array<string, mixed> */
    public static function notification(array $n): array
    {
        return ['id' => (int) $n['id'], 'type' => (string) $n['type'], 'title' => (string) $n['title'], 'body' => $n['body'], 'link' => $n['link'],
            'read' => $n['read_at'] !== null, 'created_at' => self::time($n['created_at'])];
    }

    /** @param array<string, mixed>|null $a from AccessService @return array{open: bool, state: string} */
    public static function access(?array $a): array
    {
        return ['open' => (bool) ($a['open'] ?? false), 'state' => (string) ($a['state'] ?? 'untaught')];
    }

    /** @param array<string, mixed> $t @param array<string, mixed>|null $access @return array<string, mixed> */
    public static function topic(array $t, ?array $access): array
    {
        return ['id' => (int) $t['id'], 'form' => (int) $t['form'], 'subject' => (string) $t['subject'], 'parent_id' => self::int($t['parent_id']), 'unit' => $t['unit'],
            'title' => (string) $t['title'], 'objectives' => $t['objectives'], 'order' => (int) $t['sort_order'], 'lessons' => (int) ($t['lesson_count'] ?? 0),
            'request' => ($t['request_id'] ?? null) === null ? null : ['id' => (int) $t['request_id'], 'status' => (string) $t['request_status'], 'voices' => (int) $t['request_count']],
            'access' => self::access($access)];
    }

    /** A lesson that is closed keeps its title only. @param array<string, mixed> $l @param array<string, mixed> $access @return array<string, mixed> */
    public static function lesson(array $l, array $access): array
    {
        $out = ['id' => (int) $l['id'], 'title' => (string) $l['title'], 'form' => self::int($l['form']), 'subject' => $l['subject'], 'topic_id' => self::int($l['topic_id']),
            'duration_ms' => (int) $l['duration_ms'], 'published_at' => self::time($l['published_at']), 'access' => self::access($access)];
        if ($access['open']) {
            $out += ['summary' => $l['summary'], 'size_bytes' => (int) $l['size_bytes'], 'sha256' => (string) $l['sha256'], 'file' => '/api/v1/lessons/' . (int) $l['id'] . '/file'];
            foreach (self::REAL_LIFE as $f) {
                $out[$f] = $l[$f];
            }
        }

        return $out;
    }

    /** @param array<string, mixed> $n @return array<string, mixed> */
    public static function note(array $n): array
    {
        return ['id' => (int) $n['id'], 'kind' => (string) $n['kind'], 'title' => (string) $n['title'], 'form' => (int) $n['form'], 'subject' => (string) $n['subject'],
            'topic_id' => (int) $n['topic_id'], 'topic' => (string) $n['topic_title'], 'summary' => $n['access']['open'] ? $n['summary'] : null, 'exercises' => (int) $n['checkpoints'],
            'exercises_done' => (int) $n['done'], 'updated_at' => self::time($n['updated_at']), 'access' => self::access($n['access'])];
    }

    /** @param array<string, mixed> $b @return array<string, mixed> */
    public static function block(array $b): array
    {
        $out = ['id' => (int) $b['id'], 'type' => (string) $b['type']];

        return $out + match ($b['type']) {
            'checkpoint' => ['final' => (bool) $b['is_final'], 'state' => (string) ($b['state'] ?? 'open'), 'assessment_id' => self::int($b['assessment_id']),
                'questions' => array_map(self::question(...), $b['attempt']['questions'] ?? [])],
            'image' => ['caption' => $b['body'], 'alt' => $b['alt'] ?? null, 'image' => '/api/v1/notes/' . (int) $b['note_id'] . '/images/' . (int) $b['id']],
            default => ['body' => (string) $b['body']],
        };
    }

    /** @param array<string, mixed> $a from ExamService::listFor @return array<string, mixed> */
    public static function assessment(array $a): array
    {
        $s = $a['submission'] ?? null;

        return ['id' => (int) $a['id'], 'kind' => (string) $a['kind'], 'title' => (string) $a['title'], 'form' => self::int($a['form']), 'subject' => $a['subject'],
            'instructions' => $a['state'] === 'locked' ? null : $a['instructions'], 'opens_at' => self::time($a['opens_at']), 'closes_at' => self::time($a['closes_at']),
            'minutes' => self::int($a['duration_min']), 'state' => (string) $a['state'], 'submitted_at' => self::time($s['submitted_at'] ?? null)];
    }

    /** A question without its answer. @param array<string, mixed> $q from ExamService::attempt @return array<string, mixed> */
    public static function question(array $q): array
    {
        return ['id' => (int) $q['id'], 'type' => (string) $q['type'], 'prompt' => (string) $q['prompt'], 'marks' => (float) $q['max_marks'], 'data' => (object) $q['data'],
            'takes_drawing' => ($q['drawing'] ?? null) !== null];
    }

    /** A marked answer: "Got it", "Partly there" or "Not yet". @param array<string, mixed> $q @param array<string, mixed> $ans @return array<string, mixed> */
    public static function marked(array $q, array $ans, string $status): array
    {
        $answer = match ($q['type']) {
            'mcq' => $q['data']['options'][(int) ($q['data']['correct'] ?? 0)] ?? null,
            'numeric' => trim(($q['data']['answer'] ?? '') . ' ' . ($q['data']['unit'] ?? '')),
            'grammar_fill' => implode(' / ', (array) ($q['data']['accepted'] ?? [])),
            default => null,
        };

        return ['id' => (int) $q['id'], 'type' => (string) $q['type'], 'prompt' => (string) $q['prompt'], 'marks' => (float) $q['max_marks'],
            'your_answer' => (string) ($ans['answer'] ?? ''), 'score' => (float) ($ans['manual_score'] ?? $ans['auto_score'] ?? 0), 'status' => $status, 'answer' => $answer,
            'feedback' => $ans['feedback'] ?? null, 'did_well' => $ans['did_well'] ?? null, 'off_track' => $ans['off_track'] ?? null, 'next_step' => $ans['next_step'] ?? null];
    }

    /** @param array<string, mixed> $r @return array<string, mixed> */
    public static function request(array $r): array
    {
        return ['id' => (int) $r['id'], 'topic_id' => (int) $r['topic_id'], 'topic' => (string) $r['topic_title'], 'form' => (int) $r['form'], 'subject' => (string) $r['subject'],
            'status' => (string) $r['status'], 'struggle_type' => (string) $r['struggle_type'], 'details' => $r['details'], 'voices' => (int) $r['voices'], 'lesson_id' => self::int($r['lesson_id']),
            'created_at' => self::time($r['created_at'])];
    }

    /** @param array<string, mixed> $s from StudentOverviewService @return array<string, mixed> */
    public static function member(array $s): array
    {
        return ['id' => (int) $s['id'], 'name' => (string) $s['full_name'], 'form' => (int) $s['form'], 'track' => (string) $s['track'], 'school' => $s['school_name'], 'phone' => $s['phone'],
            'last_login_at' => self::time($s['last_login_at']), 'last_contact_at' => self::time($s['last_contact_at']), 'lessons_14_days' => (int) $s['lessons_14d'],
            'work_30_days' => (int) $s['work_30d'], 'overall' => $s['overall'], 'flags' => $s['flags']];
    }

    /** @param array<string, mixed> $a @return array<string, mixed> */
    public static function action(array $a): array
    {
        return ['id' => (int) $a['id'], 'type' => (string) $a['type'], 'title' => (string) $a['title'], 'link' => (string) $a['link'], 'urgent' => (bool) $a['urgent'], 'raised_at' => self::time($a['raised_at'])];
    }

    /** @param array<string, mixed> $e @return array<string, mixed> */
    public static function removal(array $e): array
    {
        return ['id' => (int) $e['id'], 'type' => (string) $e['target_type'], 'target_id' => (int) $e['target_id'], 'reason' => (string) $e['reason'], 'text' => (string) $e['text'],
            'link' => $e['link'], 'restored_at' => self::time($e['restored_at'])];
    }

    /** @param array<string, mixed> $g @return array<string, mixed> */
    public static function guide(array $g): array
    {
        return ['id' => (int) $g['id'], 'topic' => (string) $g['topic'], 'title' => (string) $g['title'], 'body' => (string) $g['body'], 'link' => $g['link'], 'pinned' => (bool) $g['pinned'],
            'checked_by' => $g['verifier'] ?? null];
    }

    /** @param array<string, mixed> $q from AlumniBridgeService (the asker is already unnamed where needed) @return array<string, mixed> */
    public static function helpQuestion(array $q): array
    {
        return ['id' => (int) $q['id'], 'topic' => (string) $q['topic'], 'question' => (string) $q['question'], 'from' => (string) $q['who'], 'status' => (string) $q['status'],
            'answers' => (int) $q['answers'], 'created_at' => self::time($q['created_at'])];
    }

    /** @param array<string, mixed> $a @return array<string, mixed> */
    public static function helpAnswer(array $a): array
    {
        return ['id' => (int) $a['id'], 'from' => explode(' ', trim((string) ($a['full_name'] ?? 'Former member')))[0], 'role' => $a['role'], 'body' => $a['body'],
            'guide' => $a['guide_id'] === null || ($a['guide_status'] ?? '') !== 'published' ? null : ['id' => (int) $a['guide_id'], 'title' => (string) $a['guide_title']],
            'checked' => $a['verified_by'] !== null, 'created_at' => self::time($a['created_at'])];
    }

    /** @param array<string, mixed> $s @return array<string, mixed> */
    public static function story(array $s): array
    {
        return ['id' => (int) $s['id'], 'name' => (string) $s['full_name'], 'headline' => (string) $s['headline'], 'started' => $s['started'], 'helped' => $s['helped'], 'now' => $s['now_text'],
            'institution' => $s['institution'], 'programme' => $s['programme']];
    }

    /** @param array<string, mixed> $n @return array<string, mixed> a set of notes in the free library */
    public static function libraryNote(array $n): array
    {
        return ['id' => (int) $n['id'], 'kind' => (string) $n['kind'], 'title' => (string) $n['title'], 'form' => (int) $n['form'], 'subject' => (string) $n['subject'], 'topic' => $n['topic_title'],
            'summary' => $n['summary'], 'updated_at' => self::time($n['updated_at'])];
    }
}
