#!/usr/bin/env bash
set -Eeuo pipefail

# Run from the Laravel project root after uploading the release to the host.
cd "$(dirname "$0")"

if [[ "${OSTYPE:-}" != linux-gnu* ]]; then
    echo "This deployment script is for the Linux hosting server; do not run it on the local Windows workstation." >&2
    exit 1
fi

if [[ ! -f artisan ]]; then
    echo "Run this script from the uploaded Laravel project root." >&2
    exit 1
fi

if [[ ! -f .env ]]; then
    echo "Missing .env. Create the production environment file before deployment." >&2
    exit 1
fi

if ! grep -q '^APP_ENV=production$' .env || ! grep -q '^APP_DEBUG=false$' .env || ! grep -q '^APP_URL=https://' .env || ! grep -q '^DB_CONNECTION=mysql$' .env; then
    echo "Refusing deployment: .env must set APP_ENV=production, APP_DEBUG=false, APP_URL=https://your-domain, and DB_CONNECTION=mysql." >&2
    exit 1
fi

if ! grep -q '^APP_KEY=base64:' .env; then
    echo "APP_KEY is missing in .env. Generate it before deployment." >&2
    exit 1
fi

php artisan down --retry=60 || true
maintenance_enabled=1
restore_app() {
    if [[ "${maintenance_enabled}" == 1 ]]; then
        php artisan up || true
    fi
}
trap restore_app EXIT

composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader

if [[ -f package-lock.json ]]; then
    npm ci
    npm run build
fi

php artisan migrate --force
php artisan storage:link
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

maintenance_enabled=0
php artisan up
trap - EXIT

echo "Deployment preparation complete. Point the web server document root to the public/ directory."
