#!/bin/sh
set -e
cd /var/www/html

if [ -z "$APP_KEY" ]; then
  echo "APP_KEY is not set. Generate one with: echo \"base64:\$(openssl rand -base64 32)\"" >&2
  exit 1
fi

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private
chown -R www-data:www-data storage bootstrap/cache

# Create/upgrade the MySQL tables, then warm the caches that do not depend on runtime values
runuser -u www-data -- php artisan migrate --force
runuser -u www-data -- php artisan view:cache
runuser -u www-data -- php artisan route:cache

# Queue worker (reads sources + writes the site). Restarted automatically if it exits.
(
  while true; do
    runuser -u www-data -- php artisan queue:work --sleep=2 --tries=1 --timeout=280 --max-time=3600 || true
    sleep 2
  done
) &

exec apache2-foreground
