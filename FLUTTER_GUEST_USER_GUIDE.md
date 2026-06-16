# Flutter Frontend Integration Guide: Guest User & Subscriptions

This document outlines the API changes and integration steps required to implement the new Guest User Functionality and RevenueCat Subscriptions in the Flutter frontend.

---

## 1. Overview of Access Levels

The backend now enforces three content access tiers:

| Tier | Who Gets It | Content Rules |
|------|-------------|---------------|
| **Free Tier** | Guests (unregistered) & Registered Free users | **Unlocked:** Lessons 1-5, Core Theory 1-4, Case Studies 1-2, FNH 1.1, Beginner Ear Training 1-2.<br>**Locked:** Everything else.<br>**Hidden:** Advanced Insights. |
| **Tier 1** | Subscribed users | Full access to all content. |
| **Tier 2** | Premium subscribed users | Full access to all content. |

> **Important:** The backend is the single source of truth for what is locked or unlocked. The Flutter app should **NOT** hardcode these limits (like "if lesson index > 5 lock it"). Instead, read the flags returned by the API.

---

## 2. Updated API Endpoints (No Auth Token Required)

The following endpoints no longer require an `Authorization: Bearer <token>` header. If a user is a guest, do not send the header. If the user is logged in, send the header. The backend automatically adapts.

- `GET /api/learnings` (Lists all categories)
- `GET /api/learnings/lessons`
- `GET /api/learnings/core-theory`
- `GET /api/learnings/case-studies`
- `GET /api/learnings/fnh-architecture`
- `GET /api/learnings/advanced-insights`
- `GET /api/learnings/show/{id}`
- `GET /api/learnings/summary/{id}`
- `GET /api/ear-training/levels`
- `GET /api/ear-training/levels/quizzes/{levelId}`
- `GET /api/ear-training/quizzes/questions/{quizId}`
- `POST /api/ear-training/check-answer` (Stateless answer checking)
- `GET /api/quiz/by-learning/{learning_id}`
- `POST /api/quiz/check-answer` (Stateless answer checking)

*Note: Endpoints that SAVE data (like `/api/learnings/completed` or `/api/user/progress`) still require an auth token.*

---

## 3. Reading the Gating Flags

Every item returned from the Learning and Ear Training endpoints now includes specific gating flags.

### For Learnings (Lessons, Core Theory, etc.):
```json
{
  "id": 6,
  "title": "Lesson 6",
  "is_locked": true,
  "lock_reason": "free_tier_limit", // or "upcoming"
  "is_guest_accessible": false,
  "is_hidden": false
}
```
**Flutter Implementation:** 
- If `is_locked == true`, show the lock icon and prevent navigation to the detail screen.
- If `is_hidden == true` (used for Advanced Insights on the free tier), completely hide the item/category from the UI.

### For Ear Training Levels:
```json
{
  "id": 3,
  "level": "intermediate",
  "is_locked": true,
  "lock_reason": "free_tier_limit",
  "hide_sublisting": true
}
```
**Flutter Implementation:**
- If `hide_sublisting == true`, do not allow tapping on the level to see the quizzes inside it. 

---

## 4. Auth Flags: Knowing When to Discard Guest Data

When a user logs in, registers, or uses social login, the API now returns a new boolean flag: `is_new_account`.

```json
// Example Login / Register Response
{
  "status": true,
  "message": "Login Successful",
  "token": "1|abc...",
  "is_new_account": false,
  "data": { ... }
}
```

### The Golden Rules for Guest Data Syncing:
1. **If `is_new_account == false`** (e.g., standard login, or social login to an existing account):
   - The Flutter app **MUST discard/clear** all local device guest data (progress, preferences, etc.). The server data takes precedence. Do NOT merge local data with an existing account.

2. **If `is_new_account == true`** (e.g., standard email verification success, or social login creating a brand new account):
   - For **Social Login**: The backend automatically migrated the data if you sent the `guest_data` payload.
   - For **Standard Registration**: The backend migrated the data when you called `/api/register`. You will receive `is_new_account: true` from the `/api/email/verify` endpoint.
   - **CRITICAL STEP**: After receiving the token and logging the user in, the Flutter app **MUST completely clear** the local guest database (SQLite/Hive). If you fail to do this, the guest data will linger and might accidentally overwrite another account if the user logs out.

---

## 5. Sending Guest Data on Registration

To migrate a guest's local data into their new account, Flutter must send the local data inside the `guest_data` key during the `POST /api/register` or `POST /api/social/login` request.

**Example Payload Structure:**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "Password123!",
  "password_confirmation": "Password123!",
  "is_age_verified": true,
  "guest_data": {
    "learning_progress": [
      { "learning_id": 1, "is_completed": true },
      { "learning_id": 2, "is_completed": false }
    ],
    "quiz_attempts": [
      { 
        "quiz_id": 1, 
        "total_questions": 5, 
        "correct_answers": 4, 
        "score": 80, 
        "answers_data": [{"question_id": 1, "selected_option": "A", "is_correct": true}] 
      }
    ],
    "ear_training_progress": [
      { 
        "ear_training_quiz_id": 1, 
        "status": "completed", 
        "answered_question_ids": [1, 2, 3]
      }
    ],
    "preferences": {
      "bpm": "120",
      "hierarchical_view": "tree",
      "harmonic_builder_saved_json": "{ ... }"
    }
  }
}
```

---

## 6. RevenueCat Subscriptions Integration

The backend is fully integrated with RevenueCat using Server-to-Server Webhooks.

### What Flutter Needs to Do:
1. **Initialize RevenueCat SDK** on app startup.
2. **Handle Purchases** using the RevenueCat SDK entirely on the frontend.
3. **Notify Backend:** After a successful purchase via the SDK, call the new backend endpoint to link the RevenueCat customer ID to the user account:

**`POST /api/subscription/verify`**
```json
// Request
{
  "rc_customer_id": "$RCAnonymousID:abcd-1234"
}

// Response
{
  "status": true,
  "message": "Subscription verified successfully.",
  "data": {
    "subscription_tier": "tier_1",
    "is_subscribed": true,
    "plan_name": "Tier 1",
    "next_billing_date": "2026-07-16T00:00:00.000000Z"
  }
}
```

### Checking Status on App Launch:
Call **`GET /api/subscription/status`** (Requires Auth) to get the current server-validated subscription tier (`free`, `tier_1`, or `tier_2`).

---

## 7. Cross-Device User Preferences

To support syncing settings like BPM or theme across devices for logged-in users, use the new Preferences API.

**`POST /api/preferences`**
```json
{
  "preferences": {
    "bpm": "140",
    "hierarchical_view": "list"
  }
}
```

**`GET /api/preferences`**
Returns a key-value dictionary of all previously saved preferences.

---

## Summary Checklist for Flutter Devs
- [ ] Remove `Authorization` headers from public listing endpoints if the user is a guest.
- [ ] Parse `is_locked`, `lock_reason`, `hide_sublisting`, and `is_hidden` flags and dynamically update the UI (show/hide locks, disable navigation). Do not hardcode rules.
- [ ] Read all local guest data into a JSON object and attach it to the `guest_data` field on `/api/register` and `/api/social/login`.
- [ ] Inspect the `is_new_account` boolean returned in the response of `/api/email/verify`, `/api/login`, and `/api/social/login`.
- [ ] ALWAYS clear the local guest database immediately after a successful login or registration flow, regardless of whether `is_new_account` is true or false.
- [ ] Pass `rc_customer_id` to `/api/subscription/verify` after a successful RevenueCat purchase to ensure the backend links the subscription to the user's account.
