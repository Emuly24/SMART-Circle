-- Greetings on the dashboard: the language a person chose, and the last ones they saw, so that none comes back too soon.
CREATE TABLE greeting_state (
    user_id  INT UNSIGNED NOT NULL,
    language VARCHAR(5)   NOT NULL DEFAULT 'mixed' COMMENT 'mixed | en | ny',
    slot     VARCHAR(20)  NOT NULL DEFAULT '' COMMENT 'The part of the day the current greeting belongs to',
    hello    VARCHAR(40)  NOT NULL DEFAULT '' COMMENT 'Which greeting and which line are shown now',
    recent   VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'The last five of each, newest first',
    PRIMARY KEY (user_id),
    CONSTRAINT fk_greeting_state_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
