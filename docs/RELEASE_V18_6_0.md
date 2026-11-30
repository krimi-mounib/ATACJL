# ATACJL V18.6.0 — Onboarding & email

**After uploading:** Admin → System health → **Repair database** (adds the new `email_verification_tokens` table;
also adds `password_reset_tokens` on databases that lack it). Email must be configured for the messages to be
delivered — see `docs/EMAIL_SETUP.md`. Everything degrades gracefully when it is not.

## Sign-up no longer dead-ends
- **Email verification**: new accounts receive a one-time confirmation link (valid 48 h). Clicking it unlocks
  commenting, likes and event registration — no manual admin step. Links are hashed, single-use, and expire.
- **"Please confirm your email" notice** for unconfirmed members (member area, articles, projects, events, gallery),
  with a **Resend** page (limited to 3 requests/hour). If their address is not a real inbox (e.g. `@localhost`),
  the notice says so and points to the profile page instead.
- If a confirmation email cannot be sent, the account still works exactly as before: an administrator can verify it,
  and the sign-up message says so honestly.
- **Admin → System health → Onboarding**: shows how many members are waiting and sends confirmation emails to
  everyone who registered before this release (max 25 per click, skips non-deliverable addresses, stops early and
  explains if the mail server is unavailable).
- Members can only edit their email while unverified (existing behaviour), so a confirmed address stays trustworthy.

## Emails to members
- **Membership approved / declined** (includes the admin's note).
- **"Your account is verified"** when an administrator verifies someone by hand on the Users page.
- **Event registration confirmation** (date, place, add-to-calendar link, cancel link).

## Event registration
- **Cancel my registration** button on the event page (not allowed once the event has passed). Frees the place.

## Alerts to administrators (`ADMIN_NOTIFY_EMAIL`)
- New account, and new comment on news / projects / events / gallery (with a link to moderate).

## Also
- `database/install.sql` now creates the verification and reset token tables for fresh installs.
- Login page copy updated. Version constant → 18.6.0. CSS cache number bumped (v=1906).

## Tested (real database export + fake SMTP server)
Registration → email → verification link (reuse, forged and expired links rejected); resend rate limit; manual
verification email; approve/reject emails with notes; RSVP confirmation, cancel, no cancel for past events, unverified
users blocked; comment alerts; bulk send with mail up (6 sent, 1 skipped) and down (stops after 2 failures); axe-core
on the 6 new screens in light and dark (0 violations); page sweep; your 3 smoke and 2 DB-integration suites.
Not testable here: delivery through a real provider (Gmail etc.).
