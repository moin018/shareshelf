#!/bin/sh
set -e
cd /var/www/html

# Use the APP_KEY from the environment; generate a temporary one if none was set.
if [ -z "$APP_KEY" ]; then
  export APP_KEY="$(php artisan key:generate --show)"
  echo "WARNING: APP_KEY not set; using a temporary key (sessions reset on restart)."
fi

[ -f database/database.sqlite ] || touch database/database.sqlite

php artisan migrate --force
php artisan db:seed --class=CategorySeeder --force
if [ "$SEED_DEMO" = "true" ]; then
  php artisan db:seed --class=DemoSeeder --force
fi

php artisan storage:link --force >/dev/null 2>&1 || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
