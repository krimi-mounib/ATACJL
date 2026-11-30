<p align="center"><img src="docs/screenshots/banner.svg" alt="ATACJL" width="100%"></p>

# ATACJL — Association Website & Community Platform

A full‑stack PHP/MySQL web platform for **ATACJL**, a youth and cultural association in Hammam Sousse, Tunisia. It combines a public website, a members' area and a complete admin back office to manage projects, news, events, gallery, memberships and volunteers.

> Version **18.10.5** · Plain PHP 8 (no framework) · MySQL/MariaDB · Apache

## Screenshots

| Public home (dark) | Public home (new design) |
|---|---|
| ![Home dark](docs/screenshots/01-home-dark-classic.jpg) | ![Home new design](docs/screenshots/02-home-new-design.jpg) |

| Admin overview | Admin — projects |
|---|---|
| ![Admin overview](docs/screenshots/03-admin-overview.jpg) | ![Admin projects](docs/screenshots/04-admin-projects.jpg) |

| Member profile |
|---|
| ![Member profile](docs/screenshots/05-member-profile.jpg) |

## Features

- **Public site** — home, about, projects, news, events (with `.ics` calendar export), gallery, contact, search with suggestions, RSS feed, sitemap
- **Accounts** — registration, email verification, password reset, login throttling
- **Member space** — dashboard, profile, events, member directory, participation claims
- **Admin panel** — users & bulk actions, memberships, volunteers, messages, content editor, page content, gallery, team, activity log, email log, backup/export, system health
- **Two UI styles** (Classic / New design) × **light / dark / system** theme, shared across public, member and admin
- **Security** — CSRF/form protection, rate limiting, CSP‑friendly assets, role‑based authorization, prepared statements
- **Email** over SMTP (Gmail, Brevo, Mailjet…) with a mail log
- **Smoke tests** for authorization, security, CSP, email and UI

## Architecture

![Architecture](docs/screenshots/architecture.svg)

```
├── admin/        back office
├── member/       members' space
├── pages/        public pages
├── api/          JSON API (v1) + search suggestions
├── includes/     config, db, auth, security, mailer, helpers
├── assets/       css, js, fonts, images
├── database/     install.sql, migrations, diagnostics
├── scripts/      create-admin, restore-database, image variants (CLI)
├── tests/        smoke & integration tests
├── docs/         setup guides and release notes
└── storage/      private runtime files (not versioned)
```

## Getting started

**Requirements:** PHP 8.1+, MySQL 5.7+/MariaDB 10.3+, Apache with `mod_rewrite`.

```bash
git clone https://github.com/<your-username>/atacjl.git
cd atacjl

# 1. Configure environment
cp .env.example .env        # then fill in DB_* and MAIL_* values

# 2. Create the database and import the schema
mysql -u <user> -p <database> < database/install.sql

# 3. Create the first administrator (CLI only)
php scripts/create-admin.php

# 4. Point your web server's document root to this folder
```

Email setup (Gmail, Brevo, …): see [`docs/EMAIL_SETUP.md`](docs/EMAIL_SETUP.md).

## Tests

```bash
php tests/run.php
```

See [`tests/README.md`](tests/README.md). Database integration suites need a disposable database.

## Configuration

All secrets live in `.env` (**never committed**). See [`.env.example`](.env.example) for every key: `DB_*`, `MAIL_*`, `IMGBB_API_KEY`, `ADMIN_NOTIFY_EMAIL`.

## Documentation

Release notes and design write‑ups are in [`docs/`](docs/).

## Credits

Fonts: Manrope, DM Sans, Newsreader — licensed under the SIL Open Font License (see `assets/fonts/OFL-*.txt`).
Group photo and logo © ATACJL.

## License

All rights reserved © ATACJL, unless the owners choose to add an open‑source license.
