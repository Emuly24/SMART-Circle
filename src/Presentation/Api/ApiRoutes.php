<?php

declare(strict_types=1);

namespace SmartCircle\Presentation\Api;

/**
 * Every address of /api/v1 in one list. The router, the access rules, the description for programmers (openapi.json) and
 * docs/api.md all come from it, so they cannot disagree.
 *
 * Only GET and POST are used: InfinityFree refuses other methods.
 *   who    'public', 'member' (anyone signed in) or a list of roles
 *   key    false: no Idempotency-Key needed (nothing is saved twice by repeating it)
 *   school true: only with an account linked to a school
 */
final class ApiRoutes
{
    public const BASE = '/api/v1';

    private const STUDENT = ['student'];
    private const LEARNER = ['student', 'tutor'];
    private const TUTOR = ['tutor'];

    public const ALL = [
        ['GET', '/openapi.json', 'people.description', 'public', 'Describes this interface (OpenAPI 3.1)'],

        ['POST', '/auth/login', 'account.login', 'public', 'Sign a device in', 'key' => false, 'body' => ['phone' => 'Phone number', 'password' => 'Password', 'device_name' => '?Name shown in the list of devices', 'platform' => '?android, ios, windows, macos, web or other']],
        ['POST', '/auth/refresh', 'account.refresh', 'public', 'Swap a refresh token for new tokens', 'key' => false, 'body' => ['refresh_token' => 'The newest refresh token of this device']],
        ['POST', '/auth/logout', 'account.logout', 'member', 'Sign this device out', 'key' => false],
        ['GET', '/me', 'account.me', 'member', 'Who is signed in, and what they may use'],
        ['GET', '/devices', 'account.devices', 'member', 'Devices that are signed in', 'list' => true],
        ['POST', '/devices/{id}/sign-out', 'account.closeDevice', 'member', 'Sign one of your devices out', 'key' => false],
        ['GET', '/notifications', 'account.notifications', 'member', 'Notifications, newest first', 'list' => true],
        ['POST', '/notifications/read', 'account.readAll', 'member', 'Mark all notifications as read', 'key' => false],
        ['POST', '/sync', 'account.sync', 'member', 'What changed since last time', 'key' => false, 'body' => ['client' => 'Random id of this installation (8 to 40 letters, digits or dashes)', 'cursor' => '?The cursor of the last answer; empty for everything']],
        ['GET', '/stream', 'account.stream', 'member', 'New notifications as they come (server-sent events, 25 seconds at a time)', 'flag' => 'realtime_stream'],

        ['GET', '/topics', 'learn.topics', self::STUDENT, 'The syllabus of your form and subjects, and what is open', 'list' => true],
        ['GET', '/topics/{id}', 'learn.topic', self::STUDENT, 'One topic with its lessons'],
        ['GET', '/requests', 'learn.requests', self::STUDENT, 'Topics you asked for', 'list' => true],
        ['POST', '/requests', 'learn.ask', self::STUDENT, 'Ask for a topic, or join classmates who did', 'body' => ['topic_id' => 'Topic', 'struggle_type' => 'idea, calculations, real_life, exam or practical', 'details' => '?Where you get lost', 'exception_reason' => '?Why you need it before your school teaches it (only when the topic is closed)']],
        ['GET', '/lessons', 'learn.lessons', self::LEARNER, 'Lessons', 'list' => true],
        ['GET', '/lessons/{id}', 'learn.lesson', self::LEARNER, 'One lesson with its chapters and captions'],
        ['GET', '/lessons/{id}/file', 'learn.lessonFile', self::LEARNER, 'The lesson file; give a Range header to fetch a part of it', 'binary' => true],
        ['POST', '/lessons/{id}/progress', 'learn.progress', self::STUDENT, 'Remember how far you watched', 'key' => false, 'body' => ['position' => 'Milliseconds', 'furthest' => 'Milliseconds']],
        ['GET', '/notes', 'learn.notes', self::STUDENT, 'Notes and slides', 'list' => true],
        ['GET', '/notes/{id}', 'learn.note', self::STUDENT, 'Notes up to the exercise you are on'],
        ['GET', '/notes/{id}/images/{block}', 'learn.noteImage', self::STUDENT, 'A picture in the notes', 'binary' => true],
        ['POST', '/notes/{id}/exercises/{block}', 'learn.exercise', self::STUDENT, 'Hand in the exercise you are on', 'body' => ['answers' => 'Object: question id to answer']],
        ['GET', '/assessments', 'learn.assessments', self::STUDENT, 'Exams and assignments', 'list' => true],
        ['GET', '/assessments/{id}', 'learn.assessment', self::STUDENT, 'One of them; questions come after you start'],
        ['POST', '/assessments/{id}/start', 'learn.start', self::STUDENT, 'Start; the site keeps the time', 'key' => false],
        ['POST', '/assessments/{id}/answers', 'learn.answers', self::STUDENT, 'Save answers, or hand in', 'body' => ['answers' => 'Object: question id to answer', 'hand_in' => '?true to finish']],
        ['GET', '/assessments/{id}/result', 'learn.result', self::STUDENT, 'Your marked work'],
        ['POST', '/assessments/{id}/recheck', 'learn.recheck', self::STUDENT, 'Ask the tutor to look at an answer again', 'body' => ['question_id' => 'Question', 'reason' => 'Why']],
        ['GET', '/search', 'learn.search', self::STUDENT, 'Find topics, lessons and notes', 'query' => ['q' => 'Words']],
        ['GET', '/library', 'people.library', 'public', 'Free notes for everyone', 'list' => true, 'query' => ['form' => '?1 to 4', 'subject' => '?Subject']],
        ['GET', '/library/{id}', 'people.libraryNote', 'public', 'One set of free notes'],

        ['GET', '/guardians/{token}', 'people.guardian', 'public', 'What a guardian is asked to confirm'],
        ['POST', '/guardians/{token}', 'people.guardianAnswer', 'public', 'The guardian answers', 'key' => false, 'body' => ['knows' => 'true or false']],

        ['GET', '/partner/coverage', 'people.coverage', ['partner'], 'What your school has taught', 'school' => true, 'query' => ['form' => '1 to 4', 'subject' => 'One of your subjects']],
        ['POST', '/partner/coverage', 'people.saveCoverage', ['partner'], 'Tell what your school has taught', 'school' => true, 'body' => ['form' => '1 to 4', 'subject' => 'One of your subjects', 'topics' => 'Object: topic id to covered, covering, next or empty', 'reason' => '?Needed when a taught topic is taken back']],
        ['GET', '/partner/classes', 'people.classes', ['partner'], 'Your classes', 'school' => true, 'list' => true, 'flag' => 'partner_topic_ticks'],
        ['GET', '/school/summary', 'people.school', ['head_teacher'], 'Your school in numbers (no names)', 'school' => true, 'flag' => 'head_teacher_view'],

        ['GET', '/alumni/guides', 'people.guides', 'member', 'Checked guides about applying', 'list' => true, 'flag' => 'alumni_bridge'],
        ['GET', '/alumni/stories', 'people.stories', 'member', 'Stories of former students', 'list' => true, 'flag' => 'alumni_bridge'],
        ['GET', '/alumni/questions', 'people.questions', 'member', 'Questions about applying', 'list' => true, 'flag' => 'alumni_bridge'],
        ['GET', '/alumni/questions/{id}', 'people.question', 'member', 'One question with its answers', 'flag' => 'alumni_bridge'],
        ['POST', '/alumni/questions', 'people.askAlumni', ['student', 'alumni'], 'Ask a question', 'flag' => 'alumni_bridge', 'body' => ['topic' => 'Topic', 'question' => 'Your question']],
        ['POST', '/alumni/questions/{id}/answers', 'people.answerAlumni', ['alumni', 'partner', 'team', 'tutor'], 'Answer, or point to a guide', 'flag' => 'alumni_bridge', 'body' => ['body' => '?Your answer', 'guide_id' => '?A checked guide']],

        ['GET', '/admin/actions', 'staff.actions', self::TUTOR, 'What waits for the tutor', 'list' => true, 'flag' => 'action_queue_admin'],
        ['POST', '/admin/actions/{id}/done', 'staff.actionDone', self::TUTOR, 'Tick one off', 'key' => false, 'flag' => 'action_queue_admin'],
        ['GET', '/admin/requests', 'staff.requests', self::TUTOR, 'Requested topics, most wanted first'],
        ['POST', '/admin/requests/{id}/status', 'staff.requestStatus', self::TUTOR, 'Plan, close or reopen a request', 'key' => false, 'body' => ['status' => 'open, planned or closed']],
        ['GET', '/members', 'staff.members', self::TUTOR, 'Students with figures and friendly warnings', 'list' => true],
        ['POST', '/members/{id}/contacts', 'staff.contact', self::TUTOR, 'Write down a talk with a student or guardian', 'body' => ['who' => 'student or guardian', 'channel' => 'How', 'summary' => 'What was said']],
        ['GET', '/moderation', 'staff.removals', self::TUTOR, 'Messages that were removed', 'list' => true],
        ['POST', '/moderation', 'staff.remove', self::TUTOR, 'Remove a message', 'body' => ['type' => 'message, comment, community_post, community_reply or wall_post', 'id' => 'Its number', 'reason' => 'Why']],
        ['POST', '/moderation/{id}/restore', 'staff.restore', self::TUTOR, 'Put a message back'],
    ];

    /** The OpenAPI 3.1 description. @param \Closure(string): bool $flag @return array<string, mixed> */
    public static function openApi(string $version, \Closure $flag): array
    {
        $paths = [];
        foreach (self::ALL as $r) {
            if (isset($r['flag']) && !$flag($r['flag'])) {
                continue;
            }
            [$method, $path, $handler, $who, $summary] = $r;
            $params = [];
            preg_match_all('/\{([a-z_]+)\}/', $path, $m);
            foreach ($m[1] as $name) {
                $params[] = ['name' => $name, 'in' => 'path', 'required' => true, 'schema' => ['type' => $name === 'token' ? 'string' : 'integer']];
            }
            foreach ($r['query'] ?? [] as $name => $about) {
                $params[] = ['name' => $name, 'in' => 'query', 'required' => $about[0] !== '?', 'description' => ltrim($about, '?'), 'schema' => ['type' => 'string']];
            }
            if ($r['list'] ?? false) {
                $params[] = ['name' => 'cursor', 'in' => 'query', 'required' => false, 'description' => 'next_cursor of the page before', 'schema' => ['type' => 'string']];
                $params[] = ['name' => 'limit', 'in' => 'query', 'required' => false, 'description' => 'Up to 200 (50 when not given)', 'schema' => ['type' => 'integer', 'maximum' => 200]];
            }
            if (self::needsKey($r)) {
                $params[] = ['name' => 'Idempotency-Key', 'in' => 'header', 'required' => true, 'description' => 'A new UUID for each thing you send; the same one when you try again', 'schema' => ['type' => 'string']];
            }
            $schema = $r['list'] ?? false ? 'List' : 'Item';
            $op = ['summary' => $summary, 'operationId' => str_replace('.', '_', $handler), 'tags' => [explode('.', $handler)[0]], 'parameters' => $params,
                'security' => $who === 'public' ? [] : [['token' => []], ['session' => []]],
                'responses' => ['200' => ['description' => 'Done', 'content' => $r['binary'] ?? false ? ['application/octet-stream' => ['schema' => ['type' => 'string', 'format' => 'binary']]]
                    : ['application/json' => ['schema' => ['$ref' => '#/components/schemas/' . $schema]]]], 'default' => ['$ref' => '#/components/responses/Error']]];
            if (is_array($who)) {
                $op['description'] = 'For: ' . str_replace('_', ' ', implode(', ', $who)) . '.';
            }
            if (isset($r['body'])) {
                $props = array_map(static fn (string $about): array => (str_starts_with($about, 'Object') ? ['type' => 'object'] : ['type' => ['string', 'integer', 'boolean']]) + ['description' => ltrim($about, '?')], $r['body']);
                $op['requestBody'] = ['required' => true, 'content' => ['application/json' => ['schema' => ['type' => 'object', 'properties' => $props,
                    'required' => array_keys(array_filter($r['body'], static fn (string $about): bool => $about[0] !== '?'))]]]];
            }
            $paths[$path][strtolower($method)] = $op;
        }

        return [
            'openapi' => '3.1.0',
            'info' => ['title' => 'SMART Circle', 'version' => $version, 'description' => 'The interface for apps. How to use it: docs/api.md.'],
            'servers' => [['url' => self::BASE]],
            'paths' => $paths,
            'components' => [
                'securitySchemes' => ['token' => ['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'JWT'], 'session' => ['type' => 'apiKey', 'in' => 'cookie', 'name' => 'smartcircle']],
                'schemas' => [
                    'Item' => ['type' => 'object', 'properties' => ['data' => ['type' => 'object']], 'required' => ['data']],
                    'List' => ['type' => 'object', 'properties' => ['data' => ['type' => 'array', 'items' => ['type' => 'object']], 'next_cursor' => ['type' => ['string', 'null']]], 'required' => ['data', 'next_cursor']],
                    'Error' => ['type' => 'object', 'required' => ['error'], 'properties' => ['error' => ['type' => 'object', 'required' => ['code', 'message'],
                        'properties' => ['code' => ['type' => 'string'], 'message' => ['type' => 'string'], 'field' => ['type' => 'string']]]]],
                ],
                'responses' => ['Error' => ['description' => 'Not done, and why', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]]],
            ],
        ];
    }

    /** The list in docs/api.md. */
    public static function table(): string
    {
        $out = "| Request | For | What it does | Send |\n|---|---|---|---|\n";
        foreach (self::ALL as $r) {
            $who = is_array($r[3]) ? implode(', ', str_replace('_', ' ', $r[3])) : ['public' => 'everyone', 'member' => 'members'][$r[3]];
            $send = implode(', ', array_map(static fn (string $k, string $about): string => "`$k`" . ($about[0] === '?' ? ' (optional)' : ''), array_keys($f = ($r['body'] ?? []) + ($r['query'] ?? [])), $f));
            $out .= "| `{$r[0]} {$r[1]}` | $who | {$r[4]} | $send" . (self::needsKey($r) ? ($send === '' ? '' : '; ') . 'key' : '') . " |\n";
        }

        return $out;
    }

    /** @param array<int|string, mixed> $route */
    public static function needsKey(array $route): bool
    {
        return $route[0] === 'POST' && ($route['key'] ?? true);
    }
}
