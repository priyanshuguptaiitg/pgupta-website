# Portfolio Website

Static portfolio site for Priyanshu Gupta. Vanilla HTML, CSS and JavaScript — no
build step, no package manager, no framework. Any static host (GitHub Pages,
Netlify, Vercel) can serve the repository root as-is.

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
│   ├── projects.json           # carousel data source
│   ├── _template/              # copy this to start a new project page
│   │   ├── index.html
│   │   └── README.md
│   ├── bts/                    # showcase page + source-code.zip
│   ├── portfolio/              # showcase page + report.pdf
│   ├── prohancer/              # showcase page + Prohancer.zip + extension/
│   ├── bitpe/                  # PHP source showcase (see note below)
│   └── bookshub/               # PHP source showcase (see note below)
└── resume/
    ├── index.html
    └── resume.pdf
```

## Project convention

- One folder per project: `projects/<slug>/`, where `<slug>` is lowercase and
  matches the folder name used in the `link` field of `projects.json`.
- Each project page is self-contained: inline CSS in a `<style>` block, no
  frameworks, no build step, no external assets.
- All paths are relative to the project folder. Screenshots live in
  `projects/<slug>/images/`, downloads in the project folder itself
  (for example `source-code.zip`). Never use root-absolute paths for these.
- The `link` value in `projects.json` is relative (`projects/<slug>/`), so the
  site works from any base path, including GitHub Pages project subpaths.
- Every project page links back to `../../index.html#projects`.
- Colors and type come from the `:root` tokens in `assets/css/styles.css`.
  Do not introduce a second palette; project pages mirror the site theme.

## Adding a new project

1. Copy the template:

   ```bash
   cp -R projects/_template projects/<slug>
   ```

2. Edit `projects/<slug>/index.html` and replace every `PLACEHOLDER` comment:
   title, tagline, description paragraphs, tech chips, screenshot, and the
   optional download link. Delete blocks that do not apply.

3. Add screenshots to `projects/<slug>/images/` and uncomment the `<img>` block
   in the template (relative path, e.g. `images/screenshot.png`).

4. Append an entry to `projects/projects.json`:

   ```json
   {
     "id": 5,
     "icon": "<emoji>",
     "title": "Project Title",
     "description": "One or two sentences describing the project.",
     "tech": ["Technology", "Technology"],
      "impact": "Measurable result or short highlight",
      "link": "projects/<slug>/"
   }
   ```

   `id` must be unique and sequential; `link` must point at the new folder. The
   carousel renders entries in array order.

5. Update `sitemap.xml` with the new URL, e.g.
   `https://<domain>/projects/<slug>/`.

6. Preview locally and confirm the project page loads, the back link returns to
   the home page projects section, and the new card appears in the carousel.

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

`projects/bitpe/` and `projects/bookshub/` contain PHP applications. On static
hosting these are source showcases only: the PHP entry points
(`index.php`, `api.php`, `core.php`) are not executed, and the static
`index.html` page in each folder is what visitors see. To demonstrate a working
build, link a hosted demo or a downloadable archive from the project page.

## Deployment

The root directory is the publish directory. No build command and no output
directory are required.

- GitHub Pages: publish from the repository root branch.
- Netlify / Vercel: set the publish directory to the repository root and leave
  the build command empty.
