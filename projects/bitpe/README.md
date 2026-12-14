# BitPe — Cryptocurrency Wallet Platform

A PHP + MySQL demo wallet: user registration, wallet recharge (admin-approved),
peer-to-peer Bitcoin transfers, a crypto store, and a transaction history.
The app is a single flat project folder (`core.php` + `pages/` + `src/` + `assets/`),
backed by the schema in `database.sql`.

## Requirements

- **PHP 7.4+** (tested on PHP 8.x) with the `mysqli` and `mysqlnd` extensions
  (`php -m | grep -i mysqli`).
- **MySQL 8** or **MariaDB 10.4+**.
- A web server only if you want clean URLs. For local development the built-in
  `php -S` server is enough (see below).

## Setup

### 1. Configure the environment

All environment-specific values live in **`config.php`** at the project root:
database host/port/name/user/password, `APP_URL`, mail sender, timezone, API
endpoints, etc. Edit it to match your machine:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your-mysql-password');
define('DB_NAME', 'bitpe_wallet');
```

`config.php` is protected from direct web access by `.htaccess`. Every constant
is wrapped in `defined() ?: define()`, so you can also override values from an
external bootstrap file before including `core.php`.

### 2. Create the database and import the schema

```bash
# Create and import in one shot (the schema creates `bitpe_wallet` itself)
mysql -u root -p < database.sql
```

> **Use the `mysql` CLI (not a GUI / not `mysqli_query` via PHP)** for the import.
> `database.sql` contains stored procedures wrapped in `DELIMITER $$ ... $$`
> blocks; `DELIMITER` is a client-only command that does not work through most
> GUI importers or through PHP.

The schema includes a `sessions` table. When it exists, `core.php` automatically
stores PHP sessions in the database (required for multi-instance hosts such as
serverless containers); without it, PHP falls back to normal file sessions.

### 3. Run the app

From the **`bitpe/` project folder** (so relative includes resolve):

```bash
cd /path/to/bitpe
php -S localhost:8000
```

Then open <http://localhost:8000>.

- With the built-in server, `.htaccess` is not processed, so the clean URLs
  (`/register`, `/dashboard`, …) do **not** work. Use the direct script paths
  instead, e.g. <http://localhost:8000/index.php> and
  <http://localhost:8000/pages/register.php>.
- Under Apache (with `mod_rewrite` enabled and `AllowOverride All`), the clean
  URLs in `.htaccess` map to the `pages/` directory, e.g. `/register` →
  `pages/register.php`.

### 4. Log in and secure the admin account

The schema seeds a default admin:

| Username | Password   |
|----------|------------|
| `admin`  | `password` |

**Change this password immediately** after your first login.

## Deploying to Vercel (optional)

The app runs on Vercel's container runtime (FrankenPHP) with a free
MySQL-compatible database. The repo already contains everything needed:
`Dockerfile`, `Caddyfile`, `vercel.json` (pins region `iad1`), and
`database.deploy.sql` (a TiDB-compatible schema without stored procedures or
views). Database-backed sessions keep logins working across container
instances, and `config.php` reads `DB_*` values from the environment.

1. **Create the database** — sign up at [TiDB Cloud](https://tidbcloud.com)
   (free Starter tier, no credit card), create a cluster in **AWS us-east-1**
   (co-located with Vercel `iad1`), and import the deployment schema:

   ```bash
   mysql --connect-timeout=150 \
     -u '<prefix>.root' -h <tidb-host> -P 4000 \
     --ssl-mode=VERIFY_IDENTITY --ssl-ca=/etc/ssl/cert.pem \
     --default-character-set=utf8mb4 -p < database.deploy.sql
   ```

   Get `<prefix>.root` and the host from the cluster's **Connect** dialog.
   Add your IP to the cluster's allowed list for the import, and `0.0.0.0/0`
   afterwards (Vercel has no static egress IPs).

2. **Deploy the app** — create a Vercel project from this folder (the root
   `Dockerfile` is detected automatically and selects the Container preset;
   the Hobby plan works — the container runtime is in beta). Set these
   environment variables under Project → Settings → Environment Variables,
   then redeploy:

   | Variable    | Value |
   |-------------|-------|
   | `DB_HOST`   | TiDB host (e.g. `xxx.tidbcloud.com`) |
   | `DB_PORT`   | `4000` |
   | `DB_NAME`   | `bitpe_wallet` |
   | `DB_USER`   | `<prefix>.root` |
   | `DB_PASS`   | your TiDB password |
   | `DB_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` |
   | `APP_URL`   | `https://<your-project>.vercel.app` |

   Changing a value later requires a redeploy (env vars are injected at
   runtime, read with `getenv()` in `config.php`).

3. **Verify** — open the deployment URL, log in, and change the admin password.

## Project layout

```
bitpe/
├── config.php            # Environment configuration (edit this; env vars override)
├── core.php              # Database, Security, CryptoAPI, DataManager, sessions
├── DataManager.php       # Shim: loads core.php (keeps legacy requires working)
├── database.sql          # Full local schema + seed data (incl. `system` user)
├── database.deploy.sql   # TiDB/serverless deployment schema (no procedures/views)
├── .htaccess             # Security headers + optional clean URLs (Apache)
├── Dockerfile            # Vercel container deployment (FrankenPHP)
├── Caddyfile             # Caddy config for the container (doc root = project root)
├── vercel.json           # Pins the deployment region (iad1)
├── index.php             # Login entry point
├── api/index.php         # JSON API entry point
├── pages/                # Application pages (dashboard, shop, transfer, …)
│   ├── partials/         # Shared header / footer / notifications fragments
│   └── admin/            # Admin pages (dashboard, recharge approval)
├── php/                  # Legacy API helpers (api/, APIOptimized.php)
├── src/Emailer.php       # Email notifications
├── jobs/update-rates.php # CLI: refresh crypto/fiat rates
├── assets/               # CSS + JavaScript
└── images/               # Static images
```

## Refreshing market data (optional)

`jobs/update-rates.php` can be run as a cron job / CLI command from the
`bitpe/` folder:

```bash
php jobs/update-rates.php all         # real data from CoinGecko + ExchangeRate API
php jobs/update-rates.php all --demo  # simulate price movements (no network)
```

## Troubleshooting

- **"Database connection failed"** — check the `DB_*` values in `config.php`
  and that MySQL is running.
- **HTTP 500 on Apache** — ensure `AllowOverride` permits `.htaccess` and that
  `mod_rewrite` / `mod_headers` are enabled.
- **Clean URLs 404 under `php -S`** — expected; use direct `/pages/*.php` paths.
