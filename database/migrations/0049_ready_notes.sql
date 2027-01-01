-- Ready-made notes (database/notes): which notes came from which file, so that nothing is added twice.

ALTER TABLE notes
    ADD COLUMN ready_key VARCHAR(80) NULL COMMENT 'File in database/notes these notes were made from',
    ADD UNIQUE KEY uq_notes_ready_key (ready_key);
