#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Update Apache to listen on Railway's dynamic PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure storage permissions remain intact if a volume is mounted
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Create storage symlink if missing
php artisan storage:link || true

# Run migrations and initial seed automatically when database credentials are configured
if [ -n "${DATABASE_URL:-}" ] || [ -n "${DB_URL:-}" ] || [ -n "${DB_HOST:-}" ]; then
    php artisan migrate --force
    if php artisan tinker --execute="exit(\App\Models\User::count() === 0 ? 0 : 1);" >/dev/null 2>&1; then
        php artisan db:seed --force || true
    fi
fi

# Cache config, routes, and views for optimal production performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
