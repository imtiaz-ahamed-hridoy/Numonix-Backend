# NumoniX Backend — Production Operations & Server Reference

## Overview
This repository contains the production-ready Laravel 12 API and Admin Portal for the NumoniX platform (`https://api.numonix.app`).

---

## 1. Quick Automated Deployment (Recommended)

Run from PowerShell in `D:\Projects\Herd\lee-backend-work`:

```powershell
powershell -ExecutionPolicy Bypass -File .\deploy.ps1
```

For fast deployment (skipping local test runs):
```powershell
powershell -ExecutionPolicy Bypass -File .\deploy.ps1 -SkipTests -SkipGitPush -Force
```

---

## 2. Server Access & Environment

| Detail | Specification |
| :--- | :--- |
| **Server Host** | `ssh.numonix.app` |
| **Port** | `18765` |
| **User** | `u2874-0fcoalsr7dny` |
| **SSH Key** | `%USERPROFILE%\.ssh\numonix_siteground` |
| **Passphrase** | *(see local `SSH_CREDENTIALS.md` — not in git)* |
| **Project Directory** | `~/www/api.numonix.app/public_html/` |
| **Public Document Root** | `~/www/api.numonix.app/public_html/public/` |
| **API Base URL** | `https://api.numonix.app/api` |
| **Admin Portal** | `https://api.numonix.app/admin` |

---

## 3. Manual Server Deployment via ZIP

If deploying manually via SiteGround File Manager or FTP:

1. **Upload Archive:**
   Upload `D:\Projects\Herd\numonix-backend-production.zip` to `~/www/api.numonix.app/public_html/`.
2. **Extract:**
   Extract archive contents directly into `public_html/`.
3. **Execute Setup via SSH:**
   ```bash
   ssh -i "$env:USERPROFILE\.ssh\numonix_siteground" -p 18765 u2874-0fcoalsr7dny@ssh.numonix.app
   cd www/api.numonix.app/public_html/
   bash deploy.sh
   ```

---

## 4. Key Platform Integrations

- **Paddle Billing v2:** Integrated via Laravel Cashier Paddle with Ed25519 webhook signature validation at `https://api.numonix.app/api/paddle/webhook`.
- **Founder Programme:** Automated 30-day trial clock, day-25 expiry reminders, and £24.99 founder deal activation.
- **Firebase Push Notifications (FCM):** Configurable dynamically through the Admin Portal (`/admin/settings/firebase`) without exposing credentials.
- **Media Asset Storage:** Triple-disk mirroring via `UploadStorageHelper` across `storage/app/public/uploads`, `public/uploads`, and `public/storage/uploads` to eliminate 404 URL defects.
- **API Contracts:** Fully verified against the Flutter client with 94 endpoints documented in `Leemcwest.postman_collection.json`.

---

## 5. SiteGround Background Tasks

Configure in **SiteGround Site Tools > Dev > Cron Jobs**:

1. **Laravel Scheduler (Every Minute):**
   ```cron
   * * * * * cd /home/u2874-0fcoalsr7dny/www/api.numonix.app/public_html && php artisan schedule:run >> /dev/null 2>&1
   ```
2. **Queue Worker (Every Minute):**
   ```cron
   * * * * * cd /home/u2874-0fcoalsr7dny/www/api.numonix.app/public_html && php artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1
   ```

---

## 6. Verification & Health Monitoring

To verify system health after deployment:
```bash
# Verify API response (returns HTTP 422 validation response indicating healthy Laravel framework)
curl -s -o /dev/null -w "%{http_code}\n" -H "Accept: application/json" -X POST https://api.numonix.app/api/register

# Check server runtime status
php artisan about
```