
# ==========================================
# ShareShelf - Laravel 12 Docker Deployment
# ==========================================

# Stage 1: Install Composer dependencies
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --no-interaction \
    --ignore-platform-reqs


# Stage 2: Laravel Application
FROM php:8.3-cli

# Install required system packages and PHP extensions
RUN apt-get update && apt-get install -y \
    curl \
    unzip \
    libsqlite3-dev \
    libonig-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
        pdo_sqlite \
        mbstring \
        gd \
    && rm -rf /var/lib/apt/lists/*

# Copy Composer
COPY --from=vendor /usr/bin/composer /usr/bin/composer

# Set application directory
WORKDIR /var/www/html

# Copy Composer dependencies
COPY --from=vendor /app/vendor ./vendor

# Copy Laravel application
COPY . .

# Download Bootstrap and Bootstrap Icons locally
RUN mkdir -p \
    public/vendor/bootstrap \
    public/vendor/bootstrap-icons/fonts \
    && curl -fsSL \
    https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css \
    -o public/vendor/bootstrap/bootstrap.min.css \
    && curl -fsSL \
    https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js \
    -o public/vendor/bootstrap/bootstrap.bundle.min.js \
    && curl -fsSL \
    https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css \
    -o public/vendor/bootstrap-icons/bootstrap-icons.min.css \
    && curl -fsSL \
    https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff2 \
    -o public/vendor/bootstrap-icons/fonts/bootstrap-icons.woff2 \
    && curl -fsSL \
    https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff \
    -o public/vendor/bootstrap-icons/fonts/bootstrap-icons.woff

# Generate optimized Composer autoload files
RUN composer dump-autoload \
    --no-dev \
    --optimize \
    --no-interaction

# Create Laravel storage directories
RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    database

# Set permissions
RUN chmod -R 777 storage bootstrap/cache database

# Vercel container port
ENV PORT=80

EXPOSE 80

# Start Laravel
CMD ["sh", "docker/start.sh"]
