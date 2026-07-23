#!/bin/bash
set -e
export COMPOSER_ALLOW_SUPERUSER=1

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
