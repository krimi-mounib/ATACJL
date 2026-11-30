# ATACJL V18.10.4 — profile email, member spacing and theme navigation

This patch release addresses follow-up usability issues reported after V18.10.3.

## Included changes

- The **My profile** email field is editable even after the current address has been verified. The server validates syntax and the 150-character limit, rejects addresses already used by another account, and runs the site's existing deliverability checks for changed addresses.
- When a member or administrator changes their own email address, the update resets `email_verified` to pending, removes stale verification tokens when the token table is present, and sends a new verification link. The page reports whether the link was successfully sent or mail delivery needs attention. The email update and stale-token cleanup are saved in a database transaction.
- Member-area `.section-head` and `.portal-page-heading` elements now use the requested `25px 25px 25px` padding at all screen sizes.
- Theme controls use a monitor icon for **System**, a sun for **Light**, and a crescent moon for **Dark**. The control remains icon-only in admin, member and public navigation; descriptive state and next-action information remain available to assistive technology through the accessible label and title.
- Public-site navigation labels are slightly smaller and bolder, with tighter gaps and a compact icon-only theme control. The existing links, destinations, menu behavior and public page content remain unchanged.
- Cache versions are updated for the affected stylesheet and application script. `APP_VERSION` is now `18.10.4`.

## Verification

- Full smoke-test runner: 10 suites passed.
- PHP syntax checks: 90 passed.
- JavaScript syntax check: passed.
- CSS parsing: checked for parse errors in both the source and loaded stylesheet.
- ZIP integrity: verified after packaging.

## Deployment note

Deploy the complete archive after backing up the current project. Test a signed-in member and administrator on staging. Changing an email address intentionally returns its verification state to pending; confirm that outgoing email is configured and that the new address receives the verification link before production rollout.
