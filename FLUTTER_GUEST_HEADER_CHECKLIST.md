# ✅ Flutter Guest Header Checklist

This is a quick reference checklist for Flutter developers to ensure guest users are perfectly integrated with the Leemcwest backend.

### The Headers
```http
X-Guest-Device-Id: <string>
X-Guest-Token: <string>
```

---

## 📋 The Implementation Checklist

- [ ] **1. Boot / Launch Phase**
  - [ ] Check if the user is authenticated (has Bearer token).
  - [ ] If NOT authenticated, check if `device_id` and `token` exist in local secure storage.
  - [ ] If they DO NOT exist, generate a secure UUID for `device_id` and a secure random string for `token`.
  - [ ] Silently call `POST /api/guest/identify` with the generated `device_id` and `token` in the body payload.
  - [ ] Save the generated `device_id` and `token` into secure storage.

- [ ] **2. HTTP Client (Dio / Http) Interceptor**
  - [ ] Create an interceptor that automatically attaches `X-Guest-Device-Id` and `X-Guest-Token` to **every request** if the user is not logged in.
  - [ ] Verify that these headers are actually being sent by inspecting network traffic (e.g., Alice, Chucker, or Dio Logger).

- [ ] **3. Registration Flow**
  - [ ] Modify the registration payload to explicitly include `device_id` and `token` from secure storage.
  - [ ] Example payload body: `{"name": "...", "email": "...", "password": "...", "device_id": "...", "token": "..."}`
  - [ ] If the registration response contains `"guest_synced": true`, optionally show a UI toast: *"Your guest progress has been saved!"*
  - [ ] **CRITICAL:** Delete `device_id` and `token` from local storage upon successful login/registration. Switch entirely to `Bearer` tokens.

- [ ] **4. Handling Access Denied (Tier 1)**
  - [ ] Understand that Guest Users are treated as Tier 1.
  - [ ] When fetching lists (e.g., `/api/ear-training/levels`), if a level has `"is_locked": true`, your UI should display a padlock icon.
  - [ ] If the user taps a locked item, prompt them to register/subscribe.

- [ ] **5. Testing Your Implementation**
  - [ ] Uninstall the app (or clear data) to ensure a fresh install state.
  - [ ] Open the app, verify `POST /api/guest/identify` is called once.
  - [ ] Navigate to Ear Training. Complete an unlocked quiz.
  - [ ] Restart the app. Go to Ear Training. Verify your score/progress is still there.
  - [ ] Go to Register. Create an account.
  - [ ] Go back to Ear Training. Verify your score is *still* there and the `X-Guest-*` headers are no longer being sent!
