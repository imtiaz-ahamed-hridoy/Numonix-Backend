# NumoniX — Client Operations Guide & Manual Testing Playbook

**Prepared for:** Lee West (Novavec Ltd / Project Owner)  
**Platform:** NumoniX Functional Numeric Harmony (Flutter Mobile App + Laravel 13.46.0 Backend + WordPress Staging)
**Runtime source at the last verified live code change:** `72a19bde64046f5e6b42e856994dc3bdf036b849` (includes the clear ZIP upload and extraction limits in the lesson importer). The exact current release revision is recorded in `storage/app/deployed-commit.txt` on the API server; documentation-only releases can advance that marker without changing runtime code.
**Current environment:** Laravel `production`; Paddle Billing v2 Sandbox (`PADDLE_SANDBOX=true`). Production billing is not enabled.
**Last verified:** 12 December 2026 (Asia/Dhaka; server queue-probe timestamp is 11 December UTC). This is an evidence-based Sandbox operations guide, not a production security sign-off.

---

## PART 1: The System in Plain English

NumoniX connects the mobile learning app, cloud API/Admin panel, transactional email system, and Paddle Billing v2:

```
┌─────────────────────────────────┐           ┌──────────────────────────────────┐
│        NumoniX Mobile App       │           │      NumoniX Cloud Backend       │
│     (Flutter on iOS & Android)  │ ◄───────► │    (Laravel 13 on SiteGround)    │
│  - 30 Music Theory Lessons      │   HTTPS   │  - Central Database & API        │
│  - Functional Ear Training Quiz │    API    │  - Admin Portal & Feedback Stats │
│  - Harmonic Builder & Tools     │           │  - Automated Trial & Email Clock │
└─────────────────────────────────┘           └─────────────────┬────────────────┘
                                                                │
      ┌─────────────────────────────────────────────────────────┼─────────────────────────────────────────────────────────┐
      ▼                                                         ▼                                                         ▼
┌─────────────────────────────────┐           ┌──────────────────────────────────┐           ┌──────────────────────────────────┐
│    Paddle Billing v2 (Sandbox)  │           │   Official NumoniX Transactional │           │    Founding Member Feedback      │
│  - Tier 1:   £34/month          │           │   Emails (Light & Dark Branding) │           │  - 6-Section Optional Form       │
│  - Tier 2:   £49/month          │           │  - OTP & Welcome Registration    │           │  - Personalised Token Links      │
│  - Founders: £25/month          │           │  - Day 0, Day 25, Day 30 & Paid  │           │  - Admin Breakdown & CSV Export  │
│  - Enforced via API + Webhooks  │           │  - reply-to: support@numonix.app │           │  - Separate Testimonial Consent  │
└─────────────────────────────────┘           └──────────────────────────────────┘           └──────────────────────────────────┘
```

### The Canonical 3-Tier Structure & Updated Monthly Pricing

| Marketing Name | Internal Wire ID | App Content Access | Monthly Price (GBP) |
| :--- | :--- | :--- | :--- |
| **Foundation (Free)** | `tier_1` | Lessons 1–6, Beginner Ear Training (Level 1), preview tools | Free forever |
| **Tier 1** | `tier_2` | Lessons 1–12, Harmonic Builder, all Ear Training levels & stages | **£34 / month** |
| **Tier 2** | `tier_3` | Full unrestricted access: all 30 lessons, Case Studies, Advanced Insights, FNH Composition tools, full Ear Training | **£49 / month** |
| **Tier 2 (Founder)** | `tier_3` (`is_founder = true`) | Identical full Tier 2 access at protected Founder rate while trial is active or paid subscription stays uninterrupted | **£25 / month** (eligible Founders only) |

> **Important Rate Rules:**
> - **Flutter mobile app intentionally displays no prices** and resolves tier labels from `subscription_tier` (`tier_1`, `tier_2`, `tier_3`).
> - The £25 Founder offer uses a separate Paddle product titled **NumoniX Founders Membership**; it is distinct from the regular £49 Tier 2 product.
> - **Founder Rate Protection & Retention:** After the 30-day complimentary Founder trial, Founders receive a configurable checkout offer window (default **`14 days`** via `FOUNDER_OFFER_VALIDITY_DAYS=14`). Paying within those 14 days restores `Tier 2 (Founder)` at **£25/month**. Eligibility is permanently revoked when the Founder voluntarily ends the paid membership, when an approved full refund is followed by termination of that same membership, or when the 14-day conversion window expires. Pending or rejected requests, partial refunds, and full refunds for duplicate/incorrect charges do not revoke eligibility while the subscription stays active.

---

## PART 2: Complete Lifecycles

### 1. Standard Member Checkout & App Sync

```mermaid
flowchart TD
    A([Student Uses NumoniX App]) --> B[Assigns Foundation tier_1]
    B --> C{Upgrades Membership}
    C -- Tier 1 £34/month --> D[POST /api/subscription/checkout]
    C -- Tier 2 £49/month --> D
    D --> E[Backend Calls Paddle POST /transactions Server-Side]
    E --> F[Opens /paddle/checkout?_ptxn=txn_... via Paddle.js v2]
    F --> G[Paddle Sends Webhook to POST /paddle/webhook]
    G --> H[Verify Signature & Update user.subscription_tier]
```

### 2. Founder Programme 30-Day Trial + 14-Day Offer Lifecycle

```mermaid
flowchart TD
    A([Import Approved Tally CSV]) --> B[Create/Update User as Pending Founder]
    B --> C[Send Email 02: Activate Your 30-Day Founder Access]
    C --> D[Click Activation Link: Trial Clock Starts Day 0 -> Day 30]
    D --> E[Active Tier 2 Founder Access for 30 Days]
    E --> F[Day 25 Cron: Send 5 Days Remaining Email + Personalised Feedback Link]
    F --> G[Day 30 Cron: Trial Ends -> Revert User to Foundation Free tier_1]
    G --> H[Generate Laravel Checkout Token Valid for 14 Days Config]
    H --> I[Send Email 04: Secure Your Founder Membership £25/mo + Feedback Link if Unsubmitted]
    I --> J{Action Taken Within 14 Days?}
    J -- Paid via /founder/checkout/token -> Paddle --> K[Webhook Restores tier_3 + Tier 2 Founder £25/mo + Sends Email 05 Confirmation Once]
    J -- 14-day offer expires --> L[Permanently revokes Founder-rate eligibility]
    K -- Paid Founder membership later ends voluntarily --> L
    K -- Approved full refund AND same membership terminates --> L
```

### 3. How Laravel & Paddle Enforce the 14-Day Offer & Founder Rate
1. **Unique Applicant-Specific Offer Link (`GET /founder/checkout/{token}`):** The Day 30 email sends a unique Laravel link tied to `users.founder_checkout_token` and `users.founder_offer_expires_at` (`trial_end + FOUNDER_OFFER_VALIDITY_DAYS`, default `14`).
2. **Just-in-Time Paddle Transaction Verification:** Clicking the link checks `User::isFounderOfferWindowActive()` in Laravel **before** calling Paddle. If valid, Laravel creates a server-side Paddle Billing transaction in the configured environment for the £25/month Founder price (`PADDLE_FOUNDER_PRICE_ID`) with `customer_id` + `custom_data` (`user_id`, `is_founder_offer: true`) and redirects to `/paddle/checkout?_ptxn=...`.
3. **Expired Link Enforcement (`410 Gone`):** Once the 14-day window passes (either on click or automatically via the daily `founders:process-trials` cron), Laravel sets `founder_rate_revoked_at`, clears the checkout token/link, and displays the expired-offer screen — expired links cannot open a £25 checkout.
4. **Webhook Defense-in-Depth (`POST /paddle/webhook`):** `PaddleWebhookListener` verifies eligibility on `transaction.completed` and blocks expired/revoked Founder transactions. It confirms voluntary cancellations from Paddle subscription history. A refund qualifies only after approval and when Paddle marks it `type: full`; it is correlated to the exact subscription, and Founder eligibility is revoked only when that same membership terminates. Pending/rejected/partial refunds and duplicate or incorrect-charge refunds preserve eligibility while the paid membership remains active. **Current code handles a `chargeback` adjustment as an immediate access termination and Founder-rate revocation; the client's Dec 10 refinement did not specify chargeback policy, so confirm that behavior before launch.**

---

## PART 3: Step-by-Step Manual Testing Playbook (SQA Checklist)

### Test Suite 1: Authentication & Official Transactional Emails
1. Register a new account via the mobile app (`POST /api/register`) and verify OTP (`POST /api/email/verify`).
2. Inspect inbox / mail log:
   - Email displays official **NumoniX light/dark logo** (`alt="NumoniX"`), clean layout, Novavec Ltd footer, and `reply-to: support@numonix.app`.
   - Welcome email (`Welcome to NumoniX`) arrives once after email verification.
3. From CLI / Staging verification, test all 7 active email templates cleanly without sending real mail:
   ```bash
   php artisan numonix:test-emails your@email.com --dry-run
   ```

### Test Suite 2: Pre-Launch Membership Page & Private Staging Checkout
1. Visit public `https://numonix.app/membership/` in a logged-out browser:
   - **Expected:** Pre-launch state preserved — pricing and public checkout buttons remain hidden.
2. Log into the Admin / authenticated portal on `https://api.numonix.app` and open **`https://api.numonix.app/staging/membership`** (local tests: `http://localhost/staging/membership`):
   - **Expected:** Displays private **Paddle Sandbox** test cards for **Tier 1 (£34/month)**, **Tier 2 (£49/month)**, and **Tier 2 (Founder Rate £25/month)** (button enabled only for eligible Founders or Admin Sandbox testing).
3. Click a checkout button to launch the **Paddle.js v2 Sandbox overlay** checkout, complete a Sandbox card test, and verify redirect to `/subscription/success`.

### Test Suite 3: Visual Admin Founder CSV Import & Rolling 30-Day Activation (No CLI Required)
1. Open **`https://api.numonix.app/admin/founders`** (logged in as Admin).
2. Under **Import Approved Founders (Tally CSV)**, upload your exported `.csv` file (requires `email` or `Email Address`; optional `name` or `Full Name`) and click **Upload & Send Invitations** — OR use **Quick Invite Single Founder** right beside it to invite an individual test email.
   - **Expected:** Flash summary shows `Invited / Skipped / Errors`. Existing app users keep their account (no duplicates) and stay `tier_1` (`Foundation (Free)`) until activation; invitation email `"You've Been Selected – NumoniX Founder's Programme"` is sent with unique `/founder/activate/{token}`. Pending rows also display a **Resend Invite** button.
3. Open the activation link in a browser:
   - **Expected:** Displays confirmation page, verifies email, generates persistent `founder_feedback_token`, starts individual **30-day** `Tier 2 (Founder)` (`tier_3`) countdown from activation timestamp, and invalidates single-use `activation_token`.

### Test Suite 4: Automated Day 25, Day 30, Immediate Downgrade & Day 44 Expiry
Run the daily scheduler command after adjusting test timestamps (or waiting for scheduled windows):
```bash
php artisan founders:process-trials
```
1. **Day 25 (`founder_trial_ends_at` <= +5 days):** Sends `"Your NumoniX Founder Trial – 5 Days Remaining"` with `{{trial_expiry_date}}`, `£25 per month`, and personalised `/founder/feedback/{token}` link. Sent whether or not feedback was submitted; if already submitted, feedback CTA is hidden.
2. **Day 30 (`founder_trial_ends_at` <= now):**
   - Immediately reverts unconverted Founder to `Foundation (Free)` (`tier_1`, `is_subscribed = false`) — **no auto-charge**.
   - Sets `founder_offer_expires_at` (`trial_end + 14 days`) and emails `"Continue Your NumoniX Journey at Your Exclusive Founder Rate"` with unique `/founder/checkout/{token}`.
3. **Within 14-Day Offer Window (Days 30–44):** Clicking `/founder/checkout/{token}` redirects (`302`) to `/paddle/checkout?_ptxn=txn_...` for **£25.00/month** Sandbox checkout; payment triggers webhook -> restores `tier_3` (`Tier 2 (Founder)`), sends `"Welcome to Your NumoniX Founder Membership"` **once** (never on renewals).
4. **Past 14-Day Offer Window (Day 45+):** Clicking `/founder/checkout/{token}` returns `410 Gone` expired offer screen; running `founders:process-trials` automatically revokes `founder_rate_revoked_at`. Only standard **£34/month** (Tier 1) or **£49/month** (Tier 2) are available.

### Test Suite 5: 6-Section Founding Member Feedback Form & Admin CSV Export
1. Open personalised link `/founder/feedback/{token}` (test both during active trial AND after trial expiry).
   - **Expected:** Identifies Founder automatically (no re-entry of email); displays official NumoniX branding; links Privacy Policy to `https://numonix.app/privacy-policy/`.
2. Verify **all questions are optional** (submitting completely empty prompts inline validation; answering any subset across Sections 01–06 including conditional questions `click_detail`, `quiz_use`, `case_use`, `bug_details` succeeds).
3. Submit form -> **Expected:**
   - Displays in-page thank-you confirmation only after HTTP `200` DB save.
   - **No separate confirmation email** is sent.
   - Re-opening `/founder/feedback/{token}` shows already-submitted state; second POST returns `409 Conflict`.
   - Trial end date & £25/month Founder eligibility remain unchanged.
   - Subsequent Day 25 / Day 30 emails automatically hide the feedback invitation section.
4. Open **`https://api.numonix.app/admin/founders`**:
   - Confirm aggregated **NPS, Avg Overall, Avg Clarity, Marketing Consent breakdown (`Named`, `Anonymous`, `Private`), £25/mo intent**, and individual quotes display accurately.
   - Click **Export Feedback CSV** (`/admin/founders/feedback-export`) and verify all 6 sections and testimonial consent export cleanly in UTF-8 CSV.

### Test Suite 6: Paddle Webhooks (Renewals, Cancellations, Refunds, Failed Payments, Plan Switches)
Verify `POST https://api.numonix.app/paddle/webhook` handles:
- `transaction.completed` (initial Founder conversion sends welcome email once; recurring monthly renewals update `next_billing_date` without resending welcome email; expired/revoked Founder blocked)
- `subscription.updated` (tier changes; paused/canceled drops access to `tier_1`; Founder-rate revocation follows the voluntary-cancellation/full-refund rules above)
- `subscription.canceled` (drops access to `Foundation (Free)` `tier_1` and clears checkout tokens; voluntary cancellation is confirmed from Paddle history)
- `adjustment.created` / `adjustment.updated` (approved full refunds are tied to the exact Founder subscription; the refund event alone does not revoke eligibility while that subscription remains active. A `chargeback` adjustment currently revokes immediately; confirm that policy with the client.)
- `subscription.past_due` & `transaction.payment_failed` -> logged safely without activating paid tier access

---

## PART 4: Credentials & Configuration Checklist (Local / Server `.env` Only — Never in Git)

| Setting | Sandbox Value / Format | Purpose |
| :--- | :--- | :--- |
| `PADDLE_SANDBOX` | `true` (Sandbox) / `false` (Live) | Switches Paddle Billing API & Paddle.js environment |
| `PADDLE_AUTH_CODE` (or legacy `PADDLE_API_KEY`) | Sandbox API key value, stored only in `.env` | Server-side Paddle Billing v2 API key |
| `PADDLE_CLIENT_SIDE_TOKEN` | `test_...` | Client-side Paddle.js v2 token |
| `PADDLE_WEBHOOK_SECRET` | Webhook signing secret, stored only in `.env` | HMAC-SHA256 (`Paddle-Signature`) verification on `/paddle/webhook` |
| `PADDLE_TIER_2_PRICE_ID` | *(configured in `.env`)* | Tier 1 — £34/month |
| `PADDLE_TIER_3_PRICE_ID` | *(configured in `.env`)* | Tier 2 — £49/month |
| `PADDLE_FOUNDER_PRICE_ID` | *(configured in `.env`)* | Founders — £25/month (Tier 2 entitlement) |
| `FOUNDER_OFFER_VALIDITY_DAYS` | `14` | Configurable validity period after 30-day trial expires |

- **Paddle Notification Webhook URL:** `https://api.numonix.app/paddle/webhook`
- **SiteGround Cron Tasks:** SiteGround Site Tools showed both commands below at `* * * * *` (every minute). The live SSH check confirmed production Laravel boot, `QUEUE_CONNECTION=database`, and the daily Founder task (`0 0 * * *`, next due at midnight UTC). A manual `schedule:run` at 17:56 server time correctly reported that no scheduled command was due; a manual worker correctly exited because the queue was empty. A disposable no-email queue probe was then consumed by the existing minute worker at `2026-12-11T18:07:01+00:00`; it wrote a private marker, which was removed. Final queue counts were zero pending and zero failed, and the temporary probe class was removed. This confirms actual queue-worker execution through the host cron. The scheduler cron entry is configured and its Artisan command works, but its own invocation was not directly logged because cron output is redirected to `/dev/null`.
  - `* * * * * cd ~/www/api.numonix.app/public_html && php artisan schedule:run >> /dev/null 2>&1`
  - `* * * * * cd ~/www/api.numonix.app/public_html && php artisan queue:work --stop-when-empty --tries=3 >> /dev/null 2>&1`
  - **Worker strategy:** the minute-based one-shot queue worker is appropriate for this cron-based hosting setup. Supervisor is unnecessary for the current design; install/configure it only if the hosting plan supports persistent workers and the app is intentionally changed to use one. Consider a worker-capable VPS/hosting plan if jobs later require continuous, low-latency processing.

## Current Verification Record (12 December 2026)

This section records what was observed on the deployed Sandbox at the time of review. Sandbox API history is a point-in-time snapshot and does not by itself prove that every webhook was delivered or processed.

| Check | Result |
| :--- | :--- |
| Deployed backend | Laravel 13.46.0; latest verified runtime source is `72a19bde64046f5e6b42e856994dc3bdf036b849`; the exact current release SHA is recorded in `storage/app/deployed-commit.txt`. |
| Paddle environment | Sandbox enabled on the Laravel production app; API key, client-side token, webhook secret, and all three price settings are configured. Secret values are intentionally not recorded here. |
| Active Sandbox catalog | Tier 1 product £34 GBP; Tier 2 product £49 GBP; separate **NumoniX Founders Membership** product £25 GBP |
| Paddle transaction snapshot | The live Paddle Sandbox `Completed` filter returned exactly 3 records: £34 Tier 1, £49 Tier 2, and £25 NumoniX Founders Membership. The all-status list also contains incomplete attempts. No additional completed renewal transaction was present. |
| Paddle subscription snapshot | The live Sandbox subscription list returned 3 subscriptions, all canceled. No subscription had more than one completed transaction, so no actual recurring renewal transaction was recorded. |
| Renewal and failed-payment simulations | Paddle-issued Sandbox simulations populated existing Tier 2 and Founder QA subscriptions. The success renewal events (`subscription.updated`, `transaction.completed`) and failure/dunning events (`transaction.payment_failed`, `transaction.past_due`, `subscription.updated`, `subscription.paused`) received HTTP 200 from the webhook endpoint. These are signed simulator deliveries, not actual recurring charges; no transaction-history renewal or payment-failed record was created. The current final QA account snapshot is canceled/free, so the intermediate entitlement state was not independently captured at each event boundary. |
| Refund adjustment | One approved full refund adjustment exists on a non-Founder QA subscription. Paddle notification logs show both `adjustment.created` and `adjustment.updated` were delivered to the endpoint with HTTP 200. This verifies webhook delivery/acknowledgment for the adjustment, not Founder eligibility behavior on the same Founder subscription. |
| Founder refund-retention behavior | Automated tests cover pending/rejected/partial/duplicate/incorrect-charge refunds, approved full refund while active, same-subscription termination, subscription mismatch, and involuntary pause. The only Founder QA subscription is now canceled and its Founder rate revoked; a Paddle-issued approved refund against the same active Founder subscription was not demonstrated in Sandbox. |
| Founder pause retention | A dunning-induced pause removes paid access and clears billing details, but does not permanently revoke Founder-rate eligibility. The new regression test and listener change implement the explicit permanent-revocation conditions; confirmation against a Paddle-issued event on a Founder account remains outstanding. |
| Webhook rejection checks | Malformed JSON returned HTTP 400; invalid signature returned HTTP 403. |
| Webhook valid-signature path | A synthetic, signed `transaction.payment_failed` event for an unmatched test customer returned HTTP 200. User, subscription, and transaction table counts were unchanged. This verifies signature acceptance and the unmatched-event path only; it is not a Paddle-issued failure event or an account entitlement test. |
| Automated quality gates | GitHub Actions deployment run `48874451777` completed successfully for `72a19bd`; its required MySQL quality job (Composer validation, production advisory gate, lint, PHPStan, migrations, and complete PHPUnit suite) passed before deployment. The last detailed suite report was **534 tests / 1,742 assertions** on run `48870704442`; this local checkout did not run PHPUnit. |
| Current code deployment | Protected backend deployment run `48874451777` deployed `72a19bde64046f5e6b42e856994dc3bdf036b849` to SiteGround. SSH confirmed this exact release marker, Laravel 13.46.0, database queue connection, and all listed migrations marked Ran; the deployment workflow's required health checks passed. Read `storage/app/deployed-commit.txt` for the current release SHA. |
| Founder revoked-trial entitlement | Live QA user 17 is a converted, revoked Founder with a historic future trial-end field. The backend reports `isFounderTrialActive=false`, no active trial end, and Foundation (`tier_1`); the read-only admin row shows Foundation (Free). No user data was changed for this check. |
| Admin editor UI | Read-only browser check confirmed per-beat Editable controls on standard and pair-beat rows, and the sentence settings are present. The form initialized and loaded its pages; no lesson values were changed or saved. The browser console showed a 404 for the existing lesson thumbnail referenced by lesson 1; the database row references a missing file in live storage. The original image was not found in the current app storage or inspected deployment backups, so this content asset remains unresolved. |
| Lesson import UI | After run `48874451777`, read-only browser check confirmed the page displays the live 243 MB PHP request ceiling separately from the extractor limits: 300 files, 25 MB/file, and 150 MB total expanded data. No ZIP was uploaded and no lesson was created. |
| Admin dashboard and Guest Access UI | Dashboard, Founder list, lesson import/editor, and Guest Access pages loaded in the signed-in browser. The Guest Access help card is full width beneath the tier/category controls; its blue/yellow/green notices stack vertically as rectangular panels. Desktop and 390px mobile were checked read-only. No settings or lesson content were saved. |
| SiteGround scheduler | Site Tools currently lists both `schedule:run` and `queue:work --stop-when-empty --tries=3` cron entries at `* * * * *`. SSH `schedule:list` shows `founders:process-trials` daily at midnight UTC (next due 2 hours after this check). An earlier manual `schedule:run` reported that no command was due. A new live `schedule:run` attempt was blocked by the safety reviewer because it can execute due membership changes and email; the due-time invocation remains unverified. |
| SiteGround queue worker | Site Tools shows the worker cron every minute. SSH reports the database queue driver with 0 pending and 0 failed jobs. A previous disposable no-email job was consumed by the minute worker on 11 December; its temporary marker/class were removed. Current pending/failed counts remain 0. |
| Production payment | Not run. Paddle remains in Sandbox; no live charge was made. Phase 4 of the attached launch scope (Live credentials and a controlled production purchase/webhook check) is therefore incomplete. |

### Remaining Acceptance Checks

- If live charging in Sandbox is required as a real recurring billing event, complete a renewal and failed-payment attempt using a disposable QA subscription; current evidence verifies Paddle Simulator delivery, but not a second transaction or billing state transition captured immediately after each event.
- Verify an approved full refund and subsequent termination against the same active Sandbox Founder subscription, capturing the Founder eligibility state after each signed event. The current refund belongs to a non-Founder QA subscription.
- If direct audit evidence for the scheduler entry is required, add bounded logging or an approved SiteGround cron notification; its current output is redirected to `/dev/null`. Queue-worker execution and successful processing are verified by the disposable probe above.
- Before launch, confirm the production Paddle domain/destination and production credentials, then run a production-mode purchase only with explicit authorization for the real charge and its handling. The PDF's Phase 4 production launch verification is not complete while Paddle remains in Sandbox.
- Confirm the client's intended Founder chargeback policy. Current code terminates access and revokes Founder pricing on a chargeback adjustment.
- Restore the missing thumbnail asset for lesson `introduction-to-functions` (lesson id 1) from the original source, or have the content owner approve removing/replacing its stale `thumbnail_image_url`. The live file is absent and the browser records HTTP 404; this was not changed during read-only verification.

## Admin QA: Lesson ZIP Import and Sentence Settings

These are authenticated admin web flows, not JSON API endpoints. Use an admin browser session at `https://api.numonix.app`; the Postman collection includes the real import form and preview routes, but it does not bypass CSRF/session authentication.

1. Open `/admin/learning/import` and upload one ZIP containing `lesson.txt` or `lesson.md` plus any referenced supported media. Do not include SVG files. ZIP limits are 300 files, 25 MB per file, and 150 MB actual combined extracted data.
2. Check the preview for title, category, pages, blocks, warnings, and errors. Confirm that preview does not create a lesson. Use a disposable fixture; do not replace real lessons in QA.
3. Confirm the import, then verify the new lesson exists but remains unpublished. Read it through the existing `GET /api/learnings/show/{id}` request in Postman and check the sentence visual payload.
4. In the lesson editor, exercise allowable notes, octave range, centre voicing, and the per-beat Editable option. Save, reload, and verify the values remain in API output. Existing payloads with omitted options must continue to use app defaults, and empty beats must remain non-editable.
5. Delete the temporary unpublished fixture and its uploaded files after QA. Do not publish it or use a real member account.

The admin importer re-checks the staged ZIP when confirming, starts imported lessons unpublished, and cleans staged files after 24 hours. Its code rejects traversal paths and SVG content and enforces actual extracted byte limits, not only ZIP index-reported sizes.
