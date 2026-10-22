# Production image for a Laravel + Vue application on the shared VPS platform.
#
# Two-stage on purpose, and the stages use different bases:
#   build   - Debian, because the Wayfinder Vite plugin shells out to
#             `php artisan`, so the asset stage needs PHP *and* Node, and
#             Debian's toolchain for that is the least surprising.
#   runtime - Alpine, because nothing compiled in the build stage ships
#             forward. vendor/ is pure PHP and public/build is static, so the
#             runtime can be a much smaller base without compatibility risk.
#
# This file is intended to be copied verbatim into every company Laravel app.
# Only the extension list should ever need to change.

# ---------------------------------------------------------------------------
# Stage 1: dependencies and frontend assets.
# ---------------------------------------------------------------------------
FROM php:8.5.12-cli-bookworm AS build

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_NO_INTERACTION=1

RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates curl git unzip \
        libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    # Must satisfy the same ext-* requirements composer.json declares, or
    # `composer install` below fails the platform check.
    && docker-php-ext-install -j"$(nproc)" gd zip pdo_mysql exif bcmath calendar \
    && curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Dependency manifests first, so application edits do not invalidate the
# (slow) dependency layers.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

# dump-autoload fires post-autoload-dump (package:discover) on its own.
RUN composer dump-autoload --optimize --no-dev

# Wayfinder boots the application to enumerate routes; a throwaway key keeps
# that boot from failing. It never reaches the runtime image.
RUN APP_KEY=base64:$(head -c 32 /dev/urandom | base64) npm run build \
    # The runtime stage copies the tree wholesale; without this, ~390MB of
    # build-only dependencies ship in the production image.
    && rm -rf node_modules

# ---------------------------------------------------------------------------
# Stage 2: PHP-FPM runtime. Shared by the app, queue, and scheduler services --
# they differ only in the command they run.
# ---------------------------------------------------------------------------
FROM php:8.5.12-fpm-alpine AS app

# fcgi provides cgi-fcgi, which the health check uses to ping FPM directly.
# Installing the -dev headers and dropping them in the same layer keeps the
# final image small.
RUN apk add --no-cache fcgi libpng libjpeg-turbo freetype libwebp libzip \
    && apk add --no-cache --virtual .build-deps $PHPIZE_DEPS \
        libpng-dev libjpeg-turbo-dev freetype-dev libwebp-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    # calendar is bundled in Debian/Ubuntu's PHP but not in the official
    # images; HolidayService uses easter_date(). composer.json declares
    # ext-calendar so a missing one fails the build, not a request.
    && docker-php-ext-install -j"$(nproc)" gd zip pdo_mysql exif bcmath pcntl calendar \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-app.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-app.conf

WORKDIR /var/www/html

COPY --from=build --chown=www-data:www-data /app /var/www/html

RUN mkdir -p storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

COPY docker/entrypoint.sh /usr/local/bin/entrypoint
COPY docker/healthcheck-fpm.sh /usr/local/bin/healthcheck-fpm
RUN chmod +x /usr/local/bin/entrypoint /usr/local/bin/healthcheck-fpm

USER www-data

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD ["healthcheck-fpm"]

ENTRYPOINT ["entrypoint"]
CMD ["php-fpm"]

# ---------------------------------------------------------------------------
# Stage 3: nginx.
#
# public/ is baked in rather than shared through a volume. A named volume is
# populated once from whichever image first mounts it and never refreshed,
# which would pin the site to the assets of the very first deploy.
# ---------------------------------------------------------------------------
FROM nginx:1.27-alpine AS web

COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/public /var/www/html/public

# Resolves to /var/www/html/storage/app/public, which is the storage volume.
RUN ln -sfn ../storage/app/public /var/www/html/public/storage

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD wget -qO /dev/null http://127.0.0.1/up || exit 1
