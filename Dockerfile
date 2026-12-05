# Production image for ACADECARDS: PHP 8.4 + Apache, deployed on Render (see render.yaml, DEPLOY.md).
# Built in three steps: PHP packages, then the CSS/JS (which needs Flux's CSS from vendor), then
# the final image. No .env file is used: settings come from Render's environment variables.

# ---------- Base: PHP, the extensions the app needs, Apache ----------
FROM php:8.4-apache AS base

# pdo_pgsql: Supabase (Postgres). gd: shrinking photos before sending them to Gemini.
# intl, zip, bcmath: Laravel and the DOCX reader. opcache: speed.
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_pgsql gd intl zip bcmath opcache

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && a2enmod rewrite headers \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-acadecards.ini"
COPY docker/apache.conf /etc/apache2/conf-available/acadecards.conf
RUN a2enconf acadecards

WORKDIR /var/www/html

# ---------- App: PHP packages and code ----------
FROM base AS app

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# Packages first, so this layer is reused when only the code changes.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --optimize --no-dev --no-interaction

# ---------- Assets: CSS and JS ----------
FROM node:24-slim AS assets

WORKDIR /app
COPY package.json package-lock.json .npmrc ./
# "npm install", not "npm ci": package-lock.json is written on Windows, which skips a Linux-only
# optional dev helper (@laravel/multiplex) and its extras, so "npm ci" calls the lock out of sync.
# The versions in package-lock.json are still used.
RUN npm install --no-audit --no-fund

# The CSS imports Flux's styles from vendor/, so take the code with its PHP packages.
COPY --from=app /var/www/html /app
RUN npm run build

# ---------- Final image ----------
FROM app

COPY --from=assets /app/public/build public/build

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
        storage/logs storage/app/private bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

COPY docker/start.sh /usr/local/bin/start
RUN chmod +x /usr/local/bin/start

# Render sets $PORT; start.sh points Apache at it.
EXPOSE 10000
CMD ["start"]
