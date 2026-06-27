# Flutter Guest Header Integration — Implementation Checklist

> Based on backend audit of all header-consumption points.
> **Last updated:** June 27, 2026

---

## 1. Initial Device Identification

- [ ] Generate a **stable `device_id`** (UUID v4) on first app launch, persist in SharedPreferences
- [ ] Generate a **unique `token`** (UUID v4) on first app launch, persist in SharedPreferences
- [ ] Call `POST /api/guest/identify` with `{ device_id, token }` at app launch
- [ ] Store the returned credentials (same `device_id` + `token`) — the server may update them on conflict
- [ ] **Do NOT** clear credentials on app restart — reuse the stored values indefinitely

The `device_id` should be a **stable device-level identifier** (e.g. from `device_info` plugin), **not** a random UUID that changes on each install. This allows the backend to recognise the same physical device across reinstalls. The `token` is the per-installation secret that proves possession.

---

## 2. Sending Headers on Every API Call

After `/api/guest/identify`, **every** API request **must** include both headers:

```
X-Guest-Device-Id: <device_id from SharedPreferences>
X-Guest-Token:     <token from SharedPreferences>
```

### Endpoints That MUST Have Headers (Progress Tracking Gets Lost Without Them)

These endpoints actively use `resolveGuestDeviceFromRequest()` to tag guest data with `guest_device_id`. Without headers, **no progress is saved** and it cannot be migrated later:

| # | Endpoint | Method | What Gets Lost |
|---|---|---|---|
| 1 | `/api/learnings/show/{id}` | GET | `learning_user_progress.last_viewed_page` — resume position |
| 2 | `/api/learnings/completed` | POST | `learning_user_progress.is_completed` — completion status |
| 3 | `/api/learnings/checklist/update` | POST | `learning_checklist_progress.checked_items` — checklist state |
| 4 | `/api/ear-training/submit/{quizId}` | POST | `ear_training_quiz_attempts` — full attempt record |
| 5 | `/api/ear-training/next-question` | POST | `ear_training_quiz_attempts` — per-question progress |
| 6 | `/api/ear-training/tonic-root-hint/{questionId}` | GET | `hint_used_question_ids` — hint usage tracking |
| 7 | `/api/quiz/submit/{learning_id}` | POST | `quiz_attempts` — quiz attempt with score |

### Endpoints Where Headers Are Beneficial But Not Critical (Analytics)

These endpoints log to `guest_activity_logs` via the middleware. Without headers, analytics are still logged under the `session_id` fingerprint (IP + User-Agent hash), but they won't be linked to a specific guest device:

| # | Endpoint Group | Method |
|---|---|---|
| 8 | `/api/home` | GET |
| 9 | `/api/learnings` (all categories) | GET |
| 10 | `/api/learnings/summary/{id}` | GET |
| 11 | `/api/ear-training/levels` | GET |
| 12 | `/api/ear-training/levels/quizzes/{levelId}` | GET |
| 13 | `/api/ear-training/quizzes/questions/{quizId}` | GET |
| 14 | `/api/ear-training/previous-question` | POST |
| 15 | `/api/ear-training/level-complete/{levelId}` | GET |
| 16 | `/api/quiz/by-learning/{learning_id}` | GET |
| 17 | `/api/quiz/check-answer` | POST |
| 18 | `/api/quiz/review/{attempt_id}` | GET |
| 19 | `/api/quiz/review-by-learning/{learning_id}` | GET |
| 20 | `/api/quiz/attempt-details/{id}` | GET |
| 21 | `/api/quiz/retry/{learning_id}` | POST |

> **Rule of thumb:** Send headers on **every** API call. The backend gracefully ignores them on endpoints that don't need them. The only cost is a few bytes per request — better to always send than risk missing one.

---

## 3. HTTP Client Implementation

- [ ] Create a single `ApiClient` or interceptor that **automatically** attaches both headers to every request
- [ ] Do NOT skip headers on "public" endpoints like `/api/home`, `/api/faq`, or `/api/reviews` — these are covered by the middleware for analytics
- [ ] When user logs in (receives Sanctum Bearer token), **add** the `Authorization: Bearer <token>` header alongside guest headers
- [ ] When user registers, include `device_id` + `token` in the **request body** (not headers)

### Critical Implementation Detail

There's a subtle transition point during registration. The registration request sends `device_id` + `token` in the JSON body (not headers). The backend uses these body fields to look up the `GuestDevice` record and trigger the sync. At this point:

```dart
// Registration request — credentials go in BODY, not headers
final response = await http.post(
  Uri.parse('$baseUrl/api/register'),
  headers: {'Content-Type': 'application/json'},
  body: jsonEncode({
    'name': name,
    'email': email,
    'password': password,
    'password_confirmation': password,
    'is_age_verified': true,
    'device_id': deviceId,  // ← body, not header
    'token': token,         // ← body, not header
  }),
);
```

After a successful registration response:
- [ ] Store the Sanctum Bearer token from the response
- [ ] **Clear** `guest_device_id` and `guest_token` from SharedPreferences
- [ ] Switch to sending `Authorization: Bearer <token>` instead of guest headers

---

## 4. Edge Cases to Test in Flutter

- [ ] **Fresh install, no headers** — verifies endpoints work without crashing
- [ ] **Fresh install → identify → browse lessons → see progress tracked on re-visit** — verifies `GET /api/learnings/show/{id}` creates `guest_device_id` records
- [ ] **Submit ear training quiz with headers → verify via GET** — the response `is_guest: true` field confirms guest tracking
- [ ] **Submit quiz with headers → verify via GET** — attempt tagged with `guest_device_id`
- [ ] **Register with wrong `token`** — user created, **no** data synced (matching test: `GuestSyncingTest::test_guest_data_not_synced_with_mismatched_token`)
- [ ] **Register with wrong `device_id`** — user created, **no** data synced (matching test: `GuestSyncingTest::test_guest_data_not_synced_with_nonexistent_device`)
- [ ] **Register with correct credentials** — all progress migrates, `GET /api/guest/device` returns 404 after registration
- [ ] **Second user registers with same credentials** — device already cleaned up, no duplicate sync, no errors
- [ ] **Network retry** — headers should be re-attached on retry (don't clear credentials after a failed request)
- [ ] **App uninstall + reinstall** — new `token` generated, old `device_id` may be recognised (server updates token)
- [ ] **App update (no uninstall)** — credentials should persist across updates

---

## 5. Flutter Implementation Checklist by Feature Area

### 5.1 HTTP Layer

- [ ] HTTP client adds `X-Guest-Device-Id` and `X-Guest-Token` to every request
- [ ] HTTP client adds `Authorization: Bearer` when authenticated
- [ ] HTTP client doesn't double-send guest headers + auth token (not harmful, but cleaner)
- [ ] Credentials survive app kill/restart (SharedPreferences, not in-memory only)
- [ ] No credential clearing on 401/403 — those are access-gating, not auth failures for guests

### 5.2 Learning (Lessons / Core Theory / Case Studies / FNH / Advanced Insights)

- [ ] `GET /api/learnings/show/{id}` sends headers — tracks page views via `guest_device_id`
- [ ] `POST /api/learnings/completed` sends headers — tracks completion via `guest_device_id`
- [ ] `POST /api/learnings/checklist/update` sends headers — tracks checklist items via `guest_device_id`

### 5.3 Ear Training

- [ ] `POST /api/ear-training/submit/{quizId}` sends headers — tags attempt with `guest_device_id`
- [ ] `POST /api/ear-training/next-question` sends headers — per-question progress tagged
- [ ] `GET /api/ear-training/tonic-root-hint/{questionId}` sends headers — hint usage tracked

### 5.4 Quiz

- [ ] `POST /api/quiz/submit/{learning_id}` sends headers — tags attempt with `guest_device_id`
- [ ] All `GET /api/quiz/*` endpoints send headers — logged in analytics
- [ ] `POST /api/quiz/check-answer` sends headers — logged in analytics

### 5.5 Registration (Transition Point)

- [ ] Registration request includes `device_id` + `token` in JSON **body**
- [ ] Registration request does NOT include guest headers (only Content-Type header)
- [ ] After successful registration: clear local guest credentials
- [ ] After successful registration: switch to `Authorization: Bearer` for all subsequent requests

---

## 6. Verification Steps

After implementing, run through this verification flow manually or via a Flutter integration test:

```dart
// Step 1: Identify device
final identifyResponse = await apiClient.post('/api/guest/identify', {
  'device_id': deviceId,
  'token': token,
});
assert(identifyResponse.statusCode == 201);

// Step 2: Browse a learning (with headers auto-attached)
final learningResponse = await apiClient.get('/api/learnings/show/1');
assert(learningResponse.statusCode == 200);
// Progress was saved with guest_device_id on the backend

// Step 3: Register (device_id + token in body)
final registerResponse = await apiClient.post('/api/register', {
  'name': 'Test',
  'email': 'test@example.com',
  'password': 'Password123',
  'password_confirmation': 'Password123',
  'is_age_verified': true,
  'device_id': deviceId,
  'token': token,
});
assert(registerResponse.statusCode == 201);

// Step 4: After registration, old device credentials should return 404
await apiClient.clearAuth(); // remove guest credentials, add auth token
final deviceResponse = await apiClient.get('/api/guest/device');
assert(deviceResponse.statusCode == 404);
```

---

## 7. Backend Test Coverage (Reference)

These backend tests validate the header-based tracking. All pass in CI:

| Test | What It Validates |
|---|---|
| `GuestSyncingTest::test_guest_device_id_set_on_learning_page_view` | Headers → `guest_device_id` set on page view |
| `GuestSyncingTest::test_guest_device_id_tracks_specific_page_number` | `?page=` param tracked correctly, no duplicates |
| `GuestSyncingTest::test_learning_page_view_does_not_track_without_device_headers` | No headers → no progress record created |
| `GuestSyncingTest::test_guest_data_not_synced_with_mismatched_token` | Wrong token → no sync |
| `GuestSyncingTest::test_guest_data_not_synced_with_nonexistent_device` | Fake credentials → no sync |
| `GuestSyncingTest::test_guest_data_not_synced_with_already_migrated_device` | Used credentials → no duplicate sync |
| `GuestSyncServiceTest::*` (9 tests) | Unit-level: reassigns ear training, quizzes, learning, checklist progress |
