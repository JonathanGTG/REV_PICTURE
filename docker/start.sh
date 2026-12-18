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
    PRODUCT_COUNT=$(php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\Product::count();" || echo "0")
    echo "Current product count: ${PRODUCT_COUNT}"
    if [ "${PRODUCT_COUNT}" = "0" ]; then
        echo "Seeding initial users, categories, and product catalog..."
        php artisan db:seed --class=UserSeeder --force
        php artisan db:seed --class=CategorySeeder --force
        php artisan db:seed --class=ProductCatalogSeeder --force
    fi
fi

# Cache config, routes, and views for optimal production performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
