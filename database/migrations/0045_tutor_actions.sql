-- Work that is waiting for the tutor: one row for each thing, so that each is emailed once at most.

CREATE TABLE tutor_actions (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    type       VARCHAR(20)  NOT NULL COMMENT 'application | guardian | recheck | writing | join | lesson | migration | report | private | alumni',
    ref        VARCHAR(60)  NOT NULL COMMENT 'Which one: with the type, the event id',
    title      VARCHAR(200) NOT NULL COMMENT 'A name and a reference at most: this is what the email shows',
    link       VARCHAR(200) NOT NULL,
    status     VARCHAR(10)  NOT NULL DEFAULT 'open' COMMENT 'open | done',
    raised_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    emailed_at DATETIME     NULL,
    batch      CHAR(16)     NULL COMMENT 'The email it went out in',
    done_at    DATETIME     NULL,
    done_by    INT UNSIGNED NULL COMMENT 'Empty: closed by itself when the work was done',
    PRIMARY KEY (id),
    UNIQUE KEY uq_tutor_actions_event (type, ref),
    KEY idx_tutor_actions_open (status, emailed_at, raised_at),
    CONSTRAINT fk_tutor_actions_done_by FOREIGN KEY (done_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tutor_action_mutes (
    type      VARCHAR(20)  NOT NULL,
    until_at  DATETIME     NOT NULL,
    muted_by  INT UNSIGNED NULL,
    PRIMARY KEY (type),
    CONSTRAINT fk_tutor_action_mutes_by FOREIGN KEY (muted_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO scheduled_jobs (name, interval_minutes) VALUES ('actions', 1);
