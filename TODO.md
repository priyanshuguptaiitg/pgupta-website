# TODO — pgupta-website

Last updated: 2026-12-14 (single-container deployment: portfolio + BitPe live on one project)

## Pending

- [ ] **Push pending local commits from a non-corporate network** (phone hotspot / home Wi-Fi).
  Corporate Zscaler proxy blocks ALL uploads to GitHub (pushes and binary API blobs, any size).
  The live site is already serving the new container deployment (pushed via `vercel deploy --prod`
  from the office — CLI deploys still work; keep CLI pinned at v52 — v69 native fails on this
  network: `npm i -g vercel@52`). The push syncs GitHub so future git pushes auto-deploy.

- [ ] **Change the BitPe admin password** — live DB default is `admin` / `password`.
  BitPe is now public, so do this before sharing the URL. Run in the TiDB Cloud SQL editor
  (web console — direct TCP to TiDB is blocked from the corporate network):
  ```sql
  UPDATE bitpe_wallet.users SET password = '$2y$12$aPhrgE5IG9MJ2Obxguag0u7H0dLf/0e7Mgia3sZgTxxQxWzzkjWKS' WHERE username = 'admin';
  ```
  That hash sets the admin password to `ROfTBxZA8gYF2ByO` (change it to your own with
  `php -r "echo password_hash('yours', PASSWORD_BCRYPT);"`).

- [ ] **Delete smoke-test user** in the TiDB Cloud SQL editor:
  ```sql
  DELETE FROM bitpe_wallet.users WHERE username = 'livesmoke_final';
  ```

- [ ] **Delete canary repo** `priyanshuguptaiitg/pgupta-push-test` on github.com
  (Settings → Delete repository — needs the web UI; CLI token lacks `delete_repo` scope).

## Known quirks (no action needed)

- TiDB prints warnings for `CHECK` constraints (`tidb_enable_check_constraint is off`) —
  constraints are not enforced server-side; the PHP layer enforces these rules.
- Product prices are stored in BTC while the checkout form labels the amount "INR"
  (pre-existing demo behavior, conversion applied).
- BitPe login/dashboard verified live 2026-12-14 on the new container deployment
  (login 302 → dashboard, DB-backed sessions, CSRF flow, source-exposure checks all pass).
- Email notifications don't work on Vercel (PHP `mail()` needs an MTA; container has none).
- The first request after idle may take a second or two (container cold start).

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
