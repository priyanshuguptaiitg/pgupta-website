# Project page template

Copy this folder to `projects/<slug>/`, edit the placeholders, and register the
project in `projects/projects.json`. Everything in `index.html` is inline and
dependency-free so the page works unchanged on GitHub Pages, Netlify and Vercel.

## Steps

1. Copy the folder:

   ```bash
   cp -R projects/_template projects/<slug>
   ```

   Use a lowercase, hyphen-free slug that matches the folder name used in
   `projects.json` (existing examples: `bts`, `portfolio`, `bitpe`,
   `prohancer`, `bookshub`).

2. Edit `projects/<slug>/index.html`:

   - `<title>` in `<head>`
   - `.eyebrow` — category label
   - `.project-title` — project name
   - `.project-tagline` — one-sentence summary
   - the two Overview paragraphs
   - one `.tech-chip` `<li>` per technology
   - the screenshot block (see step 3)
   - the optional download block (delete it if there is nothing to download)
   - do not change the `../../index.html#projects` back links

3. Add screenshots:

   ```bash
   mkdir -p projects/<slug>/images
   ```

   Put files such as `images/screenshot.png` in that folder, then in
   `index.html` remove the `.screenshot-placeholder` element and uncomment the
   `<img>` / `<figcaption>` block. Use relative paths only — no leading `/`.

4. Register the project in `projects/projects.json` by appending an object to
   the array. The file is a plain JSON array and every entry has these fields:

   ```json
   {
     "id": 5,
     "icon": "<emoji>",
     "title": "Project Title",
     "description": "One or two sentences describing the project and its outcome.",
     "tech": ["Technology", "Technology", "Technology"],
      "impact": "Measurable result or short highlight",
      "link": "projects/<slug>/"
   }
   ```

   | Field         | Type       | Notes                                                                 |
   | ------------- | ---------- | --------------------------------------------------------------------- |
   | `id`          | number     | Sequential, unique. Existing entries use `0`–`4`.                     |
   | `icon`        | string     | Single emoji shown on the carousel card.                              |
   | `title`       | string     | Card heading.                                                         |
   | `description` | string     | Card body copy; keep it short.                                        |
   | `tech`        | string[]   | Rendered as `.tech-tag` chips on the card.                            |
   | `impact`      | string     | Highlight line under the tech tags (may include an emoji).            |
    | `link`        | string     | Relative path to the showcase page, e.g. `projects/<slug>/`.         |

   The carousel in `assets/js/script.js` renders cards in array order, so append
   new entries at the end unless the order should change.

5. Update `sitemap.xml` at the repository root with the new page URL (see the
   root `README.md`). It is served as `/sitemap.xml`.

6. Open the page locally and confirm the back link returns to
   `index.html#projects` and that the card appears on the home page.
