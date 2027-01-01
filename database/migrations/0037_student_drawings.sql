-- SMART Circle v2: drawings and photos of paper that students add to answers, questions and the entry quiz, and the
-- tutor's writing on them. The tutor's marks are a layer of their own: the student's drawing never changes.

CREATE TABLE answer_attachments (
    id                INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    user_id           INT UNSIGNED      NULL COMMENT 'The student; NULL for an applicant',
    application_id    INT UNSIGNED      NULL COMMENT 'Working in the entry quiz',
    entry_question_id INT UNSIGNED      NULL,
    submission_id     INT UNSIGNED      NULL COMMENT 'An answer in an exam, assignment or exercise',
    question_id       INT UNSIGNED      NULL,
    comment_id        INT UNSIGNED      NULL COMMENT 'A question asked under a lesson or notes',
    kind              VARCHAR(10)       NOT NULL DEFAULT 'drawing' COMMENT 'drawing | photo',
    stage             VARCHAR(20)       NOT NULL DEFAULT 'answer' COMMENT 'answer | late (after the end of an exam) | revision (after marking)',
    file_path         VARCHAR(255)      NOT NULL,
    mime              VARCHAR(20)       NOT NULL,
    width             SMALLINT UNSIGNED NOT NULL,
    height            SMALLINT UNSIGNED NOT NULL,
    bytes             INT UNSIGNED      NOT NULL,
    strokes           MEDIUMTEXT        NULL COMMENT 'JSON: the drawing itself, so that it can be opened and changed',
    client_key        CHAR(36)          NULL COMMENT 'Sent twice by a device after a lost reply: stored once',
    created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_answer_attachments_key (client_key),
    KEY idx_answer_attachments_answer (submission_id, question_id),
    KEY idx_answer_attachments_comment (comment_id),
    KEY idx_answer_attachments_application (application_id, entry_question_id),
    KEY idx_answer_attachments_user (user_id),
    CONSTRAINT fk_answer_attachments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_answer_attachments_application FOREIGN KEY (application_id) REFERENCES applications (id) ON DELETE CASCADE,
    CONSTRAINT fk_answer_attachments_entry_question FOREIGN KEY (entry_question_id) REFERENCES entry_quiz_questions (id) ON DELETE CASCADE,
    CONSTRAINT fk_answer_attachments_submission FOREIGN KEY (submission_id) REFERENCES submissions (id) ON DELETE CASCADE,
    CONSTRAINT fk_answer_attachments_question FOREIGN KEY (question_id) REFERENCES questions (id) ON DELETE CASCADE,
    CONSTRAINT fk_answer_attachments_comment FOREIGN KEY (comment_id) REFERENCES comments (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE answer_feedback_layers (
    attachment_id INT UNSIGNED NOT NULL,
    tutor_id      INT UNSIGNED NULL,
    file_path     VARCHAR(255) NOT NULL COMMENT 'See-through PNG, the same size as the drawing',
    bytes         INT UNSIGNED NOT NULL,
    strokes       MEDIUMTEXT   NULL,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (attachment_id),
    CONSTRAINT fk_answer_feedback_layers_attachment FOREIGN KEY (attachment_id) REFERENCES answer_attachments (id) ON DELETE CASCADE,
    CONSTRAINT fk_answer_feedback_layers_tutor FOREIGN KEY (tutor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE entry_quiz_questions
    ADD COLUMN allow_drawing TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Applicants may show their working';
