-- SMART Circle v2: chapters and captions of lessons, where each student stopped, and questions about an exact moment or section.

ALTER TABLE lesson_views
    ADD COLUMN position_ms INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Where the student stopped, to continue there' AFTER watched_ms;

ALTER TABLE lessons
    ADD COLUMN captions MEDIUMTEXT NULL COMMENT 'JSON list of {t, end, text}; times in ms' AFTER has_voice;

CREATE TABLE lesson_chapters (
    lesson_id     INT UNSIGNED NOT NULL,
    at_ms         INT UNSIGNED NOT NULL,
    title         VARCHAR(120) NOT NULL,
    note_id       INT UNSIGNED NULL COMMENT 'The written notes shown in this chapter',
    note_block_id INT UNSIGNED NULL COMMENT 'The section of those notes',
    PRIMARY KEY (lesson_id, at_ms),
    KEY idx_lesson_chapters_note (note_id),
    KEY idx_lesson_chapters_block (note_block_id),
    CONSTRAINT fk_lesson_chapters_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id) ON DELETE CASCADE,
    CONSTRAINT fk_lesson_chapters_note FOREIGN KEY (note_id) REFERENCES notes (id) ON DELETE SET NULL,
    CONSTRAINT fk_lesson_chapters_block FOREIGN KEY (note_block_id) REFERENCES note_blocks (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE comments
    ADD COLUMN quote VARCHAR(500) NULL COMMENT 'The words the question is about' AFTER lesson_time_ms,
    ADD COLUMN section VARCHAR(120) NULL COMMENT 'Chapter or section title' AFTER quote,
    ADD COLUMN note_block_id INT UNSIGNED NULL COMMENT 'The part of the notes, when target_type is note' AFTER section,
    ADD COLUMN client_key CHAR(36) NULL COMMENT 'Set by the device, so a question sent twice is kept once' AFTER note_block_id,
    MODIFY COLUMN target_type VARCHAR(20) NOT NULL COMMENT 'lesson | note | topic | challenge | wall_post | resource',
    ADD UNIQUE KEY uq_comments_client (user_id, client_key);
