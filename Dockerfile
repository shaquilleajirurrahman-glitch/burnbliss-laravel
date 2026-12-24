# Deploy demo (mis. Render). Tidak diperlukan untuk menjalankan proyek di komputer sendiri (lihat README).
FROM php:8.4-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev \
    && docker-php-ext-install zip \
    && rm -rf /var/lib/apt/lists/*

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --prefer-dist --optimize-autoloader

COPY . .
RUN composer dump-autoload --optimize --no-interaction \
    && chmod +x deploy/start.sh

# Nilai bawaan; bisa ditimpa lewat environment variable di platform hosting.
ENV APP_ENV=production \
    APP_DEBUG=false \
    APP_NAME="Burn & Bliss" \
    APP_LOCALE=id \
    APP_TIMEZONE=Asia/Jakarta \
    DB_CONNECTION=sqlite \
    SESSION_DRIVER=file \
    CACHE_STORE=file \
    QUEUE_CONNECTION=sync \
    MAIL_MAILER=log \
    LOG_CHANNEL=stderr \
    TURNSTILE_SITE_KEY=1x00000000000000000000AA \
    TURNSTILE_SECRET_KEY=1x0000000000000000000000000000000AA \
    FORCE_HTTPS=true \
    PORT=10000

EXPOSE 10000
CMD ["deploy/start.sh"]
