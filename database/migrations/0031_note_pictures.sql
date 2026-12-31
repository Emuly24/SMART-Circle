-- SMART Circle v2: what a picture in notes shows, in words, for students who cannot see it (screen readers, or
-- pictures that did not load on a slow connection). The caption (body) stays the text under the picture.

ALTER TABLE note_blocks
    ADD COLUMN alt VARCHAR(300) NULL COMMENT 'image: what it shows, in words' AFTER body;
