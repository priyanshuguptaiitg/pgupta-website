# Project page template

Copy this template to start a new project page, and register the project in
`projects/projects.json`. The showcase page is inline and dependency-free so
it works unchanged on GitHub Pages, Netlify and Vercel.

## Folder convention

Every project follows the same layout:

```
projects/<slug>/
├── index.html      # the actual project: a live app entry point, or a redirect to about/
├── about/
│   └── index.html  # the showcase page (a copy of this template)
└── <downloads>     # zips / PDFs live at the project root, linked from about/ as ../<file>
```

- If the project is a runnable app (like BitPe or BooksHub), the app itself is
  served at `projects/<slug>/` — a PHP app uses `index.php`, which takes
  precedence over any `index.html`.
- If there is nothing runnable, `projects/<slug>/index.html` is a small
  redirect to `about/` (see `projects/bts/index.html` for the pattern).

## Steps

1. Copy the template:

   ```bash
   mkdir -p projects/<slug>/about
   cp projects/_template/about/index.html projects/<slug>/about/index.html
   ```

   Use a lowercase, hyphen-free slug that matches the folder name used in
   `projects.json` (existing examples: `bts`, `portfolio`, `bitpe`,
   `prohancer`, `bookshub`).

2. Edit `projects/<slug>/about/index.html`:

   - `<title>` in `<head>`
   - `.eyebrow` — category label
   - `.project-title` — project name
   - `.project-tagline` — one-sentence summary
   - the two Overview paragraphs
   - one `.tech-chip` `<li>` per technology
   - the screenshot block (see step 3)
   - the optional download block (delete it if there is nothing to download)
   - do not change the `../../../index.html#projects` back links

3. Add screenshots:

   ```bash
   mkdir -p projects/<slug>/images
   ```

   Put files such as `images/screenshot.png` in that folder, then in
   `about/index.html` remove the `.screenshot-placeholder` element and
   uncomment the `<img>` / `<figcaption>` block. Reference them from `about/`
   as `../images/<file>`. Use relative paths only — no leading `/`.

4. Create the root page: the app's entry point, or a redirect to `about/`
   (copy `projects/bts/index.html` and adjust the `<title>`).

5. Register the project in `projects/projects.json` by appending an object to
   the array. Every entry has these fields:

   ```json
   {
     "id": 5,
     "icon": "<emoji>",
     "title": "Project Title",
     "description": "One or two sentences describing the project and its outcome.",
     "tech": ["Technology", "Technology"],
     "impact": "Measurable result or short highlight",
     "actions": [
       { "label": "View Project →", "href": "projects/<slug>/about/", "kind": "primary" },
       { "label": "Source Code", "href": "projects/<slug>/source-code.zip", "kind": "secondary", "download": true }
     ]
   }
   ```

   | Field      | Type     | Notes                                                                 |
   | ---------- | -------- | --------------------------------------------------------------------- |
   | `id`       | number   | Sequential, unique. Existing entries use `0`–`4`.                    |
   | `icon`     | string   | Single emoji shown on the carousel card.                               |
   | `title`    | string   | Card heading.                                                          |
   | `description` | string | Card body copy; keep it short.                                       |
   | `tech`     | string[] | Rendered as `.tech-tag` chips on the card.                             |
   | `impact`   | string   | Highlight line under the tech tags (may include an emoji).             |
   | `actions`  | array    | Ordered button pair on the card — primary first.                      |

   Each `actions` entry: `label` (button text), `href` (relative path),
   `kind` (`"primary"` showcase page, `"live"` running app — rendered as the
   active variant with a pulse, `"secondary"` quiet companion), and an
   optional `download: true` for file links (zips, PDFs).

   Live apps (see BitPe/BooksHub entries) use:
   `{ "label": "Open App →", "href": "projects/<slug>/", "kind": "live" }`
   plus `{ "label": "About", "href": "projects/<slug>/about/", "kind": "secondary" }`.

   The carousel in `assets/js/script.js` renders cards in array order, so append
   new entries at the end unless the order should change.

6. Update `sitemap.xml` at the repository root with the new page URL,
   `https://<domain>/projects/<slug>/about/`.

7. Open the page locally and confirm the back link returns to the home page
   projects section and that the card (with both buttons) appears in the
   carousel.
