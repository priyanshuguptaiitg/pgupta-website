# Portfolio Website

Portfolio site for Priyanshu Gupta. Vanilla HTML, CSS and JavaScript — no
build step, no package manager, no framework. The static portfolio can be
served as-is by any static host (GitHub Pages, Netlify, Vercel); the live
deployment additionally runs the PHP sub-projects in a FrankenPHP container
(see [Deployment](#deployment-live-site)).

## Overview

- `index.html` is the single-page home site: hero, experience, skills, project
  carousel, and contact. It loads `assets/css/styles.css` and
  `assets/js/script.js`.
- Project cards are not hard-coded. `assets/js/script.js` fetches
  `projects/projects.json` and renders the carousel from that array.
- Each project has its own self-contained showcase page under `projects/<slug>/`.
- The only external asset is the Google Fonts stylesheet referenced by
  `index.html` (Inter and JetBrains Mono). It is loaded over HTTPS and pins
  specific font weights. Any further CDN asset must pin an explicit version.

## Folder structure

```text
.
├── index.html                  # home page (single page, anchors per section)
├── README.md                   # this file
├── Dockerfile                  # site service: FrankenPHP + the BTS Angular build
├── Caddyfile                   # Caddy config for the site service
├── vercel.json                 # two container services (site + bts-api), region iad1
├── robots.txt                  # crawl rules; Sitemap: line points at sitemap.xml
├── sitemap.xml                 # absolute <loc> URLs; domain set by set-domain.py
├── .htaccess                   # Apache config (ignored by GitHub Pages/Netlify)
├── scripts/
│   └── set-domain.py           # rewrites the domain in robots.txt and sitemap.xml
├── assets/
│   ├── css/
│   │   └── styles.css          # design tokens in :root + all site styles
│   ├── js/
│   │   └── script.js           # navigation, carousel, project loading
│   ├── icons/                  # favicons / touch icon
│   └── images/
│       └── profile.jpg
├── projects/
│   ├── projects.json           # carousel data source (incl. per-card action buttons)
│   ├── _template/              # copy about/ from here to start a new project page
│   │   ├── about/
│   │   │   └── index.html      # showcase page template
│   │   └── README.md
│   ├── bts/                    # redirect → about/ + src/ (Angular + Spring Boot source)
│   ├── portfolio/              # Frontier explorer at root + about/ + report/ + src/
│   ├── prohancer/              # redirect → about/ + Prohancer.zip + extension/
│   ├── bitpe/                  # live PHP app at root + about/ showcase
│   └── bookshub/               # live PHP file-sharing app + about/ showcase
└── resume/
    ├── index.html
    └── resume.pdf
```

## Project convention

- One folder per project: `projects/<slug>/`, where `<slug>` is lowercase and
  matches the folder name used in the `actions` hrefs of `projects.json`.
- The project root renders the actual project: a live app entry point
  (e.g. `index.php` for BitPe/BooksHub) or, when there is nothing runnable,
  a small `index.html` redirect to `about/`.
- Each project has a self-contained showcase page at
  `projects/<slug>/about/index.html`: inline CSS in a `<style>` block, no
  frameworks, no build step, no external assets.
- Showcase pages link back to `../../../index.html#projects`; downloads and
  screenshots live at the project root or in `projects/<slug>/images/` and are
  referenced from `about/` as `../<file>` and `../images/<file>`. Never use
  root-absolute paths.
- Every `href` in `projects.json` is relative, so the site works from any
  base path, including GitHub Pages project subpaths.
- Colors and type come from the `:root` tokens in `assets/css/styles.css`.
  Do not introduce a second palette; project pages mirror the site theme.

## Adding a new project

1. Copy the template:

   ```bash
   mkdir -p projects/<slug>/about
   cp projects/_template/about/index.html projects/<slug>/about/index.html
   ```

2. Edit `projects/<slug>/about/index.html` and replace every `PLACEHOLDER`
   comment: title, tagline, description paragraphs, tech chips, screenshot,
   and the optional download link. Delete blocks that do not apply.

3. Add screenshots to `projects/<slug>/images/` and uncomment the `<img>` block
   in the template (relative path from `about/`, e.g. `../images/screenshot.png`).

4. Create the project root: the app's entry point, or a redirect to `about/`
   (copy `projects/bts/index.html` and adjust the `<title>`).

5. Append an entry to `projects/projects.json`:

   ```json
   {
     "id": 5,
     "icon": "<emoji>",
     "title": "Project Title",
     "description": "One or two sentences describing the project.",
     "tech": ["Technology", "Technology"],
     "impact": "Measurable result or short highlight",
     "actions": [
       { "label": "Open App →", "href": "projects/<slug>/", "kind": "live" },
       { "label": "View Details", "href": "projects/<slug>/about/", "kind": "secondary" }
     ]
   }
   ```

   `id` must be unique and sequential. Every card renders the same button
   pair from `actions`: `Open App →` (`kind: "live"`, the active gradient
   variant with pulse) pointing at the project root — the app or its
   entry point — and `View Details` (`kind: "secondary"`, quiet outline)
   pointing at the showcase page. The carousel renders entries in array
   order.

6. Update `sitemap.xml` with the new URL, e.g.
   `https://<domain>/projects/<slug>/about/`.

7. Preview locally and confirm the project page loads, the back link returns to
   the home page projects section, and the new card appears in the carousel
   with both buttons working.

`projects/_template/README.md` repeats this workflow in short form next to the
template.

## Changing the domain

`index.html` never hardcodes the domain. The `og:url`, `og:image`,
`twitter:url` and `twitter:image` meta tags and the Website contact link are
resolved from the serving origin (`location.origin`) at runtime by
`initSiteDomain()` in `assets/js/script.js`, so they automatically match
wherever the site is served from — custom domain, `*.vercel.app` preview or
`localhost`. The static `content` values in `index.html` are relative-path
fallbacks for crawlers that do not run JavaScript.

Only two files carry a baked-in absolute domain, because crawlers fetch them
without executing JavaScript:

- `robots.txt` — the `Sitemap:` line
- `sitemap.xml` — every `<loc>` URL

Update both at once:

```bash
python3 scripts/set-domain.py https://example.com
```

The argument accepts `example.com`, `https://example.com` or
`https://example.com/`. The script reads the current domain from `robots.txt`,
reports the number of replacements per file, refuses to run if either file is
missing, and validates that `sitemap.xml` is still well-formed with every
`<loc>` under the new origin. Running it a second time with the same domain
changes nothing.

To print the currently configured domain:

```bash
python3 scripts/set-domain.py --show
```

Everything else — pages, styles, scripts, project pages, downloads — uses
relative paths, so moving to a new host or domain, including a GitHub Pages
project subpath, requires no other edits.

## robots.txt and sitemap.xml

Both files live at the repository root, because the host serves the root as the
web root:

- `robots.txt` → `https://<domain>/robots.txt`
- `sitemap.xml` → `https://<domain>/sitemap.xml`

They are not generated by any build step. Domain changes are handled by
`scripts/set-domain.py` (see above); the only manual edit is adding a project
URL to `sitemap.xml` when a project page is added. If the site is served from a
subpath (for example `https://<user>.github.io/<repo>/`), the `<loc>` URLs must
include that subpath, because `set-domain.py` sets the origin only.

## Local preview

The project carousel reads `projects/projects.json` with `fetch`, so the site
must be served over HTTP rather than opened from the filesystem:

```bash
python3 -m http.server 8000
```

Then open `http://localhost:8000/`.

## PHP sub-projects

`projects/bitpe/` is a **live** PHP application. The FrankenPHP container that
serves the site executes it in place under `/projects/bitpe` — login,
dashboard, DB-backed sessions and the CSRF flow all work in production
(demo login: `admin` / `password`, kept intentionally — this is not a
real-world deployment).

`projects/bookshub/` is also **live** — a small secret-key-protected file
sharing app (upload / download / delete) served under `/projects/bookshub`.
It keeps the original single-file `index.php` design and supports two storage
drivers selected at runtime:

- **local** (default) — multipart uploads land in `projects/bookshub/uploads/`
  on local disk and are listed with `scandir()`; no database. This is what runs
  on any non-Vercel host and in local development.
- **blob** — set `BOOKSHUB_DRIVER=blob` and uploads go **browser → Vercel Blob**
  directly via a presigned `PUT` URL (bypassing the 4.5 MB serverless body cap
  and PHP entirely). Metadata rows live in the TiDB `bookshub_files` table
  (same `DB_*` env vars as BitPe) and deletes go through a tiny Node helper in
  `blob-helper/`.

bookshub env vars: `BOOKSHUB_KEY` (unlock key; default `Virat Kohli`),
`BOOKSHUB_MAX_UPLOAD` (bytes; default 100 MB), `BOOKSHUB_BLOB_URL_PREFIX`
(public Blob store URL) and `BLOB_READ_WRITE_TOKEN` (injected by Vercel for the
Node helper). Thanks to the storage seam the same code runs unchanged on any
host — the local-disk driver just works out of the box.

## Deployment (live site)

The site is one Vercel project running **two container services** (Vercel
Services, beta):

- **Vercel project:** `pgupta` (team `priyanshuguptaiitgs-projects`) —
  https://vercel.com/priyanshuguptaiitgs-projects/pgupta
- **Live URL:** https://pgupta-website.vercel.app
- **`site` service** (root `Dockerfile`): FrankenPHP `1-php8.4-alpine` with
  the `mysqli` and `pdo_mysql` extensions, plus Node for bookshub's Blob
  helper. A multi-stage build also compiles the BTS Angular app (Node 16) and
  serves it statically at `/projects/bts/app/` (SPA fallback via the
  `Caddyfile`).
- **`bts-api` service** (`projects/bts/src/backend/Dockerfile`): the Spring
  Boot BTS API as a Java container — multi-stage Maven build over a slim JRE.
- **Routing** (`vercel.json` rewrites): `/` serves the static portfolio;
  `/projects/bitpe/*` and `/projects/bookshub/*` are executed as PHP by
  FrankenPHP in place; `/projects/bts/api/*` is routed to the `bts-api`
  service; everything else goes to `site`.
- **Deploys:** every push to `main` auto-deploys (all services together).

### Database (TiDB Cloud)

BitPe's data lives in TiDB Cloud (Starter tier):

- **Cluster:** `gateway01.us-east-1.prod.aws.tidbcloud.com:4000`, database
  `bitpe_wallet`, user `UX8jUVy52E7A656.root`
- **Web console / SQL editor:**
  https://tidbcloud.com/tidbs/10844234692564375540/sqleditor?orgId=1372813089209407297
- Connections use TLS; the CA bundle inside the container is
  `/etc/ssl/certs/ca-certificates.crt`.

Connection settings are environment variables on the Vercel project (set for
production **and** preview): `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`,
`DB_PASS` (kept in Vercel env settings, not in this repo), `DB_SSL_CA`,
`APP_URL` (`https://pgupta-website.vercel.app/projects/bitpe`), and
`APP_ENV=production`.

BTS uses the **same cluster**: its `bts_db` database is created and seeded
automatically on first boot (`createDatabaseIfNotExist=true` in the JDBC URL +
`data.sql`). The Java service reads `SPRING_DATASOURCE_URL`,
`SPRING_DATASOURCE_USERNAME` and `SPRING_DATASOURCE_PASSWORD` (also set for
production and preview).

### Local development

- **Portfolio:** static — see [Local preview](#local-preview).
- **BitPe:** run `php -S localhost:8090` from `projects/bitpe/` against a
  local MySQL; local credentials live in the git-ignored
  `projects/bitpe/config.local.php`.
- **BTS:** see `projects/bts/src/README.md` (backend + frontend, with the
  Vercel deployment notes).

### Static hosting alternative

The portfolio itself is plain static files — the repository root can still be
published by any static host (GitHub Pages: publish from the root branch;
Netlify/Vercel: publish directory = repository root, empty build command).
On static hosting the PHP sub-projects degrade to source showcases (see
above).
