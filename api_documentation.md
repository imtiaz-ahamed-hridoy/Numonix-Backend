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
        "next_stage_teaser": "Identify mixed and extended motion",
        "sort_order": 0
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
