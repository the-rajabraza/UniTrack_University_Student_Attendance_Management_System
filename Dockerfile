# =============================================================================
# UniTrack Production Multi-Stage Dockerfile (Dokploy / Docker Compose)
# =============================================================================
# Stage 1: Bun builds Tailwind CSS v4, Alpine.js, and code-split Chart.js assets.
# Stage 2: Composer installs production PHP dependencies (`--no-dev`).
# Stage 3: Slim PHP 8.3-FPM + Nginx + Supervisor (`php-fpm`, `nginx`, `queue:work`).
#
# Application code is baked fresh into the image on every `git push` redeploy
# (non-persistent), while MySQL data lives in a persistent Docker volume.
# =============================================================================

# -----------------------------------------------------------------------------
# Stage 1 — Frontend Asset Build (Bun ONLY)
# -----------------------------------------------------------------------------
FROM oven/bun:1-alpine AS assets

WORKDIR /app

COPY package.json bun.lock ./
RUN bun install --frozen-lockfile

COPY vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN bun run build

# -----------------------------------------------------------------------------
# Stage 2 — Backend PHP Dependency Build (Composer --no-dev)
# -----------------------------------------------------------------------------
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader \
    --ignore-platform-reqs

COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database ./database
COPY routes ./routes
COPY artisan ./artisan

RUN composer dump-autoload --no-dev --optimize --no-interaction

# -----------------------------------------------------------------------------
# Stage 3 — Production Runtime (PHP 8.3-FPM + Nginx + Supervisor)
# -----------------------------------------------------------------------------
FROM php:8.3-fpm-alpine AS runtime

WORKDIR /var/www/html

# Install Nginx, Supervisor, curl (healthchecks), and required PHP 8.3 extensions
# (pdo_mysql, mbstring, bcmath, intl, gd for DomPDF, zip, opcache, pcntl for queues)
RUN apk add --no-cache \
        nginx \
        supervisor \
        curl \
        tzdata \
        icu-dev \
        libpng-dev \
        libjpeg-turbo-dev \
        freetype-dev \
        libzip-dev \
        oniguruma-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        bcmath \
        intl \
        gd \
        zip \
        opcache \
        pcntl \
        exif \
    && rm -rf /var/cache/apk/*

# Copy application source (fresh code on every GitHub deploy; zero .env baked)
COPY . .

# Copy production vendor dependencies and Bun-compiled Vite assets from builder stages
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

# Install Nginx, PHP, PHP-FPM pool, Supervisor, and entrypoint configs
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/php/production.ini /usr/local/etc/php/conf.d/99-unitrack-production.ini
COPY docker/php/fpm-pool.conf /usr/local/etc/php-fpm.d/zz-unitrack.conf
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Normalize line endings (Windows CRLF -> LF) and configure runtime permissions
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p \
        /run/nginx \
        /var/log/supervisor \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=45s --retries=3 \
    CMD curl -fsS http://127.0.0.1/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
