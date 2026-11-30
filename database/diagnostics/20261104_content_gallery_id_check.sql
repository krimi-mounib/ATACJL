-- ATACJL V18.1.10 pre-repair diagnostics (READ ONLY)
-- Run this in phpMyAdmin > SQL on the live ATACJL database.
-- It does not modify data. Save/export every result before any repair.

-- 1) ID column definitions and primary/unique indexes.
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_KEY
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('projects','news','events','gallery_albums','gallery_items')
  AND COLUMN_NAME = 'id'
ORDER BY TABLE_NAME;

-- 2) All indexes on the affected tables.
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME IN ('projects','news','events','gallery_albums','gallery_items')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;

-- 3) Duplicate and zero IDs. Each result should be empty on a healthy schema.
SELECT 'projects' AS table_name, id, COUNT(*) AS copies FROM projects GROUP BY id HAVING COUNT(*) > 1 OR id = 0
UNION ALL
SELECT 'news', id, COUNT(*) FROM news GROUP BY id HAVING COUNT(*) > 1 OR id = 0
UNION ALL
SELECT 'events', id, COUNT(*) FROM events GROUP BY id HAVING COUNT(*) > 1 OR id = 0
UNION ALL
SELECT 'gallery_albums', id, COUNT(*) FROM gallery_albums GROUP BY id HAVING COUNT(*) > 1 OR id = 0
UNION ALL
SELECT 'gallery_items', id, COUNT(*) FROM gallery_items GROUP BY id HAVING COUNT(*) > 1 OR id = 0;

-- 4) Current row counts and ID ranges.
SELECT 'projects' AS table_name, COUNT(*) AS rows_total, MIN(id) AS min_id, MAX(id) AS max_id FROM projects
UNION ALL SELECT 'news', COUNT(*), MIN(id), MAX(id) FROM news
UNION ALL SELECT 'events', COUNT(*), MIN(id), MAX(id) FROM events
UNION ALL SELECT 'gallery_albums', COUNT(*), MIN(id), MAX(id) FROM gallery_albums
UNION ALL SELECT 'gallery_items', COUNT(*), MIN(id), MAX(id) FROM gallery_items;

-- 5) References that may need coordinated remapping if IDs are repaired.
SELECT 'likes' AS source_table, content_type AS reference_type, content_id AS referenced_id, COUNT(*) AS references_total
FROM likes WHERE content_type IN ('project','news','event','gallery') GROUP BY content_type, content_id
UNION ALL
SELECT 'comments', content_type, content_id, COUNT(*)
FROM comments WHERE content_type IN ('project','news','event','gallery') GROUP BY content_type, content_id;

SELECT 'event_rsvps' AS source_table, event_id AS referenced_id, COUNT(*) AS references_total FROM event_rsvps GROUP BY event_id
UNION ALL
SELECT 'event_members', event_id, COUNT(*) FROM event_members GROUP BY event_id;

-- 6) Foreign keys involving these tables.
SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE()
  AND (TABLE_NAME IN ('projects','news','events','gallery_albums','gallery_items')
       OR REFERENCED_TABLE_NAME IN ('projects','news','events','gallery_albums','gallery_items'))
  AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME, CONSTRAINT_NAME;

-- 7) Inspect the actual duplicate records (read-only). Keep these rows for mapping.
SELECT 'projects' AS table_name, id, title_en AS title, category, created_at FROM projects
WHERE id IN (SELECT id FROM projects GROUP BY id HAVING COUNT(*) > 1 OR id = 0)
ORDER BY id, created_at;

SELECT 'news' AS table_name, id, title_en AS title, category, published_at AS record_date FROM news
WHERE id IN (SELECT id FROM news GROUP BY id HAVING COUNT(*) > 1 OR id = 0)
ORDER BY id, published_at;

SELECT 'events' AS table_name, id, title_en AS title, location AS category, event_date AS record_date FROM events
WHERE id IN (SELECT id FROM events GROUP BY id HAVING COUNT(*) > 1 OR id = 0)
ORDER BY id, event_date;

SELECT 'gallery_albums' AS table_name, id, title, category, created_at FROM gallery_albums
WHERE id IN (SELECT id FROM gallery_albums GROUP BY id HAVING COUNT(*) > 1 OR id = 0)
ORDER BY id, created_at;

SELECT 'gallery_items' AS table_name, id, image_path AS title, category, uploaded_at AS record_date FROM gallery_items
WHERE id IN (SELECT id FROM gallery_items GROUP BY id HAVING COUNT(*) > 1 OR id = 0)
ORDER BY id, uploaded_at;
