# ATACJL V18.8.0 — Operations & Security

## Included
- Administrator-only, CSRF-protected, streamed SQL database backup download (`admin/backup.php`). No backup file is retained in the public web root.
- Repository regression runner: `php tests/run.php`; includes four existing smoke suites and PHP syntax validation. MySQL integration tests remain separately runnable against a disposable database.
- Production minified stylesheet at `assets/css/site.min.css`; source stylesheet retained at `assets/css/site.css`.
- Content Security Policy no longer permits inline styles. `style-src 'self'` and `style-src-attr 'none'` are enabled; presentation attributes have been migrated to classes, and dynamic visual states use predefined classes.

## Regression suite
Run `php tests/run.php` from the project root. It executes five smoke suites (including the new CSP/backup guard suite) and lints all PHP files. The local run for this release passed all five suites and all 80 PHP syntax checks. The two MySQL integration suites still require a separate disposable MySQL test database.

## Deployment
Upload the complete release archive, preserving `.env` and existing `storage` data. No SQL migration is required. Verify that the host supports Apache headers/rewrite and serves CSS from `/assets/css/site.min.css`.

## Backup note
The backup endpoint exports base tables and their data using the configured PDO connection; generated columns are recreated from table definitions rather than inserted as values. It streams the SQL file to the authenticated administrator and does not save it on disk. Test restore on a separate database before relying on it as a disaster-recovery copy.

## Verification boundaries
Local PHP syntax and smoke tests can be run from the project root. Live MySQL backup/restore, browser CSP enforcement, visual theme checks, and hosting-specific Apache behavior must be verified on the deployment host.
