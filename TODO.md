# TODO — pgupta-website

Last updated: 2026-12-14 (single-container deployment: portfolio + BitPe live on one project)

## Pending

(none — portfolio + BitPe live, git auto-deploy verified)

## Roadmap — next steps

- [x] **Audit all project pages live.** — done. Every project has an about/
  showcase and a working root; `_template` is blocked from public reach.
  BTS source is integrated in-repo (`bts/src/`, zip removed — browse on
  GitHub); the only remaining zip is `prohancer/Prohancer.zip`.
- [x] **Make bookshub work.** — done. Persistent-storage refactor shipped: two
  storage drivers (local disk default, Vercel Blob via presigned direct uploads),
  TiDB `bookshub_files` metadata table, and a Node `blob-helper/` for presign/delete.
- [ ] **Showcase projects on the homepage.** Add/refresh project cards on the portfolio
  front page (BitPe, bookshub, bts, prohancer) linking to their live URLs.

## Known quirks (no action needed)

- TiDB prints warnings for `CHECK` constraints (`tidb_enable_check_constraint is off`) —
  constraints are not enforced server-side; the PHP layer enforces these rules.
- Product prices are stored in BTC while the checkout form labels the amount "INR"
  (pre-existing demo behavior, conversion applied).
- BitPe login/dashboard verified live 2026-12-14 on the new container deployment
  (login 302 → dashboard, DB-backed sessions, CSRF flow, source-exposure checks all pass).
- Email notifications don't work on Vercel (PHP `mail()` needs an MTA; container has none).
- The first request after idle may take a second or two (container cold start).
- bookshub uses PHP native file-based sessions, so its unlock state resets on every
  container cold start/redeploy (just re-enter the secret key).
- On Vercel, bookshub uploads live in Vercel Blob (store `store_BGGyjArLJ7RtX8D7`) and
  survive redeploys; on any other host the local-disk driver is the default and just works.
- Demo project: the default admin credentials (`admin` / `password`) are intentionally kept —
  this is not a real-world deployment.

## Deployment topology

- Repo: `github.com/priyanshuguptaiitg/pgupta-website` (main branch)
- **Single live deployment, one Vercel project `pgupta`** → https://pgupta-website.vercel.app
  - `/` → static portfolio (index.html, assets/, resume/, ...)
  - `/projects/bitpe/*` → BitPe PHP app executed in place by FrankenPHP
  - One Docker image (root `Dockerfile`, `Caddyfile`, `vercel.json`, `.dockerignore`);
    auto-deploys on every push to main
- The old standalone Vercel project `bitpe` was deleted 2026-12-14 — the parent project
  now handles everything.
- Database: TiDB Cloud Starter (gateway01.us-east-1.prod.aws.tidbcloud.com:4000, db
  `bitpe_wallet`); connection env vars (DB_*, APP_URL, APP_ENV) are set on the `pgupta`
  Vercel project for production + preview.
- Local dev: portfolio opens as static files; BitPe runs with `php -S localhost:8090`
  from `projects/bitpe/` against local MySQL (credentials in git-ignored
  `projects/bitpe/config.local.php`).
