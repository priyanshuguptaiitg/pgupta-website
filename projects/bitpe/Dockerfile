# BitPe - Vercel container deployment (FrankenPHP)
# Vercel detects the root Dockerfile and selects the Container preset.
# Document root is the project root itself (index.php at /, pages/ subdir).
FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

# Production php.ini + the extensions BitPe needs (mysqli is NOT preinstalled
# in the FrankenPHP image; install-php-extensions is provided by the base image).
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && install-php-extensions mysqli pdo_mysql

# Caddy config (document root is /app, not /app/public)
COPY Caddyfile /etc/caddy/Caddyfile

# Application source (.dockerignore keeps secrets, SQL dumps and dev files out)
COPY . /app

ENV PORT=80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
