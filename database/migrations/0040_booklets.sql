-- Booklets made from notes: what the tutor says about each one, and the PDF files that were made already.

CREATE TABLE note_booklet_meta (
    note_id    INT UNSIGNED NOT NULL,
    objectives TEXT         NULL COMMENT 'One on each line: what the reader will be able to do',
    dedication VARCHAR(200) NULL,
    authors    VARCHAR(200) NULL COMMENT 'NULL = the person who made the notes',
    skipped    VARCHAR(100) NOT NULL DEFAULT '' COMMENT 'Suggestions of the checklist that the tutor skipped, with commas',
    updated_by INT UNSIGNED NULL,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (note_id),
    CONSTRAINT fk_booklet_meta_note FOREIGN KEY (note_id) REFERENCES notes (id) ON DELETE CASCADE,
    CONSTRAINT fk_booklet_meta_user FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE generated_booklets (
    note_id    INT UNSIGNED      NOT NULL,
    audience   VARCHAR(10)       NOT NULL COMMENT 'public | students',
    version    CHAR(40)          NOT NULL COMMENT 'Made from everything the booklet says: any change gives another version',
    path       VARCHAR(255)      NOT NULL COMMENT 'In storage/, served only through the access check',
    bytes      INT UNSIGNED      NOT NULL,
    pages      SMALLINT UNSIGNED NOT NULL,
    created_at DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (note_id, audience),
    CONSTRAINT fk_booklets_note FOREIGN KEY (note_id) REFERENCES notes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
