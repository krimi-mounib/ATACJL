# ATACJL V18.10.3 — Admin usability and workspace refinement

This release improves authenticated admin/member workflows. Public-facing pages and their content design are not modified.

## Included changes

- Member workspace spacing has a more balanced content width, consistent card padding and more comfortable profile/history section rhythm across desktop, tablet and mobile.
- Administrators can edit their own account details and email address, and may edit other users' email addresses from the same account editor. Email input is syntax-checked, limited to the database's 150-character column and checked for uniqueness. A changed address resets `email_verified`, clears stale verification tokens when the token table exists, and sends a fresh verification email when delivery is configured. Clear flash feedback explains when delivery is unavailable.
- Administrators can select multiple accounts and activate, deactivate, verify, mark pending, ban or unban them. The current administrator account is excluded and protected server-side. Bulk deletion opens a separate confirmation screen, displays the selected accounts and requires a second CSRF-protected POST before deletion.
- The activity log groups consecutive entries from the same administrator when their timestamps are within five minutes. Groups are expandable and retain newest-first order with individual timestamps and details. Groups are capped at 12 entries. Entries without trustworthy timestamps remain separate rather than being merged based on IDs.
- The public-page editor displays prefilled saved values with explicit “Saved content” / “Default text” cues, section previews, a searchable field filter and a persistent save bar. Filtering hides fields visually but does not remove form values from submission.
- Admin/member theme controls display only the theme icon while retaining descriptive accessible names and titles. Private-workspace navigation labels are slightly smaller and remain bold.

## Activity timestamp setup

Older database installations may not have `audit_logs.created_at`. The existing **Admin → System health → Repair database** action now adds this column as nullable so historic log rows are not assigned fabricated timestamps. `adminAudit()` writes an explicit current timestamp for new entries when the column exists. Run database repair once after deployment to enable reliable grouping for new activity.

Existing audit rows are preserved. Historical entries that do not have a real timestamp remain visible but are not grouped.

## Safety and preservation

- No public page templates or public CSS are modified.
- No user, content or audit records are migrated or deleted by deployment.
- Email updates are validated server-side and duplicate addresses are rejected before save; the database unique constraint remains the final guard.
- Bulk operations are POST-only, CSRF-protected and validate IDs/actions server-side.
- The currently signed-in administrator cannot be deactivated, banned, deleted or included in bulk changes from this screen. Their own role is locked while their account details/email remain editable.
- Database-backed integration tests require a disposable database and were not run as part of this local package check.
