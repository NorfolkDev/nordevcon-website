# syntax=docker/dockerfile:1

ARG PHP_IMAGE=serversideup/php:8.4-frankenphp-trixie
ARG NODE_IMAGE=node:24-trixie-slim
ARG APP_VERSION=dev

################################################################################
# Stage 1 - Shared PHP base
################################################################################
FROM ${PHP_IMAGE} AS php-base

USER root
# intl is required by Filament.
RUN install-php-extensions intl
USER www-data

################################################################################
# Stage 2 - PHP dependencies (production only)
################################################################################
FROM php-base AS vendor

WORKDIR /var/www/html

COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-interaction \
        --no-progress \
        --no-scripts \
        --no-autoloader \
        --prefer-dist

COPY --chown=www-data:www-data . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

################################################################################
# Stage 3 - Frontend assets (fonts are downloaded from Google and self-hosted here)
################################################################################
FROM ${NODE_IMAGE} AS assets

WORKDIR /app

COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY resources ./resources
# Tailwind scans app/ for classes built in PHP (e.g. session room colours).
COPY app ./app
RUN npm run build

################################################################################
# Stage 4 - Runtime
################################################################################
FROM php-base AS app

ENV PHP_OPCACHE_ENABLE=1

# Plain HTTP only. TLS is terminated upstream by Dokploy's Traefik.
ENV SSL_MODE=off \
    CADDY_AUTO_HTTPS=off \
    CADDY_HTTP_PORT=8080
ENV TRUSTED_PROXY=local

ENV SHOW_WELCOME_MESSAGE=false

# SQLite and uploaded sponsor logos both live in storage/app, which is the one
# persistent volume. See docker/entrypoint.d/10-sqlite.sh.
ENV DB_CONNECTION=sqlite \
    DB_DATABASE=/var/www/html/storage/app/database.sqlite

# View and event caches are baked below. Config and route caches capture the
# runtime environment, so they are built at boot. With a single SQLite container
# there's no migration race, so migrations run on boot too.
ENV AUTORUN_ENABLED=true \
    AUTORUN_LARAVEL_CONFIG_CACHE=true \
    AUTORUN_LARAVEL_EVENT_CACHE=false \
    AUTORUN_LARAVEL_ROUTE_CACHE=true \
    AUTORUN_LARAVEL_VIEW_CACHE=false \
    AUTORUN_LARAVEL_OPTIMIZE=false \
    AUTORUN_LARAVEL_MIGRATION=true \
    AUTORUN_LARAVEL_STORAGE_LINK=true

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY --from=vendor --chown=www-data:www-data /var/www/html/bootstrap/cache ./bootstrap/cache
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
COPY --chmod=755 docker/entrypoint.d/ /etc/entrypoint.d/

RUN php artisan filament:assets

# None of these read the environment, so baking them is safe.
RUN php artisan view:cache \
    && php artisan event:cache \
    && php artisan filament:cache-components

# Declared so an empty named volume is seeded with this directory (and its
# www-data ownership) on first mount.
VOLUME ["/var/www/html/storage/app"]

ARG APP_VERSION
ENV APP_VERSION=${APP_VERSION}

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl --fail --silent http://127.0.0.1:8080/up || exit 1
