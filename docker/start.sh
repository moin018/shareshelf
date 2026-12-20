
#!/bin/sh
set -e

cd /var/www/html

PORT="${PORT:-3000}"

# Use writable temporary storage for SQLite
mkdir -p /tmp/shareshelf/database
mkdir -p /tmp/shareshelf/storage/framework/cache
mkdir -p /tmp/shareshelf/storage/framework/sessions
mkdir -p /tmp/shareshelf/storage/framework/views
mkdir -p /tmp/shareshelf/storage/logs

# Copy the bundled database if it exists
if [ ! -f /tmp/shareshelf/database/database.sqlite ]; then
    if [ -f database/database.sqlite ]; then
        cp database/database.sqlite /tmp/shareshelf/database/database.sqlite
    else
        touch /tmp/shareshelf/database/database.sqlite
    fi
fi

# Configure Laravel writable paths
export DB_CONNECTION=sqlite
export DB_DATABASE=/tmp/shareshelf/database/database.sqlite

export SESSION_DRIVER=file
export SESSION_FILES=/tmp/shareshelf/storage/framework/sessions

export CACHE_STORE=file
export VIEW_COMPILED_PATH=/tmp/shareshelf/storage/framework/views

export APP_KEY="${APP_KEY:-}"

php artisan config:clear
php artisan route:clear
php artisan view:clear

php artisan migrate --force

exec php artisan serve --host=0.0.0.0 --port="$PORT"
