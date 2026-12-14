# TODO — pgupta-website

Last updated: 2026-12-14 (after GitHub migration + Vercel wiring)

## Pending

- [ ] **Push pending local commits from a non-corporate network** (phone hotspot / home Wi-Fi).
  Corporate Zscaler proxy blocks ALL uploads to GitHub (pushes and binary API blobs, any size).
  From the office, `vercel` CLI deploys still work as a fallback (keep CLI pinned at v52 —
  v69 native fails on this network: `npm i -g vercel@52`).

- [ ] **Change the BitPe admin password** — live DB default is `admin` / `password`.
  Generate a bcrypt hash and run in the TiDB Cloud SQL editor (web console):
  ```sql
  UPDATE bitpe_wallet.users SET password = '<bcrypt-hash>' WHERE username = 'admin';
  ```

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
- BitPe product/registration flows verified live 2026-12-14: login, dashboard,
  all pages, registration, notifications API.

## Deployment topology

- Repo: `github.com/priyanshuguptaiitg/pgupta-website` (main branch)
- **Only live deployment:** portfolio → https://pgupta-website.vercel.app
  (Vercel project `pgupta`, static from repo root, auto-deploys on every push to main)
- BitPe: NOT deployed. Vercel project `bitpe` (root `projects/bitpe`, FrankenPHP container,
  TiDB env vars) is retained but disconnected from git and has no public domain.
  To bring it back live: `vercel git connect https://github.com/priyanshuguptaiitg/pgupta-website`
  in `projects/bitpe/`, then re-add the domain in the dashboard (or use a new one).
  The app still runs locally: `php -S localhost:8090` from `projects/bitpe/`.
