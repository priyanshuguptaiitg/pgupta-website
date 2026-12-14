# BTS — Bug Tracking System: source

Everything from [github.com/priyanshuguptaiitg/bts](https://github.com/priyanshuguptaiitg/bts),
plus the work that made it actually run end-to-end (login, requests, frontend
wiring — see "What works" below). The repo's own grouping (`backend/`,
`frontend/`, `deployment/`) was kept; the only removals were two `.DS_Store`
files.

## Layout

| Group | Contents |
| --- | --- |
| `backend/` | Spring Boot 2.7 REST API (Java 11, Maven wrapper): CRUD controllers for users, projects, bugs, comments and requests, a login endpoint, JPA models, JdbcTemplate repositories, demo seed data (`src/main/resources/data.sql`). |
| `frontend/` | Angular 12.2 + Material app, wired to the backend through a service layer: login, admin dashboard (manage users/projects/requests), project list with bug threads and comments, forgot-password/contact-us request forms. |
| `deployment/` | `db.sql` + `schema.pdf` — **historical**: they document an older hand-written schema (db `bts_new_db`, `userid_pk`-style columns) that the running code no longer matches. The app creates its schema itself (Hibernate `ddl-auto=update`) and seeds demo data on startup. Treat these as design docs, not setup steps. |

## What works (verified end-to-end)

The original repo was two disconnected halves — a REST backend and a UI
shell that never called it. As of this integration the app **works**:

- **Login:** `POST /user/login` checks email + password against the users
  table; the Angular login form stores the logged-in user and routes to the
  admin dashboard (redirects back when not logged in).
- **Admin dashboard:** manage users (list / add / delete), manage projects
  (list / create / delete), and requests (list / delete, with requester
  names).
- **Bug lifecycle:** projects page → project details with its bugs; raise a
  bug, comment on it, change its state (raised → active → resolved → closed).
- **Requests:** forgot-password and contact-us forms create real requests
  that appear in the admin's requests table.
- **Bug fix:** the original `PUT /bug/update/{id}` crashed (it passed the
  raw `State` enum into the SQL); fixed to pass `state.getValue()` like the
  INSERT does.

**Demo logins (seeded automatically on startup):**
`admin@bts.dev` / `admin123` (Admin) · `manager@bts.dev` / `manager123`
(Manager) · `employee@bts.dev` / `employee123` (Employee).

**Still honest about what it is not:** there is no real security — passwords
are plaintext, `SecurityConfig` and the mail services remain empty stubs,
auth is a single login check with no tokens or sessions, and
`db.sql`'s own seed rows (removed from this copy's startup path) used a
plaintext demo password. This is a demo-grade app, presented as one.

## Run it locally

Backend (needs JDK 11+ and MySQL; defaults in
`backend/src/main/resources/application.properties` are
`localhost:3306/bts_db`, user `root`, password `secret` — override the password
with an env var rather than editing the file):

```bash
mysql -u root -p -e 'CREATE DATABASE IF NOT EXISTS bts_db;'
cd backend
SPRING_DATASOURCE_PASSWORD=<your-password> ./mvnw spring-boot:run
# API on http://localhost:8080 — schema + demo data created automatically
```

Frontend (needs Node/npm; Angular 12):

```bash
cd frontend
npm install
npx ng serve            # dev server → http://localhost:4200, log in there
# production build (Node 17+ needs the OpenSSL legacy flag):
NODE_OPTIONS=--openssl-legacy-provider npx ng build
```

Corporate-network note: behind the Zscaler proxy, `./mvnw` needs
`MAVEN_OPTS='-Djavax.net.ssl.trustStoreType=KeychainStore'` so Java trusts
the proxy's TLS interception CA.

## Run it on Vercel (this site)

BTS is live at https://pgupta-website.vercel.app/projects/bts/app/ — the
Angular UI served statically by the site container, and the Spring Boot API
running as its own Java container service (`bts-api`, see the root
`vercel.json`). Both halves share one origin, so there is no CORS juggling:
the UI calls the API at `/projects/bts/api/*` (`server.servlet.context-path`
matches the public route; local dev uses the same prefix).

- `bts_db` on the TiDB cluster is created and seeded automatically on first
  boot (`createDatabaseIfNotExist=true` in the JDBC URL + `data.sql`) — no
  manual schema step.
- Expect a slow first request after idle: the JVM container cold-starts and
  TiDB wakes up (tens of seconds). Subsequent requests are fast.
- Demo logins are public by design; anyone can log in and add/delete demo
  data. It's a demo, not a product.

## Verification (2026-12-15, this machine)

- Angular 12 production build: **OK** — 915 kB initial bundle (AOT, strict
  templates; Node 25 + the OpenSSL legacy flag).
- Spring Boot 2.7.6 on JDK 17 + local MySQL: **started** (1.5–3.5 s), schema
  auto-created, demo data seeded (idempotent `INSERT IGNORE`).
- API round-trips: login 200/401 (wrong password rejected, password not
  echoed); users 201/200; projects 201/200; bugs 201/200/204 + update 200
  (the fixed endpoint) + delete 200 (FK-clean); comments 201/200; requests
  create 201 / list 200 with requester names / delete 200.
- Frontend wiring verified in the production bundle (login, requests and
  `bts-user` storage all present) and the service layer's URL contract
  checked against the live API.
- Known limitations kept as-is: bug/comment GET responses have `null`
  `project`/`user` objects (flat `BeanPropertyRowMapper` mapping — the UI
  joins client-side where needed); deleting a row still referenced by
  another table 500s (FK RESTRICT is correct, the endpoint just doesn't
  handle it gracefully).
