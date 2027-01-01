-- SMART Circle v2: the writing studio. What to write and how is in files (database/writing). Here are a student's drafts, which
-- nobody else can see, the pieces they chose to send, the marking of those, and re-checks.

CREATE TABLE writing_drafts (
    id         INT UNSIGNED       NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED       NOT NULL,
    uid        CHAR(36)           NOT NULL COMMENT 'Made by the device, so that a draft can begin without internet',
    copy_of    CHAR(36)           NULL     COMMENT 'The draft this was split from: two devices changed it at the same time',
    device     CHAR(36)           NOT NULL COMMENT 'The device that saved it last',
    rev        INT UNSIGNED       NOT NULL DEFAULT 1,
    kind       VARCHAR(30)        NOT NULL,
    title      VARCHAR(150)       NOT NULL DEFAULT '',
    prompt     VARCHAR(500)       NOT NULL DEFAULT '',
    parts      MEDIUMTEXT         NOT NULL COMMENT 'JSON: part => words',
    edited_at  BIGINT UNSIGNED    NOT NULL COMMENT 'Milliseconds, by the clock of the device',
    created_at DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_writing_draft (user_id, uid),
    CONSTRAINT fk_writing_drafts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE writing_pieces (
    id           INT UNSIGNED       NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED       NOT NULL,
    send_key     CHAR(36)           NOT NULL COMMENT 'The same piece sent twice is stored once',
    draft_uid    CHAR(36)           NOT NULL,
    kind         VARCHAR(30)        NOT NULL,
    title        VARCHAR(150)       NOT NULL DEFAULT '',
    prompt       VARCHAR(500)       NOT NULL DEFAULT '',
    parts        MEDIUMTEXT         NOT NULL,
    words        SMALLINT UNSIGNED  NOT NULL DEFAULT 0,
    submitted_at DATETIME           NOT NULL DEFAULT CURRENT_TIMESTAMP,
    marks        TEXT               NULL COMMENT 'JSON: question => got_it, partly or not_yet',
    part_notes   TEXT               NULL COMMENT 'JSON: part => a note beside it',
    did_well     TEXT               NULL,
    off_track    TEXT               NULL,
    next_step    TEXT               NULL,
    marked_by    INT UNSIGNED       NULL,
    marked_at    DATETIME           NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_writing_piece (user_id, send_key),
    KEY ix_writing_marked (marked_at, submitted_at),
    CONSTRAINT fk_writing_pieces_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_writing_pieces_marker FOREIGN KEY (marked_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE writing_rechecks (
    id         INT UNSIGNED                     NOT NULL AUTO_INCREMENT,
    piece_id   INT UNSIGNED                     NOT NULL,
    reason     TEXT                             NOT NULL,
    status     ENUM('open', 'upheld', 'changed') NOT NULL DEFAULT 'open',
    reply      TEXT                             NULL,
    old_marks  TEXT                             NOT NULL,
    new_marks  TEXT                             NULL,
    decided_by INT UNSIGNED                     NULL,
    created_at DATETIME                         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME                         NULL,
    PRIMARY KEY (id),
    KEY ix_writing_rechecks_status (status, created_at),
    CONSTRAINT fk_writing_rechecks_piece FOREIGN KEY (piece_id) REFERENCES writing_pieces (id) ON DELETE CASCADE,
    CONSTRAINT fk_writing_rechecks_user FOREIGN KEY (decided_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
