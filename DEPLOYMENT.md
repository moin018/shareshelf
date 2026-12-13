# Deployment and maintenance plan

ShareShelf is a standard Laravel application, so it runs on any host with PHP 8.2+, Composer and a database (a small VPS, shared hosting that allows a custom document root, or a container platform).

## 1. Production checklist

1. **Server requirements:** PHP 8.2+ with `bcmath`, `ctype`, `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`; MySQL 8 / MariaDB 10.6+; a web server (Nginx or Apache); HTTPS (a free Let's Encrypt certificate works).
2. **Get the code** onto the server (Git clone or upload) and install dependencies:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
3. **Create the environment file** and key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Then edit `.env`:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.example
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_DATABASE=shareshelf
   DB_USERNAME=shareshelf_user
   DB_PASSWORD=a-long-random-password
   SESSION_SECURE_COOKIE=true
   ```
   `APP_DEBUG=false` is essential: with debug on, errors reveal file paths and settings.
4. **Create the database** and a dedicated MySQL user with rights on that database only.
5. **Migrate and seed the categories** (do *not* load demo data in production):
   ```bash
   php artisan migrate --force
   php artisan db:seed --class=CategorySeeder --force
   ```
   Register an account in the browser, then promote it:
   ```bash
   php artisan shareshelf:make-admin you@example.com
   ```
6. **Link uploads and set permissions:**
   ```bash
   php artisan storage:link
   chown -R www-data:www-data storage bootstrap/cache
   chmod -R ug+rwX storage bootstrap/cache
   ```
7. **Point the web server's document root at `public/`.** Never expose the project root. Example Nginx block:
   ```nginx
   server {
       server_name your-domain.example;
       root /var/www/shareshelf/public;
       index index.php;
       client_max_body_size 4M;

       location / { try_files $uri $uri/ /index.php?$query_string; }
       location ~ \.php$ {
           include snippets/fastcgi-php.conf;
           fastcgi_pass unix:/run/php/php8.2-fpm.sock;
       }
       location ~ /\.(?!well-known).* { deny all; }
   }
   ```
8. **Cache configuration for speed:**
   ```bash
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
9. **Smoke test:** open `/up` (health check), register, list an item with a photo, send and approve a request.

## 2. Updating the live site

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

Run `php artisan test` locally (or in CI) before every deploy. If a release misbehaves, `php artisan down`, check out the previous tag, and bring the site back up. Migrations include `down()` methods for rollbacks.

## 3. Backups

| What | How | How often |
|---|---|---|
| Database | `mysqldump --single-transaction shareshelf \| gzip > backup-$(date +%F).sql.gz` | Daily (cron), keep 14 days |
| Uploaded photos | Copy `storage/app/public/` | Daily or weekly |
| `.env` | Store in a password manager, never in Git | When it changes |

Copy backups off the server and test a restore at least once a term.

## 4. Monitoring and maintenance

- **Logs:** `storage/logs/laravel.log`. Check after each release and weekly. Rotate with `LOG_STACK=daily`.
- **Uptime:** point a free uptime monitor at `/up`.
- **Dependencies:** run `composer outdated` monthly and `composer update` in a branch; apply Laravel security releases promptly.
- **Moderation:** review the admin **Reports** page regularly; suspend or delete accounts that abuse the platform.
- **Data hygiene:** old returned/cancelled requests can be archived each year if the table grows.
- **Security:** keep PHP and the OS patched; keep HTTPS certificates renewing; never commit `.env`.

## 5. Known limits and future work

- No email notifications or password reset yet (requires an SMTP provider; Laravel's mail and notification classes are ready to plug in).
- No in-app chat. Contact details are shared after a request is approved.
- Search uses SQL `LIKE`; for very large catalogues consider Laravel Scout with a database or Meilisearch driver.
- Photos are stored on the local disk; move to S3-compatible storage if the site outgrows one server.
