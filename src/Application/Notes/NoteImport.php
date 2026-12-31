<?php

declare(strict_types=1);

namespace SmartCircle\Application\Notes;

use SmartCircle\Support\UploadedFile;

/**
 * "Send me your notes": a document the tutor already has becomes draft notes, split into sections, in the
 * brand's style. Nothing is published: the tutor looks through the draft first.
 */
final class NoteImport
{
    public const MAX_BYTES = 9 * 1024 * 1024;
    private const MAX_SECTIONS = 80;

    public function __construct(private readonly NoteService $notes)
    {
    }

    /**
     * @param array<string, mixed> $details as for NoteService::save
     * @return array{errors: array<string, string>, id: ?int, report: list<string>}
     */
    public function create(array $details, ?UploadedFile $file, string $pasted, int $userId): array
    {
        $doc = $this->document($file, $pasted);
        $checked = $this->notes->validate($details);
        $errors = $checked['errors'] + ($doc['error'] !== '' ? ['document' => $doc['error']] : []);
        if ($errors !== []) {
            return ['errors' => $errors, 'id' => null, 'report' => []];
        }
        $id = (int) $this->notes->save(null, $details, $userId)['id'];
        $sections = $pictures = 0;
        foreach ($doc['parts'] as $part) {
            if ($part['type'] === 'image') {
                $this->notes->addImageData($id, $part['data'] ?? '', $part['ext'] ?? 'png', $part['body']) ? $pictures++ : $doc['found']['skipped']++;
                continue;
            }
            foreach (self::sections($part['body']) as $body) {
                $this->notes->addText($id, $body);
                $sections++;
            }
        }

        return ['errors' => [], 'id' => $id, 'report' => self::report($sections, $pictures, $doc['found'])];
    }

    /**
     * Splits a long text at its main headings (# if there are any, else ##), so each section fits one board page.
     * @return list<string>
     */
    public static function sections(string $text): array
    {
        $blocks = NoteParser::parse($text);
        $levels = array_column(array_filter($blocks, static fn (array $b): bool => $b['t'] === 'heading'), 'level');
        $split = $levels === [] ? 0 : min($levels);
        // A single title over everything is not a way to split: use the next level under it.
        if ($split > 0 && count(array_keys($levels, $split, true)) === 1 && ($blocks[0]['t'] ?? '') === 'heading' && ($blocks[0]['level'] ?? 0) === $split && in_array($split + 1, $levels, true)) {
            $split++;
        }
        $out = [];
        foreach ($blocks as $b) {
            if ($out === [] || ($b['t'] === 'heading' && $b['level'] <= $split && !self::onlyHeadings(end($out)) && count($out) < self::MAX_SECTIONS)) {
                $out[] = [];
            }
            $out[array_key_last($out)][] = $b;
        }

        return array_map([NoteWriter::class, 'write'], $out);
    }

    /** @param list<array<string, mixed>> $blocks */
    private static function onlyHeadings(array $blocks): bool
    {
        return array_filter($blocks, static fn (array $b): bool => $b['t'] !== 'heading') === [];
    }

    /** @return array{error: string, parts: list<array{type: string, body: string, data?: string, ext?: string}>, found: array<string, int>} */
    private function document(?UploadedFile $file, string $pasted): array
    {
        $none = ['equations' => 0, 'skipped' => 0, 'guessed' => 0];
        $fail = static fn (string $e): array => ['error' => $e, 'parts' => [], 'found' => $none];
        if ($file === null) {
            $text = self::clean($pasted);

            return $text === '' ? $fail('Choose a document, or paste your notes in the box.') : ['error' => '', 'parts' => [['type' => 'text', 'body' => $text]], 'found' => $none];
        }
        if (!$file->ok() || $file->size > self::MAX_BYTES) {
            return $fail('The document did not arrive, or it is over 9 MB. Make its pictures smaller, or send it in two parts.');
        }
        $ext = strtolower(pathinfo($file->clientName, PATHINFO_EXTENSION));
        if (in_array($ext, ['txt', 'md'], true)) {
            $text = self::clean((string) file_get_contents($file->tmpPath));

            return $text === '' ? $fail('This file has no text that can be read.') : ['error' => '', 'parts' => [['type' => 'text', 'body' => $text]], 'found' => $none];
        }
        if ($ext !== 'docx') {
            return $fail('Use a Word document (.docx) or a text file. In Word, Google Docs or Pages: File, then Save as or Download, then Word (.docx).');
        }
        $read = (new DocxReader())->read($file->tmpPath);
        if ($read === null || $read['parts'] === []) {
            return $fail('This document could not be read. Open it, save it again as Word (.docx), and try once more. Or paste the text below.');
        }

        return ['error' => ''] + $read;
    }

    private static function clean(string $text): string
    {
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }

        return trim(mb_substr(str_replace(["\r\n", "\r", "\0", "\u{FEFF}"], ["\n", "\n", '', ''], $text), 0, 400000));
    }

    /** @param array<string, int> $found @return list<string> */
    private static function report(int $sections, int $pictures, array $found): array
    {
        $n = static fn (int $c, string $one, string $many): string => $c . ' ' . ($c === 1 ? $one : $many);
        $out = ['Your document is now a draft with ' . $n($sections, 'section', 'sections') . ($pictures > 0 ? ' and ' . $n($pictures, 'picture', 'pictures') : '') . '. Look through it, then publish.'];
        if ($found['guessed'] > 0) {
            $out[] = $n($found['guessed'], 'short bold line was', 'short bold lines were') . ' taken as headings. Check that they are.';
        }
        if ($found['equations'] > 0) {
            $out[] = 'Check ' . $n($found['equations'], 'equation', 'equations') . ': fractions, powers and roots were kept, unusual signs may need typing again.';
        }
        if ($pictures > 0) {
            $out[] = 'Say in a few words what each picture shows (under the picture), for students who cannot see it.';
        }
        if ($found['skipped'] > 0) {
            $out[] = $n($found['skipped'], 'picture', 'pictures') . ' could not be brought in (use JPG or PNG, up to 5 MB). Add them below.';
        }

        return $out;
    }
}
