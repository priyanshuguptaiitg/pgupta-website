# pgupta-website — single Vercel container deployment (FrankenPHP)
# One image serves the whole repo: static portfolio at / and the BitPe
# PHP/MySQL (TiDB) app under /projects/bitpe, executed in place.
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

# Install the bookshub Blob helper dependency into the image so the PHP app can
# shell out to `node /app/blob-helper/presign.mjs` at runtime.
WORKDIR /app/blob-helper
RUN npm install --omit=dev && node -v
WORKDIR /app

ENV PORT=80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
