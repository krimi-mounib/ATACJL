# ATACJL V18.5.0 — Accessibility & performance polish

No database changes. Upload over the existing site (CSS/JS cache numbers were bumped: site.css?v=1905).

## Fixed
- **Member profile no longer scrolls sideways on phones** (profile photo had no size limit).
- **Contrast** — axe-core now reports **0 contrast violations** across 24 pages in light and dark themes
  (was 24 page/theme groups): deeper coral text colour (≈5.5–6:1), white-on-coral buttons, dark-mode danger
  buttons and badges, admin sidebar labels and user role text, contact labels, coral links on navy panels.
- **System health colours** work in both themes (CSS classes instead of inline colours).
- **Screen readers**: decorative duplicate thumbnail links (Projects, News archive, Search) are hidden from
  assistive tech, footer headings are announced as level-2 headings, redundant image alt text removed.
  axe reports **0 structural violations** (was heading-order on 14 pages, link-name on 2, redundant-alt on 1).
- Images can never exceed the width of their container.

## Faster
- **Public Gallery: 12 → 5 database queries** (like counts are fetched in one batched query;
  results verified identical to the old per-photo counts).
- **Admin dashboard**: the "database needs repair" check ran ~16 slow `information_schema` queries on every
  load; it is now cached for 10 minutes per session (0 queries on repeat views) and refreshed after a repair.

## Added
- **ATACJL version** shown in Admin → System health (`APP_VERSION` constant in `includes/config.php`).

## Tested
axe-core (WCAG 2.0/2.1 A+AA + best-practice) on 24 pages, contrast in both themes, mobile overflow at 390px,
query counts per page, unit tests for the batched likes and cached check, page sweep for PHP errors,
your 3 smoke suites. Not testable here: screen readers, Safari/Firefox, real ImgBB images, real load times.
