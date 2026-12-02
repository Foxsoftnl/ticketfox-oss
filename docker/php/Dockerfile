# TicketFox PHP image (FrankenPHP = Caddy + PHP in één binary)
FROM dunglas/frankenphp:1-php8.4 AS base

RUN install-php-extensions \
        pdo_pgsql pgsql redis intl zip gd bcmath pcntl exif opcache \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client unzip git openssh-client \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php/Caddyfile /etc/frankenphp/Caddyfile

WORKDIR /app
EXPOSE 8080

# ---------- development ----------
FROM base AS dev
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY docker/php/php-dev.ini "$PHP_INI_DIR/conf.d/zz-ticketfox.ini"

# ======================================================================
# Productie (GitHub Actions bouwt dit en zet het in ghcr.io/foxsoftnl/ticketfox)
# ======================================================================

# ---------- PHP-pakketten + gegenereerde routes (wayfinder) ----------
FROM base AS vendor
ENV APP_ENV=production APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= DB_CONNECTION=sqlite CACHE_STORE=array SESSION_DRIVER=array QUEUE_CONNECTION=sync
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && php artisan package:discover --ansi \
    && php artisan wayfinder:generate --with-form

# ---------- Frontend (Vite) ----------
FROM base AS assets
COPY --from=node:24-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s /usr/local/lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx
ARG VITE_REVERB_APP_KEY
ENV VITE_REVERB_APP_KEY=${VITE_REVERB_APP_KEY} VITE_REVERB_PORT=443 VITE_REVERB_SCHEME=https VITE_APP_NAME=TicketFox \
    WAYFINDER_COMMAND="php artisan wayfinder:generate --with-form" \
    APP_ENV=production APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= DB_CONNECTION=sqlite CACHE_STORE=array SESSION_DRIVER=array
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY --from=vendor /app /app
RUN npm run build && rm -rf node_modules

# ---------- Eindimage ----------
FROM base AS production
ARG TICKETFOX_BUILD=onbekend
ARG TICKETFOX_VERSION=2026.11
ENV APP_ENV=production APP_DEBUG=false TICKETFOX_BUILD=${TICKETFOX_BUILD} TICKETFOX_VERSION=${TICKETFOX_VERSION}
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/php-prod.ini "$PHP_INI_DIR/conf.d/zz-ticketfox.ini"
COPY docker/php/Caddyfile.prod /etc/frankenphp/Caddyfile
COPY --from=vendor --chown=www-data:www-data /app /app
COPY --from=assets --chown=www-data:www-data /app/public/build /app/public/build
COPY --chmod=755 docker/php/entrypoint.prod.sh /usr/local/bin/ticketfox-entrypoint
RUN rm -rf /app/tests /app/docs /app/node_modules /app/.git /app/storage/backups \
    && mkdir -p /app/storage/framework/cache /app/storage/framework/sessions /app/storage/framework/views /app/storage/logs /app/bootstrap/cache \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache /data/caddy /config/caddy
USER www-data
ENTRYPOINT ["ticketfox-entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
