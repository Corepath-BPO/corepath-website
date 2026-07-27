#!/bin/bash
# LEGACY bare-metal deploy. Kept only as a rollback path.
#
# CorePath is served by Docker: host nginx proxies corepathbpo.com to the
# container on 127.0.0.1:8080. This script updates /var/www/corepath, which no
# longer serves any traffic -- running it would report a successful deploy
# while the live site stayed on the old image.
#
# To deploy:  cd /opt/corepath && ./bin/deploy.sh
set -e
export COMPOSER_ALLOW_SUPERUSER=1

if [ "${FORCE_BAREMETAL:-0}" != "1" ]; then
    echo "REFUSING TO RUN: CorePath is served by Docker, so this deploys nothing." >&2
    echo "  Deploy with:  cd /opt/corepath && ./bin/deploy.sh" >&2
    echo "  If you have rolled back to bare metal and really mean it:" >&2
    echo "                FORCE_BAREMETAL=1 ./deploy.sh" >&2
    exit 1
fi

APP_DIR="/var/www/corepath"
cd "$APP_DIR"

echo "🔄 Pulling latest changes..."
git pull origin main

echo "📦 Installing Composer dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction

echo "🗑️  Clearing stale caches..."
php artisan route:clear
php artisan config:clear
php artisan view:clear

echo "📦 Installing npm dependencies & building..."
npm ci
php artisan wayfinder:generate
npm run build

echo "⚙️  Running migrations..."
php artisan migrate --force

echo "⚡ Caching config, routes & views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "🔄 Restarting queue workers..."
php artisan queue:restart

echo "🔒 Setting permissions..."
# Code stays root-owned (read-only to the web user); only runtime dirs are
# writable by www-data. This keeps a compromised web process from rewriting
# application code, .git, or this deploy script.
chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

echo "✅ Deployment complete!"
