#!/bin/sh
# Runs each time the container starts on Render.
set -e

# Render tells the app which port to listen on.
PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Cache config, routes, views and events for speed (reads Render's environment variables).
php artisan optimize

# Create or update the database tables. Never seeds: demo data must not reach production.
php artisan migrate --force

# Apache runs PHP as www-data, which must be able to write caches, compiled views and uploads.
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
