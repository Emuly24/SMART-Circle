<?php

declare(strict_types=1);

namespace SmartCircle\Application\Drawings;

/** Which questions have a drawing, with which tools, and what a drawing counts as when it arrives. Pure. */
final class DrawingRules
{
    /** The pen, eraser and undo are always there; the tutor may leave out any of these. */
    public const TOOLS = [
        'highlighter' => 'Highlighter',
        'text' => 'Typed words and equations',
        'lines' => 'Lines, arrows, boxes and circles',
        'shapes' => 'Ready-made shapes (circuits, apparatus, diagrams)',
        'objects' => 'Maths and science objects (graphs, long division, equations…)',
        'tidy' => 'Offers to tidy shapes and symbols',
    ];
    public const PAPERS = ['blank' => 'Blank', 'grid' => 'Graph paper', 'lines' => 'Ruled lines'];
    /** Ready words for the tutor's layer: what went well, and where to look again. */
    public const WORDS = ['Got it ✓', 'Partly there', 'Not yet', 'Good thinking!', 'Clear drawing!', 'Look here again', 'Label this part', 'What comes next?', 'Check the units', 'Show this step'];
    /** After marking or after the end of an exam a student may still send a few new versions of one answer. */
    public const MAX_LATER = 5;
    private const MAX_STROKES = 500_000;

    /** @param array<string, mixed> $question decoded @return array{tools: list<string>, paper: string}|null null when nothing can be drawn */
    public static function forQuestion(array $question): ?array
    {
        $data = (array) ($question['data'] ?? []);
        if (($question['type'] ?? '') !== 'drawing' && empty($data['draw'])) {
            return null;
        }
        $tools = is_array($data['tools'] ?? null) ? $data['tools'] : array_keys(self::TOOLS);

        return ['tools' => array_values(array_intersect(array_keys(self::TOOLS), $tools)), 'paper' => isset(self::PAPERS[$data['paper'] ?? '']) ? (string) $data['paper'] : 'blank'];
    }

    /**
     * What a drawing counts as when it reaches the server now. An answer can be changed until it is marked. An exam with
     * a clock ends for the drawing too: one that comes later (it waited on a device without internet) is kept apart, and
     * the tutor decides.
     * @param array<string, mixed> $assessment
     * @param array<string, mixed>|null $submission
     * @return string answer | late | revision | '' (not possible)
     */
    public static function stage(array $assessment, ?array $submission, bool $pastDeadline, bool $resultsVisible, bool $closed): string
    {
        return match ($submission['status'] ?? '') {
            'in_progress' => $pastDeadline || $closed ? 'late' : 'answer',
            'submitted' => $assessment['duration_min'] !== null || $closed ? 'late' : 'answer',
            'marked' => $resultsVisible ? 'revision' : 'late',
            default => '',
        };
    }

    /** The strokes as they are stored, or null when they are not a drawing. */
    public static function strokes(mixed $strokes): ?string
    {
        if (!is_array($strokes) || !array_is_list($strokes) || count($strokes) > 5000) {
            return null;
        }
        foreach ($strokes as $s) {
            if (!is_array($s) || !is_string($s['type'] ?? null)) {
                return null;
            }
        }
        $json = json_encode($strokes, JSON_UNESCAPED_UNICODE);

        return $json === false || strlen($json) > self::MAX_STROKES ? null : $json;
    }

    /**
     * @param list<array<string, mixed>> $rows versions of one answer, oldest first
     * @return array{now: ?array<string, mixed>, later: list<array<string, mixed>>} the answer that is marked, and what came after it
     */
    public static function versions(array $rows): array
    {
        $now = null;
        $later = [];
        foreach ($rows as $r) {
            if ($r['stage'] === 'answer') {
                $now = $r;
            } else {
                $later[] = $r;
            }
        }

        return ['now' => $now, 'later' => $later];
    }
}
