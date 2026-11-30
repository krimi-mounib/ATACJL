# ATACJL V18.7.1 — Onboarding and verification fixes

This is a focused bug-fix release based on V18.7.0. It keeps the content tools, publishing visibility rules,
thumbnail workflow, editor formatting, previews and SEO work unchanged.

## Fixes

- Membership approval no longer marks an applicant's email as verified. Membership approval and email verification
  remain separate checks; the membership list again shows the applicant's verification state.
- Editing a user's email in Admin → Users resets `email_verified`, removes old verification links and sends a new
  confirmation link when delivery is available.
- An unverified user changing their email in their profile receives a fresh verification link and sees the
  verification reminder again.
- Email-verification token consumption is now locked and conditional inside a database transaction, preventing
  concurrent requests from consuming the same token more than once.
- Admin user deletion cleans up password-reset and email-verification tokens.
- Comment-alert email notifications retain an eight-per-minute rate limit.
- Membership decisions reject stale/repeated submissions rather than sending duplicate decision emails.
- Restored the standalone additive email-verification migration and added a V18.7-aware onboarding regression suite.

## Verification

- PHP syntax check: all PHP files pass.
- Smoke tests: authorization, onboarding, English-only and security suites pass.
- Database integration suites are present but were skipped because no disposable test database was configured.
- Real SMTP/ImgBB delivery and production-host behaviour still require testing after deployment.
