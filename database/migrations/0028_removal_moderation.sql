-- SMART Circle v2: the admin can remove a member or a message.
-- Removing a member closes the account and hides who they were everywhere ("Former member"); the details are
-- kept here so it can be undone. Removing a message empties it where it was written and leaves a line saying the
-- admin removed it; what it said, and why it went, are kept here for the admin only.

CREATE TABLE removed_members (
    user_id    INT UNSIGNED NOT NULL,
    snapshot   TEXT         NOT NULL COMMENT 'JSON: name, phone, email, guardian and statuses, to undo the removal',
    reason     VARCHAR(500) NOT NULL,
    removed_by INT UNSIGNED NULL,
    removed_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_removed_members_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_removed_members_by FOREIGN KEY (removed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE moderation_log (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    target_type VARCHAR(20)  NOT NULL COMMENT 'message | comment | community_post | community_reply | wall_post',
    target_id   INT UNSIGNED NOT NULL,
    author_id   INT UNSIGNED NULL,
    original    MEDIUMTEXT   NOT NULL COMMENT 'JSON: the text and status before it was removed (admin only)',
    link        VARCHAR(255) NOT NULL DEFAULT '',
    reason      VARCHAR(500) NOT NULL,
    removed_by  INT UNSIGNED NULL,
    removed_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    restored_by INT UNSIGNED NULL,
    restored_at DATETIME     NULL,
    PRIMARY KEY (id),
    KEY idx_moderation_log_target (target_type, target_id),
    KEY idx_moderation_log_author (author_id),
    CONSTRAINT fk_moderation_log_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_moderation_log_removed_by FOREIGN KEY (removed_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_moderation_log_restored_by FOREIGN KEY (restored_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Erasing one person must not take other people's replies with it.
ALTER TABLE comments DROP FOREIGN KEY fk_comments_user;
ALTER TABLE comments MODIFY user_id INT UNSIGNED NULL;
ALTER TABLE comments ADD CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL;
