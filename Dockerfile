# pgupta-website — one Vercel project, two container services (see vercel.json):
#   site    this image: static portfolio + BitPe/BooksHub PHP (executed in place)
#           + the BTS Angular build served statically at /projects/bts/app/
#   bts-api projects/bts/src/backend: Spring Boot (Java) serving /projects/bts/api/*

# --- BTS Angular UI: build with Node 16 (the Angular 12 era, no OpenSSL
# workarounds). base-href makes the router + assets live under
# /projects/bts/app/ so deep links resolve correctly behind the SPA fallback. ---
FROM node:16-alpine AS bts-ui
WORKDIR /ui

# Dependencies first for layer caching. The root .dockerignore keeps the
# host's node_modules out of the context, so this installs cleanly in-image.
COPY projects/bts/src/frontend/package.json projects/bts/src/frontend/package-lock.json ./
RUN npm install --no-audit --no-fund

COPY projects/bts/src/frontend/ ./
RUN npm run build -- --base-href /projects/bts/app/

# --- Main image: FrankenPHP serving the whole repo ---
FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

# Production php.ini + the extensions BitPe needs (mysqli is NOT preinstalled
# in the FrankenPHP image; install-php-extensions is provided by the base
# image). ca-certificates provides the TLS root bundle for the TiDB connection.
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && install-php-extensions mysqli pdo_mysql \
 && apk add --no-cache ca-certificates nodejs npm

# Node sanity check (bookshub's blob-helper runs under Node >= 20).
RUN node -v

# Caddy config: static file_server + PHP execution over the repo root.
COPY Caddyfile /etc/caddy/Caddyfile

# Whole repo. Root .dockerignore keeps secrets (config.local.php), database
# dumps, dev tooling and VCS metadata out of the image.
COPY . /app

# The BTS Angular build output, served statically at /projects/bts/app/
# (SPA fallback in the Caddyfile handles client-side routes).
COPY --from=bts-ui /ui/dist/BTS /app/projects/bts/app

# Install the bookshub Blob helper dependency into the image so the PHP app can
# shell out to `node /app/blob-helper/presign.mjs` at runtime.
WORKDIR /app/blob-helper
RUN npm install --omit=dev && node -v
WORKDIR /app

ENV PORT=80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
