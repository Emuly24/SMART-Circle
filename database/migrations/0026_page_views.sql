-- SMART Circle v2: site visits for the admin's activity report (pages seen and time spent).
-- No IP address and no browser fingerprint: a random visitor cookie (stored here only as a hash), the
-- signed-in member if any, the page address with ids and codes removed, the referring site's name and
-- the kind of device. Time on a page is the gap to the visitor's next page (up to 30 minutes).
-- Rows older than 180 days are removed automatically.

CREATE TABLE page_views (
    id          BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    visitor     CHAR(16)         NOT NULL COMMENT 'Hash of the random visitor cookie',
    user_id     INT UNSIGNED     NULL,
    role        VARCHAR(20)      NOT NULL DEFAULT 'guest',
    path        VARCHAR(190)     NOT NULL COMMENT 'e.g. /notes/{id}',
    referrer    VARCHAR(100)     NULL COMMENT 'Another site that sent the visitor (host only)',
    device      VARCHAR(10)      NOT NULL DEFAULT 'desktop' COMMENT 'mobile | tablet | desktop',
    seconds     INT UNSIGNED     NULL COMMENT 'Time until the next page of the same visit',
    created_at  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_page_views_time (created_at),
    KEY idx_page_views_visitor (visitor, created_at),
    CONSTRAINT fk_page_views_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
