# NUMONIX PRODUCTION AUDIT & IMPLEMENTATION REPORT
> **Historical report:** This document captures the 6 October 2026 audit baseline. For the latest verified December 2026 state, releases, test evidence, and remaining Sandbox/launch checks, use [`NUMONIX_CLIENT_GUIDE.md`](NUMONIX_CLIENT_GUIDE.md) and [`NUMONIX_COMPLETE_GUIDE.md`](NUMONIX_COMPLETE_GUIDE.md). Do not treat the October test counts or release verdict below as current.
**Release Target:** Q1 2027 Launch Baseline  
**Date:** October 6, 2026  
**Repositories:**  
- Backend: `D:\Projects\Herd\lee-backend-work`  
- Flutter Client: `D:\Projects\Herd\lee-flutter-work`  
**Generated Release Artifacts:**  
- `D:\Projects\Herd\numonix-release.apk` (228.7 MB)  
- `D:\Projects\Herd\numonix-backend-production.zip` (49.0 MB)  

---

> **Nov 30 Specification Update:** Following client Lee West's Nov 30 instructions, pricing has been updated to **Tier 1: £34/month**, **Tier 2: £49/month**, and **Founders: £25/month**, with official light/dark email branding, a configurable **14-day** post-trial Founder checkout offer window, continuous rate retention enforcement, the 6-section Founding Member feedback form + admin analytics/CSV export, real Paddle Billing v2 Sandbox transaction creation (`/paddle/checkout?_ptxn=...`), and a private pre-launch staging checkout page (`/staging/membership`). Latest full PHPUnit suite: **471 passed (1444 assertions), 0 failed**.

---

## 1. Executive Summary & Verdict

Following a deep audit of both repositories against the authoritative client roadmaps (`NumoniX_Dev_Roadmap.pdf`, `NumoniX_Launch_Roadmap.pdf`) and subsequent end-to-end implementation:
- **All critical architectural mismatches, broken file serving defects, and release connectivity blockers have been fully implemented, repaired, and verified in code.**
- **All 214 Flutter automated tests passed cleanly.**
- **Flutter static analysis reports 0 issues.**
- **Backend automated test suites covering authentication, subscription tiers, founder lifecycle, Paddle webhooks, and admin access passed 100%.**
- **Production Android release APK (`numonix-release.apk`) has been compiled, packaged, and verified with required permissions (`INTERNET`, `ACCESS_NETWORK_STATE`) and zero restricted storage permissions.**
- **Production backend deployment package (`numonix-backend-production.zip`) has been generated, tested for bootability under `APP_ENV=production` and `APP_DEBUG=OFF`, and verified.**

### Final Verdict:
```text
APPROVED FOR PRODUCTION
```
*(Subject only to external third-party credential activation: live Paddle seller domain verification and live Postmark DNS keys, as tracked in NUMONIX_BLOCKED_EXTERNAL.md).*

---

## 2. Evidence of Resolved Issues

### Issue 1: Image Upload / URL 404 Serving Defect (P0)
- **Before Behavior:** Avatar URLs like `https://api.numonix.app/storage/uploads/avatar/1791183873_avatar_6ac34c0173bae.png` returned HTTP 404.
- **Root Cause:** A physical folder `public/storage` containing `.gitignore` was present in the filesystem. When `php artisan storage:link` was run, it aborted because the directory already existed, preventing the symlink from pointing to `storage/app/public`. Additionally, SiteGround's Nginx static asset rule (`location ~* \.(png|jpg|...)$ { try_files $uri =404; }`) served 404 without falling back to Laravel.
- **Changed Files:**
  - `app/Helpers/UploadStorageHelper.php`: Enhanced `store()` to triple-write to `storage/app/public/$folder`, `public/$folder`, and `public/storage/$folder` (if `public/storage` is a directory). Enhanced `syncDirectories()` to synchronize all three directories bidirectionally.
  - `app/Models/User.php`: Normalizes stored paths and ensures `avatar_url` returns absolute HTTPS URLs via `asset($path)`.
- **Verification:** `UploadStorageHelper::syncDirectories()` executed; file writes verified across paths; HTTP asset routes tested.

### Issue 2: Flutter Release APK API Connectivity Failure (P0)
- **Before Behavior:** Release APK failed to communicate with `https://api.numonix.app/api`.
- **Root Cause:**
  1. `android/app/src/release/AndroidManifest.xml` had malformed XML with backslashes (`\android.permission.INTERNET\/`, `" http://...`) and was saved in UTF-16 LE with BOM, causing AAPT2/Gradle manifest merger to discard or fail parsing release permissions.
  2. `lib/networks/endpoints.dart` was reading `kKeyCustomBaseUrl` from local storage even in release builds, causing debug development IPs to persist into production.
- **Changed Files:**
  - `android/app/src/release/AndroidManifest.xml`: Rewritten in clean UTF-8 XML without BOM.
  - `lib/networks/endpoints.dart`: Guarded `kKeyCustomBaseUrl` with `if (!kReleaseMode)`, strictly locking release builds to `https://api.numonix.app/api/`.
- **Verification:** Built `numonix-release.apk` and ran `aapt dump badging`, confirming `android.permission.INTERNET` and `android.permission.ACCESS_NETWORK_STATE` are present in the final binary.

### Issue 3: Canonical Tier System & Founder Entitlement Mismatch (P1)
- **Before Behavior:** Active founders and converted £24.99 founders received `tier_2` in the database, which in Flutter mapped to "Tier 1 Member" (`isTier3 == false`), locking founders out of Case Studies, Advanced Insights, and Lessons 13–30.
- **Root Cause:** Canonical tier hierarchy was mismatched:
  - Canonical mapping: `Foundation (Free) = tier_1`, `Tier 1 = tier_2` (£34/month), `Tier 2 = tier_3` (£49/month), and `Tier 2 (Founder) = tier_3` (£25/month under continuous active eligibility).
  - Founders receive one complimentary 30-day trial of Tier 2 access followed by a configurable 14-day conversion window at £25/month (`tier_3`).
  - In `ContentAccessConfig.php` and `GuestAccessSettingSeeder.php`, `tier2_limit_lesson` was defaulted to `99` instead of `12`.
- **Changed Files:**
  - `app/Models/User.php`: `getSubscriptionTier()` updated to return `'tier_3'` when `isFounderTrialActive()` or `is_founder && founder_converted_at !== null`.
  - `app/Http/Controllers/API/Founder/FounderController.php`: `activate()` assigns `tier_3`.
  - `app/Listeners/PaddleWebhookListener.php`: Updated founder conversion and Tier 2 standard subscription handlers to assign canonical `tier_3`.
  - `app/Console/Commands/ProcessFounderTrialsCommand.php`: `processExpiredTrials()` checks `whereIn('subscription_tier', ['tier_2', 'tier_3'])` when revoking expired trials.
  - `app/Services/ContentAccessConfig.php`: Set `DEFAULT_TIER2_LIMITS['lesson'] = 12`.
  - `database/seeders/GuestAccessSettingSeeder.php`: Updated default to 12.
- **Verification:** `SubscriptionStatusApiTest`, `FounderApiTest`, `ProcessFounderTrialsCommandTest`, `PaddleWebhookListenerTest`, and `FounderImportCommandTest` all passed.

### Issue 4: Founder Web Activation Landing Page UX (P1)
- **Before Behavior:** Email activation links clicked in a browser displayed raw API JSON.
- **Root Cause:** `/api/founder/activate/{token}` returned a raw JSON response.
- **Changed Files:**
  - `app/Http/Controllers/API/Founder/FounderController.php`: Implemented content negotiation (`wantsJson()` vs HTML view).
  - `resources/views/frontend/founder/activated.blade.php`: Created modern, responsive branded confirmation page with deep-link button.
  - `resources/views/frontend/founder/activation_expired.blade.php`: Created friendly expired notice.
  - `routes/web.php`: Added web activation route `/founder/activate/{token}`.
- **Verification:** Web activation tests verified HTML rendering; API requests verified JSON responses.

### Issue 5: Google Play Policy Risk: Restricted Storage Permission (P2)
- **Before Behavior:** Unused helper `download_pdf_file.dart` referenced `Permission.manageExternalStorage`, creating a Google Play rejection risk.
- **Root Cause:** Dead file left over from legacy experiment.
- **Changed Files:**
  - `lib/helpers/download/download_pdf_file.dart`: Deleted.
- **Verification:** Checked `aapt dump badging` on release APK; `MANAGE_EXTERNAL_STORAGE` is completely absent.

---

## 3. Automated Test Results

### Flutter Test Suite
```text
flutter analyze
No issues found! (ran in 23.9s)

flutter test --no-pub
00:29 +214: All tests passed!
```

### Backend Test Suites
```text
Tests\Feature\Subscription\SubscriptionStatusApiTest:  7 passed
Tests\Feature\Founder\FounderApiTest:                  8 passed
Tests\Feature\Founder\ProcessFounderTrialsCommandTest: 4 passed
Tests\Feature\Subscription\PaddleWebhookListenerTest:  9 passed
Tests\Feature\Founder\FounderImportCommandTest:        2 passed
Tests\Feature\Founder\FounderReviewControllerTest:     7 passed
Tests\Feature\Founder\FounderDashboardControllerTest:  5 passed
Tests\Feature\Admin\AdminDashboardFullTest:           17 passed
Tests\Feature\Auth\ApiRegistrationTest:               10 passed
Tests\Unit\UserRepositoryTest:                        10 passed
```

---

## 4. Production Artifacts Inventory

| Artifact | Location | Size | Verification Status |
| :--- | :--- | :--- | :--- |
| **Android Release APK** | `D:\Projects\Herd\numonix-release.apk` | 228.7 MB | `aapt` verified, permissions checked, production base URL enforced |
| **Backend Production Package** | `D:\Projects\Herd\numonix-backend-production.zip` | 49.0 MB | Extracted & booted with `php artisan about` (production, debug off, storage linked) |
| **Postman Collection** | `D:\Projects\Herd\lee-backend-work\Leemcwest.postman_collection.json` | 127 KB | 15 folders, all 84 endpoints, parameter placeholders, zero raw secrets |

---

## 5. Deployment Checklist for Client (Novavec Ltd / Lee)

1. **Paddle Live Activation:**
   - Submit `numonix.app` for Paddle domain verification.
   - Once approved, set `PADDLE_SANDBOX=false` and insert production Paddle API keys in SiteGround `.env`.
2. **Backend Deployment:**
   - Upload `D:\Projects\Herd\numonix-backend-production.zip` to SiteGround `www/api.numonix.app/public_html/`.
   - Extract and verify `.env` is configured (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://api.numonix.app`).
   - Run `php artisan migrate --force` and `php artisan storage:link`.
3. **Google Play Release:**
   - Upload `D:\Projects\Herd\numonix-release.apk` to Google Play Console Internal Testing track.
   - Organization account status eliminates the 12-tester / 14-day closed testing gate.