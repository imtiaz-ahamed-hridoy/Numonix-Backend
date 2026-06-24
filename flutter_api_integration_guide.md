# Flutter API Integration Guide

This guide documents the API endpoints and their response shapes for Flutter integration.

---

## 0. GET /api/home

Fetches the home page data: greeting, continue-learning hero card, and module grid.
Supports both authenticated users (personalised progress) and guests (default modules).

### Response (200)

```json
{
  "status": true,
  "message": "Home page loaded.",
  "data": {
    "greeting": "Good morning",
    "headline": "Ready to practise?",
    "continue_learning": {
      "label": "CONTINUE LEARNING",
      "learning_id": 5,
      "title": "Learn Lesson",
      "subtitle": "Lesson 2 of 8",
      "progress_percent": 12,
      "accent_color": "#2457E6",
      "module_key": "lesson",
      "continue_route": "/learnings/show/5",
      "learning_title": "Introduction to Functional Harmony",
      "learning_slug": "introduction-to-functional-harmony",
      "last_viewed_page": 3,
      "total_pages": 12,
      "all_lessons_route": "/learnings/lessons"
    },
    "modules_label": "Explore Modules",
    "modules_count": 6,
    "modules": [
      {
        "id": 1,
        "title": "Learn Lesson",
        "description": "Step-by-step functional harmony lessons covering T, S, D and their role in musical structure.",
        "icon": "/storage/icons/learn-lesson.svg",
        "badge_text": "Lesson 1 of 8",
        "cta_text": "Start",
        "module_type": "learning_category",
        "module_key": "lesson",
        "is_locked": false,
        "lock_reason": null,
        "route": "/learnings/lessons"
      },
      {
        "id": 2,
        "title": "Core Theory",
        "description": "Deepen your understanding of functional harmony, voice leading, and cadence theory.",
        "icon": "/storage/icons/core-theory.svg",
        "badge_text": "Core Theory",
        "cta_text": "Start",
        "module_type": "learning_category",
        "module_key": "core_theory",
        "is_locked": false,
        "lock_reason": null,
        "route": "/learnings/core-theory"
      },
      {
        "id": 3,
        "title": "Ear Training",
        "description": "Train your ear to recognise harmonic motion, chord functions, and progressions in real time.",
        "icon": "/storage/icons/ear-training.svg",
        "badge_text": "Ear Training",
        "cta_text": "Start",
        "module_type": "ear_training",
        "module_key": null,
        "is_locked": false,
        "lock_reason": null,
        "route": "/ear-training/levels"
      },
      {
        "id": 4,
        "title": "Case Study Analysis",
        "description": "Analyse real compositions through the lens of functional harmony.",
        "icon": "/storage/icons/case-study.svg",
        "badge_text": "Case Study Analysis",
        "cta_text": "Explore",
        "module_type": "learning_category",
        "module_key": "case_study",
        "is_locked": false,
        "lock_reason": null,
        "route": "/learnings/case-studies"
      },
      {
        "id": 5,
        "title": "FNH Architecture",
        "description": "Explore the architectural principles behind Functional Neotonality Harmony.",
        "icon": "/storage/icons/fnh-architecture.svg",
        "badge_text": "FNH Architecture",
        "cta_text": "Explore",
        "module_type": "learning_category",
        "module_key": "fnh_architecture",
        "is_locked": true,
        "lock_reason": "subscription_required",
        "route": "/learnings/fnh-architecture"
      },
      {
        "id": 6,
        "title": "Advanced Insights",
        "description": "Advanced concepts in functional harmony for experienced musicians.",
        "icon": "/storage/icons/advanced-insights.svg",
        "badge_text": "Advanced Insights",
        "cta_text": "Explore",
        "module_type": "learning_category",
        "module_key": "advanced_insight",
        "is_locked": true,
        "lock_reason": "subscription_required",
        "route": "/learnings/advanced-insights"
      }
    ]
  }
}
```

### Key fields for Flutter

#### Top-level

| Field | Type | Description |
|---|---|---|
| `greeting` | string | Time-based greeting: "Good morning", "Good afternoon", or "Good evening" |
| `headline` | string | Static headline text: "Ready to practise?" |
| `continue_learning` | object? | Hero card for the user's current in-progress lesson. `null` for guests or users with no progress. |
| `modules_label` | string | Section heading label: "Explore Modules" |
| `modules_count` | int | Total number of active modules |
| `modules` | array | List of module cards shown below the hero |

#### `continue_learning` (hero card)

Shown only for authenticated users who have at least started a lesson.

| Field | Type | Description |
|---|---|---|
| `label` | string | Banner label: `"CONTINUE LEARNING"` or `"START LEARNING"` |
| `learning_id` | int | ID of the learning to resume |
| `title` | string | Category title (e.g. "Learn Lesson", "Core Theory") |
| `subtitle` | string | Position summary (e.g. "Lesson 2 of 8") |
| `progress_percent` | int | Category progress (0–100) |
| `accent_color` | string | Hex colour for UI accent (e.g. `#2457E6`) |
| `module_key` | string | Category key (`lesson`, `core_theory`, `case_study`, `fnh_architecture`, `advanced_insight`) |
| `continue_route` | string | Deep link to the learning content (e.g. `/learnings/show/5`) |
| `learning_title` | string | Title of the specific lesson |
| `learning_slug` | string | URL slug of the specific lesson |
| `last_viewed_page` | int | Last page the user viewed (1-based) |
| `total_pages` | int | Total pages in this lesson |
| `all_lessons_route` | string | Route to the full category listing (e.g. `/learnings/lessons`) |

**Priority logic (backend):**
1. First, finds an in-progress lesson (has `last_viewed_page > 0` and not completed)
2. If none, finds the next uncompleted lesson in any category (ordered: lesson → case_study → core_theory → fnh_architecture → advanced_insight)
3. Falls back to `null` if all lessons are completed or user has no progress

#### `modules[]` (module cards)

| Field | Type | Description |
|---|---|---|
| `id` | int | Module ID |
| `title` | string | Display title |
| `description` | string | Short module description |
| `icon` | string? | URL to SVG icon, or `null` |
| `badge_text` | string | Badge label. For `module_type = "learning_category"` with key `lesson`, this shows dynamic progress (e.g. "Lesson 1 of 8") |
| `cta_text` | string | Call-to-action button text. If locked, shows "Unlock Membership" |
| `module_type` | string | One of: `"learning_category"`, `"ear_training"`, `"external"` |
| `module_key` | string? | Logical key for routing (e.g. `"lesson"`, `"core_theory"`, `"fnh_architecture"`) |
| `is_locked` | bool | Whether the module requires a subscription |
| `lock_reason` | string? | Reason if locked, `null` if unlocked |
| `route` | string? | Navigation route for the CTA. `null` for external modules |

**Module type routing:**
- `learning_category` → `/learnings/{category}` (e.g. `/learnings/lessons`)
- `ear_training` → `/ear-training/levels`
- `external` → no in-app route (handled externally)

**Badge logic:**
- For `module_type = "learning_category"` with `module_key = "lesson"`, the badge shows dynamic progress: `"Lesson {current} of {total}"` where `current = completed + 1`.
- For all other modules, the badge shows the static `badge_text` from the admin dashboard.
- When `is_locked = true`, `cta_text` is overridden to `"Unlock Membership"`.

---

## 1. GET /api/ear-training/levels

Fetches all published levels with the user's progress, scores, and overall completion.

### Response (200)

```json
{
  "status": true,
  "message": "Ear training levels fetched successfully.",
  "data": {
    "overall_progress": {
      "completed": 10,
      "total": 90,
      "percent": 11
    },
    "levels": [
      {
        "id": 1,
        "name": "beginner",
        "level": "beginner",
        "subtitle": "Core chord movements for beginners",
        "short_description": "Core chord movements for beginners",
        "description": "Recognise core movements. T-S-T, T-D-T, S-T-S. Short progressions. Limited chords.",
        "icon": "music_note",
        "level_number": 1,
        "is_premium": false,
        "is_locked": false,
        "lock_reason": null,
        "is_guest_accessible": true,
        "hide_sublisting": false,
        "accuracy": 50,
        "exercises_completed": 5,
        "total_exercises": 30,
        "quizzes_completed": 1,
        "total_quizzes": 3,
        "best_score": 80,
        "last_practised": "2025-03-15T14:30:00.000000Z",
        "state": "in_progress"
      }
    ]
  }
}
```

### State field — `state`

| Value | Meaning |
|---|---|
| `locked` | User does not have access (premium gate / tier restriction) |
| `unlocked` | Level is accessible but no activity yet |
| `in_progress` | Some quizzes completed, but not all |
| `completed` | All quizzes in the level have been completed |

### Key fields for Flutter

| Field | Type | Description |
|---|---|---|
| `name` | string | Display name of the level (e.g. "beginner", "intermediate") |
| `subtitle` | string? | Short description shown as subtitle |
| `icon` | string? | Material Icon name (e.g. `music_note`, `graphic_eq`, `piano`) |
| `level_number` | int | 1-based position among all published levels |
| `best_score` | int? | Highest score (0–100) across all quiz attempts in this level |
| `last_practised` | string? | ISO 8601 datetime of the most recent attempt |
| `state` | string | Current user state (`locked`, `unlocked`, `in_progress`, `completed`) |
| `accuracy` | int | Overall accuracy percentage (correct / answered × 100) |
| `exercises_completed` | int | Number of questions answered across all attempts |
| `total_exercises` | int | Total questions available in this level |
| `quizzes_completed` | int | Number of quizzes completed in this level |
| `total_quizzes` | int | Total quizzes in this level |

---

## 2. GET /api/ear-training/levels/quizzes/{levelId}

Fetches quizzes for a specific level, with per-quiz progress, scores, and retry data.

### Response (200)

```json
{
  "status": true,
  "message": "Level quizzes fetched successfully.",
  "data": {
    "level_progress": {
      "completed": 1,
      "total": 3,
      "percent": 33,
      "progress_text": "1/3 completed"
    },
    "quizzes": [
      {
        "id": 1,
        "title": "T and S",
        "subtitle": "Hear home, departure, and return.",
        "description": "Hear home, departure, and return.",
        "level_id": 1,
        "level_name": "beginner",
        "quiz_number": 1,
        "is_premium": false,
        "is_locked": false,
        "lock_reason": null,
        "total_questions": 10,
        "answered_questions": 10,
        "practised_count": 3,
        "state": "completed",
        "best_score": 100,
        "last_practised": "2025-03-15T14:30:00.000000Z",
        "score": 80
      },
      {
        "id": 2,
        "title": "T, S and D",
        "subtitle": "Hear home, departure, tension, and resolution.",
        "description": "Hear home, departure, tension, and resolution.",
        "level_id": 1,
        "level_name": "beginner",
        "quiz_number": 2,
        "is_premium": false,
        "is_locked": false,
        "lock_reason": null,
        "total_questions": 10,
        "answered_questions": 0,
        "practised_count": 0,
        "state": "unlocked",
        "best_score": null,
        "last_practised": null,
        "score": 0
      }
    ]
  }
}
```

### State field — `state`

| Value | Meaning |
|---|---|
| `unlocked` | Quiz is accessible, no attempt yet |
| `in_progress` | An attempt exists but is not completed |
| `completed` | At least one completed attempt exists |

### Key fields for Flutter

| Field | Type | Description |
|---|---|---|
| `subtitle` | string? | Display description for the quiz card |
| `level_id` | int | Parent level ID (for navigation) |
| `level_name` | string | Parent level name (e.g. "beginner") |
| `quiz_number` | int | 1-based position within the level |
| `answered_questions` | int | Number of questions answered in the latest attempt |
| `practised_count` | int | Number of times this quiz has been attempted (retries) |
| `best_score` | int? | Highest score achieved across all retries |
| `score` | int | Score from the latest attempt (0 if none) |
| `last_practised` | string? | ISO 8601 datetime of the most recent attempt |

---

## 3. GET /api/ear-training/quizzes/questions/{quizId}

Fetches all questions for a specific quiz.

### Response (200)

```json
{
  "status": true,
  "message": "Questions fetched successfully.",
  "data": [
    {
      "id": 1,
      "ear_training_quiz_id": 1,
      "question_text": "T and S: identify pattern 1.",
      "audio_url": "https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3",
      "tonic_root_hint": "TONIC ROOT 1 (Tonic)<br>Listen for the home chord and the direction of motion.",
      "options": [
        "T -> S -> T",
        "T -> D -> T",
        "S -> T -> S",
        "T -> S -> D -> T"
      ]
    }
  ]
}
```

---

## 4. POST /api/ear-training/submit/{quizId}

Submit all answers for a quiz in one request.

### Request body

```json
{
  "answers": [
    { "question_id": 1, "answer": 0 },
    { "question_id": 2, "answer": "T -> S -> T" }
  ]
}
```

### Response (200)

```json
{
  "status": true,
  "message": "Ear training quiz submitted successfully.",
  "data": {
    "result": {
      "quiz_id": 1,
      "attempt_id": 5,
      "score": 80,
      "correct_answers": 8,
      "total_questions": 10,
      "attempted_questions": 10,
      "summary_text": "You answered 8 out of 10 correctly",
      "is_guest": false
    },
    "results": [
      {
        "question_id": 1,
        "user_answer": 0,
        "is_correct": true,
        "correct_answer": 0
      }
    ],
    "next_quiz_id": 2,
    "level_progress": {
      "completed": 1,
      "total": 3,
      "percent": 33,
      "progress_text": "1/3 completed"
    }
  }
}
```

---

## 5. POST /api/ear-training/next-question

Sends per-question progress and returns the next question or quiz completion.

### Request body

```json
{
  "quiz_id": 1,
  "question_id": 1,
  "answer": 0
}
```

### Response — More questions remain (200)

```json
{
  "status": true,
  "message": "Next question fetched.",
  "data": {
    "quiz_completed": false,
    "next_question": {
      "id": 2,
      "ear_training_quiz_id": 1,
      "question_text": "T and S: identify pattern 2.",
      "audio_url": "https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3",
      "options": [ "T -> S -> T", "S -> T -> S", "T -> D -> T", "T -> S -> D -> T" ]
    },
    "current_score": 50,
    "is_answer_correct": true,
    "level_progress": {
      "completed": 0,
      "total": 3,
      "percent": 0,
      "progress_text": "0/3 completed"
    },
    "overall_progress": {
      "completed": 5,
      "total": 90,
      "percent": 6
    }
  }
}
```

### Response — Quiz completed (200)

```json
{
  "status": true,
  "message": "Quiz completed.",
  "data": {
    "quiz_completed": true,
    "score": 80,
    "correct_answers": 8,
    "total_questions": 10,
    "hints_used": 0,
    "next_quiz_id": 2,
    "level_progress": {
      "completed": 1,
      "total": 3,
      "percent": 33,
      "progress_text": "1/3 completed"
    },
    "overall_progress": {
      "completed": 10,
      "total": 90,
      "percent": 11
    }
  }
}
```

---

## 6. POST /api/ear-training/previous-question

Fetches the previous question in a quiz (stateless — no progress saved).

### Request body

```json
{
  "quiz_id": 1,
  "question_id": 3
}
```

### Response (200)

```json
{
  "status": true,
  "message": "Previous question fetched.",
  "data": {
    "previous_question": {
      "id": 2,
      "ear_training_quiz_id": 1,
      "question_text": "T and S: identify pattern 2.",
      "audio_url": "https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3",
      "options": [ "T -> S -> T", "S -> T -> S", "T -> D -> T", "T -> S -> D -> T" ]
    }
  }
}
```

---

## 7. GET /api/ear-training/tonic-root-hint/{questionId}

Fetches the tonic root hint for a question and tracks hint usage.

### Response (200)

```json
{
  "status": true,
  "message": "Tonic root hint fetched successfully.",
  "data": {
    "tonic_root_hint": "TONIC ROOT 1 (Tonic)<br>Listen for the home chord and the direction of motion."
  }
}
```

---

## 8. GET /api/ear-training/level-complete/{levelId}

Returns completion summary data for a completed level.

### Response (200)

```json
{
  "status": true,
  "message": "Level complete data fetched successfully.",
  "data": {
    "title": "Level complete",
    "level": {
      "id": 1,
      "name": "beginner",
      "label": "Beginner Level"
    },
    "description": [
      "You have worked through every exercise at this stage. Your ear is building its vocabulary of functional motion -- T, S, and D are becoming sounds you recognise, not just labels you read.",
      "This kind of hearing deepens with repetition. Come back and run these exercises again -- each pass strengthens the instinct."
    ],
    "stats": [
      { "key": "accuracy", "value": "75%", "label": "ACCURACY" },
      { "key": "correct", "value": "15/20", "label": "CORRECT" },
      { "key": "hints", "value": "2", "label": "HINTS" }
    ],
    "actions": [
      {
        "key": "repeat_level",
        "label": "Repeat Level",
        "icon": "refresh",
        "style": "outline",
        "api_endpoint": "/ear-training/levels/quizzes/1",
        "method": "GET"
      },
      {
        "key": "next_level",
        "label": "Next Level →",
        "icon": "arrow_forward",
        "style": "primary",
        "api_endpoint": "/ear-training/levels/quizzes/2",
        "method": "GET",
        "is_available": true,
        "next_level_id": 2
      }
    ],
    "motivational_quote": {
      "text": "Accuracy measures answers. Awareness measures growth. Both matter."
    }
  }
}
```

---

## Authentication

All ear training endpoints use **optional authentication** via Sanctum. The `auth('sanctum')->user()` resolves to:

- The authenticated `User` model if a valid Bearer token is provided.
- `null` if no token is provided — the backend falls back to guest identification via fingerprint (SHA-256 hash of IP + User-Agent).

**Guest flow:** Endpoints work without a token. Progress is persisted using `guest_fingerprint` and `X-Guest-Device-Id` / `X-Guest-Token` headers (from `/api/guest/identify`).

---

## State Machine Summary

### Level states

```
locked  ──(access granted)──►  unlocked  ──(start quiz)──►  in_progress  ──(all quizzes complete)──►  completed
                                                                                                              │
                                                                                                   (repeat level) │
                                                                                                              ▼
                                                                                                          unlocked
```

### Quiz states

```
unlocked  ──(start)──►  in_progress  ──(all questions answered)──►  completed
                                                                        │
                                                               (retry)  │
                                                                        ▼
                                                                    unlocked
```
