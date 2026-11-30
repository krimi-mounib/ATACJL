# ATACJL V18.10.5 — both looks everywhere

Built on **your V18.10.4** (member profile / theme / nav fix). Everything you changed is kept: the redesigned workspace layouts, email editing, bulk user actions, grouped activity log, page editor, spacing and the three-icon theme control. On top of that:

## 1. My latest work merged into yours
- **Slim public navbar** (`assets/css/navbar.css`): header 83 → 69 px, bold links, icon-only sun/moon/half-circle theme button, divider before the tools, tidy phone menu. Your own compact-nav block at the end of `site.css` / `site.min.css` was removed because it fought this one (both stylesheets are again the untouched V18.8.0 files). The three theme icons are now SVG, so they follow each style's colours.
- **Latest new-design stylesheet** (`assets/css/theme-style.css`, v3) and the style switch, unchanged from my last build.

## 2. The admin panel and member space now have the same two styles as the public site
- **Classic** = exactly your V18.10.4 workspace.
- **New design** = `assets/css/workspace-cartoon.css`, scoped to `html[data-style="cartoon"]` on admin and member pages only: navy sidebar with a red-shadowed active pill and a red brand tile, paper top bar with sticker tags, outlined cards with small hard shadows, joined stat cards with colour tiles, bold tables, buttons that press down (red primary), 2 px inputs with a cobalt focus shadow, tinted status chips, outlined notices, dashed empty states, page headers as cards with a red dot. Light and dark.
- **Style switch in both topbars**: the same switch as the public navbar, icon only. The choice is shared, so flipping it anywhere changes the whole site (public, admin, member). The theme (light/dark/system) button in the topbars now uses the same three SVG icons.
- Covers: Overview, Users & members (bulk actions, delete confirmation), Content (projects/news/events), Page content editor, Activity log (grouped), Site settings, Email log, Messages/other admin pages (via shared components), and the member Dashboard, My profile (email editing), Events, Community.

## Files
NEW `assets/css/workspace-cartoon.css`, `assets/css/navbar.css`, `tests/workspace-cartoon-smoke.php`, `docs/RELEASE_V18_10_5.md`.
CHANGED `includes/header.php` (stylesheet links with new cache versions, SVG theme icons, switch in both topbars), `assets/css/theme-style.css` (my latest), `assets/css/site.css` / `site.min.css` (your nav block removed), `tests/style-switch-smoke.php` (its navbar/emoji/switch-count assertions updated to the new reality), `tests/run.php`, `includes/config.php` (18.10.5). Cache versions: `site.min.css?v=18105`, `navbar.css?v=1`, `theme-style.css?v=3`, `workspace-cartoon.css?v=1`.

## Verification
- PHP was **not executed** (no PHP in the build environment). Run `php tests/run.php` and test on staging. The assertions I changed or added were mirrored and checked with an equivalent script.
- The private pages were rendered in Chromium from your **real templates** (PHP stripped, placeholder text) for 11 admin/member pages × classic/new × light/dark.
- An automatic scan of every visible text element found **0 text/background pairs below WCAG AA (4.5:1)** in the new design, light and dark (it first found and I fixed ~40 problems, e.g. muted text on tinted labels in dark mode).
- No horizontal overflow at 390 px and 820 px caused by the new theme (the one case, a long label on the activity page, also exists in your classic style).
- The classic workspace renders identically to your V18.10.4 except the topbar tool area (it now has the SVG theme icon and the switch).
- Live data (long names, many rows), real SMTP and the database were not exercised.

## To revert
Remove `workspace-cartoon.css` from the link line in `includes/header.php` (or delete the file): the admin and member areas fall back to your classic workspace in both style settings.
