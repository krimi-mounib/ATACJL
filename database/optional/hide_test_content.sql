-- ATACJL — OPTIONAL: hide obvious test content from the public site.
-- Review first. Nothing is deleted: these rows are only UNPUBLISHED (reversible with is_published = 1).
-- Found in the imported database:  news #2 "hey there welcome to atacjl", news #3 "yo mate",
--                                  event #3 "kimi" (dated 1999), event #4 "keykey".
-- Run in phpMyAdmin > SQL after taking a backup. Edit the ID lists if you disagree.

UPDATE news   SET is_published = 0 WHERE id IN (2, 3);
UPDATE events SET is_published = 0 WHERE id IN (3, 4);

-- To permanently delete instead (cannot be undone), replace UPDATE with:
--   DELETE FROM news   WHERE id IN (2, 3);
--   DELETE FROM events WHERE id IN (3, 4);
