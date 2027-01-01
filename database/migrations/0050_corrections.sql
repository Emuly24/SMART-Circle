-- "I think something is wrong here": a student tells the tutor what looks wrong in a lesson or in notes. Every one is answered and kept.

CREATE TABLE content_corrections (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    target_type    VARCHAR(20)  NOT NULL COMMENT 'lesson | note',
    target_id      INT UNSIGNED NOT NULL,
    user_id        INT UNSIGNED NOT NULL,
    body           TEXT         NOT NULL COMMENT 'What looks wrong, and why',
    lesson_time_ms INT UNSIGNED NULL,
    status         VARCHAR(20)  NOT NULL DEFAULT 'open' COMMENT 'open | fixed (the student was right) | kept (it is correct as it is)',
    reply          TEXT         NULL,
    replied_by     INT UNSIGNED NULL,
    replied_at     DATETIME     NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_content_corrections_target (target_type, target_id, status),
    KEY idx_content_corrections_user (user_id, created_at),
    KEY idx_content_corrections_status (status, created_at),
    CONSTRAINT fk_content_corrections_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_content_corrections_replied_by FOREIGN KEY (replied_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
