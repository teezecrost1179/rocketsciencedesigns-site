# Work page redesign: implementation spec

**For:** the implementing session (Sonnet). **Written:** Dec 14, 2026.
**Source brief:** Rob's "Work page redesign brief". This spec follows it, except where **Decisions** below say otherwise.

`.work-redesign/` is a dot-folder, so the cPanel deploy (`cp -R *`) skips it. Planning files here never go live.

## 1. Read first

| File | What it is |
| --- | --- |
| `includes/work-data.php` | **Done. Don't rewrite.** Parses the content files into `$workTypes`, `$workItems`, `$caseStudies`, plus helpers. Read its docblock. |
| `work-content/pieces.txt` | **Done.** All grid pieces in page order, with final card copy. Rob edits this by hand. |
| `work-content/case-studies/*.md` | **Done.** Case study content. `paw-prints` and `adulting-done-bright` are live; the other two are drafts. |
| `work-content/make-images.php` | **Done.** Generates missing `-thumb.jpg` and `.webp` files. Run it in phase 1 and commit the output. |
| `.work-redesign/COPY.md` | Page copy for the Work page, CTA, case study footer and service page links. |
| `.work-redesign/ASSETS.md` | What Rob still owes. Ask Rob as you hit a real blocker, not up front. |

## 2. Facts about the site (verified)

- It's **PHP**, not static HTML. Pages include `header.php` and `footer.php` from the site root. `.htaccess` rewrites `/page` to `page.php`, so **a new page is just a new `name.php` file.**
- Deploy is `.cpanel.yml`, which copies everything except top-level dotfiles to the live site. Work on a **branch** (`work-redesign`) and don't merge to `main` until Rob says so. Pushing `main` can deploy.
- The production server runs **PHP 8.1**. Local is 8.4, so don't use anything newer than 8.1.
- `header.php` reads `$pageTitle`, `$metaDescription` and `$og_image`. **The current Work page sets `$pageDescription`, which header.php ignores. That's a bug.** Fix it by making header.php fall back: `$metaDescription = $metaDescription ?? $pageDescription ?? null;` before it's used. That also fixes `portfolio.php`.
- header.php has no hook for page-specific CSS. Add an optional `$extraHead` string, echoed just before `</head>`, and use it to load `/assets/work.css`.
- Design tokens are in `/assets/style.css` (`--accent: #d91818`, `--bg-header`, `--text-body`, `--text-muted`, `--max-width`), along with existing classes `.section`, `.max-width`, `.section-header`, `.section-kicker`, `.section-title`, `.btn`, `.btn-primary` and `.btn-ghost`. Reuse them, and don't edit `style.css` except for header and footer needs.
- Fonts are Manrope (body) and Kameron. GA4 is `gtag`, ID G-3VFDBYTHWG, already loaded by header.php.
- **`.mp4` files are gitignored**, so they exist only on the server. Locally, video pieces show their poster, and the video 404s on play. That's expected.
- Thumbnails are 600×400 (3:2).
- Run locally with `php -S localhost:8000` from the repo root, then open `http://localhost:8000/my-work-winnipeg.php`. The built-in server doesn't apply `.htaccess` rewrites, so use the `.php` URLs locally. `work_warnings_html()` shows content problems on localhost only.

## 3. Decisions (where this differs from or adds to the brief)

1. **Thumbnail ratio is 3:2, not 4:3.** It matches every existing thumbnail, so nothing gets cropped.
2. **Content is plain-text files, not a PHP array.** Rob asked for easier hand entry. Pieces are listed in display order.
3. **Share links use the hash `#<slug>`**, where the slug comes from the title. The old pop-up never set a hash, so no existing shared links can break.
4. **Case study URLs are `/<key>-case-study-winnipeg`.** Each is a thin page file (see §5).
5. **Rocket logo 2016 and 2026 are merged** into one two-image piece. **"Gilmore Girls" is a draft**, not deleted: the brief's "duplicate" was actually a mislabelled, different video.
6. **There's no Automation filter yet.** It's commented out in `$workTypes`; the Paw Prints auto-fill piece is a draft waiting on Rob.
7. **The filter bar is generated from `$workTypes`,** showing only types that have at least one live piece.
8. **Placeholder images.** When a file is missing, render an inline SVG placeholder (grey 3:2 box with the filename) instead of a broken image. Use `work_asset_exists()`. Videos are exempt (see §2). This is how Rob's "use placeholder filenames for now" works.
9. **No PhotoSwipe in phase 1.** Reuse the `<dialog>`. Revisit only if Rob wants zoom.

## 4. Work page: rebuild `my-work-winnipeg.php`

Replace the file's contents. Keep the URL. Remove the inline `<style>` and `<script>`; CSS goes in `/assets/work.css`, JS in `/assets/work.js` (`defer`).

```php
<?php
require_once __DIR__ . '/includes/work-data.php';
$pageTitle = '…';          // from COPY.md
$metaDescription = '…';
$extraHead = '<link rel="stylesheet" href="/assets/work.css?v=1">';
include 'header.php';
echo work_warnings_html();
```

**Bands** (copy in COPY.md):

1. **Intro:** kicker + H1 + positioning line. No "under construction" note.
2. **Case studies:** one card per `$caseStudies` entry (live only, already sorted by `order`). Each card shows the hero image, the client, the `result` line and the tags, and the whole card links to `url`. 2 live entries now, up to 4 later. Lay them out as 2 columns on desktop and 1 on mobile, as large cards.
3. **All work:**
   - **Filter bar:** a `<div role="group" aria-label="Filter work by type">` of `<button type="button" data-filter="all|branding|…" aria-pressed="true|false">`. The server sets the initial `aria-pressed` from `?type=` (ignore invalid values).
   - **Grid:** `<ul class="work-grid">`. Each piece is an `<li class="work-card" data-type="websites print" data-client="<slugified client>" id="<slug>">` containing `<a href="#<slug>" class="work-card__link">` with:
     - the thumb: `<picture>` with a WebP `<source>` when the `.webp` exists, then an `<img loading="lazy" decoding="async" width="600" height="400" alt="…">`
     - the title and client
     - a play badge if `media[0].type === 'video'`
   - **Case study link:** if the piece has `case_study` and that study is live, add `<a class="work-card__case" href="{url}">Part of the {short} project →</a>` **outside** the main link. Don't nest anchors.
   - **Server-side filtering:** if `?type=` is set, add the `hidden` attribute to non-matching cards, so it works without JS too.
   - **Detail data:** the description, client, tags and media list go in one `<script type="application/json" id="work-data">`, keyed by slug, generated from `$workItems`. This keeps the HTML light; card titles and alt text stay crawlable. Give each tag its type label.
4. **Call to action band:** reused on case study pages. Make it `includes/cta-band.php`.

**Dialog** (`<dialog id="work-dialog" aria-labelledby="work-dialog-title">`, one per page, filled by JS):
- Shows the title (h2), the client, type tags, the description (trusted HTML from Rob's file, inserted as-is), the media stacked vertically (images at full width with `alt`; videos `controls playsinline preload="none" poster=…`), and a "See the full {short} project →" link if it belongs to a case study.
- Prev and next buttons, plus ←/→ keys, move through **currently visible** cards in DOM order, wrapping at the ends. Show "3 / 18".
- Esc closes it (native); so do a close button and clicking the backdrop. Pause any video and clear the media on close.
- When it closes, return focus to the card link that opened it.

**JS behaviour** (`/assets/work.js`, vanilla, no dependencies):
- **Filter click:** toggle `hidden` on cards, update `aria-pressed`, and `history.replaceState` to `?type=x` (drop it for `all`). Keep any hash. Wrap in `document.startViewTransition` when available and `prefers-reduced-motion` isn't set.
- **Card click:** `preventDefault`, open the dialog, `history.replaceState` with `#slug`. Closing removes the hash.
- **On load:** if `location.hash` matches a slug, open that piece. If it's hidden by the current filter, switch to `all` first.
- **`hashchange`:** open or close to match.
- **GA events**, guarded by `typeof gtag === 'function'`: `work_filter {type}`, `work_open {slug}`, and `case_study_click {key, from: 'featured'|'card'|'dialog'}`.

**CSS** (`/assets/work.css`):
- Grid: `repeat(auto-fill, minmax(260px, 1fr))` with a gap of about 24px. Thumbs use `aspect-ratio: 3/2; object-fit: cover`.
- Hover lift: `translateY(-3px)` plus a shadow. Disable it under `prefers-reduced-motion`.
- Aim for "premium studio, not gallery": generous whitespace, larger featured cards, restrained type, the accent colour only for the active filter and links.
- Mobile: the filter bar scrolls horizontally (`overflow-x: auto`) rather than wrapping into four rows.
- Visible `:focus-visible` styles on every interactive element.

## 5. Case study pages

- **Template:** `includes/case-study.php`. **Pages:** `paw-prints-case-study-winnipeg.php`, `adulting-done-bright-case-study-winnipeg.php`, and so on, each just:

```php
<?php $caseKey = 'paw-prints'; require __DIR__ . '/includes/case-study.php';   // case-study.php itself does require_once of work-data.php
```

- If the study is missing or a draft, return a 404 page via `http_response_code(404)` and a short message. On localhost, render drafts anyway with a "DRAFT" banner, so Rob can preview them.
- Set `$pageTitle` and `$metaDescription` from `meta_title` and `meta_description`, and `$og_image` as the absolute URL of `hero`.
- **Layout**, per the brief:
  1. **Hero:** client (H1), `what`, `result`, hero image.
  2. **Snapshot row:** tags, year (omit if empty), and live site link (omit if empty; for Adulting Done Bright, "Store no longer live" only if Rob confirms).
  3. **Body:** `work_case_study_body($cs['body'], $renderMedia)` already produces `h2`/`h3`/`p`/`ul`/`blockquote` and calls your `$renderMedia(array $media, ?array $piece)` for every `@piece`, `@image` and `@video` line. Make `$renderMedia` output a `<figure>`: images in a responsive 1 to 3 column gallery depending on count, videos with poster and `preload="none"`, and a `<figcaption>` of the piece title when `$piece` is set. Clicking an image may open the same dialog; that's optional.
  4. **Footer:** "Next case study: {short} →" (the next live one by `order`, wrapping), "← All work", then the call to action band.
- Add a `CreativeWork` JSON-LD block (name, creator Rob Bond / Rocket Science Designs, url). This is optional and cheap.

## 6. Phases (stop after each one and show Rob)

1. **Work page** (§4), header.php fixes, `work.css`/`work.js`, and run `make-images.php`.
2. **Case study template** (§5) and the 2 live case studies.
3. **Screenshots:** with Rob's OK, use Playwright (installed in `C:\dev\paw-prints-auto-fill\apps\agent`) to capture pawprintsmobile.com at desktop 1440 and mobile 390. Composite or save as the placeholder filenames in ASSETS.md, then run `make-images.php`.
4. **Service page links** (table in COPY.md), and the "Done when" checklist below.

## 7. Done when

From the brief:

- [ ] All cards show with JS off (and `?type=` still filters, server-side)
- [ ] `?type=` links from each service page open the right filter
- [ ] Dialog works by keyboard: arrows move, Esc closes, focus returns to the card
- [ ] A shared `#slug` link opens that piece
- [ ] Lighthouse mobile scores 90+ for Performance and Accessibility on the Work page
- [ ] Tested on iPhone Safari, Android Chrome, and desktop Chrome, Safari and Firefox (Rob does the devices)
- [ ] No console errors

Added:

- [ ] `work_warnings_html()` shows nothing except Rob's outstanding placeholders
- [ ] No `// ` note text and no `[CONFIRM]` text appears in rendered HTML (`curl` the pages and grep)
- [ ] `/work-content/pieces.txt` and `/includes/work-data.php` both return 403 on the live server (check after deploy)
- [ ] PHP 8.1 compatible: `php -l` passes and no 8.2+ features are used
