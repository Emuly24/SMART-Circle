-- Classes of a school (for example Form 2 East). A class teacher ticks what the class has covered; school-wide ticks stay.

CREATE TABLE school_classes (
    id         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    school_id  INT UNSIGNED     NOT NULL,
    form       TINYINT UNSIGNED NOT NULL,
    name       VARCHAR(30)      NOT NULL COMMENT 'East, A, Blue ...',
    created_by INT UNSIGNED     NULL,
    created_at DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ended_at   DATETIME         NULL COMMENT 'Set when its school year is over; its ticks then count for nobody',
    PRIMARY KEY (id),
    KEY idx_school_classes_school (school_id, form, ended_at),
    CONSTRAINT fk_school_classes_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
    CONSTRAINT fk_school_classes_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE class_teachers (
    class_id   INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    subject    VARCHAR(20)  NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (class_id, user_id, subject),
    KEY idx_class_teachers_user (user_id),
    CONSTRAINT fk_class_teachers_class FOREIGN KEY (class_id) REFERENCES school_classes (id) ON DELETE CASCADE,
    CONSTRAINT fk_class_teachers_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE class_coverage (
    class_id    INT UNSIGNED NOT NULL,
    topic_id    INT UNSIGNED NOT NULL,
    status      VARCHAR(20)  NOT NULL COMMENT 'covered | covering | next | not_yet (taken back: closes the topic for the class)',
    taught_on   DATE         NULL,
    reported_by INT UNSIGNED NULL,
    reported_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (class_id, topic_id),
    KEY idx_class_coverage_topic (topic_id),
    CONSTRAINT fk_class_coverage_class FOREIGN KEY (class_id) REFERENCES school_classes (id) ON DELETE CASCADE,
    CONSTRAINT fk_class_coverage_topic FOREIGN KEY (topic_id) REFERENCES topics (id) ON DELETE CASCADE,
    CONSTRAINT fk_class_coverage_user FOREIGN KEY (reported_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every change to a tick, for a class or the whole school. Never changed or deleted by the site.
CREATE TABLE coverage_log (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    school_id   INT UNSIGNED    NOT NULL,
    class_id    INT UNSIGNED    NULL COMMENT 'NULL = the whole school',
    topic_id    INT UNSIGNED    NOT NULL,
    from_status VARCHAR(20)     NULL,
    to_status   VARCHAR(20)     NULL,
    taught_on   DATE            NULL,
    reason      VARCHAR(300)    NULL,
    user_id     INT UNSIGNED    NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_coverage_log_school (school_id, id),
    KEY idx_coverage_log_class (class_id, id),
    CONSTRAINT fk_coverage_log_school FOREIGN KEY (school_id) REFERENCES schools (id) ON DELETE CASCADE,
    CONSTRAINT fk_coverage_log_class FOREIGN KEY (class_id) REFERENCES school_classes (id) ON DELETE CASCADE,
    CONSTRAINT fk_coverage_log_topic FOREIGN KEY (topic_id) REFERENCES topics (id) ON DELETE CASCADE,
    CONSTRAINT fk_coverage_log_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE student_profiles
    ADD COLUMN class_id INT UNSIGNED NULL COMMENT 'Their class at school; chosen once by the student, changed by the tutor' AFTER school_id,
    ADD CONSTRAINT fk_student_profiles_class FOREIGN KEY (class_id) REFERENCES school_classes (id) ON DELETE SET NULL;

ALTER TABLE topic_exceptions
    ADD COLUMN note VARCHAR(300) NULL COMMENT 'The tutor''s note, shown to the student' AFTER reason;
