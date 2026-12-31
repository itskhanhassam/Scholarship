# Scholarship site

Plain PHP 8.1+ with PDO. No framework, no Composer, no build step. SQLite locally, MySQL on live hosting (all SQL must work on both).

Run: `php -S localhost:8000 -t public public/index.php`. The database and sample listings are created on the first request. Create the admin at `/setup`.
Reset local data: delete `storage/site.sqlite`.

## Vercel demo
Vercel starts at `api/index.php` (`ON_VERCEL`) and has no lasting storage: the site runs read-only from `app/demo.sqlite` (public listings only, never users or messages), with forms off and noindex. Refresh the listings with `php demo-db.php`, then commit. A real launch needs normal PHP hosting with MySQL, or a hosted database plus sessions stored in it.

## Where things are
- `config.php`: name, URL, database. Secrets go in `config.local.php` (git-ignored).
- `app/lists.php`: grade levels, majors, states, and `CATEGORIES`. A category is a saved search with its own page.
- `app/db.php`: tables and query helpers. To change a table, raise `SCHEMA` and add a step to `migrate()`; it runs by itself on the next request.
- `app/scholarships.php`: search, filters, sorting, account matching.
- `app/landing.php`: landing pages by grade level, state, major, background, deadline month and amount, plus their `/scholarships/by-...` hubs. Admin texts for them live in the `landing` table.
- `app/seo.php`: structured data, sitemaps, robots.txt. `app/tools.php`: calculators (maths in `app.js`). `app/import.php`: CSV import.
- `app/routes.php`: public pages. `app/admin.php`: admin; the `ADMIN` array describes every form.
- `app/views/`: templates. `item.php` is a listing row, `leaf.php` the calendar leaf.
- `public/assets/style.css`: brand colors are at the top in `:root`. Navy (`--blue`) is for links, buttons and the logo; gold (`--gold`) only for the search and apply buttons, always with dark text; red only for deadlines that are close and errors. The look is minimal: white, thin colour, thin lines, no shadows on cards, no photos in the hero.
- Phones and tablets (max 900px): bottom tabs (`.tabs`), swipe rows (`.rail` for cards, `.slide` for chips; `.reel` scrolls on every screen and gets arrows), filters as a full-screen sheet (`.filters.sheet`, set by `app.js`), an Apply bar on scholarship pages (`.dock`). Cards always have a thin border.
- `app/colleges.php`: 20 real colleges (College Scorecard numbers), added once by schema step 3. Their photos in `public/assets/colleges/` are under the Unsplash License and may stay after launch.
- `public/assets/photos/`: PLACEHOLDER photos the owner took from scholarships360.org for local design work. Replace them with licensed photos before launch. `photo()` in helpers.php picks one; the admin `image` field overrides it.
- Search filters: `clean_filters($_GET, true)` accepts several values per list, joined by `|`. `facet_counts()` gives the number beside each option.

## SEO rules
- One `<h1>` per page. Pass `title`, `description`, `crumbs`, `faqs` and `schema` to `render()`; the layout prints the tags and JSON-LD.
- A landing page is `noindex` and left out of the sitemap until it has `min_listings_to_index` real (non-sample) awards aimed at that group. Sample listings are never indexed.
- One address per topic: do not add a category that repeats a landing page. If an address changes, add a 301 (see `MOVED`).
- Filtered searches are `noindex`; landing pages are the ones meant to rank.

## Rules
- Print every value with `e()`. Long text goes through `rich()`.
- Pass visitor input to SQL only as `?` parameters.
- Every POST form needs `<?= csrf() ?>`; the router checks it.
- The security policy blocks inline scripts and styles. Put them in the asset files.
- A scholarship with no tag of a type (level, major, state, background) is open to everyone for that type.
- `essay_required` is 0 no, 1 yes, 2 not stated; `awards` 0 means not stated. Never turn "not stated" into a claim.
- Never publish invented winners, user counts or press logos. Mark a listing verified only after checking it with the provider.
- Write original text; do not copy listings or articles from other scholarship sites.

## Not built yet
1. Password reset and email verification (needs SMTP)
2. Deadline reminder emails (cron)
3. Image uploads for guides and colleges
4. Spam protection beyond the hidden field on public forms
5. Final privacy policy and terms
6. Before launch: own photos, and a design that is no longer a close match to scholarships360.org
