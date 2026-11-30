# ATACJL V18.2.0 — release notes

## Gallery upload reliability
- Multiple selected images are now sent as individual sequential requests instead of one large multi-file request. This reduces the risk of shared-hosting `post_max_size`, request-size and execution-time failures.
- The upload progress bar reports browser transfer progress and per-image server completion.
- Successful images are committed individually. If a later image fails, previously saved images are retained and the file picker is reduced to the images that remain.
- Upload failures return structured JSON to the uploader and display a specific error message.
- PHP upload errors now distinguish server size limits, partial uploads, missing temporary folders and write failures.

## Gallery integrity
- Existing album and featured-image validation is retained.
- Existing ImgBB configuration and original image URL selection are retained.
- Newly uploaded photos do not receive like rows automatically; their like count starts at zero.
- The cleaned database adds primary keys and auto-increment protection to the legacy content and interaction tables, and a uniqueness constraint for a member's like on a given content item.

## Database
See `ATACJL_DATABASE_AUDIT.md` and the separate `ATACJL_DATABASE_CLEAN.sql` for the audit, import procedure and known orphan metadata references.

## Test status
PHP lint and the non-database smoke tests pass. Live MariaDB import, database integration tests and live ImgBB upload tests remain to be performed on the host.
