-- SMART Circle v2: how often one connection may use a form (a "token bucket": it empties with use and
-- refills with time). The address itself is not stored, only a hash of it.

CREATE TABLE rate_limits (
    bucket     CHAR(64)     NOT NULL COMMENT 'SHA-256 of the form and the address',
    tokens     DOUBLE       NOT NULL,
    updated_at DOUBLE       NOT NULL COMMENT 'Unix time',
    PRIMARY KEY (bucket),
    KEY idx_rate_limits_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
