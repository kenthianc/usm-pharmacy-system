#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"

# Configure Apache to listen on Railway's dynamic $PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure storage and cache directories are writable
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Clear & rebuild Laravel caches for current runtime environment
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations
php artisan migrate --force

# Optional first-time seed when SEED_ON_BOOT=true and users table is empty
if [ "${SEED_ON_BOOT:-false}" = "true" ]; then
    USER_COUNT=$(php artisan tinker --execute "echo \App\Models\User::count();" 2>/dev/null | tr -d '[:space:]' || echo "1")
    if [ "${USER_COUNT}" = "0" ]; then
        echo "Seeding initial database records..."
        php artisan db:seed --force
    fi
fi

# Create storage symlink if missing
php artisan storage:link || true

exec apache2-foreground
