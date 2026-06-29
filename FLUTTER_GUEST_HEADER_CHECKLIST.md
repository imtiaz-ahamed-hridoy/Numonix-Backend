# ✅ Flutter Guest Header Checklist

This is a quick reference for Flutter developers integrating with the Leemcwest (NumoniX) backend.

---

## 🔧 Variables to Persist (Secure Storage)
```
guest_device_id  — UUID generated once at app launch
guest_token      — Secure random string generated once at app launch
bearer_token     — Set after login / register OTP verify
```

---

## 📋 Implementation Checklist

### Phase 1: App Boot (Guest Mode)
- [ ] Check if user has a `bearer_token` in secure storage.
- [ ] If no `bearer_token`, check if `guest_device_id` + `guest_token` exist.
- [ ] If they don't exist, **generate both** (UUID + secure random string).
- [ ] Call `POST /api/guest/identify` with `device_id` and `token` in the JSON body.
- [ ] Save the returned `device_id` and `token` in secure storage.

### Phase 2: HTTP Interceptor (Dio / Http)
- [ ] Add a global interceptor that attaches these headers to **every request**:
  ```http
  X-Guest-Device-Id: <guest_device_id from secure storage>
  X-Guest-Token: <guest_token from secure storage>
  X-Guest-Fingerprint: <SHA-256 of deviceInfo fingerprint, for fallback>
  Accept: application/json
  ```
- [ ] If `bearer_token` exists, also attach:
  ```http
  Authorization: Bearer <bearer_token>
  ```

### Phase 3: Registration Flow (Guest Sync Magic ✨)
- [ ] When the user fills the registration form, call `POST /api/register` with:
  - JSON body: name, email, password, password_confirmation, is_age_verified
  - Headers: `X-Guest-Device-Id`, `X-Guest-Token` ← **CRITICAL for sync!**
- [ ] The backend will automatically:
  1. Find the GuestDevice record by `device_id` + `token`
  2. Sync all guest progress (ear training, quizzes, checklists) to the new user
  3. Delete the guest device record to prevent duplicates
- [ ] Check `response.data.guest_synced`. If `true`, optionally show toast: *"Your progress has been saved!"*
- [ ] After email OTP verify → get bearer_token → delete `guest_device_id` and `guest_token` from storage.

### Phase 4: Post-Login Cleanup
- [ ] On successful login/register email verify:
  - Clear `guest_device_id` from storage.
  - Clear `guest_token` from storage.
  - Save `bearer_token`.
  - **Do NOT send X-Guest-Device-Id / X-Guest-Token anymore.**

### Phase 5: Access Control (Lock UI)
- [ ] `is_premium: true` → show a 🔒 premium badge on the item.
- [ ] `is_locked: true` → the current user CANNOT access this content.
- [ ] `is_premium: true` AND `is_locked: true` → show paywall prompt.
- [ ] `is_premium: true` AND `is_locked: false` → user has subscription, show content.
- [ ] `is_premium: false` AND `is_locked: false` → free content, show normally.
- [ ] `lock_reason: "subscription_required"` → redirect to subscription screen.
- [ ] `lock_reason: "upcoming"` → show "Coming Soon" overlay.

### Phase 6: Ear Training (PDF State Model)
- [ ] Level `status` is one of: `"not-started"`, `"practised"`, `"locked"`.
- [ ] Never expect `"completed"` or `"in_progress"` — these states don't exist.
- [ ] `bestScore` is on a **0-10 scale**.
- [ ] `passed: true` means `bestScore >= 8`.
- [ ] Levels are always replayable — even after completing.
- [ ] `"practised"` never reverts back to `"not-started"`.

### Phase 7: Testing Your Implementation
- [ ] Uninstall / clear data → new guest device_id and token should be generated.
- [ ] Open app → verify `POST /api/guest/identify` fires exactly once.
- [ ] Navigate to Ear Training → take a quiz.
- [ ] Close + reopen app → score should still be there (guest tracking working).
- [ ] Register → check `guest_synced: true` in the response.
- [ ] Verify OTP → get bearer_token.
- [ ] Go to Ear Training → score from guest session should still be visible.
- [ ] Confirm `X-Guest-*` headers are no longer sent after login.
