#!/usr/bin/env bash
# ShareShelf one-time setup for macOS / Linux / WSL / Git Bash.
#   ./setup.sh
# Downloads the Laravel framework, adds it around the ShareShelf code,
# creates the database, loads demo data and links the uploads folder.
set -euo pipefail
cd "$(dirname "$0")"

fail() { echo "✗ $1" >&2; exit 1; }
command -v php >/dev/null 2>&1      || fail "PHP is not installed. Install PHP 8.2+ (https://www.php.net/downloads)."
command -v composer >/dev/null 2>&1 || fail "Composer is not installed. Get it from https://getcomposer.org/download/"
php -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' || fail "PHP 8.2 or newer is required (found $(php -r 'echo PHP_VERSION;'))."

if [ ! -f vendor/autoload.php ]; then
  echo "→ Downloading the Laravel framework (a minute or two)…"
  SKELETON=".laravel-skeleton"
  rm -rf "$SKELETON"
  composer create-project "laravel/laravel:^12.0" "$SKELETON" --prefer-dist --no-scripts --no-interaction

  mv "$SKELETON/vendor" vendor
  # Copy framework files that ShareShelf does not already provide (never overwrite ours).
  ( cd "$SKELETON" && find . -type f -print0 ) | while IFS= read -r -d '' f; do
    if [ ! -e "$f" ]; then
      mkdir -p "$(dirname "$f")"
      cp "$SKELETON/$f" "$f"
    fi
  done
  rm -rf "$SKELETON"
  composer dump-autoload --no-interaction
fi

FRESH=0
if [ ! -f .env ]; then
  cp .env.example .env
  FRESH=1
fi

php artisan key:generate --force

if grep -Eq '^DB_CONNECTION=sqlite' .env; then
  mkdir -p database
  [ -f database/database.sqlite ] || touch database/database.sqlite
fi

if [ "$FRESH" = "1" ]; then
  echo "→ Creating the database and demo data…"
  php artisan migrate:fresh --seed --force
else
  echo "→ Updating the database…"
  php artisan migrate --force
fi

php artisan storage:link >/dev/null 2>&1 || true

cat <<'MSG'

✓ ShareShelf is ready.

  Start the app:   php artisan serve
  Then open:       http://localhost:8000

  Demo logins (password for all: "password")
    Admin:   admin@shareshelf.test
    Member:  maryam@shareshelf.test

  Run the tests:   php artisan test
MSG
