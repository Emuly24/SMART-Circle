-- Practice for every topic: one page of questions, words, orders and practicals, kept as the text the tutor types.

CREATE TABLE practice_pages (
    topic_id     INT UNSIGNED NOT NULL,
    body         MEDIUMTEXT   NOT NULL COMMENT 'PracticeText format (docs/practice.md)',
    live         MEDIUMTEXT   NULL COMMENT 'What students see; NULL = not published',
    counts       VARCHAR(500) NOT NULL DEFAULT '{}' COMMENT 'JSON about live: questions, words, practicals, parts',
    is_public    TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Open to everyone, without an account',
    updated_by   INT UNSIGNED NULL,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    published_at DATETIME     NULL,
    PRIMARY KEY (topic_id),
    CONSTRAINT fk_practice_pages_topic FOREIGN KEY (topic_id) REFERENCES topics (id) ON DELETE CASCADE,
    CONSTRAINT fk_practice_pages_user FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Only what a student chose to save: totals, never single answers.
CREATE TABLE practice_progress (
    user_id    INT UNSIGNED       NOT NULL,
    topic_id   INT UNSIGNED       NOT NULL,
    answered   MEDIUMINT UNSIGNED NOT NULL DEFAULT 0,
    got_it     MEDIUMINT UNSIGNED NOT NULL DEFAULT 0,
    partly     MEDIUMINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, topic_id),
    KEY idx_practice_progress_topic (topic_id),
    CONSTRAINT fk_practice_progress_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_practice_progress_topic FOREIGN KEY (topic_id) REFERENCES topics (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
