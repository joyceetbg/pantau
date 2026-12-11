# Image production untuk Pantau API (FrankenPHP = PHP + web server dalam satu proses).
# Berjalan sebagai user non-root ber-UID 1000 (wajib di Hugging Face Spaces, dan praktik keamanan yang baik).
FROM dunglas/frankenphp:1-php8.4

RUN install-php-extensions pdo_pgsql pcntl intl zip opcache \
    && useradd --create-home --uid 1000 pantau

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Install dependensi dulu (layer ini di-cache selama composer.lock tidak berubah).
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --no-progress

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R pantau:pantau /app /config/caddy /data/caddy

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=8080

USER pantau

EXPOSE 8080

CMD ["sh", "docker/start.sh"]
