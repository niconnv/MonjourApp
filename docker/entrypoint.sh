#!/bin/sh
set -e

# ==========================================================================
# Docker Entrypoint Laravel
# ==========================================================================
# Script ini dijalankan setiap container start. Tugasnya menyiapkan folder
# writable Laravel dan memastikan symlink storage tersedia.

cd /var/www/html

# Buat folder yang biasanya kosong karena isi storage/cache tidak masuk Git.
mkdir -p \
    storage/app/public \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Permission Laravel: folder storage dan bootstrap/cache harus bisa ditulis.
chown -R www-data:www-data storage bootstrap/cache public 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true

# Buat symlink public/storage -> storage/app/public untuk file upload.
# Jika sudah ada, command ini aman gagal dan tidak menghentikan container.
if [ ! -L public/storage ]; then
    php artisan storage:link --no-interaction 2>/dev/null || true
fi

# Opsional: jalankan migration otomatis saat container start.
# Default false agar deploy lebih aman dan migration tetap bisa dikontrol manual.
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

# Opsional: cache konfigurasi dan view otomatis saat container start.
# Route cache sengaja tidak dijalankan karena routes/web.php memakai closure untuk SPA catch-all.
# Aktifkan hanya jika .env production sudah benar.
if [ "${RUN_OPTIMIZE:-false}" = "true" ]; then
    php artisan config:cache --no-interaction
    php artisan view:cache --no-interaction
    php artisan event:cache --no-interaction || true
fi

exec "$@"
