# NumoniX Server Operations & Deployment Manual

## 1. Automated One-Command Deployment (from Windows)

```powershell
cd D:\Projects\Herd\lee-backend-work
powershell -ExecutionPolicy Bypass -File .\deploy.ps1
```

### Script Execution Options:
```powershell
# Full deploy: validate SSH -> test -> git push -> upload archive -> server deploy -> health check
powershell -ExecutionPolicy Bypass -File .\deploy.ps1

# Fast re-deploy (skip tests and git push, re-run server deploy directly)
powershell -ExecutionPolicy Bypass -File .\deploy.ps1 -SkipTests -SkipGitPush -Force

# Skip local tests only
powershell -ExecutionPolicy Bypass -File .\deploy.ps1 -SkipTests
```

---

## 2. Server Configuration Details

| Parameter | Production Value |
| :--- | :--- |
| **SSH Host** | `ssh.numonix.app` |
| **SSH Port** | `18765` |
| **SSH User** | `u2874-0fcoalsr7dny` |
| **SSH Key** | `%USERPROFILE%\.ssh\numonix_siteground` |
| **SSH Passphrase** | *(see local `SSH_CREDENTIALS.md` — not in git)* |
| **Remote Web Root** | `~/www/api.numonix.app/public_html/` |
| **Live API URL** | `https://api.numonix.app/api` |
| **Admin Dashboard** | `https://api.numonix.app/admin` |

---

## 3. Direct SSH Terminal Access

To open a direct terminal session on the SiteGround production server:

```powershell
ssh -i "$env:USERPROFILE\.ssh\numonix_siteground" -p 18765 u2874-0fcoalsr7dny@ssh.numonix.app
```
*Enter passphrase:* *(see local `SSH_CREDENTIALS.md` — not in git)*

Then navigate to the project root:
```bash
cd www/api.numonix.app/public_html/
php artisan about
```

---

## 4. Server-Side Execution (`deploy.sh`)

When `deploy.ps1` runs, it uploads `deploy.sh` and the source archive `/tmp/numonix_src.tar.gz`. The script executes the following 11 steps automatically:

1. **Maintenance Mode:** Enables Laravel maintenance mode (`artisan down`).
2. **Source Synchronization:** Extracts `/tmp/numonix_src.tar.gz` into `$APP_DIR`, preserving `.env`, `vendor/`, and user data.
3. **Directory & Storage Permissions:** Ensures `storage/`, `bootstrap/cache/`, and all `public/uploads/*` directories exist with `775` permissions.
4. **Composer Install:** Executes `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction`.
5. **Production Hardening:** Validates and enforces `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=daily`, `QUEUE_CONNECTION=database`, and `SESSION_ENCRYPT=true` in `.env`.
6. **Cache Invalidation:** Clears stale caches via `php artisan optimize:clear`.
7. **Cache Optimization:** Compiles production configuration, route, view, and event caches.
8. **Database Migrations:** Safely applies any pending migrations via `php artisan migrate --force`.
9. **Storage Link & Asset Sync:** Ensures `public/storage` symlink exists and triggers `UploadStorageHelper::syncDirectories()` to reconcile media files across storage roots.
10. **Queue Restart:** Signals queue workers to restart cleanly via `php artisan queue:restart`.
11. **Live Activation:** Disables maintenance mode (`php artisan up`) and runs `php artisan about`.

---

## 5. SiteGround Cron Setup (Site Tools > Dev > Cron Jobs)

Add these two cron entries in SiteGround Site Tools:

```cron
# 1. Scheduled Tasks (Runs every minute)
* * * * * cd /home/u2874-0fcoalsr7dny/www/api.numonix.app/public_html && php artisan schedule:run >> /dev/null 2>&1

# 2. Queue Worker (Runs every minute to process pending background jobs)
* * * * * cd /home/u2874-0fcoalsr7dny/www/api.numonix.app/public_html && php artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1
```

---

## 6. Directory Files Inventory

```text
deploy/
├── README.md                      # This operations manual
├── deploy.sh                      # Server-side deploy script (mirrors root deploy.sh)
├── cron/
│   └── crontab.txt                # SiteGround cron configuration entries
├── nginx/
│   ├── numonix-initial-http.conf  # Nginx initial HTTP reference
│   └── numonix.conf               # Nginx SSL production reference
├── supervisor/
│   └── numonix-worker.conf        # Supervisor worker configuration reference
└── systemd/
    └── numonix-queue.service      # Systemd queue worker service reference
```
