# NumoniX — Complete Backend Flow, Founder Programme & Manual SQA Guide

> [!IMPORTANT]
> **Production Base URLs**
> - **API Base URL:** `https://api.numonix.app/api`
> - **Web & Admin Base URL:** `https://api.numonix.app`
> - **Admin Dashboard:** `https://api.numonix.app/admin`
> - **Paddle Webhook:** `POST https://api.numonix.app/paddle/webhook` (and cashier fallback)
>
> **Current deployment status (14 December 2026):** Deployed PR #5 (hardened account deletion, webhook identity matching, and neutral `/subscription/success` copy) and PR #9 (`which_function` + `arc_close` Ear Training admin forms & migrations) to `https://api.numonix.app` (Laravel 13.46.0). Full MySQL PHPUnit suite (**635 passed / 2,220 assertions**), Flutter tests (**391 passed**), PHPStan, Pint, `composer audit`, and live Sandbox signed webhook checks all passed. Paddle remains in Sandbox (`PADDLE_SANDBOX=true`) pending Live launch authorization; see [`NUMONIX_CLIENT_GUIDE.md`](NUMONIX_CLIENT_GUIDE.md#current-verification-record-14-december-2026) for full evidence.

---

## 1. Tier Naming Audit Results

A full scan across both `lee-backend-work` and `lee-flutter-work` confirms how tier slugs and public display labels map end-to-end.

### Canonical Tier Mapping (Single Source of Truth)

Defined in [`SubscriptionTier.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Enums/SubscriptionTier.php) and mirrored in [`subscription_status_res_model.dart`](file:///d:/Projects/Herd/Lee_work/lee-flutter-work/lib/feature/subscription/model/subscription_status_res_model.dart):

| Wire Slug (DB / JSON `subscription_tier`) | Public Display Label | Who Sees It | Key Entitlement |
| --- | --- | --- | --- |
| `tier_1` (or `null`) | **Foundation (Free)** | Guests, unsubscribed users, unactivated founders, expired unconverted founders | Limited lessons/theory, Beginner Ear Training |
| `tier_2` | **Tier 1** | Standard `tier_2` subscribers | Expanded lessons (`12`), unlimited Core Theory & FNH Architecture, all Ear Training stages |
| `tier_3` (non-founder) | **Tier 2** | Non-founder `tier_3` subscribers | Full unlocked access across all categories & levels |
| `tier_3` (`is_founder = true` + active trial or converted) | **Tier 2 (Founder)** | Founders inside active 30-day trial OR converted (£25/month) | Full unlocked access + Founder status |

> [!CAUTION]
> **Golden Architecture Rule:** NEVER rename the internal wire slugs (`tier_1`, `tier_2`, `tier_3`) without a coordinated Flutter mobile release, because [`subscription_status_res_model.dart`](file:///d:/Projects/Herd/Lee_work/lee-flutter-work/lib/feature/subscription/model/subscription_status_res_model.dart#L69-L127) evaluates `subscriptionTier == 'tier_2'` and `subscriptionTier == 'tier_3'` directly. Likewise, Flutter intentionally ignores `plan_name` for UI display and derives `displayPlanName` from `isMember`, `isFounder`, and `subscriptionTier`.

### Verified Scan Findings Across Both Repos

All runtime UI, API, and user-facing copy across both repositories now align cleanly with the canonical 4 labels:

1. **Runtime UI & API Fixes (deployed to production & mobile):**
   - [`HomeModuleController.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Http/Controllers/Web/Backend/HomeModuleController.php#L38-L42): non-premium badge uses `SubscriptionTier::Foundation->label()` → `Foundation (Free)`.
   - [`LearningController.php` (Backend)](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Http/Controllers/Web/Backend/LearningController.php#L52-L56): non-premium badge uses `SubscriptionTier::Foundation->label()` → `Foundation (Free)`.
   - [`UserProfileResource.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Http/Resources/User/UserProfileResource.php#L46-L59): uses `$user->getTierDisplayName()`.
   - [`guest_user_profile.dart`](file:///d:/Projects/Herd/Lee_work/lee-flutter-work/lib/feature/profile/presentation/widgets/profile_widgets/guest_user_profile.dart#L58): uses `tier: 'Foundation (Free)'`.
2. **Seeders & Founder Email Copy Updated:**
   - [`CmsSeeder.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/database/seeders/CmsSeeder.php#L32): updated to `'Start with the Foundation (Free) lessons.'`
   - [`FaqSeeder.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/database/seeders/FaqSeeder.php#L84): updated to `'NumoniX offers Foundation (Free) access with introductory lessons and quizzes...'`
   - [`welcome.blade.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/resources/views/emails/founder/welcome.blade.php#L8): updated wording so it clearly explains the 30-day `Tier 2 (Founder)` trial begins upon clicking the activation button (matching `ImportFoundersCommand` rolling activation).
   - *(Internal note: [`GuestAccessSettingSeeder.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/database/seeders/GuestAccessSettingSeeder.php#L112-L118) descriptions reference DB setting key prefixes `tier1_*` / `tier2_*`, which are internal admin keys and do not reach end-users.)*

---

## 2. Backend Architecture Overview

- **Stack:** The current API deployment runs Laravel `13.46.0` and PHP `8.5.13` with Paddle Sandbox enabled. It uses MySQL, Sanctum (Bearer tokens), Cashier Paddle, Spatie Activity Log, Firebase push integration, and the DataTables admin UI.
- **Exception Formatting:** All `/api/*` exceptions are normalized into JSON in [`bootstrap/app.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/bootstrap/app.php#L61-L121) (`422`, `404`, `401`, `403`, `500`), and controllers use [`ApiResponse`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Traits/ApiResponse.php):
  - Success format: `{ "data": ..., "message": "...", "status": 200 }`
  - Error format: `{ "message": "...", "errors": {...}, "status": 400 }`
- **3-Layer User Model:**
  1. **Guest (`GuestDevice`)**: Unauthenticated mobile user identified via `device_id`, `token`, and HMAC `X-Guest-Fingerprint`. Progress syncs when registering.
  2. **Registered Free (`tier_1`)**: Authenticated via Sanctum (`Authorization: Bearer {token}`), sees `Foundation (Free)` limits.
  3. **Subscribed / Active Founder (`tier_2`, `tier_3`)**: Evaluated centrally via `User::getSubscriptionTier()`, `User::hasActiveSubscription()`, and [`ContentAccessConfig`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/ContentAccessConfig.php).

### Complete API Route Grouping (`routes/api.php`)

| Group | Middleware | Key Endpoints |
| --- | --- | --- |
| **Guest Identity** | `throttle:5,1` / `validate.guest.headers` | `POST /api/guest/identify`, `GET /api/guest/device` |
| **Public** | None (`throttle:10,1` on founder activate) | `GET /api/system-setting`, `GET /api/app-update/soft`, `GET /api/app-update/force`, `GET /api/faq`, `GET /api/reviews`, `GET /api/founder/activate/{token}`, `POST /api/support/*`, `GET /api/cms/*` |
| **Guest-Aware (Optional Auth)** | `track.guest.activity`, `validate.guest.headers` | `GET /api/home`, `GET /api/learnings*`, `POST /api/learnings/completed`, `POST /api/learnings/checklist/update`, `GET/POST /api/ear-training/*`, `GET/POST /api/quiz/*` (except `/quiz/questions`), `GET /api/user/progress` |
| **Cookie Settings** | `validate.guest.headers` | `GET /api/cookie-settings-show`, `POST /api/cookie-settings-update` |
| **Guest Auth (Unauthenticated only)** | `guest:sanctum` + per-route throttles | `POST /api/login`, `POST /api/register`, `POST /api/email/verify/resend`, `POST /api/email/verify`, `POST /api/password/forgot`, `POST /api/password/forgot/verify`, `POST /api/password/reset` |
| **Authenticated** | `auth:sanctum` | `GET /api/dashboard`, `/api/profile*`, `/api/logout*`, `/api/notifications*`, `/api/notification-settings-*`, `POST /api/learnings/next`, `POST /api/learnings/previous`, `GET /api/quiz/questions`, `/api/reviews-*`, `GET /api/subscription/status`, `GET/POST /api/subscription/checkout`, `GET /api/founder/status`, `POST /api/founder/review`, `/api/preferences`, `/api/firebase-token/*` |

---

## 3. Guest System (Pre-Registration)

1. App calls `POST /api/guest/identify` with JSON `{ "device_id": "...", "token": "..." }`.
2. [`GuestDeviceService`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/Guest/GuestDeviceService.php) computes `guest_fingerprint = HMAC-SHA256(device_id + token, APP_KEY)` via `GuestFingerprintService`, stores the `GuestDevice`, and returns `201 Created` (new) or `200 OK` (existing).
3. Every unauthenticated request to guest-aware routes must send **3 headers**:
   - `X-Guest-Device-Id`
   - `X-Guest-Token`
   - `X-Guest-Fingerprint`
4. [`ValidateGuestHeaders`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Http/Middleware/ValidateGuestHeaders.php) runs 5 checks when no Sanctum Bearer token is present:
   - Missing/empty header → `422`
   - Unknown `device_id` + `token` pair → `401`
   - Client fingerprint mismatch (`hash_equals`) → `422`
   - Stored DB fingerprint mismatch/null → `409`
   - Device already migrated (`isMigrated()`) → `409`
5. When a guest registers (`POST /api/register`) passing `device_id`, `token`, and `guest_fingerprint` (either in JSON body or headers), [`RegistrationService`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/Auth/RegistrationService.php) migrates guest progress/checklists **after** the DB user transaction commits (sync failure never aborts registration).

---

## 4. Auth Flow (Registration → Verification → Login → Reset)

> [!NOTE]
> Social login (Google/Apple Sign-In) was completely removed per Lee's instructions. Only email + password + OTP verification exist.

1. **Register (`POST /api/register`, limit `5/min`)**:
   - Required fields: `name` (3–50), `email` (unique, max 80), `password` (min 6, `confirmed`), `password_confirmation`, `is_age_verified` (boolean). Optional: `phone`, `device_id`, `token`, `guest_fingerprint`.
   - Creates unverified user, generates 4-digit numeric OTP (valid 10 minutes via `Ichtrojan\Otp`), and sends [`\App\Mail\OTP`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/Auth/EmailVerificationService.php#L92-L109).
   - Email failure is **non-fatal** (OTP still persists in DB for testing/verification). Returns `201` with `guest_synced` boolean.
2. **Verify Email (`POST /api/email/verify`, limit `5/min`)**:
   - Body: `{ "email": "...", "otp": "1234" }`.
   - Marks `email_verified_at`, fires `EmailVerified`, creates Sanctum token, returns `{ token_type: "Bearer", token: "...", is_new_account: true, user: {...} }`.
   - Resend OTP: `POST /api/email/verify/resend` (`2/min`, `{ "email": "..." }`).
3. **Login (`POST /api/login`, limit `6/min`)**:
   - Body: `{ "email": "...", "password": "..." }`.
   - Checks credentials, `status === 'active'`, and non-null `email_verified_at`.
   - Returns `{ status: true, message: "Login Successful", token_type: "Bearer", token: "...", is_new_account: false, data: user }`.
4. **Password Reset (3 steps)**:
   - Step 1: `POST /api/password/forgot` (`3/min`, `{ "email": "..." }`) → sends 4-digit OTP.
   - Step 2: `POST /api/password/forgot/verify` (`5/min`, `{ "email": "...", "otp": "1234" }`) → returns reset `token` (valid **15 minutes**).
   - Step 3: `POST /api/password/reset` (`5/min`, `{ "email": "...", "token": "...", "password": "...", "password_confirmation": "..." }`) → updates password and deletes token.
5. **Logout**:
   - `POST /api/logout` (revokes current token) or `POST /api/logout/all` (revokes all user tokens).

---

## 5. Founder Programme — Complete Lifecycle

```mermaid
flowchart TD
    A["1. CSV Import: php artisan founders:import file.csv"] --> B["Pending Activation: tier_1 / Foundation Free, single-use token emailed"]
    B --> C["2. Click Link: GET /api/founder/activate/token"]
    C --> D["3. Active 30-Day Trial: tier_3, Tier 2 Founder, trial ends +30d, token cleared"]
    D --> E["Optional 6-Section Feedback: /founder/feedback/{token} (never gates checkout)"]
    D --> F["Day 25 Cron: FounderDay25ReminderEmail sent"]
    F --> G["Day 30 Cron: Reverts to tier_1 Foundation Free + 14-Day Checkout Offer Emailed"]
    G --> H{"Paid via Paddle within 14 days?"}
    H -->|Yes: transaction.completed webhook| I["5a. Converted Founder: tier_3, £25/mo uninterrupted rate, Welcome Email sent once"]
    H -->|Offer window expires| J["5b. founder_rate_revoked_at set"]
    I -->|Voluntary paid cancellation confirmed| J
    I -->|Approved full refund and same subscription terminates| J
```

### Step-by-Step Founder Flow (How Founders Register, Work & Subscribe)

1. **Application & Tally CSV Export → Visual Admin Dashboard Import (or CLI)**:
   - Founders apply externally (e.g., Tally form). Admin opens **`/admin/founders`**, uploads the CSV (requires `email`/`Email Address`; optional `name`/`Full Name`), or uses the **Quick Invite Single Founder** form / **Resend Invite** action — no SSH needed! (CLI fallback `php artisan founders:import file.csv` delegates to the same shared [`FounderService::importFromCsvPath`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/FounderService.php)).
   - [`FounderService::inviteFounder`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/FounderService.php) creates the user (random 24-char password if new) or updates an existing app user without duplicates, sets `is_founder = true`, sets `activation_token = Str::random(64)`, ensures `founder_feedback_token = Str::random(64)`, keeps `subscription_tier = 'tier_1'` (`Foundation (Free)`), leaves `founder_trial_ends_at = null`, and sends **FounderWelcomeEmail** (`"You've Been Selected – NumoniX Founder's Programme"`) with HTTPS link `https://api.numonix.app/founder/activate/{token}` and `reply-to: support@numonix.app`.
   - Re-importing an existing founder (`is_founder = true`) safely skips them.

2. **Founder Activates Trial (Rolling 30-Day Clock)**:
   - Founder clicks the activation link in their email (`GET /api/founder/activate/{token}` or web alias `GET /founder/activate/{token}`, throttled `10/min`).
   - [`FounderService::activateByToken`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/FounderService.php#L28-L48):
     - Looks up `activation_token`. If missing/already used → `404` HTML (`activation_expired.blade.php`) or JSON error.
     - Sets `activated_at = now()`, `founder_trial_ends_at = now() + 30 days`, `subscription_tier = 'tier_3'`, `is_subscribed = true`, `plan_name = 'Tier 2 (Founder)'`, verifies `email_verified_at`, and sets `activation_token = null` (**single-use**).
   - **Browser response (`Accept: text/html`)**: renders [`activated.blade.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/resources/views/frontend/founder/activated.blade.php) with an `"Open NumoniX App"` deep link (`numonix://app`) and tells the user to log in via Forgot Password if they haven't set a password yet.
   - **API/JSON response**: returns `200` with `user`, a newly minted Sanctum `token`, and `trial_ends_at`.

3. **Logging into the Mobile App & Using Tier 2 Features**:
   - Because imported founders start with a random temporary password, they tap **"Forgot Password"** on the mobile login screen to set their own password (via OTP), OR if they already registered earlier on that email, they log in with their existing password.
   - While `is_founder && founder_trial_ends_at->isFuture()`, [`User::getSubscriptionTier()`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Models/User.php#L126-L158) always resolves to `'tier_3'` and `getTierDisplayName()` returns `'Tier 2 (Founder)'`.
   - Mobile app polls `GET /api/founder/status` and `GET /api/subscription/status` (`auth:sanctum`).

4. **Optional 6-Section Founding Member Feedback (`GET/POST /founder/feedback/{token}` or `/api/founder/review`)**:
   - Personalised links (`/founder/feedback/{token}`) identify the Founder securely without re-entering email and stay accessible **during and after** trial expiry.
   - All 6 sections (musical background, learning experience, application, features, value/NPS/Subscription Intent at £25/mo, open thoughts) + separate testimonial `consent` (`named` | `anonymous` | `no`) are optional (at least one answer required).
   - Stores once in DB Transaction, blocks duplicates (`409`), sends **zero confirmation email**, hides future feedback CTAs in Day 25/30 emails, and never alters trial duration or rate eligibility.

5. **Automated Trial Lifecycle (`founders:process-trials` daily at `00:00 UTC`)**:
   - Scheduled in [`routes/console.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/routes/console.php#L23-L26) with `withoutOverlapping()`.
   - [`ProcessFounderTrialsCommand`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Console/Commands/ProcessFounderTrialsCommand.php) runs 4 passes:
     1. **Day 25 (`processDay25`)**: Sends `FounderDay25ReminderEmail` (`"Your NumoniX Founder Trial – 5 Days Remaining"`) with `{{trial_expiry_date}}` and personalised feedback link (feedback CTA hidden if already completed).
     2. **Day 30 (`processDay30Checkout`)**: Generates `founder_checkout_token` + `founder_offer_expires_at` (`trial_end + FOUNDER_OFFER_VALIDITY_DAYS=14`), saves `https://api.numonix.app/founder/checkout/{token}`, and sends `FounderCheckoutEmail`.
     3. **Trial Expiry (`processExpiredTrials`)**: Immediately reverts unconverted founders on `founder_trial_ends_at <= now()` back to `tier_1` (`Foundation (Free)`), preserving their 14-day checkout window.
     4. **Offer Expiry (`processExpiredOffers`)**: Automatically revokes `founder_rate_revoked_at` and clears checkout tokens once `founder_offer_expires_at < now()`.

6. **Founder Checkout (£25/mo) & Webhook Security (`PaddleWebhookListener` + `ValidatePaddleWebhookPayload`)**:
   - Clicking `/founder/checkout/{token}` verifies `User::isFounderOfferWindowActive()`, creates a real server-side Paddle Billing v2 `/transactions` session via [`PaddleService`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/PaddleService.php), and redirects to `/paddle/checkout?_ptxn=...` ([`paddle-checkout.blade.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/resources/views/frontend/subscription/paddle-checkout.blade.php)) using **Paddle.js v2**. Expired/revoked tokens return `410 Gone` ([`checkout_expired.blade.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/resources/views/frontend/founder/checkout_expired.blade.php)).
   - `POST /paddle/webhook` fails closed (`503`) in `production`/`staging` if `PADDLE_WEBHOOK_SECRET` is unset, verifies the Paddle signature via Cashier, converts Founders once (`FounderConversionWelcomeEmail`), and handles renewals/plan switches/`transaction.payment_failed`/`subscription.past_due`. Voluntary paid cancellations are confirmed from Paddle subscription history. An approved full refund is recorded against the current Founder subscription and only revokes eligibility after that same subscription terminates. Pending/rejected/partial refunds and duplicate/incorrect-charge refunds do not revoke eligibility while the membership remains active. **Current code immediately revokes on a `chargeback` adjustment; client policy for chargebacks is not explicit and must be confirmed before live launch.**

> [!IMPORTANT]
> **Pricing & Webhook Configuration:**
> - **Tier 1:** `£34/month` (`tier_2`) | **Tier 2:** `£49/month` (`tier_3`) | **Founders:** `£25/month` (`tier_3`, uninterrupted subscription required).
> - **Webhook URL:** `https://api.numonix.app/paddle/webhook`.
> - **Private Staging Checkout Page:** `https://api.numonix.app/staging/membership` (auth-protected; public `/membership/` remains hidden pre-launch).

---

## 6. Subscription System & Paddle Webhooks

- **`GET /api/subscription/status`** (`auth:sanctum`):
  Delegates to [`SubscriptionService::getStatus`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/SubscriptionService.php#L20-L30).
- **`GET` or `POST /api/subscription/checkout`** (`auth:sanctum`):
  Delegates to [`SubscriptionController::checkout`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Http/Controllers/API/Subscription/SubscriptionController.php#L40-L72).
  - If active founder (`is_founder` and trial null or future) and `founder_checkout_link` already exists, returns that cached URL.
  - Otherwise generates a Paddle checkout URL (`PaddleService::generateCheckoutLink`).
  - If Paddle API fails/is offline, falls back to `'https://numonix.app/membership'`.
- **Paddle Events Handled by [`PaddleWebhookListener`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Listeners/PaddleWebhookListener.php)**:
  - `subscription.created` / `subscription.activated`: binds `paddle_id`, resolves tier (`tier_3` if `tier_3_price_id` / `founder_price_id` / name contains `tier 2`/`tier_2`/`tier 3`/`tier_3`/`founder`/`pro`; `tier_2` if `tier 1`/`tier_1` or default active), sets `is_subscribed = true`, `plan_name`, `next_billing_date`.
  - `subscription.updated`: syncs `active`/`trialing`/`past_due` vs canceled/paused (`tier_1`, clears `next_billing_date` & `plan_name`).
  - `subscription.canceled`: resets to `tier_1`, `is_subscribed = false`, clears `plan_name`, `next_billing_date`, `founder_checkout_link`.
  - `subscription.past_due`: logs warning.
  - `transaction.completed`: converts Founder offers (`Tier 2 (Founder)`).
- **Webhook Middleware (`paddle.payload.validate`)**: [`routes/web.php`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/routes/web.php#L51-L53) validates incoming JSON payloads before Cashier's controller runs (CSRF-excepted in `bootstrap/app.php`).

---

## 7. Content Access Rules by Tier

Controlled centrally by [`ContentAccessConfig`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/ContentAccessConfig.php) and seeded via [`GuestAccessSettingSeeder`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/database/seeders/GuestAccessSettingSeeder.php) (customizable at runtime in `/admin/guest-access`):

### Seeded Default Limits (`GuestAccessSettingSeeder`)

| Category / Feature | `tier_1` (Foundation Free / Guest) | `tier_2` (Tier 1) | `tier_3` (Tier 2 & Founders) |
| --- | --- | --- | --- |
| `lesson` | `6` | `12` | `99` (unlimited) |
| `core_theory` | `6` | `99` (unlimited) | `99` (unlimited) |
| `fnh_architecture` | `6` (group-gated if group flagged) | `99` (group-gated if group flagged) | `99` (group-gated if group flagged) |
| `case_study` | `6` / `0` group-gated | `0` (`tier2_premium` on group) | `99` (unlimited) |
| `advanced_insight` | `6` | `0` | `99` (unlimited) |
| Ear Training — Beginner | `1` (Unlocked) | `1` (Unlocked) | `1` (Unlocked) |
| Ear Training — Intermediate | `0` (Locked) | `1` (Unlocked) | `1` (Unlocked) |
| Ear Training — Advanced | `0` (Locked) | `1` (Unlocked) | `1` (Unlocked) |

> [!NOTE]
> Look closely at precedence in [`ContentAccessConfig::isLearningAccessible`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/ContentAccessConfig.php#L425-L566):
> 1. For Guests (`!$user`): `learning.is_guest_accessible` (`true`/`false`/`null`) overrides first.
> 2. Individual `learning.is_premium`: `true` locks `tier_1`/guests (`tier_2+` bypass); `false` forces unlock; `null` falls through to category/group rules.
> 3. Group-gated categories (`case_study`, `fnh_architecture`) check `learning_groups.is_premium` (`tier_1`), `tier2_premium` (`tier_2`), `tier3_premium` (`tier_3`).
> 4. Position-gated categories compare 1-based item order against `limit` (`lock_reason: "tier_limit_exceeded"` or `"subscription_required"`). Locked detail/summary requests return **HTTP `403`**.

---

## 8. Profile & Account Management (`auth:sanctum`)

- `GET /api/profile` → [`UserProfileResource`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Http/Resources/User/UserProfileResource.php) / [`ProfileService::profilePayload`](file:///d:/Projects/Herd/Lee_work/lee-backend-work/app/Services/Auth/ProfileService.php#L34-L91): returns `show_unlock_banner`, `user` (including `tier`), `membership` (`current_plan`, `next_billing_date`, `is_subscribed`), and `sections`.
- `GET /api/profile/manage-account`: returns `personal_information`, `membership`, and `data_privacy` action metadata.
- `POST /api/profile/details`: updates `name`, `email`, `phone`, `dob`, and `avatar` (`jpg,jpeg,png,webp`; dual-stored via `UploadStorageHelper` into `storage/app/public` & `public/uploads/avatar`).
- `POST /api/profile/change-password`: requires `current_password` (or `old_password`), `password` (min **8**, mixedCase, numbers, symbols, uncompromised, confirmed, different), `password_confirmation`.
- `POST /api/profile/delete-account`: deletes avatar, revokes Sanctum tokens, deletes user in transaction.
- `POST /api/profile/download-my-data`: dispatches `UserDataExportJob` (requires queue worker running to deliver export email).

---

## 9. Learning, Quiz & Ear Training APIs

- **Learning**:
  - Browse: `GET /api/home`, `GET /api/learnings`, `GET /api/learnings/lessons`, `core-theory`, `advanced-insights`, `case-studies`, `fnh-architecture`.
  - Detail & Summary: `GET /api/learnings/show/{id}?page=1&per_page=10`, `GET /api/learnings/summary/{id}` (returns `403` if locked for caller's tier).
  - Progress & Checklists: `POST /api/learnings/completed` (`learning_id`), `POST /api/learnings/checklist/update`.
  - Navigation (`auth:sanctum`): `POST /api/learnings/next`, `POST /api/learnings/previous`.
- **Quiz**:
  - Guest-aware: `GET /api/quiz/by-learning/{learning_id}`, `POST /api/quiz/check-answer`, `POST /api/quiz/submit/{learning_id}` (`answers: [{question_id, answer}]`), `GET /api/quiz/review/{attempt_id}`, `GET /api/quiz/review-by-learning/{learning_id}`, `GET /api/quiz/attempt-details/{id}`, `POST /api/quiz/retry/{learning_id}`.
  - Auth-only: `GET /api/quiz/questions`.
- **Ear Training**:
  - `GET /api/ear-training/stages`
  - `GET /api/ear-training/stages/{stageId}/levels`
  - `POST /api/ear-training/submit/{levelId}` (`correct_answers`, `total_exercises`, optional `answers` array)
  - `GET /api/ear-training/explanation-templates`
- **Progress Dashboard**:
  - `GET /api/user/progress` (works for both guests and authenticated users).

---

## 10. Manual SQA Test Cases (`cURL` Suite)

Set shell variables first (PowerShell / Bash):

```bash
BASE="https://api.numonix.app/api"
```

### Test 1: Health, Security Hardening & Public System Endpoints
```bash
# 1a. Laravel health check -> expect HTTP 200
curl -i https://api.numonix.app/up

# 1b. Verify .env is blocked -> expect HTTP 403
curl -i https://api.numonix.app/.env

# 1c. Public system settings & update flags -> expect HTTP 200
curl -s "$BASE/system-setting"
curl -s "$BASE/app-update/soft"
curl -s "$BASE/app-update/force"
```

### Test 2: Guest Identification & Header Security Validation
```bash
# 2a. Missing guest headers on guest-aware route -> expect HTTP 422
curl -i "$BASE/home" -H "Accept: application/json"

# 2b. Identify guest device -> expect HTTP 201 (new) or 200 (existing)
# Copy "guest_fingerprint" from response!
curl -s -X POST "$BASE/guest/identify" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"device_id":"sqa-device-001","token":"sqa-tok-001"}'

# 2c. Valid guest headers -> expect HTTP 200
FP="<PASTE_GUEST_FINGERPRINT>"
curl -s "$BASE/home" \
  -H "Accept: application/json" \
  -H "X-Guest-Device-Id: sqa-device-001" \
  -H "X-Guest-Token: sqa-tok-001" \
  -H "X-Guest-Fingerprint: $FP"

# 2d. Tampered fingerprint -> expect HTTP 422 ("Guest fingerprint mismatch")
curl -i "$BASE/learnings" \
  -H "Accept: application/json" \
  -H "X-Guest-Device-Id: sqa-device-001" \
  -H "X-Guest-Token: sqa-tok-001" \
  -H "X-Guest-Fingerprint: 0000deadbeef"
```

### Test 3: Registration, OTP Email Verification & Login
```bash
# 3a. Register with guest header migration -> expect HTTP 201, guest_synced: true
curl -s -X POST "$BASE/register" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name":"SQA Learner",
    "email":"sqa.test@example.com",
    "password":"Password123!",
    "password_confirmation":"Password123!",
    "is_age_verified":true,
    "device_id":"sqa-device-001",
    "token":"sqa-tok-001",
    "guest_fingerprint":"'"$FP"'"
  }'

# 3b. Verify email with 4-digit OTP from inbox (or DB otps table) -> expect HTTP 200 + Bearer token
curl -s -X POST "$BASE/email/verify" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"sqa.test@example.com","otp":"1234"}'

# 3c. Verify old guest headers now rejected as migrated -> expect HTTP 409
curl -i "$BASE/home" \
  -H "Accept: application/json" \
  -H "X-Guest-Device-Id: sqa-device-001" \
  -H "X-Guest-Token: sqa-tok-001" \
  -H "X-Guest-Fingerprint: $FP"

# 3d. Login -> expect HTTP 200, is_new_account: false
curl -s -X POST "$BASE/login" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"sqa.test@example.com","password":"Password123!"}'
```
- **Edge cases**: invalid OTP (`400`), already verified (`403`), >5 login/register hits per minute (`429`).

### Test 4: Password Reset Full Flow
```bash
# 4a. Request reset OTP -> expect HTTP 200
curl -s -X POST "$BASE/password/forgot" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"sqa.test@example.com"}'

# 4b. Verify OTP -> expect HTTP 200 with reset token (valid 15 min)
curl -s -X POST "$BASE/password/forgot/verify" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"sqa.test@example.com","otp":"1234"}'

# 4c. Complete reset -> expect HTTP 200
curl -s -X POST "$BASE/password/reset" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{
    "email":"sqa.test@example.com",
    "token":"<RESET_TOKEN>",
    "password":"NewPassword123!",
    "password_confirmation":"NewPassword123!"
  }'
```

### Test 5: Founder Programme End-to-End (Import → Activate → Status → Review → Cron → Webhook)
```bash
5. **Visual CSV Import & CLI Import**: Upload Tally CSV directly at `https://api.numonix.app/admin/founders` (no SSH needed), or run `php artisan founders:import /tmp/test_founders.csv`.

# 5b. Unauthenticated status check -> expect HTTP 401
curl -i "$BASE/founder/status" -H "Accept: application/json"

# 5c. Activate via API (JSON mode) -> expect HTTP 200 + Bearer token + trial_ends_at (+30 days)
curl -s "$BASE/founder/activate/<64_CHAR_TOKEN>" -H "Accept: application/json"

# 5d. Replay same activation token -> expect HTTP 404 (single-use verified)
curl -i "$BASE/founder/activate/<64_CHAR_TOKEN>" -H "Accept: application/json"

# 5e. Browser mode check (open in browser or Accept: text/html) -> expect HTML page with "Tier 2 (Founder)"

# 5f. Check Founder Status & Subscription Status (with Bearer token)
TOKEN="<FOUNDER_BEARER_TOKEN>"
curl -s "$BASE/founder/status" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
curl -s "$BASE/subscription/status" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
# Expect: subscription_tier = "tier_3", is_subscribed = true, plan_name = "Tier 2 (Founder)", is_founder = true

# 5g. Submit Optional Founder Review -> expect HTTP 200
curl -s -X POST "$BASE/founder/review" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"rating":5,"feedback":"Loving the numeric harmony diagrams!"}'

# 5h. Duplicate review -> expect HTTP 400 ("Review already submitted.")
#     Non-founder calling /founder/review -> expect HTTP 403 ("Only founders can submit this review.")
```

### Test 6: Subscription Status Matrix (Check Each Account Type)
Call `GET $BASE/subscription/status` + `GET $BASE/profile` for each user type:

| Account Type | `subscription_tier` | `is_subscribed` | `is_founder` | `profile.user.tier` & `membership.current_plan` |
| --- | --- | --- | --- | --- |
| Foundation Free | `"tier_1"` | `false` | `false` | `"Foundation (Free)"` |
| Tier 1 Subscriber | `"tier_2"` | `true` | `false` | `"Tier 1"` |
| Tier 2 Subscriber | `"tier_3"` | `true` | `false` | `"Tier 2"` |
| Pending Founder (unactivated) | `"tier_1"` | `false` | `true` | `"Foundation (Free)"` |
| Active Founder (30d trial) | `"tier_3"` | `true` | `true` | `"Tier 2 (Founder)"` |
| Expired Unconverted Founder | `"tier_1"` | `false` | `true` | `"Foundation (Free)"` |
| Converted Founder (£25/mo paid) | `"tier_3"` | `true` | `true` | `"Tier 2 (Founder)"` |

### Test 7: Content Access Gating (`tier_1` vs `tier_2` vs `tier_3`)
```bash
# 7a. Fetch lessons list as Foundation (Free) user -> inspect items 1..6 (is_locked: false) vs 7+ (is_locked: true)
curl -s "$BASE/learnings/lessons" -H "Accept: application/json" -H "Authorization: Bearer $FREE_TOKEN"

# 7b. Try fetching a locked lesson detail (e.g. item #7 or is_premium=1) as Free user -> expect HTTP 403
curl -i "$BASE/learnings/show/<LOCKED_LEARNING_ID>" -H "Accept: application/json" -H "Authorization: Bearer $FREE_TOKEN"
# Expect HTTP 403 with data.lock_reason: "tier_limit_exceeded" or "subscription_required"

# 7c. Fetch same lesson as Active Founder / Tier 2 user -> expect HTTP 200 with pages + quiz metadata
curl -s "$BASE/learnings/show/<LOCKED_LEARNING_ID>" -H "Accept: application/json" -H "Authorization: Bearer $FOUNDER_TOKEN"

# 7d. Try submitting locked Advanced Ear Training level as Free user -> expect HTTP 403
curl -i -X POST "$BASE/ear-training/submit/<ADVANCED_LEVEL_ID>" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "Authorization: Bearer $FREE_TOKEN" \
  -d '{"correct_answers":1,"total_exercises":5}'
```

### Test 8: Subscription Checkout, Profile, Quiz & Ear Training
```bash
# 8a. Generate checkout link -> expect HTTP 200 with checkout_url + is_founder_offer
curl -s "$BASE/subscription/checkout" -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"

# 8b. Update profile details
curl -s -X POST "$BASE/profile/details" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"name":"SQA Updated","phone":"+447700900123"}'

# 8c. Submit a Quiz
curl -s -X POST "$BASE/quiz/submit/<LEARNING_ID>" \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"answers":[{"question_id":1,"answer":"A"}]}'
```

### Test 9: Paddle Webhook Verification (Cashier Signature + Middleware)
- Do **not** curl unsigned payloads at `/paddle/webhook` in production expecting 200 — Laravel Cashier verifies the `Paddle-Signature` header (`PADDLE_WEBHOOK_SECRET`), and `paddle.payload.validate` rejects malformed/empty JSON with `400`.
- Verify end-to-end using **Paddle Sandbox → Notifications / Webhook Simulator** targeting `https://api.numonix.app/paddle/webhook`:
  - `transaction.completed` with `custom_data: {"user_id": <ID>, "is_founder_offer": true}` → user becomes `tier_3`, `is_subscribed: true`, `plan_name: "Tier 2 (Founder)"`, `founder_converted_at` populated, and `FounderConversionWelcomeEmail` sent once.
  - `subscription.canceled` → user resets to `tier_1`, `is_subscribed: false`, `founder_checkout_link: null`.
  - Automated regression verification is covered locally in `tests/Feature/PaddleWebhookListenerTest.php`.

---

## 11. Admin Dashboard Manual Tests (`https://api.numonix.app/admin`)

1. **Access Control (`AdminMiddleware`)**:
   - Visit `https://api.numonix.app/admin/dashboard` while logged out or logged in as a `role = "User"` account → must redirect to login with flash error `"You are not authorized to access this page."`.
   - Log in as `Admin` → loads Dashboard showing Total Admins, Users, **Foundation (Free) Users**, Subscribed Users, Learning counts, Guest Sessions Today, and Founder Stats.
2. **User Management (`/admin/user`)**:
   - Create / Edit a user and verify the Tier dropdown displays **`Foundation (Free)`** (`tier_1`), **`Tier 1`** (`tier_2`), and **`Tier 2`** (`tier_3`).
   - Verify the table badge renders `Foundation (Free)`, `Tier 1`, `Tier 2`, or `Tier 2 (Founder)` accurately.
3. **Learning & Home Modules (`/admin/learning`, `/admin/home-module`)**:
   - Verify non-premium rows show green badge **`Foundation (Free)`** (never `Tier 1`), and premium rows show red **`Premium`**.
4. **Guest Access Management (`/admin/guest-access`)**:
   - Verify Tier headings match **`Foundation (Free)`** (`tier_1`), **`Tier 1`** (`tier_2`), and **`Tier 2`** (`tier_3`).
   - Adjust a category limit (e.g. `tier1_limit_lesson`) → Save → re-check `GET /api/learnings/lessons` as a Free user to confirm dynamic cache invalidation (`GuestAccessSetting::clearCache()`).
5. **Founder Programme & Feedback Dashboard (`/admin/founders`)**:
   - Upload Tally CSV via **Import Approved Founders** form (`POST /admin/founders/import`), send single invites (`POST /admin/founders/invite`), and **Resend Invite** for pending unactivated Founders.
   - Check 6 stat cards (`Total Founders`, `Active Trials`, `Expired Trials`, `Converted (£25/mo)`, `Conversion Rate`, `Review Rate`) + filter tabs.
   - View **Founding Member Feedback Breakdown** (NPS, Avg Overall, Avg Clarity, Marketing Opt-In breakdown, £25/mo Intent) and download CSVs via **Export Founders CSV** (`/admin/founders/export`) and **Export Feedback CSV** (`/admin/founders/feedback-export`).
6. **Email Logs (`/admin/mail`) & Activity Logs (`/admin/activity-logs`)**:
   - Confirm `founder_welcome`, `founder_day25`, `founder_day30_checkout`, `founder_review_completion`, and `founder_conversion_welcome` entries appear in Email Logs when triggered.

---

## 12. Key API Response Schemas (Verified Against Source)

### `GET /api/subscription/status` (`SubscriptionService::getStatus`)
```json
{
  "data": {
    "subscription_tier": "tier_3",
    "is_subscribed": true,
    "plan_name": "Tier 2 (Founder)",
    "next_billing_date": "2027-11-29T00:00:00+00:00",
    "is_founder": true,
    "founder_trial_ends_at": "2026-12-29T12:00:00+00:00"
  },
  "message": "Subscription status fetched.",
  "status": 200
}
```

### `GET /api/founder/status` (`FounderController::status`)
```json
{
  "data": {
    "is_founder": true,
    "founder_trial_active": true,
    "founder_trial_ends_at": "2026-12-29T12:00:00+00:00",
    "founder_review_completed": false,
    "founder_checkout_link": null,
    "founder_converted_at": null
  },
  "message": "Founder status fetched.",
  "status": 200
}
```

### `GET` or `POST /api/subscription/checkout` (`SubscriptionController::checkout`)
```json
{
  "data": {
    "checkout_url": "https://checkout.paddle.com/...",
    "is_founder_offer": true
  },
  "message": "Checkout link generated successfully.",
  "status": 200
}
```

### `GET /api/profile` (`ProfileService::profilePayload` / `UserProfileResource`)
```json
{
  "data": {
    "show_unlock_banner": false,
    "unlock_banner": null,
    "user": {
      "id": 42,
      "name": "Founder Name",
      "email": "founder@example.com",
      "phone": null,
      "dob": null,
      "avatar_url": null,
      "tier": "Tier 2 (Founder)"
    },
    "membership": {
      "current_plan": "Tier 2 (Founder)",
      "next_billing_date": null,
      "is_subscribed": true
    },
    "sections": [
      {
        "key": "account",
        "label": "ACCOUNT",
        "items": [
          { "key": "edit_profile", "label": "Edit Profile", "description": "Name, email, photo", "api_endpoint": "/profile/details", "method": "POST" },
          { "key": "manage_account", "label": "Manage Account", "description": "Membership, data, privacy", "api_endpoint": "/profile/manage-account", "method": "GET" },
          { "key": "notifications", "label": "Notifications", "description": "Email and push preferences", "api_endpoint": "/notification-settings-show", "method": "GET" }
        ]
      },
      {
        "key": "support",
        "label": "SUPPORT",
        "items": [
          { "key": "help_support", "label": "Help & Support", "description": "Contact, bug reports, feedback", "api_endpoint": "/support/contact", "method": "POST" }
        ]
      },
      {
        "key": "other",
        "label": "OTHER",
        "items": [
          { "key": "rate_app", "label": "Rate the App", "description": null, "api_endpoint": null, "method": null },
          { "key": "logout", "label": "Log Out", "description": null, "api_endpoint": "/logout", "method": "POST" }
        ]
      }
    ]
  },
  "message": "Profile loaded successfully.",
  "status": 200
}
```

## 13. Flutter Mobile App: Structure, API Connection, and Local Checks

The mobile project is the sibling repository `lee-flutter-work`. It is a Flutter/Dart app using GetX for navigation/state, Dio for HTTP, GetStorage for local storage, and feature-oriented modules under `lib/feature/`. The startup entry is `lib/main.dart`; API defaults are defined in `lib/networks/endpoints.dart` (`https://api.numonix.app/api/`). Certificate verification is enabled; do not reintroduce a global SSL override. Firebase/push initialization is deliberately dormant until the launch configuration is ready.

The app and backend share the tier wire values `tier_1`, `tier_2`, and `tier_3`. Flutter derives the visible tier label from subscription status and Founder flags. Keep the existing wire values stable when changing UI labels or prices.

### Local Flutter workflow

Run from `lee-flutter-work` using the client-compatible Flutter SDK and a locally installed Android SDK:

```powershell
flutter pub get --enforce-lockfile
flutter analyze --no-pub
flutter test --no-pub
flutter build apk --release --no-pub
```

The signed APK is written to `build/app/outputs/flutter-apk/app-release.apk`. Signing credentials belong in the ignored `android/key.properties`; never commit that file, its keystore, or release secrets. Verify a release with Android `apksigner verify --verbose --print-certs` and inspect its package/version/permissions with `aapt dump badging` and `aapt dump permissions`.

### Manual app-to-backend checks

1. Install a release APK on a clean QA device and confirm it calls the HTTPS API.
2. Create a guest session, open Foundation lessons and Beginner Ear Training, and verify the free-tier access limits.
3. Register a dedicated QA user, complete email OTP verification, log in, and confirm profile/progress sync after closing and reopening the app.
4. Check a Tier 1/Tier 2 account’s entitlements through the API status and content endpoints. Mobile displays no plan price; billing checkout occurs through the authenticated membership flow.
5. For billing, use the private authenticated staging page and Sandbox accounts. Finish the Paddle overlay and verify both the Paddle transaction and the webhook-updated subscription status before calling the flow passed.

## 14. Postman Scope and Signed Webhook Testing

`Leemcwest.postman_collection.json` currently has 114 requests and 106 distinct method/path combinations, including the selected authenticated lesson-import web flow. It does not enumerate every Laravel web/admin/UI route. Treat it as the API and selected workflow playbook, not a blanket proof that every route or business outcome has been live-tested.

Set `base_url` to `http://127.0.0.1:8000/api` for `php artisan serve` or `https://api.numonix.app/api` for the live Sandbox API. The collection’s emails, tokens, and passwords are examples only. Use dedicated QA accounts, never a real customer's account.

The raw `POST /paddle/webhook` Postman example is intentionally unsigned. It must fail signature validation (or return the configured fail-closed response when the secret is absent) and must not mutate membership data. **Do not use Postman to impersonate a valid Paddle webhook.** Use Paddle Sandbox Notifications / webhook simulator for signed events, then inspect the resulting transaction/subscription and replay event to verify idempotency.

Founder refund cases to cover with dedicated Sandbox accounts:

| Case | Expected Founder-rate result |
| --- | --- |
| Refund requested/pending, rejected, or partial; paid subscription remains active | Eligibility stays active |
| Full refund approved; same subscription remains active | Record approval; do not revoke yet |
| That same fully refunded subscription later terminates | Permanently revoke Founder rate |
| Refund belongs to a duplicate/incorrect charge; membership remains active | Preserve eligibility |
| Founder voluntarily cancels paid membership | Revoke after Paddle history confirms the customer-requested cancellation |
| Founder offer expires without conversion | Revoke through scheduled processing |
| Duplicate webhook delivery | No duplicate state changes or emails |

**Policy item:** current backend code treats a `chargeback` adjustment as immediate access termination and Founder-rate revocation. The client's Dec 10 refund refinement did not explicitly address chargebacks. Confirm this policy before production launch.

## 15. Security, Database Safety, and Release Gate

- No system can be certified “hack free.” Security checks reduce known risk; they do not guarantee immunity from new vulnerabilities, configuration mistakes, compromised accounts, or attacks against third-party services.
- Never run the PHPUnit suite against SiteGround or a database containing real users. `phpunit.xml` names `leemcwest` as its test database; confirm it is an isolated disposable local/CI MySQL database before running the suite. CI should use its disposable MySQL service.
- Before release, require a clean dependency audit, successful full MySQL test suite, code analysis/style checks, review of GitHub Actions results, a backup and rollback plan, then a controlled deploy and read-only health checks. Do not use migrations/seeders on live as a testing technique.
- **Last live runtime verification (12 December 2026):** application code commit `72a19bde64046f5e6b42e856994dc3bdf036b849` runs on Laravel `13.46.0`. GitHub Actions deployment run `48874451777` passed its required MySQL quality job and protected SiteGround deployment. SSH confirmed the server marker matches this commit, queue driver is `database`, and all reported migrations are Ran. The workflow health checks passed. The Founder revoked-trial fix remains live: a converted/revoked QA Founder with a historic future trial-end field has no active trial entitlement and is Foundation (`tier_1`). The last detailed full-suite report was 534 tests / 1,742 assertions on run `48870704442`; later runs also pass the full suite. Read `storage/app/private/deployed-commit.txt` for the exact current release SHA.
- **Read-only admin browser review (12 December 2026):** Dashboard, Founder list, Guest Access, lesson import, and lesson editor pages loaded in the authenticated session. Guest Access help appears full width below the tier/category controls; the three blue/yellow/green notices stack vertically in rectangular panels at desktop and 390px mobile width. The live importer shows the runtime 243 MB request ceiling separately from its 300-file, 25 MB/file, and 150 MB expanded-data caps. The lesson editor loads all pages and sentence settings but logs a 404 for lesson 1's stale thumbnail URL; the image file is absent from live storage and inspected deployment archives. No lesson, Founder, or Guest Access settings were modified.
- **Current Paddle state and evidence (12 December 2026):** Laravel runs in production mode, while Paddle remains Sandbox (`PADDLE_SANDBOX=true`). The active catalog contains Tier 1 £34, Tier 2 £49, and a separate NumoniX Founders Membership £25. The live Paddle `Completed` filter returned exactly one subscription-linked purchase at each price; the subscription list showed all three subscriptions canceled. The broader list contains incomplete checkout attempts. No transaction-history renewal or payment-failed record exists. Paddle Simulator renewal-success events (`subscription.updated`, `transaction.completed`) and renewal-failure/dunning events (`transaction.payment_failed`, `transaction.past_due`, `subscription.updated`, `subscription.paused`) received HTTP 200 from the live webhook endpoint. This confirms signed simulated-event delivery/acknowledgment, not actual recurring charges, and per-event intermediate entitlement state was not captured. One approved full refund belongs to a non-Founder QA subscription; its `adjustment.created` and `adjustment.updated` notifications returned HTTP 200, but the same-subscription Founder refund path was not demonstrated. Malformed JSON returned 400 and invalid signature returned 403. A separate synthetic signed unmatched payment-failed event returned 200 without changing database record counts. Automated regression coverage confirms an involuntary dunning pause removes paid access without permanently revoking Founder-rate eligibility. The current release also prevents converted or revoked Founders from retaining a stale trial entitlement.
- **SiteGround scheduler and queue (12 December 2026):** Site Tools currently shows `schedule:run` and `queue:work --stop-when-empty --tries=3` every minute. SSH `schedule:list` reports `founders:process-trials` daily at midnight UTC (next due 2 hours after this check); an earlier manual `schedule:run` said no commands were due. The latest attempt to execute it was blocked by the safety reviewer because a due run can change membership and send email. Therefore, actual due-time execution remains unverified. SSH confirms `QUEUE_CONNECTION=database`, 0 pending and 0 failed jobs. A disposable no-email probe was consumed by the minute worker on 11 December; its marker/class were removed. No Supervisor is needed for this minute-based worker model.
- **Flutter release artifact (12 December 2026):** source commit `e5f68b1b1d567406f60a9f2db8bf682d97b767e1`, Flutter 3.44.9 / Dart 3.12.2; `flutter analyze --no-pub` reported no issues and `flutter test --no-pub` passed 284 tests. `build/app/outputs/flutter-apk/app-release.apk` was freshly rebuilt; package `app.numonix`, version `1.0.0+1`, SHA-256 `937525F3678A6B1F41A3768389EE0C05B97ADB029554A8C5D391D0D99137E624`. Android `apksigner` verifies APK Signature Scheme v2 with the expected NumoniX 4096-bit RSA release certificate (SHA-256 `22fa936f45e39f3fb6a303c9383bb33b653c32926b2e7409d70734a4adc97180`). The synced source uses HTTPS API base `https://api.numonix.app/api/`; no cleartext API traffic is allowed.
- **Remaining live verification:** a Paddle-issued refund against the same active Founder subscription and its subsequent termination have not been demonstrated. No actual Sandbox renewal transaction or payment-failed transaction was created; the confirmed events were simulations. The daily Founder scheduled task has not yet had an observed due-time execution.
- **Production billing:** no real charge was made. Lee’s chat directs that Paddle stays in Sandbox until launch is authorized; your selected scope is Sandbox sign-off only. The final-scope PDF’s Phase 4 Live credentials and controlled production purchase/webhook check is therefore intentionally out of scope and must not be claimed complete. Current chargeback behavior is to terminate access and revoke Founder-rate eligibility.
- Keep Paddle Sandbox and production credentials out of Git, Postman exports, screenshots, terminal output, and guides. Credentials pasted into chat must be rotated before production use; never record their values in this guide.

## 16. Lesson ZIP Import and Sentence Visual Settings

- Admins use `/admin/learning/import` to upload one ZIP, review a validation preview, and confirm the import. Preview/check writes no lesson rows. Newly imported lessons start unpublished; replacing an existing lesson requires explicit confirmation and keeps its lesson row and progress records.
- The browser form displays two separate limits: the PHP/server request ceiling for the uploaded ZIP (computed at runtime) and the extractor hard limits of 300 files, 25 MB per extracted file, and 150 MB combined extracted data. ZIP content is staged privately for up to 24 hours. The extractor rejects path traversal, absolute paths, unsupported extensions including SVG, and content beyond those hard limits. Import validation checks referenced media and content before confirmation; database writes are transactional and copied media is cleaned up on failure.
- Sentence visual settings `allowable_notes`, `octave_range`, and `centre_voicing` and the per-cell `editable` flag are preserved through the mapper/API formatting path. Test old records with omitted settings to verify backward-compatible defaults. Empty cells must not become editable.
- Live verification should use a temporary admin QA login and a clearly named unpublished fixture lesson. Verify upload → preview (no DB write) → confirm → API readback, then delete the temporary lesson and files. Do not publish test content or use a real user's account.
- Current security hardening excludes SVG from this importer because imported media is served from the public app origin. Other upload paths have their own validation and are outside this ZIP-import restriction.
