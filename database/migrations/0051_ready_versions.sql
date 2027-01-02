-- Ready-made notes: which version of the file the notes were made from, so that a better one is offered.

ALTER TABLE notes
    ADD COLUMN ready_version CHAR(8) NULL COMMENT 'Version of the file in database/notes; empty = before versions were kept' AFTER ready_key;
