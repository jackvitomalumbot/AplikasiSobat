#!/bin/bash
# --- DigitalOcean App Platform Run Script ---
# Run Command: bash deploy.sh  (atau lewat Procfile)

# Jangan pakai "set -e" untuk langkah opsional supaya server tetap hidup.
echo "Running pre-start commands..."

# 1) Migrasi DULU (tabel cache/sessions/jobs dibuat di sini).
#    cache:clear sebelum migrasi akan error di database baru karena tabel 'cache' belum ada.
echo "Running database migrations..."
php artisan migrate --force || { echo "MIGRATION FAILED - cek DB_URL / DB_SSLMODE"; exit 1; }

# 2) Bersihkan cache lama (tidak fatal jika gagal)
php artisan config:clear  || true
php artisan route:clear   || true
php artisan view:clear    || true
php artisan cache:clear   || true

# 3) Cache config & route untuk performa
php artisan config:cache  || true
php artisan route:cache   || true
php artisan view:cache    || true

# 4) Storage link
php artisan storage:link --force 2>/dev/null || true

# 5) Folder upload (filesystem App Platform bersifat sementara)
echo "Creating upload directories..."
mkdir -p public/uploads/profiles
mkdir -p public/uploads/thumbnails
mkdir -p public/uploads/materi
mkdir -p public/uploads/submissions
mkdir -p public/uploads/pengajar-unggulan
mkdir -p public/uploads/prestasi
mkdir -p storage/app/watermarked
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chmod -R 775 storage bootstrap/cache 2>/dev/null || true

# 5b) Build frontend assets (Three.js 3D logo via Vite) if not already built during build phase
if [ ! -f public/build/manifest.json ] && command -v npm &> /dev/null; then
    echo "Building frontend assets (Vite + Three.js)..."
    npm ci --prefer-offline 2>/dev/null || npm install || true
    npm run build || true
fi

echo "Setup completed! Starting server..."

# Start Apache (heroku-php-apache2)
exec heroku-php-apache2 public/