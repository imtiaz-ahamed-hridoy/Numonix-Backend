#!/usr/bin/env bash
set -Eeuo pipefail

release_sha="${1:-}"
if [[ ! "$release_sha" =~ ^[0-9a-f]{40}$ ]]; then
    echo "A full Git commit SHA is required." >&2
    exit 2
fi

app_dir="/home/u2874-0fcoalsr7dny/www/api.numonix.app/public_html"
release_archive="$HOME/numonix-${release_sha}.tar.gz"
backup_dir="$HOME/numonix-deploy-backups"
backup_archive="$backup_dir/pre-${release_sha}.tar.gz"

if [[ ! -f "$app_dir/artisan" || ! -f "$app_dir/.env" ]]; then
    echo "The verified API application directory or its environment file is missing." >&2
    exit 3
fi
if [[ ! -f "$release_archive" ]]; then
    echo "The uploaded release archive is missing." >&2
    exit 4
fi
if ! tar -tzf "$release_archive" >/dev/null; then
    echo "The release archive is invalid." >&2
    exit 5
fi

mkdir -p "$backup_dir"
tar -czf "$backup_archive" -C "$app_dir" app bootstrap config database/migrations resources routes artisan composer.json composer.lock NUMONIX_CLIENT_GUIDE.md NUMONIX_COMPLETE_GUIDE.md

rollback() {
    local status="$1"
    trap - ERR
    echo "Deployment failed; restoring the previous application code." >&2
    tar -xzf "$backup_archive" -C "$app_dir"
    cd "$app_dir"
    composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
    php artisan optimize:clear
    php artisan config:cache
    php artisan queue:restart || true
    exit "$status"
}
trap 'rollback "$?"' ERR

# Overlay the tracked Laravel source. Runtime environment, installed vendor
# packages, uploads, and persistent storage stay in place until Composer updates.
tar -xzf "$release_archive" -C "$app_dir"
cd "$app_dir"
composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan queue:restart

health_code="$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' https://api.numonix.app/up)"
if [[ "$health_code" != "200" ]]; then
    echo "The API health endpoint returned HTTP $health_code." >&2
    false
fi

admin_code="$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' https://api.numonix.app/admin/learning/import)"
if [[ "$admin_code" != "302" ]]; then
    echo "The unauthenticated admin import check returned HTTP $admin_code (expected 302)." >&2
    false
fi

printf '%s\n' "$release_sha" > "$app_dir/storage/app/deployed-commit.txt"
php artisan --version
echo "Deployed commit: $release_sha"
echo "Health endpoint: HTTP $health_code"
echo "Admin access control: HTTP $admin_code for a guest"

trap - ERR
rm -f "$release_archive"
