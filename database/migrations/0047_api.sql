-- The programming interface (/api/v1): devices that are signed in, answers kept for repeated requests, and what each device has.

CREATE TABLE api_devices (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED    NOT NULL,
    name          VARCHAR(80)     NOT NULL COMMENT 'As the device calls itself',
    platform      VARCHAR(20)     NOT NULL DEFAULT 'other' COMMENT 'android | ios | windows | macos | web | other',
    token_hash    CHAR(64)        NOT NULL COMMENT 'The refresh token in use (only its hash)',
    previous_hash CHAR(64)        NULL COMMENT 'The one before: good for a few seconds when an answer was lost',
    password_mark CHAR(16)        NOT NULL COMMENT 'Changes with the password: a new password signs devices out',
    rotated_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at    DATETIME        NOT NULL,
    last_seen_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    revoked_at    DATETIME        NULL,
    revoked_why   VARCHAR(20)     NULL COMMENT 'logout | member | reuse | too_many',
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_api_devices_user (user_id, revoked_at),
    CONSTRAINT fk_api_devices_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE api_idempotency (
    user_id      INT UNSIGNED      NOT NULL,
    key_hash     CHAR(64)          NOT NULL,
    request_hash CHAR(64)          NOT NULL COMMENT 'The same key with something else in it is a mistake',
    status       SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0 = being worked on',
    body         MEDIUMTEXT        NULL,
    created_at   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, key_hash),
    KEY idx_api_idempotency_created (created_at),
    CONSTRAINT fk_api_idempotency_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE api_sync_states (
    user_id         INT UNSIGNED NOT NULL,
    client          VARCHAR(40)  NOT NULL COMMENT 'Random id made by the device',
    cursor_id       CHAR(32)     NOT NULL,
    state           MEDIUMTEXT   NOT NULL COMMENT 'JSON: collection => id => fingerprint of what the device has',
    previous_cursor CHAR(32)     NULL,
    previous_state  MEDIUMTEXT   NULL COMMENT 'In case the last answer never arrived',
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, client),
    CONSTRAINT fk_api_sync_states_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
