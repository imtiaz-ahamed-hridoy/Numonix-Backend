# Admin CMS for Dynamic Learning Pages (Lessons, Core Theory, Advanced Insights)

Based on your feedback, we will refactor the system to use a unified `Learning` structure and provide a single-page Admin UI for building the entire content flow (including dynamic elements) at once.

## User Review Required

> [!WARNING]
> **Database Refactoring**
> As requested, we will remove the old `lessons` and `lesson_contents` logic and replace it with a new `learnings` structure. 
> To preserve the `quizzes` and user progress data, we will create a migration that:
> 1. Creates the new `learnings`, `learning_pages`, and `learning_page_elements` tables.
> 2. Updates the `lesson_id` column in `quizzes` and `lesson_user_progress` tables to `learning_id` and points it to the new `learnings` table.
> 3. Drops the old `lesson_contents` and `lessons` tables.
> 
> Please confirm if modifying the existing `quizzes` and progress tables to point to `learning_id` is correct.

## Proposed Changes

---

### Database Schema Updates

We will create a new migration to completely refactor the lesson structure into a "Learning" structure.

#### [NEW] `database/migrations/xxxx_refactor_lessons_to_learnings_table.php`
This migration will handle the complete database restructuring.

1. **Create `learnings` table**:
   - `id`
   - `category` (Enum: `lesson`, `core_theory`, `advanced_insight`)
   - `title` (e.g., "Chapter 8")
   - `subtitle` (e.g., "The Sharp Cycle")
   - `read_time` (String)
   - `summary` (Text)
   - `thumbnail_image_url` (String)
   - `is_published` (Boolean)
   - `status` (Enum)
   - `sort_order` (Integer)

2. **Create `learning_pages` table**:
   - `id`
   - `learning_id` (Foreign key to `learnings`)
   - `page_number` (Integer)
   - `title` (Optional page title)

3. **Create `learning_page_elements` table**:
   - `id`
   - `learning_page_id` (Foreign key to `learning_pages`)
   - `type` (Enum: `text`, `title`, `subtitle`, `bullet_list`, `table`, `audio`, `image`, `info_box`, `highlight_text`, `transparent_image`)
   - `data` (JSON column to store type-specific data like table headers/rows, bullet items, or text content)
   - `file_url` (String column for audio or image URLs)
   - `sort_order` (Integer)

4. **Update existing foreign keys**:
   - Rename `lesson_id` to `learning_id` in `quizzes` table and update the foreign key to reference `learnings`.
   - Rename `lesson_user_progress` table to `learning_user_progress`, rename `lesson_id` to `learning_id`, and update the foreign key.

5. **Drop old tables**:
   - Drop `lesson_contents`
   - Drop `lessons` (after migrating relationships)

---

### Backend Models

#### [DELETE] Old Lesson Models
- Delete `app/Models/Lesson.php`
- Delete `app/Models/LessonContent.php`
- Rename `LessonUserProgress` to `LearningUserProgress`.

#### [NEW] Learning Models
- **`Learning.php`**: Includes relationships to `LearningPage`, `Quiz`, and `LearningUserProgress`.
- **`LearningPage.php`**: Belongs to `Learning`, has many `LearningPageElement`.
- **`LearningPageElement.php`**: Belongs to `LearningPage`. Casts `data` to array/JSON.

---

### Admin Dashboard Controllers & Views

#### [DELETE] Old Lesson Controllers and Views
- Delete `app/Http/Controllers/Web/Backend/Lesson/LessonController.php`
- Delete `resources/views/backend/layouts/lesson/`

#### [NEW] `app/Http/Controllers/Web/Backend/LearningController.php`
- Handles the complete CRUD for Learnings.
- The `store` and `update` methods will accept a deeply nested array of pages and elements, handle file uploads for specific elements (audio, images), and save everything in one go.

#### [NEW] `resources/views/backend/layouts/learning/` (Single-Step Interface)
- **`index.blade.php`**: DataTables listing of all Learnings.
- **`create.blade.php` & `edit.blade.php`**: 
  - A comprehensive, single-page jQuery-powered interface.
  - Top section: Core details (Title, Subtitle, Category, Read Time, Thumbnail).
  - Bottom section: A dynamic builder where the admin can click "Add Page". 
  - Inside each Page, they can click "Add Element" and select the element type (Text, Table, Audio, etc.).
  - The UI will dynamically render the correct form inputs for the selected element type.
  - Everything is submitted in one single form POST request.

---

### API Endpoints

#### [DELETE] Old Lesson API
- Delete/Modify `app/Http/Controllers/API/Lesson/LessonController.php`

#### [NEW] `app/Http/Controllers/API/LearningController.php`
- **`GET /api/v1/learnings`**: Returns a list of learnings, filterable by `category` (lesson, core_theory, advanced_insight).
- **`GET /api/v1/learnings/{id}`**: Returns the full learning module, eager loading `pages.elements`.
- The JSON response will be perfectly structured for Flutter, maintaining the exact order of pages and their reusable elements.

Example API Response Structure:
```json
{
  "status": true,
  "message": "Learning fetched successfully.",
  "data": {
    "learning": {
      "id": 1,
      "category": "advanced_insight",
      "title": "Chapter 8",
      "subtitle": "The Sharp Cycle",
      "read_time": "15 min read",
      "pages": [
        {
          "page_number": 1,
          "elements": [
            { "type": "subtitle", "data": { "text": "Functions" } },
            { "type": "title", "data": { "text": "What are Functions?" } },
            { "type": "text", "data": { "text": "Functions are the gravitational roles..." } },
            { "type": "audio", "file_url": "https://...", "data": { "label": "Hear tonic function" } }
          ]
        }
      ]
    }
  }
}
```
