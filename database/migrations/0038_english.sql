-- SMART Circle v2: the English word lists. The words themselves are files in database/english (built by tools/build-english.php),
-- not rows, so that they cost the database nothing. Here are only the tutor's corrections to them, and the summary a student
-- chooses to save. What someone reads or answers in the playground stays on their own device.

CREATE TABLE english_fixes (
    topic      VARCHAR(30)        NOT NULL,
    entry_id   SMALLINT UNSIGNED  NOT NULL COMMENT 'The number of the entry in its list',
    hidden     TINYINT(1)         NULL COMMENT '1 = not shown, 0 = shown though the list holds it back, NULL = as in the list',
    term       VARCHAR(200)       NULL COMMENT 'NULL = as in the list; the same for the next three',
    meaning    VARCHAR(500)       NULL,
    example    VARCHAR(500)       NULL,
    note       VARCHAR(500)       NULL,
    user_id    INT UNSIGNED       NULL,
    updated_at DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (topic, entry_id),
    CONSTRAINT fk_english_fixes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE english_progress (
    user_id    INT UNSIGNED       NOT NULL,
    topic      VARCHAR(30)        NOT NULL,
    words_read SMALLINT UNSIGNED  NOT NULL DEFAULT 0,
    answered   MEDIUMINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Playground questions answered',
    got_it     MEDIUMINT UNSIGNED NOT NULL DEFAULT 0,
    partly     MEDIUMINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, topic),
    CONSTRAINT fk_english_progress_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
