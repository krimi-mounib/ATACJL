# ATACJL V18.10.2 — workspace UX refinement

This update is focused on the authenticated member space and administrator workspace. The public-facing website does not load the new workspace stylesheet.

## UX and layout changes
- Reorganized the admin sidebar into expandable **Content & community** and **Operations & settings** groups. The group matching the current admin page opens automatically; the member's own links remain directly available.
- Improved sidebar contrast and active states in both light and dark modes, while retaining the existing collapse control.
- Rebuilt the member profile layout as a two-column workspace on desktop: personal details on the main column and a compact account overview on the side. It becomes a single-column layout on smaller screens.
- Changed the Projects, News and Events editor into an expandable panel. On the normal listing page, the saved-content list is visible first; the editor opens automatically when editing or when a validation error needs attention.
- Added a clear library heading and item count above the content table.
- Grouped lower-priority admin dashboard sections (community charts, event management, publishing and activity) into native expandable panels, leaving key metrics and outstanding review items visible.
- Added anchor handling so a dashboard shortcut to the collapsed event-management section opens it before scrolling.
- Applied consistent spacing, typography, card surfaces, form controls, responsive breakpoints and table readability across authenticated member/admin pages.

## Scope preserved
- No database schema, seed data or migrations were changed.
- No authentication, authorization, business logic, form field names, submission handlers, APIs or data queries were changed.
- The public-facing page templates and their CSS are unchanged. The refinement stylesheet is conditionally loaded only for `/admin/*` and `/member/*`.

## Verification
- PHP syntax checks: all files passed (see `php tests/run.php`).
- Regression suite: all functional, authorization, onboarding, email, English-only, mail-log, restore-guard and style-switch checks passed.
- The CSP smoke suite still reports its pre-existing broad-regex false positive on `includes/header.php`: it interprets the JavaScript declaration `var style =` as an HTML inline style attribute. The same single failure was reproduced against the untouched V18.10.0 source ZIP. No inline HTML `style` attributes or `<style>` blocks were introduced.
- Workspace stylesheet parsing: 0 CSS parse errors.
- Database-backed integration tests were not run because a disposable test database is not configured in this environment.
