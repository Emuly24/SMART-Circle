<?php

declare(strict_types=1);

namespace SmartCircle\Data\Repositories;

use PDOException;
use SmartCircle\Data\Database;

/** What the tutor says about a booklet, and the PDF files made so far. */
final class BookletRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** False until the tutor has pressed "Update database" after an upgrade. */
    public function ready(): bool
    {
        try {
            $this->db->scalar('SELECT COUNT(*) FROM note_booklet_meta WHERE note_id = 0');

            return true;
        } catch (PDOException) {
            return false;
        }
    }

    /** @return array<string, mixed>|null */
    public function meta(int $noteId): ?array
    {
        return $this->db->one('SELECT * FROM note_booklet_meta WHERE note_id = ?', [$noteId]);
    }

    /** @param array{objectives: ?string, dedication: ?string, authors: ?string} $m */
    public function saveMeta(int $noteId, array $m, ?int $userId): void
    {
        $this->db->run(
            'INSERT INTO note_booklet_meta (note_id, objectives, dedication, authors, updated_by) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE objectives = VALUES(objectives), dedication = VALUES(dedication), authors = VALUES(authors), updated_by = VALUES(updated_by)',
            [$noteId, $m['objectives'], $m['dedication'], $m['authors'], $userId]
        );
    }

    public function setSkipped(int $noteId, string $skipped, ?int $userId): void
    {
        $this->db->run(
            'INSERT INTO note_booklet_meta (note_id, skipped, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE skipped = VALUES(skipped)',
            [$noteId, $skipped, $userId]
        );
    }

    /** Who made the notes. @return array{full_name: string, role: string}|null */
    public function writer(int $noteId): ?array
    {
        return $this->db->one('SELECT u.full_name, u.role FROM notes n JOIN users u ON u.id = n.created_by WHERE n.id = ?', [$noteId]);
    }

    /** @return array<string, mixed>|null */
    public function file(int $noteId, string $audience): ?array
    {
        return $this->db->one('SELECT * FROM generated_booklets WHERE note_id = ? AND audience = ?', [$noteId, $audience]);
    }

    /** @return list<array<string, mixed>> */
    public function files(int $noteId): array
    {
        return $this->db->all('SELECT * FROM generated_booklets WHERE note_id = ? ORDER BY audience', [$noteId]);
    }

    public function saveFile(int $noteId, string $audience, string $version, string $path, int $bytes, int $pages): void
    {
        $this->db->run(
            'INSERT INTO generated_booklets (note_id, audience, version, path, bytes, pages) VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE version = VALUES(version), path = VALUES(path), bytes = VALUES(bytes), pages = VALUES(pages), created_at = NOW()',
            [$noteId, $audience, $version, $path, $bytes, $pages]
        );
    }

    public function forgetFiles(int $noteId): void
    {
        $this->db->run('DELETE FROM generated_booklets WHERE note_id = ?', [$noteId]);
    }
}
