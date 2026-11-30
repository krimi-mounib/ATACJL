# ATACJL V18.9.0

Built on V18.8.0. Nothing was removed; existing pages, data and URLs are unchanged. No required SQL migration (the email log table is created from Admin → System health → Repair database, or with `database/migrations/20261110_add_mail_log.sql`).

## Reliability
- **Email delivery log** (`admin/email-log.php`, sidebar “Email log”). Every send attempt (password reset, confirmation, notifications, test email) is recorded with recipient, subject, method and outcome. Message bodies are never stored. “Accepted” means the mail server took the message; it cannot prove inbox delivery.
- **Dashboard alert** when emails failed in the last 7 days, linking to the log.
- **Restore-test tool** (`scripts/restore-database.php`, command line only). Replays a backup from `admin/backup.php` into a separate disposable database, lists missing tables, and with `--compare` compares row counts with the live database (read-only). It refuses to run against `DB_NAME`, requires a target name containing test/tmp/temp/restore/scratch/disposable/sandbox, and requires `--confirm`.

## Email address pre-check (new)
The confirmation link (already in V18.6) remains the only real proof that someone owns an inbox. This release adds a check *before* the account is created or the address is changed:
- rejects example/test addresses and **disposable / throwaway domains** (built-in list; add more in `.env` with `EXTRA_BLOCKED_EMAIL_DOMAINS="a.com,b.net"`);
- checks with DNS that the domain **exists and can receive mail** (MX, or A/AAAA records). If the host's DNS resolver is unavailable the check is skipped, so real people are never blocked by a server problem;
- recognises typos of popular providers (gmial.com → gmail.com, topnet.tm → topnet.tn) and says “Did you mean …?”; on the registration form the same hint appears as soon as the field loses focus, with a one-click “Use this address”.
Applied in `pages/register.php` and when an unverified member edits their email in `member/profile.php`. Code: `includes/emailcheck.php`. It cannot (and deliberately does not) probe whether a specific mailbox exists: that is unreliable and many providers treat it as abuse.

## Motion (new)
`assets/css/motion.css` + `assets/js/motion.js`, loaded on every page:
- **Coin-flip logo:** flips once on arrival (once per browser session), then on hover, focus or tap. Header and footer logos.
- **Scroll reveal:** content blocks below the fold fade and rise in, staggered. Skipped in admin/member areas.
- **Count-up numbers** for the homepage statistics.
- **Hero text rise-in**, **arrow links that nudge** on hover, and a thin **reading-progress bar** on public pages.
All of it is switched off for visitors who set “reduce motion” in their device, and the site works the same without JavaScript.

## Deployment
1. Upload the archive, keeping `.env` and `storage/`.
2. Admin → System health → Repair database (adds `mail_log`).
3. Send a test email; confirm it appears in Email log.
4. Try registering with `test@gmial.com` and `test@mailinator.com` to see the new messages.

## Restore test (do this once, on a scratch database)
    php scripts/restore-database.php --file=backup.sql --target=atacjl_restore_test --confirm --compare

## Verification boundaries
This release was edited in an environment without PHP or MySQL, so the PHP has NOT been linted or executed. The motion script and the registration typo hint were exercised in headless Chromium; the SQL splitter and typo-suggestion logic were checked with equivalent Python models. Before deploying run `php tests/run.php` locally and test on a staging copy.

## Not included
Translation management (the site is English-only), member renewals, event waiting lists/attendance and PDF impact reports (need schema design; planned for later releases).
