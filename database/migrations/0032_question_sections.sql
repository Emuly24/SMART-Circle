-- SMART Circle v2: sections of a paper ("Section A: Mechanics. Answer all questions."). A section belongs to the
-- question bank, so it goes along when its questions are used in an exam, an assignment or notes.

CREATE TABLE question_sections (
    id           INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    form         TINYINT UNSIGNED NOT NULL,
    subject      VARCHAR(20)      NOT NULL,
    number       VARCHAR(20)      NULL COMMENT 'As the tutor writes it: A, 1, II',
    title        VARCHAR(200)     NOT NULL,
    instructions TEXT             NULL COMMENT 'Notes markup, shown before the first question',
    created_by   INT UNSIGNED     NULL,
    created_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_question_sections (form, subject),
    CONSTRAINT fk_question_sections_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE questions
    ADD COLUMN section_id INT UNSIGNED NULL AFTER topic_id,
    ADD CONSTRAINT fk_questions_section FOREIGN KEY (section_id) REFERENCES question_sections (id) ON DELETE SET NULL;
