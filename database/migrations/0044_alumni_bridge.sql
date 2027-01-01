-- Alumni Bridge: alumni are helped with their own applications first; once the tutor marks them settled in, they help students.

ALTER TABLE alumni_profiles
    ADD COLUMN stage            VARCHAR(15)  NOT NULL DEFAULT 'not_started' COMMENT 'not_started | preparing | submitted | waiting | admitted | settling_in | settled' AFTER left_year,
    ADD COLUMN next_step        VARCHAR(300) NULL COMMENT 'Agreed with the tutor or coordinator' AFTER stage,
    ADD COLUMN settled_asked_at DATETIME     NULL COMMENT 'They told us they have settled in' AFTER next_step,
    ADD COLUMN settled_in_at    DATE         NULL AFTER settled_asked_at,
    ADD COLUMN verified_by      INT UNSIGNED NULL COMMENT 'Who confirmed that they settled in' AFTER settled_in_at,
    ADD COLUMN muted_at         DATETIME     NULL COMMENT 'May read but not write' AFTER verified_by,
    ADD CONSTRAINT fk_alumni_profiles_verified FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE SET NULL;

UPDATE alumni_profiles SET stage = 'admitted' WHERE now_doing IN ('university', 'college', 'tvet');
UPDATE alumni_profiles SET stage = 'waiting' WHERE now_doing = 'waiting';

CREATE TABLE alumni_application_steps (
    user_id    INT UNSIGNED NOT NULL,
    step_key   VARCHAR(20)  NOT NULL,
    status     VARCHAR(10)  NOT NULL DEFAULT 'todo' COMMENT 'todo | doing | done',
    notes      VARCHAR(500) NULL,
    helped_by  VARCHAR(150) NULL COMMENT 'Who helped: tutor, coordinator, partner teacher or another alumnus',
    updated_by INT UNSIGNED NULL,
    updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, step_key),
    CONSTRAINT fk_alumni_steps_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_alumni_steps_by FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alumni_guidance_posts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    author_id    INT UNSIGNED NULL,
    topic        VARCHAR(20)  NOT NULL,
    title        VARCHAR(150) NOT NULL,
    body         TEXT         NOT NULL,
    link         VARCHAR(300) NULL COMMENT 'Official page (https only)',
    status       VARCHAR(10)  NOT NULL DEFAULT 'pending' COMMENT 'draft | pending | published | hidden',
    verified_by  INT UNSIGNED NULL,
    verified_at  DATETIME     NULL,
    pinned       TINYINT(1)   NOT NULL DEFAULT 0,
    is_public    TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Shown on the public page; only the tutor decides',
    published_at DATETIME     NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_alumni_guidance_list (status, pinned),
    CONSTRAINT fk_alumni_guidance_author FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_alumni_guidance_verified FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alumni_story_cards (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    headline    VARCHAR(120) NOT NULL,
    started     VARCHAR(600) NOT NULL COMMENT 'Where I started',
    helped      VARCHAR(600) NOT NULL COMMENT 'What SMART Circle helped me do',
    now_text    VARCHAR(600) NOT NULL COMMENT 'Where I am now',
    on_public   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'The alumnus agrees to the public page',
    show_photo  TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'The alumnus agrees to their profile photo there',
    status      VARCHAR(10)  NOT NULL DEFAULT 'pending' COMMENT 'pending | approved | hidden',
    featured    TINYINT(1)   NOT NULL DEFAULT 0,
    approved_by INT UNSIGNED NULL,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_alumni_story_user (user_id),
    CONSTRAINT fk_alumni_story_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_alumni_story_approved FOREIGN KEY (approved_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alumni_help_requests (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NULL,
    from_role  VARCHAR(10)  NOT NULL COMMENT 'alumni | student',
    form       TINYINT UNSIGNED NULL COMMENT 'Form of the student when they asked',
    topic      VARCHAR(20)  NOT NULL,
    question   VARCHAR(1000) NOT NULL,
    status     VARCHAR(10)  NOT NULL DEFAULT 'open' COMMENT 'open | answered | hidden',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_alumni_help_list (from_role, status),
    CONSTRAINT fk_alumni_help_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE alumni_help_answers (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NULL COMMENT 'Answered by',
    body        TEXT         NULL,
    guide_id    INT UNSIGNED NULL COMMENT 'Checked and pinned guidance they point to',
    status      VARCHAR(10)  NOT NULL DEFAULT 'visible' COMMENT 'visible | hidden',
    verified_by INT UNSIGNED NULL,
    pinned      TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_alumni_answers_request (request_id),
    CONSTRAINT fk_alumni_answers_request FOREIGN KEY (request_id) REFERENCES alumni_help_requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_alumni_answers_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_alumni_answers_guide FOREIGN KEY (guide_id) REFERENCES alumni_guidance_posts (id) ON DELETE CASCADE,
    CONSTRAINT fk_alumni_answers_verified FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Drafts for the tutor to check, complete and publish. Nobody else sees them. They hold no dates, fees or figures on purpose.
INSERT INTO alumni_guidance_posts (topic, title, body, status) VALUES
('forms', 'How to get and fill in an application form', 'Get the form from the institution itself: its own website, its office, or the notice it publishes. Do not buy a form from someone who is not from the institution.\n\n1. Read the whole form once before you write anything.\n2. Write a first copy on plain paper.\n3. Use the same names, in the same order, as on your certificate.\n4. Ask someone to read it before you send it.\n5. Keep a copy, and write down the day you sent it.', 'draft'),
('nche', 'Applying for a place through NCHE', 'The National Council for Higher Education (NCHE) runs selection into public universities. It announces when applications open and close, and how to apply.\n\n1. Read the newest announcement from NCHE itself.\n2. Write down the closing date it gives.\n3. List the programmes you want, in order, and check the subjects each one asks for.\n4. Apply, and keep the proof that you applied.\n\nTutor: add the official link and check every step against the newest announcement before you publish this.', 'draft'),
('loans', 'Asking for a student loan or grant', 'The Higher Education Students’ Loans and Grants Board helps students who cannot pay for their studies. It announces when applications open, who may apply and which papers it needs.\n\n1. Read the newest announcement from the loans board itself.\n2. Collect the papers it asks for early: some need a signature or a stamp.\n3. Fill in the form honestly. What you write is checked.\n4. Remember that a loan is paid back after your studies. Ask how, before you sign.\n\nTutor: add the official link and check every step before you publish this.', 'draft'),
('documents', 'Papers to prepare before applications open', 'Most applications ask for papers that take time to get. Start early.\n\n- Your certificate or statement of results, and clear copies\n- Proof of who you are\n- Photos, if the form asks for them\n- Names and phone numbers of people who know your work, after you have asked them\n\nKeep the papers in one envelope, and a photo of each on a phone.', 'draft'),
('story', 'Telling your story clearly and honestly', 'Many forms ask you to write about yourself. Write what is true; a simple true story is stronger than a big one.\n\n1. Start with one real moment: something you saw, fixed, grew or wondered about.\n2. Say what you learned from it.\n3. Say what you want to study, and how the two fit together.\n4. Say how others will gain from it.\n5. Read it aloud, and take out every sentence you would not say to a friend.', 'draft');
