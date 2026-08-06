# 📱 Ear Training Engine: Flutter API Integration Guide

This document outlines the API endpoints the Flutter team will consume to drive the new **Automated Ear Training Engine**. The endpoints have been split into a `Stage -> Level` structure to support dynamic UI grouping and generation of audio.

---

## 1. Fetching Stages
**Endpoint:** `GET /api/ear-training/stages`

This endpoint returns the list of all Ear Training Stages (e.g., Beginner, Intermediate, Advanced) and the user's overall progress.

**Expected Payload:**
```json
{
  "success": true,
  "message": "Ear training levels fetched successfully.",
  "data": {
    "overall_progress": {},
    "levels": [
      {
        "id": 1,
        "title": "Beginner",
        "subtitle": "Core chord movements for beginners",
        "patterns_label": "T-S-T, T-D-T, S-D-T",
        "description": "Recognise core functional movements...",
        "accent_colour": "#3B82F6",
        "is_premium": false,
        "is_locked_by_default": false,
        "next_stage_teaser": "Unlock Intermediate to explore secondary dominants...",
        "status": "not_started"
      }
    ]
  }
}
```
*(Note: For strict backward compatibility with the Flutter app, the array of stages is returned under the `levels` key).*

---

## 2. Fetching Levels (Exercises) for a Stage
**Endpoint:** `GET /api/ear-training/stages/{stageId}/levels`

This endpoint returns the actual quizzes/exercises (Levels) belonging to a specific Stage, along with their engine generation parameters.

**Expected Payload:**
```json
{
  "success": true,
  "message": "Level quizzes fetched successfully.",
  "data": [
    {
      "id": 1,
      "title": "T and S Basics",
      "description": "Hear the difference between home (T) and departure (S).",
      "is_premium": false,
      "is_locked": false,
      "lock_reason": "",
      "is_guest_accessible": true,
      "status": "not_started",
      "best_score": 0,
      "passed": false,

      // --- ENGINE CONTRACT KEYS ---
      "exercise_count": 10,
      "exercise_type": "identify_function", 
      "function_patterns": [
        ["T", "S", "T"],
        ["T", "D", "T"]
      ],
      "tempo_bpm": 72,
      "midi_program": 0,
      "chord_voicing": "block",             
      "chord_size": "3",                    
      "chord_purity": "pure",               
      "answer_display": "leadership_only",  
      "chord_regularity": "regular",        
      "bar_length": 4,
      "closes_on_following_one": false,
      "repetitions": 2,
      "question_text_override": null,
      
      // Overrides & Completion UI
      "completion_heading": "Level 1 Complete",
      "completion_body": "You can now hear T and S.|Next: add D to the mix.",
      "completion_footer": "Next: add D to the mix."
    }
  ]
}
```

### Flutter Implementation Notes for Engine:
* **`function_patterns`**: The core logic pool. This is an **array of arrays**, where each sub-array represents a "beat grid" of functions (e.g., `["T", "S", "T"]`). Flutter should randomly select grids from this array to construct the progression options based on the `exercise_type`.
* **`exercise_count`**: Generate exactly this many exercises dynamically for the level.
* **`chord_voicing`**: If `"block"`, play all notes simultaneously. If `"arpeggiated"`, play them sequentially.
* **`tempo_bpm`**: Audio synthesis playback speed.
* **`midi_program`**: The instrument patch to use (Standard MIDI, e.g., 0 = Acoustic Grand Piano).
* **`completion_body`**: Split this string by the pipe character (`|`) to render multiple paragraphs on the success screen.

### Level Status & Progress Tracking
* **`status`**: The API will return exactly one of these three strings for a level's status:
  * `"locked"`: The user cannot access the level (e.g., they need Premium or haven't met unlock criteria).
  * `"not_started"`: The level is accessible, but the user has 0 logged attempts.
  * `"practised"`: The user has completed at least one session. (Note: Ear Training levels are never marked "completed").
* **`passed`**: Evaluated on the backend (Score ≥ 80%). Use this boolean (`true` / `false`) to determine if the user has technically "beaten" the level, regardless of the `status` string.

---

## 3. Submitting Engine Results
**Endpoint:** `POST /api/ear-training/submit/{levelId}`

Because the server no longer stores explicit questions, the Flutter app only needs to track the user's score locally for the generated exercises and then submit the final attempt data.

**Expected Request Payload:**
```json
{
  "correct_answers": 8,
  "total_exercises": 10,
  "answers": [
    {
      "exercise_index": 0,
      "user_answer": "T-S-T",
      "correct_answer": "T-S-T",
      "is_correct": true
    }
  ]
}
```

---

## 4. Database & Migration Structure

The Ear Training module has been entirely rebuilt into a `Stage -> Level` hierarchy.

### 4.1 Ear Training schema (engine-relevant tables)

| Table | Purpose |
|---|---|
| `ear_training_stages` | Groups levels into categories (Beginner, Intermediate, Advanced). Drives UI colour themes. |
| `ear_training_levels` | The quizzes/exercises themselves. Holds the engine generation parameters (`function_patterns`, `tempo_bpm`, `chord_voicing`). |
| `ear_training_user_progress` | Tracks the overall progress/score per user/guest per level. |
| `ear_training_user_answers` | Logs the specific answers given by a user for data analytics (optional tracking). |

---

## 5. App Update Alerts

Two **public** endpoints (no authentication required) let the mobile app decide whether to show an update dialog. The flags are toggled by an admin from the backend dashboard (**Settings → Update Alerts**).

### 5.1 Soft update alert
**Endpoint:** `GET /api/app-update/soft`

Returns `true` when the admin has enabled the dismissible (soft) update prompt.

### 5.2 Force update alert
**Endpoint:** `GET /api/app-update/force`

Returns `true` when the admin has enabled the blocking (force) update prompt.

### Response shape (identical for both)
```json
{
  "data": true,               
  "message": "Soft update alert status fetched successfully.",
  "status": 200,
  "latest_version": "2.1.0",  
  "app_store_url": "https://apps.apple.com/app/idXXXXXXXX",  
  "play_store_url": "https://play.google.com/store/apps/details?id=com.numonix.app" 
}
```
*When no settings row exists, `data` is `false` and the metadata fields are `null`.*

### Flutter Implementation Notes:
* **Act on `data`, not the message** — `data: true` → show the dialog; `data: false` → show nothing.
* **Soft vs force behaviour:**
  * Soft (`/api/app-update/soft`): show a dismissible "New version available" dialog the user can skip.
  * Force (`/api/app-update/force`): block navigation and force the update before the user can continue.
* **Deep-linking:** when a dialog is shown, use `app_store_url` (iOS) / `play_store_url` (Android) as the update button target. If the relevant store URL is `null`, fall back to the generic store page for the platform.
* **Version gate (optional):** compare the user's installed version against `latest_version` (semver) before showing the dialog.
* **No auth headers needed** — call these endpoints with a plain GET before login or on app cold start.
