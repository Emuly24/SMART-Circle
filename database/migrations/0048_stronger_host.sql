-- For features of a stronger host: messages to a phone that is not on the site (web push), and site visits added up per day,
-- so that the history stays after the single visits are deleted (180 days).

CREATE TABLE push_subscriptions (
    id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED    NOT NULL,
    endpoint      VARCHAR(500)    NOT NULL COMMENT 'Address at the push service of the browser',
    endpoint_hash CHAR(64)        NOT NULL,
    public_key    VARCHAR(100)    NOT NULL COMMENT 'p256dh of the browser',
    auth_secret   VARCHAR(40)     NOT NULL,
    last_id       BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Newest notification already sent here',
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_push_endpoint (endpoint_hash),
    KEY idx_push_user (user_id),
    CONSTRAINT fk_push_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE visit_days (
    day      DATE         NOT NULL,
    views    INT UNSIGNED NOT NULL,
    visitors INT UNSIGNED NOT NULL COMMENT 'Different visitors on that day',
    members  INT UNSIGNED NOT NULL COMMENT 'Different signed-in members on that day',
    seconds  INT UNSIGNED NOT NULL COMMENT 'Time on the site, everyone together',
    PRIMARY KEY (day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO scheduled_jobs (name, interval_minutes) VALUES ('visit_days', 720), ('push', 1), ('worker', 1);
