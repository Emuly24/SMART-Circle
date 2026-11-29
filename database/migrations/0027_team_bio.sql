-- SMART Circle v2: a short introduction for the public Team page (the admin and team tutors write their own
-- in My profile), and whether a team tutor appears on that page.

ALTER TABLE users
    ADD COLUMN bio VARCHAR(600) NULL COMMENT 'Short introduction for the Team page' AFTER honorific,
    ADD COLUMN on_team_page TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Shown on the public Team page (admin and active team tutors)' AFTER bio;
