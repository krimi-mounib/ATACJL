# ATACJL V18.1.10 — Fix candidate

This candidate is based on V18.1.9 and preserves the existing ATACJL visual theme and English-only interface.

## Changes in this candidate

- New content inserts are wrapped in a transaction and are not reported as successful unless MySQL returns a valid, unique generated ID.
- Editing or deleting a content record is blocked when its ID is missing or duplicated, to avoid accidentally changing/deleting several rows at once.
- Gallery upload accepts up to 20 images in one selection.
- Gallery upload shows transfer progress, percentage, and a separate server/image-storage processing stage.
- The selected album featured image is moved to the first/primary mosaic position and visibly labelled FEATURED on the public gallery.
- Added a read-only SQL diagnostic script for the live content/gallery table IDs, indexes, duplicate records, and references.

## Important: live database repair is still required

The reported duplicate IDs (`0` and repeated `1`) are evidence that the live database may have older table definitions. `CREATE TABLE IF NOT EXISTS` does not update an existing table. This package deliberately does **not** guess at ID remapping or delete duplicate content.

Before final deployment, run:

`database/diagnostics/20261104_content_gallery_id_check.sql`

in phpMyAdmin against the live ATACJL database and save all result sets. The results are required to design a safe migration that preserves likes, comments, RSVPs, album featured-image links, and existing content. Do not run an improvised `ALTER TABLE` or delete duplicate rows.

## Verification performed for this candidate

- PHP syntax check: all PHP files passed.
- Security smoke tests: 17 passed.
- Authorization smoke tests: 6 passed.
- English-only smoke tests: 7 passed.
- JavaScript syntax check: passed.
- The live database integration test and browser upload test still require the hosted database/site.

## Deployment status

This is a fix candidate, not the final deployment package. Do not deploy it as the final database repair until the diagnostic results have been reviewed and the migration is prepared.
