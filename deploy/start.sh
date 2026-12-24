#!/bin/sh
# Menyalakan aplikasi di container: siapkan database SQLite, isi data awal, lalu jalankan server.
set -e
cd /var/www/html

mkdir -p database storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Tanpa APP_KEY dari dashboard, buat sementara (sesi login hilang saat container restart).
if [ -z "$APP_KEY" ]; then
    APP_KEY=$(php artisan key:generate --show)
    export APP_KEY
fi

# Render menyediakan alamat publik lewat RENDER_EXTERNAL_URL.
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

touch database/database.sqlite
# Disk gratis tidak permanen: database dibuat ulang dan diisi data awal setiap container menyala.
php artisan migrate:fresh --seed --force

export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
# Router bawaan Laravel (sama dengan `artisan serve`) harus dijalankan dari folder public.
cd public
exec php -S "0.0.0.0:${PORT:-10000}" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
