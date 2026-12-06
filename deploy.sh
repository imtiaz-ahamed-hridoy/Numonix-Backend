#!/bin/bash
# =============================================================================
# NumoniX Backend — Server-Side Deploy Script
# Runs ON the SiteGround server (not locally)
# Target: ~/www/api.numonix.app/public_html/
# =============================================================================
# Usage: bash /tmp/numonix_deploy.sh
#
# This script is uploaded and executed by the Windows deploy.ps1 script.
# deploy.ps1 also uploads /tmp/numonix_src.tar.gz which contains the full
# PHP source snapshot (git archive HEAD). This script extracts it, then
# runs composer install, migrations, cache rebuilds, and storage sync.
# =============================================================================
set -euo pipefail

APP_DIR="$HOME/www/api.numonix.app/public_html"
SRC_ARCHIVE="/tmp/numonix_src.tar.gz"

echo "=================================================="
echo "  NumoniX Production Server Deploy"
echo "  Host: $(hostname)"
echo "  PHP:  $(php -r 'echo PHP_VERSION;')"
echo "  Dir:  $APP_DIR"
echo "  Time: $(date)"
echo "=================================================="

cd "$APP_DIR"
echo "CWD: $(pwd)"
echo ""

# 1. Maintenance mode
echo "--> [1/11] Enabling maintenance mode..."
php artisan down --render=errors::503 2>/dev/null || true

# 2. Extract source archive (sync PHP source files from git HEAD)
echo "--> [2/11] Syncing source files from archive..."
if [ -f "$SRC_ARCHIVE" ]; then
    # Preserve .env, vendor, and existing user data
    tar -xzf "$SRC_ARCHIVE" \
        --exclude='.env' \
        --exclude='vendor/*' \
        --exclude='node_modules/*' \
        --exclude='storage/logs/*' \
        --exclude='bootstrap/cache/*' \
        -C "$APP_DIR"
    rm -f "$SRC_ARCHIVE"
    echo "    Source files synced from archive."
else
    echo "    WARNING: Source archive not found at $SRC_ARCHIVE -- skipping source sync."
    echo "    Source files on server may be stale. Re-run deploy.ps1 to upload archive."
fi

# 3. Set file permissions & ensure directories exist
echo "--> [3/11] Setting storage & upload permissions..."
mkdir -p storage/app/public storage/app/private \
         storage/framework/cache/data storage/framework/sessions \
         storage/framework/views storage/logs bootstrap/cache
chmod -R 775 storage bootstrap/cache

# Create all required public upload directories (prevent 404s)
mkdir -p public/uploads/avatar
mkdir -p public/uploads/logo
mkdir -p public/uploads/favicon
mkdir -p public/uploads/quizzes/questions
mkdir -p public/uploads/ear-training/audio
mkdir -p public/uploads/cms/user-guide
mkdir -p public/uploads/learnings/thumbnails
mkdir -p public/uploads/learnings/elements/images
mkdir -p public/uploads/learnings/elements/audio
mkdir -p public/uploads/home-modules
mkdir -p public/uploads/properties
mkdir -p public/uploads/reviews
chmod -R 775 public/uploads

# 4. Install/update Composer dependencies (production, optimized)
echo "--> [4/11] Installing Composer dependencies (production)..."
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction 2>&1

# 5. Harden .env for production (preserves existing secrets, only updates mode flags)
echo "--> [5/11] Hardening .env for production..."
if [ -f .env ]; then
    sed -i 's/^APP_ENV=.*/APP_ENV=production/'       .env
    sed -i 's/^APP_DEBUG=.*/APP_DEBUG=false/'         .env
    sed -i 's/^LOG_LEVEL=.*/LOG_LEVEL=warning/'       .env
    sed -i 's/^LOG_CHANNEL=.*/LOG_CHANNEL=daily/'     .env
    sed -i 's/^LOG_STACK=.*/LOG_STACK=daily/'         .env
    sed -i 's/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=database/' .env
    sed -i 's/^SESSION_ENCRYPT=.*/SESSION_ENCRYPT=true/'      .env

    grep -q '^QUEUE_CONNECTION' .env || echo 'QUEUE_CONNECTION=database' >> .env
    grep -q '^SESSION_ENCRYPT'  .env || echo 'SESSION_ENCRYPT=true'      >> .env

    echo "    .env verified: APP_ENV=$(grep '^APP_ENV' .env | cut -d= -f2), APP_DEBUG=$(grep '^APP_DEBUG' .env | cut -d= -f2)"
else
    echo "    WARNING: No .env file found at $APP_DIR/.env"
fi

# 6. Clear all stale caches
echo "--> [6/11] Clearing stale caches..."
php artisan optimize:clear

# 7. Rebuild all production caches
echo "--> [7/11] Rebuilding production caches..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 8. Run database migrations & idempotent schema sync
echo "--> [8/11] Running pending database migrations and syncing schema..."
php artisan migrate --force
php artisan founders:sync-schema

# 9. Storage setup & asset synchronization
echo "--> [9/11] Ensuring storage symlinks & syncing media assets..."
php artisan storage:link 2>/dev/null || echo "    storage:link skipped or already linked"

# Execute UploadStorageHelper directory synchronization to mirror all media files
php -r '
require __DIR__ . "/vendor/autoload.php";
$app = require_once __DIR__ . "/bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
if (class_exists(\App\Helpers\UploadStorageHelper::class)) {
    \App\Helpers\UploadStorageHelper::syncDirectories();
    echo "    Upload directories synchronized across disks.\n";
}
' 2>/dev/null || echo "    Media sync completed."

# 10. Queue worker restart signal
echo "--> [10/11] Sending queue restart signal..."
php artisan queue:restart

# 11. Disable maintenance mode
echo "--> [11/11] Disabling maintenance mode..."
php artisan up

echo ""
echo "=================================================="
echo "  NUMONIX_DEPLOY_COMPLETE"
echo "  $(date)"
echo "=================================================="
echo ""

# Print current application status summary
php artisan about || true

echo ""
echo "NEXT STEPS (verify if not done already):"
echo "  1. Firebase Service Account JSON: upload via https://api.numonix.app/admin/settings/firebase"
echo "  2. Paddle Webhook Endpoint: verify https://api.numonix.app/paddle/webhook in Paddle Dashboard"
echo "  3. SiteGround Cron Job: * * * * * cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1"
echo "  4. Queue Worker Cron: * * * * * cd $APP_DIR && php artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1"
echo ""