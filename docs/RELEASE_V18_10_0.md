# ATACJL V18.10.0 — one site, two looks

Built on V18.9.x. The classic design and the new “cartoon” design now live in the same build, and visitors choose with a switch in the navbar. Nothing in the database changes; no migration is needed.

## How the switch works
- `<html data-style="classic|cartoon">` is the only thing the switch changes. (`data-theme` is already used by the existing light/dark toggle, so a separate attribute was used; the two combine freely: classic-light, classic-dark, cartoon-light, cartoon-dark.)
- Chosen style is saved in `localStorage` (`atacjl-style`) and applied before the first paint by the nonce'd bootstrap in `includes/header.php`, so there is no flash and it persists across pages and reloads. Several open tabs stay in sync.
- No saved choice: the site default is used (`classic`; change it for new visitors with the site setting `default_style` = `cartoon`), except visitors whose device asks for reduced motion, who always start on classic.
- The switch is `role="switch"` with `aria-checked`, keyboard operable, and has a visible focus ring. Classic: quiet pill with a round knob. Cartoon: chunky wall-switch plate, square rocker with a star, “ON” label, little rays and a squash-and-stretch pop. The knob slides with a spring; colours, border width and corner shape animate.
- The page changes in sync: a soft-edged circular reveal grows from the switch over 1 second with an ease-in-out curve (View Transitions API plus a feathered mask). Browsers that cannot feather the edge get a hard-edged circle; browsers without View Transitions get a 0.6 s colour cross-fade. With reduced motion the change is instant.

## Files
- NEW `assets/css/theme-style.css` — switch styles + the whole cartoon theme, every rule scoped to `html[data-style="cartoon"]`. Delete the file and the site is classic only.
- NEW `assets/js/style-switch.js` — the toggle behaviour.
- NEW `scripts/make-image-variants.php` — creates 640/1280/1920 px copies of the hero photo (see “Hover image”).
- CHANGED `includes/header.php` (switch markup, bootstrap, stylesheet links), `includes/footer.php` (script tags), `pages/home.php` (both heroes; srcset), `assets/css/motion.css`, `assets/js/motion.js`.
- `assets/css/site.css` / `site.min.css` are the untouched V18.8.0 files again (the earlier redesign block moved into theme-style.css). Cache version `?v=18100` forces browsers to drop the old redesigned file.
- NEW `tests/style-switch-smoke.php` (registered in `tests/run.php`).

## Fixes in the new design
1. **Navbar highlight:** every link is a pill with 10 px × 16 px padding; the current page has 10 px × 18 px, centred text and a rounded 999 px shape (measured: 18 px side / 12 px vertical breathing room around the text).
2. **Colour balance:** light blue is now only for small tags, hover states and stickers. Page headers are a white (navy in dark mode) card with one small tag and a red dot; work sections use warm paper; red is the main accent and cobalt appears as one section per page. All 104 text/background pairs measured on the rendered pages are ≥ 4.5:1 (WCAG AA) in light and dark; red text on dark uses a lighter red for readability.
3. **Arrows and links:** no underline anywhere on arrow links, “view all” links or the invitation contact link. Hover: colour shift plus the arrow circle nudges up-right and fills red.
4. **Hover image:** the floating hero photo and its tags are promoted to their own GPU layer (`will-change: transform`, `backface-visibility: hidden`, `translate3d` keyframes, 1 px transparent outline for smooth rotated edges); all hover transforms use `translate3d`. The hero `<img>` now supports `srcset`/`sizes`: run `php scripts/make-image-variants.php` on the server and the page serves 640/1280/1920 px copies automatically (high-DPI screens get a sharp file). The script never upscales; if your original is narrower than 1280 px it warns that the photo will look soft on large screens and you should upload a wider original. The hidden hero's photo is lazy-loaded so it does not cost bandwidth.

## Scroll motion
Reveal animations now replay every time a block re-enters the screen. Two IntersectionObservers (one that triggers a little before the block is comfortably visible, one that re-arms it only when it is completely off screen) prevent flicker at the edges. Blocks already visible on load stay visible until the first time they leave. The stat numbers count up again each time too, and the headline underline redraws when the hero returns. Animations use `opacity` and the individual `translate` property so they never fight card/button hover transforms. Printing shows everything. All of it is off with `prefers-reduced-motion`.

## Assumptions
- Default style is classic (the request describes classic → new). Change with the `default_style` setting.
- The switch is in the public navbar only; the member/admin workspace keeps its own look (the cartoon theme is scoped to public pages).
- The hero photo `assets/images/atacjl-grp.jpg` is still not in the archive; the page falls back to the hosted copy until you upload it.

## Verification
The PHP was not executed (no PHP in the build environment). In headless Chromium, against the real CSS/JS: switch toggling, persistence across reload and pages, aria state, hero swap, replaying reveals and count-ups, reduced-motion behaviour, the transition animation, active-nav padding, absence of underlines, and contrast were all checked; the classic look renders identically with and without the new stylesheet (switch hidden). GPU edge smoothing could not be measured in a headless browser: check the hero photo on a real phone and desktop. Run `php tests/run.php` and test on a staging copy before deploying.
