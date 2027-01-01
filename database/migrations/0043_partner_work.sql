-- Partner teachers: the syllabus with codes, terms and references; suggested changes; comments on notes; guest invitations.

ALTER TABLE topics
    ADD COLUMN code         VARCHAR(30)      NULL COMMENT 'Syllabus code, e.g. 2.3' AFTER unit,
    ADD COLUMN term         TINYINT UNSIGNED NULL COMMENT '1-3: the term it is usually taught' AFTER code,
    ADD COLUMN description  VARCHAR(1000)    NULL COMMENT 'What the topic is about, in a sentence or two' AFTER title,
    ADD COLUMN syllabus_ref VARCHAR(150)     NULL COMMENT 'Where the syllabus says so' AFTER objectives;

ALTER TABLE topic_suggestions
    ADD COLUMN kind      VARCHAR(10)  NOT NULL DEFAULT 'add' COMMENT 'add | edit | archive' AFTER id,
    ADD COLUMN target_id INT UNSIGNED NULL COMMENT 'The topic to change or archive' AFTER kind,
    ADD COLUMN details   TEXT         NULL COMMENT 'JSON. add: {code, term, ...}; edit: {field: {from, to}}' AFTER note,
    ADD CONSTRAINT fk_topic_suggestions_target FOREIGN KEY (target_id) REFERENCES topics (id) ON DELETE CASCADE;

-- Every change to a topic, with what it was before. Never changed or deleted by the site.
CREATE TABLE topic_versions (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    topic_id      INT UNSIGNED NOT NULL,
    action        VARCHAR(10)  NOT NULL COMMENT 'added | changed | archived | restored',
    changes       TEXT         NOT NULL COMMENT 'JSON {field: {from, to}}',
    suggestion_id INT UNSIGNED NULL,
    user_id       INT UNSIGNED NULL COMMENT 'The tutor who made or accepted the change',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_topic_versions_topic (topic_id, id),
    CONSTRAINT fk_topic_versions_topic FOREIGN KEY (topic_id) REFERENCES topics (id) ON DELETE CASCADE,
    CONSTRAINT fk_topic_versions_suggestion FOREIGN KEY (suggestion_id) REFERENCES topic_suggestions (id) ON DELETE SET NULL,
    CONSTRAINT fk_topic_versions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The talk between teachers and tutors about a set of notes. Students never see it.
CREATE TABLE note_comments (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    note_id     INT UNSIGNED NOT NULL,
    parent_id   INT UNSIGNED NULL COMMENT 'The comment this one answers',
    user_id     INT UNSIGNED NULL,
    body        TEXT         NOT NULL,
    resolved_at DATETIME     NULL,
    resolved_by INT UNSIGNED NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_note_comments_note (note_id, id),
    KEY idx_note_comments_user (user_id),
    CONSTRAINT fk_note_comments_note FOREIGN KEY (note_id) REFERENCES notes (id) ON DELETE CASCADE,
    CONSTRAINT fk_note_comments_parent FOREIGN KEY (parent_id) REFERENCES note_comments (id) ON DELETE CASCADE,
    CONSTRAINT fk_note_comments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_note_comments_resolver FOREIGN KEY (resolved_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE partner_profiles
    ADD COLUMN guest_until     DATETIME    NULL COMMENT 'Guest teaching ends by itself; NULL = until the tutor stops it' AFTER guest_since,
    ADD COLUMN guest_agreement VARCHAR(10) NULL COMMENT 'Version of GuestPresenterAgreement they agreed to' AFTER guest_until,
    ADD COLUMN guest_agreed_at DATETIME    NULL AFTER guest_agreement;

CREATE TABLE guest_invitations (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    topic_id    INT UNSIGNED NOT NULL,
    note        VARCHAR(500) NULL,
    until_day   DATE         NOT NULL COMMENT 'Last day to record; the invitation lapses after it',
    status      VARCHAR(10)  NOT NULL DEFAULT 'invited' COMMENT 'invited | accepted | declined | revoked',
    reply       VARCHAR(500) NULL,
    invited_by  INT UNSIGNED NULL,
    answered_at DATETIME     NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_guest_invitations_user (user_id, status),
    CONSTRAINT fk_guest_invitations_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_guest_invitations_topic FOREIGN KEY (topic_id) REFERENCES topics (id) ON DELETE CASCADE,
    CONSTRAINT fk_guest_invitations_by FOREIGN KEY (invited_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
