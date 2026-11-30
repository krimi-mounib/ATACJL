# ATACJL V18.4.0 — Audit fixes, accounts & email, admin tools, performance

## IMPORTANT — do this right after uploading
1. Sign in as admin → **Admin → System health** → press **Repair database**.
   Your imported database was missing tables/columns the code needs (see "Database" below).
   Repairs only ADD things; nothing is deleted or changed. Take a hosting backup first as good practice.
2. Add email settings to your `.env` (see `.env.example`: MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD,
   MAIL_FROM, ADMIN_NOTIFY_EMAIL). Use the **Send a test email** button on System health to confirm.
3. Optional: review `database/optional/hide_test_content.sql` (hides "yo mate", "kimi" … test content).

## Bugs fixed
- **Mobile news and events lists**: titles were squeezed into a 26px column (CSS rule meant for project rows
  leaked into news rows). Titles now use the full width.
- **Contact form could not save** on the imported database (`ip_address` NOT NULL without default). Fixed in the
  form and by the database repair. The **admin inbox was always empty** (queried a non-existent `created_at`
  column) — fixed.
- **Volunteer form, admin Team page and Event assignments were broken** — their tables did not exist in the
  imported database. Created by the repair.
- Dark-mode contrast: contact card, stats band, about closing block, filters, "Sign in" button.
  Light-mode coral label on the navy stats band. Hero welcome label no longer fades to 40% opacity.
- Contact details numbering no longer skips a number when a field is empty.
- Sign-in / register card has side margins on phones.

## New features
- **Forgot / reset password** (single-use hashed tokens, 60-minute expiry, rate-limited, same answer whether or
  not the email exists). Reset page sends `Referrer-Policy: no-referrer`.
- **Email**: built-in SMTP client (SSL/STARTTLS) with PHP `mail()` fallback. Admin is emailed about new contact,
  membership and volunteer submissions.
- **Show/hide password** on every password field; live rules checklist (8+ chars, letter, number).
- **Privacy Policy and Terms** pages (review with a legal adviser), linked in the footer and the sign-up form.
- **Custom 404 page.**
- **Public pagination** on News and Projects (12 per page).
- **Share buttons** (native share, copy link, WhatsApp, Facebook) on news, projects and events;
  **Add to calendar (.ics)** on events; **Event** and **NewsArticle** structured data; **RSS feed** (`/feed.xml`).
- Print stylesheet.

## New admin tools
- **System health**: database check + one-click safe repair, PHP/extension/upload-limit/ImgBB/HTTPS/email checks,
  test-email button. The dashboard shows a banner whenever a repair is needed.
- **Comment moderation**: filter, hide/show, delete.
- **Activity log**: who did what.
- **Export data**: CSV for users, memberships, volunteers, messages, registrations, comments
  (Excel-safe UTF-8, spreadsheet-formula injection neutralised, no passwords).
- Labelled previously unlabelled admin form fields; clearer sidebar labels ("My dashboard" / "Admin overview");
  dashboard cards 2-per-row on phones; empty chart months show a baseline instead of a full bar.

## Accessibility / performance / security
- Minimum text size 12px (108 declarations raised); larger touch targets (44px hit areas on arrow buttons,
  40px links).
- **Fonts self-hosted** (no requests to Google; CSP tightened accordingly). Logo reduced from 227 KB to 19 KB
  (original kept in `docs/original-assets/`).
- `.htaccess`: gzip, browser caching, custom 404, blocks `.md/.sql/.log` files and `docs/`; `includes/` denied.
  Release notes moved from the web root to `docs/`.
- CSS/JS cache versions bumped (`site.css?v=1902`, `app.js?v=23`).

## Not in this release (planned)
Rich-text editor and multiple images per article, project draft/scheduling, ImgBB thumbnail storage,
full CSS consolidation, email-verification emails, newsletter signup.

## Testing performed
Run against a MariaDB loaded with your real `ATACJL_DATABASE_CLEAN.sql`: every page rendered without PHP errors;
repair (and its idempotence), contact/volunteer forms, SMTP delivery and full password-reset flow (via a fake SMTP
server), comment moderation, CSV export, access control (anonymous and member blocked), ICS, RSS (valid XML),
404 status, pagination, structured data, gallery regression, your 3 smoke suites and 2 database-integration suites.
Not testable here: real ImgBB uploads, and delivery through a real mail provider.

---
# V18.4.1 — email diagnostics and recovery (patch)

Reason: password-reset emails did not arrive on InfinityFree. Causes found: (1) InfinityFree blocks PHP `mail()`,
(2) no SMTP account was configured, (3) the admin account's email was `mounib1@localhost`, which can never
receive mail, and (4) the site gave no way to see why sending failed.

- **System health → Email**: "Send test email to…" (any address), shows the **last email attempt** with the exact
  reason and plain-language advice (wrong App password, port blocked, STARTTLS problem…). Warns when your own
  account email is not a real inbox.
- **System health → Account recovery link**: creates a one-time reset link (60 min) for any active account, with no
  email needed — send it to the member via WhatsApp/Messenger.
- `docs/EMAIL_SETUP.md`: step-by-step Gmail App-password setup; `.env.example` has a Gmail example.
- SMTP: `MAIL_VERIFY_PEER=0` diagnostic switch for hosts with a broken certificate bundle.
- Security: SMTP error messages never include credentials (a leak found and fixed during testing).
- Verified: STARTTLS (port 587) handshake, AUTH after encryption only, wrong-password reporting, delivery of
  UTF-8 subject/body, and the repair on your real database export (9 items → 0, all pages error-free).
