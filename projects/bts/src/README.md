# BTS — Bug Tracking System: source

Everything from [github.com/priyanshuguptaiitg/bts](https://github.com/priyanshuguptaiitg/bts),
brought here as the project's source of record. The repo's own grouping
(`backend/`, `frontend/`, `deployment/`) was good and is kept as-is; the only
removals were two `.DS_Store` files. This README documents what is actually
inside — including what works and what doesn't — so nobody has to rediscover it.

## Layout

| Group | Contents |
| --- | --- |
| `backend/` | Spring Boot 2.7 REST API (Java 11, Maven wrapper): 4 CRUD controllers (users, projects, bugs, comments), 9 JPA models/enums, 4 repository interfaces + 4 JdbcTemplate implementations. `./mvnw` runs without a local Maven install. |
| `frontend/` | Angular 12.2 + Angular Material + Bootstrap UI shell: login, admin dashboard (manage users/projects/requests), project details with roles tables. Production build works. |
| `deployment/` | `db.sql` + `schema.pdf` — **historical**: they document an older hand-written schema (db `bts_new_db`, `userid_pk`-style columns) that the running code no longer matches. The app creates its actual schema itself (Hibernate `ddl-auto=update`). Treat these as design docs, not setup steps. |

## Honest state of the code

Verified by running it locally (see below). The project is a working REST
backend plus a disconnected UI shell:

- **Works:** all four CRUD endpoint families (user / project / bug / comment)
  round-trip against MySQL. Hibernate generates the schema on startup, so the
  backend needs only an empty database.
- **Stubbed (empty classes, never implemented):** all 8 services
  (`AuthService`, `BugService`, …), `AuthController`, `RequestController`,
  `RequestRepository`(+`Impl`), `SecurityConfig`, `MailService`,
  `MailContentBuilder`. There is no authentication, no request handling, no mail.
- **The frontend never calls the backend.** There is no `HttpClientModule`, no
  HTTP request anywhere in `src/app` — the login form validates an email and
  nothing else. UI and API are two disconnected halves.
- **Known bugs (found during verification, kept as-is):**
  `PUT /bug/update/{id}` returns 500 — `BugRepositoryImpl.updateBug()` passes the
  raw `State` enum object into the SQL instead of `getState().getValue()` (the
  INSERT does it correctly). Bug/comment GET responses have `null` `project`/
  `user` fields (flat `BeanPropertyRowMapper` mapping doesn't hydrate relations).
  Deleting a row still referenced by another table 500s — the FK is correctly
  RESTRICT, the endpoint just doesn't handle it.
- `db.sql` seeds a demo user with a plaintext password (`hello`) against the
  stale manual schema; it's demo data, already public in the GitHub repo.

## Run it locally

Backend (needs JDK 11+ and MySQL; defaults in
`backend/src/main/resources/application.properties` are
`localhost:3306/bts_db`, user `root`, password `secret` — override the password
with an env var rather than editing the file):

```bash
mysql -u root -p -e 'CREATE DATABASE IF NOT EXISTS bts_db;'
cd backend
SPRING_DATASOURCE_PASSWORD=<your-password> ./mvnw spring-boot:run
# API on http://localhost:8080 — schema is created automatically
```

Frontend (needs Node/npm; Angular 12):

```bash
cd frontend
npm install
npx ng build        # production build → dist/
npx ng serve        # dev server → http://localhost:4200
```

## Verification (2026-12-15, this machine)

- Angular 12 production build: **OK** — 824 kB initial bundle, clean compile
  (Node 25, npm 11; only a benign bundle-budget warning).
- Spring Boot 2.7.6 on JDK 17 + local MySQL: **started** (1.9 s), schema
  auto-created (6 tables: `users`, `project`, `bug`, `comments`, `roles`,
  `requests` — snake_case columns, matching the JDBC SQL exactly).
- API round-trips: `POST /user/addUser` 201 → `GET /user/AllUsers` 200;
  `POST /project/createProject` 201; `POST /bug/raiseBug` 201 → `GET /bug/1`
  200 → `PUT` 500 (bug above) → `POST /comment/addComment` 201 →
  `GET /comment/bug/1` 200 → `DELETE /comment/delete/1` 200 →
  `DELETE /bug/delete/1` 200 → `GET /bug/AllBugs` 204.
- Corporate-network note: behind the Zscaler proxy, `./mvnw` needs
  `MAVEN_OPTS='-Djavax.net.ssl.trustStoreType=KeychainStore'` so Java trusts
  the proxy's TLS interception CA.
