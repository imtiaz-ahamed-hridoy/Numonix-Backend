# 📱 Ear Training Engine: Flutter API Integration Guide

This document outlines the API endpoints the Flutter team will consume to drive the new **Automated Ear Training Engine**. The endpoints have been preserved to prevent breaking existing code, but they now contain new engine configuration parameters at the end of the payload.

## 1. Fetching Stages (Levels)
**Endpoint:** `GET /api/ear-training/levels`

This endpoint returns the list of all Ear Training Stages. The response structure remains exactly the same as before, but with new automated model keys appended.

**Relevant Appended Keys for Flutter:**
```json
{
  "success": true,
  "message": "Ear training levels fetched successfully.",
  "data": {
    "overall_progress": { ... },
    "levels": [
      {
        "id": 1,
        "name": "beginner",
        ... existing keys ...,
        "status": "not-started",
        
        // --- NEW ENGINE KEYS ---
        "accent_colour": "#3B82F6",
        "patterns_label": "T-S-T, T-D-T, S-T-S",
        "next_stage_teaser": "Identify mixed and extended motion"
      }
    ]
  }
}
```

### Flutter Implementation Notes:
* **`accent_colour`**: Use this HEX code to dynamically tint the UI card for this stage.
* **`patterns_label`**: Display this small text directly under the Stage name on the main menu.
* **`next_stage_teaser`**: Show this text when a stage is locked (`"status": "locked"`).

---

## 2. Fetching Levels (Quizzes) for a Stage
**Endpoint:** `GET /api/ear-training/levels/quizzes/{et_level_id}`

This endpoint returns the actual exercises (Levels) inside a Stage. This is the **most important endpoint** for the audio generation engine, as it dictates exactly how the audio should be synthesized.

**Relevant Appended Keys for Flutter:**
```json
{
  "success": true,
  "message": "Level quizzes fetched successfully.",
  "data": [
    {
      "id": 1,
      "title": "Level 1 -- T and S only",
      ... existing keys ...,
      "score": 0,
      
      // --- NEW ENGINE CONTRACT KEYS ---
      "exercise_count": 10,
      "exercise_type": "identify_function", // or "identify_progression"
      "function_patterns": [
        ["T", "S", "T"],
        ["T", "D", "T"]
      ],
      "tempo_bpm": 80,
      "midi_program": 0,
      "chord_voicing": "block",             // "block" or "arpeggiated"
      "chord_size": "3",                    // "3", "4", or "5"
      "chord_purity": "pure",               // "pure", "mixed", or "any"
      "answer_display": "leadership_only",  // "leadership_only" or "with_influences"
      "chord_regularity": "regular",        // "regular", "irregular", or "any"
      "bar_length": 4,
      "closes_on_following_one": false,
      "repetitions": 1,
      
      // Overrides & Completion UI
      "question_text_override": null,
      "completion_heading": "Level complete",
      "completion_body": "Paragraph 1|Paragraph 2", // Separated by '|'
      "completion_footer": "Accuracy measures answers. Awareness measures growth."
    }
  ]
}
```

### Flutter Implementation Notes for Engine:
* **`function_patterns`**: The core logic. Flutter should randomly select a pattern from this array (e.g., `["T", "S", "T"]`) to construct the chord progression for an exercise.
* **`exercise_count`**: Generate exactly this many exercises dynamically for the level.
* **`chord_voicing`**: If `"block"`, play all notes simultaneously. If `"arpeggiated"`, play them sequentially.
* **`tempo_bpm`**: Audio synthesis playback speed.
* **`midi_program`**: The instrument patch to use (Standard MIDI, e.g., 0 = Acoustic Grand Piano).
* **`completion_body`**: Split this string by the pipe character (`|`) to render multiple paragraphs on the success screen.

---

## 3. Submitting Engine Results
**Endpoint:** `POST /api/ear-training/submit/{quizId}`

Because the server no longer stores explicit `EarTrainingQuestion` records, the Flutter app only needs to track the user's score locally for the generated exercises and then submit the final attempt data exactly as it did before.

**Expected Request Payload:**
```json
{
  "score": 8,           // Total correct answers
  "total_questions": 10 // Should match exercise_count
}
```
*(The backend logic for recording `EarTrainingQuizAttempt` remains fully compatible with this structure).*

---

## 4. Database & Migration Structure

Schema changes are **consolidated into the original create-table migrations** — with a single exception: `2026_08_06_000001_drop_sort_order_from_ear_training_levels_table` exists as a **no-op-safe** cleanup for deployments that already migrated the old `sort_order` column (it does nothing on fresh installs). A fresh `php artisan migrate:fresh --seed` reproduces the entire schema in **56 migrations** + 10 seeders (the root `DatabaseSeeder` orchestrates the rest).

### 4.1 Ear Training schema (engine-relevant tables)

| Table | Migration | Purpose |
|---|---|---|
| `ear_training_levels` | `2026_03_02_050048_create_ear_training_levels_table` | Stages (Beginner / Intermediate / Advance). **Exactly 3 rows** in fixed order, driven by `id` — `sort_order` was removed since the stage order is always beginner → intermediate → advance. |
| `ear_training_quizzes` | `2026_03_02_050049_create_ear_training_quizzes_table` | Exercise Levels — carries the engine contract keys (`exercise_count`, `function_patterns`, `tempo_bpm`, `chord_voicing`, `completion_*`, etc.) that drive audio synthesis. |
| `ear_training_questions` | `2026_03_02_050050_create_ear_training_questions_table` | Retained for backward compatibility; the automated engine generates exercises on-device and does not depend on these rows. |
| `ear_training_quiz_attempts` | `2026_03_02_065022_create_ear_training_quiz_attempts_table` | Stores submitted attempt results (score, per-question answers, status) for users and guests. |
| `ear_training_explanation_templates` | `2026_08_04_112234_create_ear_training_explanation_templates_table` | Transition / pattern / contrast / hint / prompt templates the app uses to build on-device explanations. |

### 4.2 Recently consolidated columns

| Feature | Now lives in | Notes |
|---|---|---|
| Soft / force update alerts + store links (`soft_update_alert`, `force_update_alert`, `latest_version`, `app_store_url`, `play_store_url`) | `2025_03_23_084701_create_system_settings_table` (columns after `telegram_url`) | Backs the `/api/app-update/soft` and `/api/app-update/force` endpoints (see [Section 5](#5-app-update-alerts)). The former `2026_08_05_000001_add_update_alerts_to_system_settings_table` file was merged and deleted. |
| `learning_pages.section_title` | `2025_01_21_112928_create_learnings_table` (inside the `learning_pages` create) | Formerly `2026_08_01_000001_add_section_title_to_learning_pages_table` — merged and deleted. |
| `guest_device_id` indexes on progress tables | `2025_01_22_121753_create_learning_user_progress_table` and `2026_06_18_115800_create_learning_checklist_progress_table` | Formerly `2026_07_13_000002_add_indexes_to_foreign_keys` — merged into both create migrations and deleted. |
| Ear training level ordering | `2026_03_02_050048_create_ear_training_levels_table` (fresh installs) + `2026_08_06_000001_drop_sort_order_from_ear_training_levels_table` (existing deployments) | `sort_order` column removed — ordering is implicit via `id` (beginner → intermediate → advance). The drop migration also removes the old `ear_training_levels_sort_order_index`. |

### 4.3 Implications for the Flutter team

* **Schema is reproducible from scratch** — `migrate:fresh --seed` rebuilds every table and seeds all 10 seeders (stages, engine configs, explanation templates, CMS content, home modules, etc.) with no manual ALTER steps.
* **Deploy-safe on existing servers** — run `php artisan migrate` to apply the single `sort_order` drop migration; fresh installs are unaffected (it is a guarded no-op when the column is already absent).
* **The API contract is unchanged** by the consolidation — only the migration file layout changed; endpoint payloads (Sections 1–3 above) are identical.

---

## 5. App Update Alerts

Two **public** endpoints (no authentication required) let the mobile app decide whether to show an update dialog. The flags are toggled by an admin from the backend dashboard (**Settings → Update Alerts**, `soft_update_alert` / `force_update_alert` rows in `system_settings`). The endpoints are intentionally open so the app can check them **before** the user logs in.

### 5.1 Soft update alert
**Endpoint:** `GET /api/app-update/soft`

Returns `true` when the admin has enabled the dismissible (soft) update prompt.

### 5.2 Force update alert
**Endpoint:** `GET /api/app-update/force`

Returns `true` when the admin has enabled the blocking (force) update prompt.

### Response shape (identical for both)
```json
{
  "data": true,               // true | false — the only value the app should act on
  "message": "Soft update alert status fetched successfully.",
  "status": 200,
  "latest_version": "2.1.0",  // nullable — latest app version string, e.g. "2.1.0"
  "app_store_url": "https://apps.apple.com/app/idXXXXXXXX",  // nullable
  "play_store_url": "https://play.google.com/store/apps/details?id=com.numonix.app" // nullable
}
```
*When no settings row exists, `data` is `false` and the metadata fields are `null`.*

### Flutter Implementation Notes:
* **Act on `data`, not the message** — `data: true` → show the dialog; `data: false` → show nothing.
* **Soft vs force behaviour:**
  * Soft (`/api/app-update/soft`): show a dismissible "New version available" dialog the user can skip.
  * Force (`/api/app-update/force`): block navigation and force the update before the user can continue.
* **Deep-linking:** when a dialog is shown, use `app_store_url` (iOS) / `play_store_url` (Android) as the update button target. If the relevant store URL is `null`, fall back to the generic store page for the platform.
* **Version gate (optional):** compare the user's installed version against `latest_version` (semver) before showing the dialog — the flag alone indicates the admin's intent, the version string tells you *what* to update to.
* **No auth headers needed** — call these endpoints with a plain GET before login or on app cold start.
