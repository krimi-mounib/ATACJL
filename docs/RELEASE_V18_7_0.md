# ATACJL V18.7.0 — Content tools

**After uploading:** Admin → System health → **Repair database** (adds optional columns only; nothing is changed or
deleted). Until you do, the site behaves exactly as before and the editor shows a notice. Then, still on System
health, press **Create thumbnails** (3 at a time) until the number reaches 0.

## Writing and publishing
- **Formatting toolbar** in the editor (news, projects, events): bold, italic, headings, bullet lists, links, and
  **photos inside the text** (🖼 uploads to ImgBB and inserts it), plus a **Preview** button showing exactly how it
  will look. Plain-text articles keep reading exactly as before. No raw HTML is accepted anywhere: everything is
  escaped first, only https/http/mailto links are allowed, and inline images must come from ImgBB.
- **Short summary** (cards and lists) and **search-engine description** (Google snippet) per item, with live
  character counters. Empty summary → a clean excerpt of the text (without formatting symbols).
- **Drafts and scheduling for projects** (new Published switch + publication date). News already had both.
- Admin list shows **Draft / Scheduled / Published** badges and a **View** link; admins can open any draft or
  scheduled item on the real page and see a **Preview** banner. Visitors get a normal "not found".
- Current featured image is shown in the editor.

## Fixes found while building this
- **Scheduled news leaked**: future-dated posts were hidden in lists but still reachable by direct URL, in the RSS feed,
  the sitemap and the mobile API. One shared rule (`includes/visibility.php`) now governs lists, detail pages,
  search, RSS, sitemap and API for news, projects and events.
- **V18.6.0 correction — empty comments** on news, project and gallery pages sent administrators a blank "new comment"
  email. Now only real comments trigger alerts.
- **V18.6.0 correction — "confirm your email" notice** was only displayed in the member area; it now also appears on
  public pages (articles, projects, events, gallery) as documented.
- The mobile API loaded none of the new code at first and would have failed on projects/news/search; caught by testing
  and fixed (the visibility rule is a dependency-free file the API loads).

## Faster pages / SEO
- **Gallery thumbnails**: new uploads store ImgBB's smaller "medium" copy for grids; the viewer still opens the original.
  Existing photos get thumbnails via System health (downloads the original from ImgBB only — other hosts refused —
  shrinks it to ≤480 px and stores the small copy on ImgBB; originals and their links are never touched). In a test,
  57 KB originals became 5–9 KB thumbnails. Needs the PHP GD and curl extensions (System health shows them).
- Every public page now has its own meta description (login, register, privacy, terms, reset, 404…); article, project
  and event pages use the SEO field → summary → text excerpt.

## Upgrading notes
- New optional `.env` keys (testing/proxy only): `IMGBB_ENDPOINT`, `THUMB_SOURCE_HOSTS` (default `ibb.co`),
  `THUMB_ALLOW_HTTP` (default off).
- `database/install.sql` includes the new columns for fresh installs. Version constant → 18.7.0 (CSS v=1908).

## Tested (real database export, fake mail + ImgBB servers, GD)
Pre-repair compatibility; repair; project draft / scheduled / past-date in lists, home, sitemap, search, direct URL,
admin preview; news scheduling on article/list/RSS/sitemap; summary + SEO output; 25 renderer checks including 10
attack strings (script tags, javascript:/data: links, attribute break-outs, non-ImgBB images); editor endpoint
(preview, upload, non-image refused, non-admin/anonymous/bad-CSRF blocked); gallery upload thumbnails; thumbnail
generator + host allow-list; API (no draft/scheduled leaks); axe-core on 7 changed screens × light/dark (0 violations);
mobile overflow; your 3 smoke + 2 DB-integration suites; gallery admin regression; page sweep.
Not testable here: real ImgBB responses (the format follows ImgBB's documented `thumb`/`medium` fields), Safari/Firefox.
