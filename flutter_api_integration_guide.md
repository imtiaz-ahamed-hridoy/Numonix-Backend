# Flutter Frontend API Integration Guide

> Complete implementation guide for the Leemcwest Backend APIs.
> Base URL: `https://your-domain.com/api`

---

## Table of Contents

1. [API Response Format & Setup](#part-1-api-response-format--setup)
2. [Authentication (Guest → Registered → Subscribed)](#part-2-authentication)
3. [Learnings (Content Gating + Pagination)](#part-3-learnings)
4. [Ear Training](#part-4-ear-training)
5. [Quizzes](#part-5-quizzes)
6. [User Progress Dashboard](#part-6-user-progress-dashboard)
7. [Subscription (RevenueCat)](#part-7-subscription-revenuecat)
8. [Profile & Account](#part-8-profile--account)
9. [CMS Pages & Support](#part-9-cms-pages--support)
10. [Notifications & Settings](#part-10-notifications--settings)

---

## Part 1: API Response Format & Setup

### Standard Response Envelope

Every API response follows this structure:

```json
// SUCCESS (HTTP 200)
{
  "data": { ... },
  "message": "Success message",
  "status": 200
}

// ERROR (HTTP 4xx/5xx)
{
  "message": "Error message",
  "errors": { "field": ["Validation error"] },
  "status": 400
}
```

### Base API Service (Dart)

```dart
// lib/core/api/api_client.dart
import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

class ApiClient {
  static const String baseUrl = 'https://your-domain.com/api';
  
  final Dio _dio;
  final FlutterSecureStorage _storage;
  
  ApiClient()
      : _dio = Dio(BaseOptions(
          baseUrl: baseUrl,
          connectTimeout: const Duration(seconds: 15),
          receiveTimeout: const Duration(seconds: 15),
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
          },
        )),
        _storage = const FlutterSecureStorage() {
    _dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) async {
        final token = await _storage.read(key: 'auth_token');
        if (token != null) {
          options.headers['Authorization'] = 'Bearer $token';
        }
        handler.next(options);
      },
      onError: (error, handler) {
        if (error.response?.statusCode == 401) {
          // Token expired → redirect to login
          _handleTokenExpired();
        }
        handler.next(error);
      },
    ));
  }

  /// Save auth token after login/register
  Future<void> saveToken(String token) async {
    await _storage.write(key: 'auth_token', value: token);
  }

  /// Clear token on logout
  Future<void> clearToken() async {
    await _storage.delete(key: 'auth_token');
  }

  /// Check if user is authenticated (has token)
  Future<bool> isAuthenticated() async {
    final token = await _storage.read(key: 'auth_token');
    return token != null && token.isNotEmpty;
  }

  /// GET request
  Future<ApiResponse> get(String path, {Map<String, dynamic>? params}) async {
    try {
      final response = await _dio.get(path, queryParameters: params);
      return ApiResponse.success(response.data);
    } on DioException catch (e) {
      return ApiResponse.error(e);
    }
  }

  /// POST request
  Future<ApiResponse> post(String path, {dynamic data}) async {
    try {
      final response = await _dio.post(path, data: data);
      return ApiResponse.success(response.data);
    } on DioException catch (e) {
      return ApiResponse.error(e);
    }
  }

  /// DELETE request
  Future<ApiResponse> delete(String path) async {
    try {
      final response = await _dio.delete(path);
      return ApiResponse.success(response.data);
    } on DioException catch (e) {
      return ApiResponse.error(e);
    }
  }

  void _handleTokenExpired() {
    // Navigate to login, clear stored token
    clearToken();
  }
}
```

### API Response Model

```dart
// lib/core/api/api_response.dart
import 'package:dio/dio.dart';

class ApiResponse {
  final bool isSuccess;
  final int statusCode;
  final String message;
  final dynamic data;
  final Map<String, dynamic>? errors;

  ApiResponse._({
    required this.isSuccess,
    required this.statusCode,
    required this.message,
    this.data,
    this.errors,
  });

  factory ApiResponse.success(Map<String, dynamic> json) {
    return ApiResponse._(
      isSuccess: true,
      statusCode: json['status'] ?? 200,
      message: json['message'] ?? '',
      data: json['data'],
    );
  }

  factory ApiResponse.error(DioException e) {
    final responseData = e.response?.data;
    return ApiResponse._(
      isSuccess: false,
      statusCode: e.response?.statusCode ?? 500,
      message: responseData?['message'] ?? 'Something went wrong',
      errors: responseData?['errors'] != null
          ? Map<String, dynamic>.from(responseData['errors'])
          : null,
    );
  }
}
```

### User Tier Enum

```dart
// lib/core/models/user_tier.dart
enum UserTier { guest, free, tier1, tier2 }

extension UserTierX on UserTier {
  static UserTier fromString(String? tier) {
    switch (tier) {
      case 'tier_1': return UserTier.tier1;
      case 'tier_2': return UserTier.tier2;
      case 'free': return UserTier.free;
      default: return UserTier.guest;
    }
  }
  
  bool get isSubscribed => this == UserTier.tier1 || this == UserTier.tier2;
  bool get isGuest => this == UserTier.guest;
  bool get isFree => this == UserTier.free;
}
```

---

## Part 2: Authentication

### User Lifecycle: Guest → Free → Subscribed

```
┌─────────┐    Register    ┌──────────┐    Subscribe    ┌────────────┐
│  GUEST  │ ─────────────> │   FREE   │ ─────────────> │ SUBSCRIBED │
│ (no token)               │ (token)  │   (RevenueCat) │ (tier_1/2) │
└─────────┘                └──────────┘                └────────────┘
     │                           │                           │
     │  Can browse content       │  Same limits as guest     │  Full access
     │  Content gating applies   │  Progress saved to DB     │  No locks
     └───────────────────────────┴───────────────────────────┘
```

### 2.1 Register

```
POST /api/register
```

**Request:**
```json
{
  "first_name": "John",
  "last_name": "Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

**Response (200):**
```json
{
  "data": {
    "user": { "id": 1, "email": "john@example.com", ... },
    "token": "1|abc123...",
    "message": "Registration successful. Please verify your email."
  },
  "message": "Registration successful.",
  "status": 200
}
```

### 2.2 Email Verification

```
POST /api/email/verify
```

```json
{ "email": "john@example.com", "otp": "123456" }
```

```
POST /api/email/verify/resend   (rate limited: 2 per minute)
```

```json
{ "email": "john@example.com" }
```

### 2.3 Login

```
POST /api/login
```

**Request:**
```json
{ "email": "john@example.com", "password": "password123" }
```

**Response (200):**
```json
{
  "data": {
    "user": {
      "id": 1,
      "first_name": "John",
      "last_name": "Doe",
      "email": "john@example.com",
      "role": "User",
      "subscription_tier": "free",
      "is_subscribed": false,
      "plan_name": null
    },
    "token": "2|xyz789..."
  },
  "message": "Login successful.",
  "status": 200
}
```

### 2.4 Social Login (Google/Apple)

```
POST /api/social/login   (rate limited: 10 per minute)
```

```json
{
  "provider": "google",           // "google" or "apple"
  "token": "google_id_token_...",
  "first_name": "John",          // optional for Apple
  "last_name": "Doe"             // optional for Apple
}
```

### 2.5 Password Reset Flow

```
POST /api/password/forgot           → { "email": "..." }
POST /api/password/forgot/verify    → { "email": "...", "otp": "123456" }
POST /api/password/reset            → { "email": "...", "otp": "...", "password": "...", "password_confirmation": "..." }
```

### 2.6 Logout

```
POST /api/logout        → Revokes current token
POST /api/logout/all    → Revokes ALL tokens (all devices)
```

### Auth Service (Dart)

```dart
// lib/features/auth/data/auth_service.dart
class AuthService {
  final ApiClient _api;
  
  AuthService(this._api);

  Future<ApiResponse> register({
    required String firstName,
    required String lastName,
    required String email,
    required String password,
  }) async {
    final res = await _api.post('/register', data: {
      'first_name': firstName,
      'last_name': lastName,
      'email': email,
      'password': password,
      'password_confirmation': password,
    });
    if (res.isSuccess && res.data?['token'] != null) {
      await _api.saveToken(res.data['token']);
    }
    return res;
  }

  Future<ApiResponse> login(String email, String password) async {
    final res = await _api.post('/login', data: {
      'email': email,
      'password': password,
    });
    if (res.isSuccess && res.data?['token'] != null) {
      await _api.saveToken(res.data['token']);
    }
    return res;
  }

  Future<ApiResponse> socialLogin(String provider, String token) async {
    return _api.post('/social/login', data: {
      'provider': provider,
      'token': token,
    });
  }

  Future<void> logout() async {
    await _api.post('/logout');
    await _api.clearToken();
  }
}
```

---

## Part 3: Learnings (Content Gating + Pagination)

### Content Gating Logic

Every learning item includes gating flags. Your Flutter UI should check these:

```dart
// How to handle content gating in Flutter
if (learning.isHidden) {
  // Don't show this item at all (category hidden for free users)
} else if (learning.isLocked) {
  switch (learning.lockReason) {
    case 'subscription_required':
      // Show lock icon + "Subscribe to unlock"
      showSubscriptionPaywall();
      break;
    case 'upcoming':
      // Show "Coming Soon" badge
      break;
    case 'category_hidden':
      // Entire category is hidden
      break;
  }
} else {
  // Content is accessible — navigate to detail
  navigateToLearning(learning.id);
}
```

### 3.1 List All Learnings

```
GET /api/learnings
GET /api/learnings?category=lesson
```

> Works for **guests** (no token) and **authenticated** users.

**Response:**
```json
{
  "data": {
    "categories": {
      "lesson": { "label": "Lessons", "subtitle": "...", "accent_color": "#2457E6" },
      "core_theory": { "label": "Core Theory", "subtitle": "...", "accent_color": "#0877B8" },
      "case_study": { "label": "Case Study Analysis", "subtitle": "...", "accent_color": "#8B5CF6" },
      "fnh_architecture": { "label": "FNH Architecture", "subtitle": "...", "accent_color": "#F59E0B" },
      "advanced_insight": { "label": "Advanced Insights", "subtitle": "...", "accent_color": "#C40E46" }
    },
    "learnings": [
      {
        "id": 1,
        "category": "lesson",
        "category_label": "Lessons",
        "title": "Introduction to FNH",
        "subtitle": "Getting started",
        "slug": "intro-fnh",
        "summary": "Overview of the system...",
        "read_time": "8 min",
        "thumbnail_image_url": "https://...",
        "status": "active",
        "is_premium": false,
        "is_locked": false,          // ← GATING FLAG
        "lock_reason": null,         // ← "subscription_required" | "upcoming" | null
        "is_guest_accessible": true, // ← Admin override
        "is_completed": false,       // ← Only for authenticated users
        "completed_at": null,
        "sort_order": 1,
        "accent_color": "#2457E6"
      }
    ]
  }
}
```

### 3.2 List by Category

```
GET /api/learnings/lessons
GET /api/learnings/core-theory
GET /api/learnings/advanced-insights
GET /api/learnings/case-studies
GET /api/learnings/fnh-architecture
```

**Response (when category is hidden for free/guest users):**
```json
{
  "data": {
    "category_info": { "label": "Advanced Insights", ... },
    "is_hidden": true,
    "learnings": [],
    "message": "Subscribe to unlock this category."
  }
}
```

### 3.3 Show Learning Detail (with Page Pagination)

```
GET /api/learnings/show/{id}                    ← All pages (backward compat)
GET /api/learnings/show/{id}?page=1&per_page=1  ← Page-by-page loading
```

> **Pagination (NEW)**: Use `?page=1&per_page=1` to load pages one at a time for faster initial load. The `tabs` array always returns ALL page tabs for navigation.

**Response (paginated, page=1):**
```json
{
  "data": {
    "learning": {
      "id": 1,
      "title": "Introduction to FNH",
      "pages_count": 8,
      "tabs": [
        { "id": 10, "title": "Overview" },
        { "id": 11, "title": "Foundations" },
        { "id": 12, "title": "Practice" }
      ],
      "pages": [
        {
          "id": 10,
          "page_number": 1,
          "title": "Overview",
          "elements": [
            {
              "id": 100,
              "type": "heading",
              "data": { "text": "Welcome to FNH" },
              "file_url": null,
              "sort_order": 1
            },
            {
              "id": 101,
              "type": "paragraph",
              "data": { "text": "This lesson covers..." },
              "file_url": null,
              "sort_order": 2
            },
            {
              "id": 102,
              "type": "audio",
              "data": { "caption": "Listen to this example" },
              "file_url": "https://.../audio.mp3",
              "sort_order": 3
            }
          ],
          "tabs": null,
          "has_tabs": false
        }
      ],
      "pagination": {
        "current_page": 1,
        "per_page": 1,
        "total_pages": 8,
        "has_more": true
      },
      "is_locked": false,
      "lock_reason": null,
      "is_completed": false
    },
    "quiz": {
      "id": 5,
      "status": "published",
      "questions_count": 10
    }
  }
}
```

**Element types your Flutter UI should render:**
- `heading` — Title text
- `paragraph` — Body text (may contain HTML)
- `audio` — Audio player (`file_url` has the MP3)
- `image` — Image (`file_url` has the image URL)
- `video` — Video player (`file_url`)
- `notation` — Music notation image
- `divider` — Visual separator
- `tabs` — Tab group (check `has_tabs`)
- `quote` — Blockquote
- `callout` — Callout/tip box

### 3.4 Learning Summary

```
GET /api/learnings/summary/{id}
```

**Response:**
```json
{
  "data": {
    "learning_id": 1,
    "title": "Lesson Summary",
    "learning_title": "Introduction to FNH",
    "section_label": "KEY TAKEAWAYS",
    "key_takeaways": [
      { "number": 1, "text": "FNH provides a numeric framework..." },
      { "number": 2, "text": "Roman numerals represent..." }
    ],
    "summary": "Full summary text..."
  }
}
```

### 3.5 Next/Previous Learnings (Auth Required)

```
POST /api/learnings/next      → { "learning_id": 1 }
POST /api/learnings/previous  → { "learning_id": 1 }
```

**Response:**
```json
{
  "data": {
    "next_learning_1": { /* learning list payload */ },
    "next_learning_2": { /* learning list payload */ }
  }
}
```

### 3.6 Mark Learning Complete (Auth Required)

```
POST /api/learnings/completed → { "learning_id": 1 }
```

### Learning Model & Service (Dart)

```dart
// lib/features/learning/data/learning_model.dart
class LearningItem {
  final int id;
  final String category;
  final String title;
  final String? subtitle;
  final String? thumbnailImageUrl;
  final String status;
  final bool isLocked;
  final String? lockReason;
  final bool isGuestAccessible;
  final bool isCompleted;
  final String accentColor;
  final int sortOrder;

  LearningItem.fromJson(Map<String, dynamic> json)
      : id = json['id'],
        category = json['category'],
        title = json['title'],
        subtitle = json['subtitle'],
        thumbnailImageUrl = json['thumbnail_image_url'],
        status = json['status'],
        isLocked = json['is_locked'] ?? false,
        lockReason = json['lock_reason'],
        isGuestAccessible = json['is_guest_accessible'] ?? false,
        isCompleted = json['is_completed'] ?? false,
        accentColor = json['accent_color'] ?? '#0B4F86',
        sortOrder = json['sort_order'] ?? 0;
        
  bool get isComingSoon => lockReason == 'upcoming';
  bool get needsSubscription => lockReason == 'subscription_required';
}

// lib/features/learning/data/learning_service.dart
class LearningService {
  final ApiClient _api;
  
  LearningService(this._api);

  /// Fetch all learnings (works for guests too)
  Future<ApiResponse> getAll({String? category}) async {
    return _api.get('/learnings', params: {
      if (category != null) 'category': category,
    });
  }

  /// Fetch by category
  Future<ApiResponse> getLessons() => _api.get('/learnings/lessons');
  Future<ApiResponse> getCoreTheory() => _api.get('/learnings/core-theory');
  Future<ApiResponse> getCaseStudies() => _api.get('/learnings/case-studies');

  /// Fetch learning detail with pagination
  Future<ApiResponse> show(int id, {int? page, int? perPage}) async {
    return _api.get('/learnings/show/$id', params: {
      if (page != null) 'page': page,
      if (perPage != null) 'per_page': perPage,
    });
  }

  /// Fetch summary
  Future<ApiResponse> summary(int id) => _api.get('/learnings/summary/$id');

  /// Mark complete (requires auth)
  Future<ApiResponse> complete(int id) {
    return _api.post('/learnings/completed', data: {'learning_id': id});
  }

  /// Get next learnings (requires auth)
  Future<ApiResponse> next(int id) {
    return _api.post('/learnings/next', data: {'learning_id': id});
  }
}
```

---

## Part 4: Ear Training

### 4.1 List All Levels

```
GET /api/ear-training/levels
```

> Works for **guests** and **authenticated** users.

**Response:**
```json
{
  "data": {
    "overall_progress": { "completed": 15, "total": 60 },
    "levels": [
      {
        "id": 1,
        "level": "beginner",
        "short_description": "T, S, D recognition",
        "description": "Learn to identify tonic...",
        "is_premium": false,
        "is_locked": false,           // ← GATING FLAG
        "lock_reason": null,
        "is_guest_accessible": true,
        "hide_sublisting": false,     // ← If true, don't show quizzes list
        "accuracy": 85,
        "exercises_completed": 10,
        "total_exercises": 20,
        "state": "continue"           // "not started" | "continue" | "completed" | "locked"
      },
      {
        "id": 2,
        "level": "intermediate",
        "is_locked": true,
        "lock_reason": "subscription_required",
        "hide_sublisting": true,       // ← Hide quiz listing for locked levels
        "state": "locked"
      }
    ]
  }
}
```

### 4.2 Quizzes by Level

```
GET /api/ear-training/levels/quizzes/{levelId}
```

> Returns **403** if level is locked.

**Response (200):**
```json
{
  "success": true,
  "level_progress": {
    "completed": 2,
    "total": 5,
    "progress_text": "2/5 completed"
  },
  "quizzes": [
    {
      "id": 10,
      "title": "Tonic Recognition",
      "description": "Identify the tonic in...",
      "order": 1,
      "is_premium": false,
      "is_locked": false,
      "lock_reason": null,
      "total_questions": 8,
      "state": "completed",      // "not started" | "in progress" | "completed" | "locked"
      "score": 87
    }
  ]
}
```

**Response (403 — locked):**
```json
{
  "message": "This level requires a subscription to access.",
  "errors": { "lock_reason": "subscription_required" },
  "status": 403
}
```

### 4.3 Questions by Quiz (Guest OK)

```
GET /api/ear-training/quizzes/questions/{quizId}
```

**Response:**
```json
{
  "data": [
    {
      "id": 100,
      "ear_training_quiz_id": 10,
      "question_text": "What function does this chord serve?",
      "audio_url": "https://.../chord_example.mp3",
      "options": ["Tonic", "Subdominant", "Dominant"],
      "correct_answer": "Tonic"
    }
  ]
}
```

> [!IMPORTANT]
> `correct_answer` is included for stateless guest play. For authenticated progress tracking, use the `next-question` endpoint instead.

### 4.4 Check Answer (Stateless, Guest OK)

```
POST /api/ear-training/check-answer
```

```json
{ "question_id": 100, "answer": "Tonic" }
```

**Response:**
```json
{
  "status": "success",
  "message": "Your answer is correct.",
  "is_correct": true
}
```

### 4.5 Next Question (Auth Required — Saves Progress)

```
POST /api/ear-training/next-question
```

```json
{
  "quiz_id": 10,
  "question_id": 100,
  "answer": "Tonic"          // null = skip
}
```

**Response (quiz not complete):**
```json
{
  "data": {
    "quiz_completed": false,
    "next_question": {
      "id": 101,
      "question_text": "...",
      "audio_url": "...",
      "options": ["T", "S", "D"]
    },
    "current_score": 50,
    "is_answer_correct": true
  }
}
```

**Response (quiz completed):**
```json
{
  "data": {
    "quiz_completed": true,
    "score": 87,
    "correct_answers": 7,
    "total_questions": 8,
    "hints_used": 2,
    "next_quiz_id": 11
  }
}
```

### 4.6 Previous Question (Auth Required)

```
POST /api/ear-training/previous-question
```

```json
{ "quiz_id": 10, "question_id": 101 }
```

### 4.7 Tonic Root Hint (Auth Required)

```
GET /api/ear-training/tonic-root-hint/{questionId}
```

### 4.8 Level Complete (Auth Required)

```
GET /api/ear-training/level-complete/{levelId}
```

**Response:**
```json
{
  "data": {
    "title": "Level complete",
    "level": { "id": 1, "name": "Beginner", "label": "Beginner Level" },
    "description": ["You have worked through every exercise...", "Come back and run these again..."],
    "stats": [
      { "key": "accuracy", "value": "85%", "label": "ACCURACY" },
      { "key": "correct", "value": "17/20", "label": "CORRECT" },
      { "key": "hints", "value": "3", "label": "HINTS" }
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
        "is_available": true,
        "next_level_id": 2
      }
    ],
    "motivational_quote": {
      "text": "Accuracy measures answers. Awareness measures growth."
    }
  }
}
```

### Ear Training Service (Dart)

```dart
// lib/features/ear_training/data/ear_training_service.dart
class EarTrainingService {
  final ApiClient _api;
  
  EarTrainingService(this._api);

  Future<ApiResponse> getLevels() => _api.get('/ear-training/levels');
  
  Future<ApiResponse> getQuizzes(int levelId) {
    return _api.get('/ear-training/levels/quizzes/$levelId');
  }
  
  Future<ApiResponse> getQuestions(int quizId) {
    return _api.get('/ear-training/quizzes/questions/$quizId');
  }
  
  /// For guest users (stateless)
  Future<ApiResponse> checkAnswer(int questionId, String answer) {
    return _api.post('/ear-training/check-answer', data: {
      'question_id': questionId,
      'answer': answer,
    });
  }
  
  /// For authenticated users (saves progress)
  Future<ApiResponse> nextQuestion(int quizId, int questionId, String? answer) {
    return _api.post('/ear-training/next-question', data: {
      'quiz_id': quizId,
      'question_id': questionId,
      'answer': answer,
    });
  }

  Future<ApiResponse> previousQuestion(int quizId, int questionId) {
    return _api.post('/ear-training/previous-question', data: {
      'quiz_id': quizId,
      'question_id': questionId,
    });
  }

  Future<ApiResponse> getHint(int questionId) {
    return _api.get('/ear-training/tonic-root-hint/$questionId');
  }

  Future<ApiResponse> getLevelComplete(int levelId) {
    return _api.get('/ear-training/level-complete/$levelId');
  }
}
```

---

## Part 5: Quizzes (Learning Quizzes)

### 5.1 Get Quiz for a Learning (Guest OK)

```
GET /api/quiz/by-learning/{learningId}
```

### 5.2 Check Answer (Guest OK)

```
POST /api/quiz/check-answer
```

```json
{ "question_id": 50, "answer": "option_b" }
```

### 5.3 Get Questions (Auth Required)

```
GET /api/quiz/questions?quiz_id=5
```

### 5.4 Submit Quiz (Auth Required)

```
POST /api/quiz/submit/{learningId}
```

```json
{
  "answers": [
    { "question_id": 50, "answer": "option_b" },
    { "question_id": 51, "answer": "option_a" }
  ]
}
```

### 5.5 Review/Retry (Auth Required)

```
GET  /api/quiz/review/{attemptId}
GET  /api/quiz/review-by-learning/{learningId}
POST /api/quiz/retry/{learningId}
GET  /api/quiz/attempt-details/{id}
```

---

## Part 6: User Progress Dashboard

```
GET /api/user/progress    (Auth Required)
```

**Response:**
```json
{
  "data": {
    "summary": {
      "total_percentage": 42,
      "learnings": {
        "completed": 8,
        "total": 20,
        "fraction": "8/20",
        "percentage": 40
      },
      "ear_training": {
        "completed": 15,
        "total": 30,
        "fraction": "15/30",
        "percentage": 50
      }
    },
    "learnings": {
      "title": "Learnings",
      "icon": "book",
      "subtitle": "8 of 20 learnings completed",
      "categories": [
        {
          "key": "lesson",
          "title": "Lessons",
          "icon": "book",
          "subtitle": "3 of 5 completed",
          "completed": 3,
          "total": 5,
          "items": [
            {
              "id": 1,
              "title": "Introduction to FNH",
              "subtitle": "Lessons 1 -- Complete",
              "progress_percentage": 100,
              "state": "completed",         // "completed" | "in_progress" | "not_started"
              "is_premium": false,
              "is_locked": false,
              "lock_reason": null,
              "is_guest_accessible": true
            }
          ]
        }
      ]
    },
    "ear_training": {
      "title": "Ear Training",
      "icon": "headphones",
      "subtitle": "Beginner level in progress",
      "items": [
        {
          "id": 1,
          "title": "Beginner",
          "subtitle": "10 / 20 exercises",
          "progress_percentage": 50,
          "state": "in_progress",
          "is_locked": false,
          "lock_reason": null
        }
      ]
    }
  }
}
```

### Progress Widget (Dart)

```dart
// Use the summary for the circular progress indicator
Widget buildProgressSummary(Map<String, dynamic> summary) {
  return Column(children: [
    CircularProgressIndicator(value: summary['total_percentage'] / 100),
    Text('${summary['total_percentage']}% Complete'),
    Row(children: [
      _stat('Learnings', summary['learnings']['fraction']),
      _stat('Ear Training', summary['ear_training']['fraction']),
    ]),
  ]);
}
```

---

## Part 7: Subscription (RevenueCat)

### Flutter Flow

```
1. User taps "Subscribe" → RevenueCat SDK shows paywall
2. User purchases → RevenueCat SDK returns customerInfo
3. Flutter sends rc_customer_id to backend → POST /api/subscription/verify
4. Backend verifies with RevenueCat API → Updates user tier
5. Flutter refreshes subscription status → GET /api/subscription/status
```

### 7.1 Get Status (Auth Required)

```
GET /api/subscription/status
```

**Response:**
```json
{
  "data": {
    "subscription_tier": "tier_1",     // "free" | "tier_1" | "tier_2"
    "is_subscribed": true,
    "plan_name": "Tier 1",
    "next_billing_date": "2026-07-17T00:00:00+00:00",
    "rc_customer_id": "$RCAnonymousID:...",
    "rc_entitlement": "tier_1_access"
  }
}
```

### 7.2 Verify Purchase (Auth Required)

```
POST /api/subscription/verify
```

```json
{ "rc_customer_id": "$RCAnonymousID:abc123" }
```

### Subscription Service (Dart)

```dart
class SubscriptionService {
  final ApiClient _api;
  
  SubscriptionService(this._api);

  Future<ApiResponse> getStatus() => _api.get('/subscription/status');

  /// Call after RevenueCat purchase succeeds
  Future<ApiResponse> verify(String rcCustomerId) {
    return _api.post('/subscription/verify', data: {
      'rc_customer_id': rcCustomerId,
    });
  }
}
```

---

## Part 8: Profile & Account

### 8.1 Get Profile (Auth Required)

```
GET /api/profile
```

### 8.2 Update Profile

```
POST /api/profile/details
```

```json
{
  "first_name": "John",
  "last_name": "Doe"
}
```

### 8.3 Change Password

```
POST /api/profile/change-password
```

```json
{
  "current_password": "old_pass",
  "password": "new_pass",
  "password_confirmation": "new_pass"
}
```

### 8.4 Delete Account

```
POST /api/profile/delete-account
```

```json
{ "password": "current_password" }
```

### 8.5 Download My Data (GDPR)

```
POST /api/profile/download-my-data
```

### 8.6 Manage Account

```
GET /api/profile/manage-account
```

---

## Part 9: CMS Pages & Support

### 9.1 CMS Pages (All Public, No Auth)

```
GET /api/cms/user-guide
GET /api/cms/terms-conditions
GET /api/cms/privacy-policy
GET /api/cms/glossary
GET /api/cms/complete-glossary
GET /api/cms/about-numonix
```

### 9.2 FAQs (Public)

```
GET /api/faq
```

### 9.3 Reviews (Public Read, Auth Write)

```
GET    /api/reviews                   ← Public
POST   /api/reviews-store             ← Auth required
POST   /api/reviews-update/{id}       ← Auth required
DELETE /api/reviews-delete/{id}       ← Auth required
```

### 9.4 Support (Public)

```
POST /api/support/contact
```

```json
{ "name": "John", "email": "john@test.com", "subject": "Help", "message": "..." }
```

```
POST /api/support/bug-report
```

```json
{ "title": "Bug title", "description": "Steps to reproduce...", "email": "john@test.com" }
```

```
POST /api/support/feature-suggestion
```

```json
{ "title": "Feature title", "description": "I want...", "email": "john@test.com" }
```

---

## Part 10: Notifications & Settings

### 10.1 Notifications (Auth Required)

```
GET  /api/notifications
POST /api/notifications/read/{id}
POST /api/notifications/read-all
```

### 10.2 Notification Settings

```
GET  /api/notification-settings-show
POST /api/notification-settings-update
```

```json
{
  "email_notifications": true,
  "push_notifications": true,
  "app_notification_preferences": {
    "new_content": true,
    "promotions": false
  }
}
```

### 10.3 Cookie Settings

```
GET  /api/cookie-settings-show
POST /api/cookie-settings-update
```

### 10.4 User Preferences

```
GET  /api/preferences
POST /api/preferences
```

### 10.5 Firebase Push Token

```
POST /api/firebase-token/add     → { "token": "fcm_token_..." }
POST /api/firebase-token/delete  → { "token": "fcm_token_..." }
```

### 10.6 System Settings (Public)

```
GET /api/system-setting
```

---

## Guest User Implementation Guide

### How Guest Access Works End-to-End

```
┌─────────────────────────────────────────────────────────────────┐
│                    GUEST USER FLOW                               │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  1. App opens → No token stored                                  │
│  2. Call APIs without Authorization header                       │
│  3. APIs return data WITH gating flags                           │
│  4. Flutter checks is_locked / lock_reason / is_hidden           │
│  5. Locked content → Show paywall or register prompt             │
│  6. User registers → Token received → Same APIs, unlocked data   │
│  7. User subscribes → RevenueCat → Full access                   │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

### What Guests CAN Do (No Token)

| Feature | Endpoint | Behavior |
|:---|:---|:---|
| Browse learnings | `GET /learnings` | ✅ With gating flags |
| View learning detail | `GET /learnings/show/{id}` | ✅ If unlocked, 403 if locked |
| View learning summary | `GET /learnings/summary/{id}` | ✅ If unlocked |
| Browse ear training | `GET /ear-training/levels` | ✅ With gating flags |
| View quiz questions | `GET /ear-training/quizzes/questions/{id}` | ✅ Stateless |
| Check answers | `POST /ear-training/check-answer` | ✅ Stateless |
| View FAQs | `GET /faq` | ✅ Full access |
| View reviews | `GET /reviews` | ✅ Full access |
| CMS pages | `GET /cms/*` | ✅ Full access |
| Submit support | `POST /support/*` | ✅ No auth needed |

### What Guests CANNOT Do (Need Token)

| Feature | Endpoint | Action |
|:---|:---|:---|
| Save progress | `POST /learnings/completed` | Show register prompt |
| Track ear training | `POST /ear-training/next-question` | Show register prompt |
| View progress | `GET /user/progress` | Show register prompt |
| Submit quiz | `POST /quiz/submit/{id}` | Show register prompt |
| Manage profile | `GET /profile` | Show login screen |
| Subscription | `GET /subscription/status` | Show register prompt |

### Content Gating Limits (Admin Configurable)

These are the **default** free-tier limits. Admin can change them from the dashboard:

| Category | Free Limit | Hidden? |
|:---|:---:|:---:|
| Lessons | 5 items | No |
| Core Theory | 4 items | No |
| Case Studies | 2 items | No |
| FNH Architecture | 1 item | No |
| Advanced Insights | 0 items | **Yes** (hidden entirely) |
| Ear Training (Beginner) | 2 levels | No |
| Ear Training (Intermediate+) | 0 | **Locked + sublisting hidden** |

### Guest User State Manager (Dart)

```dart
// lib/core/state/user_state.dart
import 'package:flutter_riverpod/flutter_riverpod.dart';

enum AuthState { guest, authenticated }

class UserState {
  final AuthState authState;
  final UserTier tier;
  final String? token;
  final Map<String, dynamic>? user;

  const UserState({
    this.authState = AuthState.guest,
    this.tier = UserTier.guest,
    this.token,
    this.user,
  });

  bool get isGuest => authState == AuthState.guest;
  bool get isAuthenticated => authState == AuthState.authenticated;
  bool get isSubscribed => tier.isSubscribed;
  
  /// Check if user can access a content item
  bool canAccess(Map<String, dynamic> item) {
    if (item['is_locked'] == true) return false;
    if (item['is_hidden'] == true) return false;
    return true;
  }

  /// Get the appropriate action when content is locked
  ContentAction getLockedAction(String? lockReason) {
    switch (lockReason) {
      case 'subscription_required':
        return isGuest 
            ? ContentAction.showRegisterPrompt 
            : ContentAction.showPaywall;
      case 'upcoming':
        return ContentAction.showComingSoon;
      case 'category_hidden':
        return ContentAction.hideItem;
      default:
        return ContentAction.showPaywall;
    }
  }
}

enum ContentAction {
  showRegisterPrompt,
  showPaywall,
  showComingSoon,
  hideItem,
}

// Provider
final userStateProvider = StateNotifierProvider<UserStateNotifier, UserState>(
  (ref) => UserStateNotifier(),
);

class UserStateNotifier extends StateNotifier<UserState> {
  UserStateNotifier() : super(const UserState());

  void setAuthenticated(String token, Map<String, dynamic> user) {
    state = UserState(
      authState: AuthState.authenticated,
      tier: UserTierX.fromString(user['subscription_tier']),
      token: token,
      user: user,
    );
  }

  void setGuest() {
    state = const UserState();
  }

  void updateTier(UserTier tier) {
    state = UserState(
      authState: state.authState,
      tier: tier,
      token: state.token,
      user: state.user,
    );
  }
}
```

### Lock Icon Widget

```dart
// lib/shared/widgets/content_lock.dart
Widget buildLockOverlay(Map<String, dynamic> item, UserState userState) {
  if (item['is_locked'] != true) return const SizedBox.shrink();
  
  final action = userState.getLockedAction(item['lock_reason']);
  
  return GestureDetector(
    onTap: () {
      switch (action) {
        case ContentAction.showRegisterPrompt:
          showRegisterBottomSheet();
          break;
        case ContentAction.showPaywall:
          showSubscriptionPaywall();
          break;
        case ContentAction.showComingSoon:
          showSnackBar('Coming Soon!');
          break;
        case ContentAction.hideItem:
          break;
      }
    },
    child: Container(
      decoration: BoxDecoration(
        color: Colors.black.withOpacity(0.6),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Icon(Icons.lock, color: Colors.white, size: 32),
          const SizedBox(height: 8),
          Text(
            item['lock_reason'] == 'upcoming' 
                ? 'Coming Soon' 
                : 'Subscribe to Unlock',
            style: const TextStyle(color: Colors.white),
          ),
        ],
      ),
    ),
  );
}
```

---

## Quick Reference: All API Endpoints

### Public (No Auth)
| Method | Endpoint | Description |
|:---|:---|:---|
| GET | `/system-setting` | App config |
| GET | `/faq` | FAQ list |
| GET | `/reviews` | Reviews list |
| GET | `/learnings` | All learnings with gating |
| GET | `/learnings/lessons` | Lessons category |
| GET | `/learnings/core-theory` | Core theory category |
| GET | `/learnings/advanced-insights` | Advanced insights |
| GET | `/learnings/case-studies` | Case studies |
| GET | `/learnings/fnh-architecture` | FNH architecture |
| GET | `/learnings/show/{id}` | Learning detail (paginated) |
| GET | `/learnings/summary/{id}` | Learning summary |
| GET | `/ear-training/levels` | Ear training levels |
| GET | `/ear-training/levels/quizzes/{id}` | Quizzes by level |
| GET | `/ear-training/quizzes/questions/{id}` | Questions by quiz |
| POST | `/ear-training/check-answer` | Stateless answer check |
| GET | `/quiz/by-learning/{id}` | Quiz for learning |
| POST | `/quiz/check-answer` | Stateless quiz check |
| GET | `/cms/user-guide` | User guide |
| GET | `/cms/terms-conditions` | Terms |
| GET | `/cms/privacy-policy` | Privacy policy |
| GET | `/cms/glossary` | Glossary |
| GET | `/cms/complete-glossary` | Complete glossary |
| GET | `/cms/about-numonix` | About page |
| POST | `/support/contact` | Contact form |
| POST | `/support/bug-report` | Bug report |
| POST | `/support/feature-suggestion` | Feature suggestion |

### Auth: Guest Only
| Method | Endpoint | Description |
|:---|:---|:---|
| POST | `/login` | Login |
| POST | `/register` | Register |
| POST | `/email/verify` | Verify email OTP |
| POST | `/email/verify/resend` | Resend OTP |
| POST | `/password/forgot` | Forgot password |
| POST | `/password/forgot/verify` | Verify reset OTP |
| POST | `/password/reset` | Reset password |
| POST | `/social/login` | Google/Apple login |

### Auth: Authenticated Only
| Method | Endpoint | Description |
|:---|:---|:---|
| GET | `/profile` | Get profile |
| POST | `/profile/details` | Update profile |
| POST | `/profile/change-password` | Change password |
| POST | `/profile/delete-account` | Delete account |
| POST | `/profile/download-my-data` | GDPR data export |
| POST | `/logout` | Logout |
| POST | `/logout/all` | Logout all devices |
| POST | `/learnings/completed` | Mark learning done |
| POST | `/learnings/next` | Get next learnings |
| POST | `/learnings/previous` | Get previous learnings |
| POST | `/ear-training/next-question` | Next question (progress) |
| POST | `/ear-training/previous-question` | Previous question |
| GET | `/ear-training/tonic-root-hint/{id}` | Get hint |
| GET | `/ear-training/level-complete/{id}` | Level complete screen |
| GET | `/user/progress` | Full progress dashboard |
| GET | `/subscription/status` | Subscription status |
| POST | `/subscription/verify` | Verify RevenueCat |
| GET | `/notifications` | List notifications |
| POST | `/notifications/read/{id}` | Mark read |
| POST | `/notifications/read-all` | Mark all read |
| GET | `/notification-settings-show` | Get settings |
| POST | `/notification-settings-update` | Update settings |
| GET | `/cookie-settings-show` | Get cookie prefs |
| POST | `/cookie-settings-update` | Update cookie prefs |
| GET | `/preferences` | Get preferences |
| POST | `/preferences` | Save preferences |
| POST | `/firebase-token/add` | Register FCM token |
| POST | `/firebase-token/delete` | Remove FCM token |
| GET | `/quiz/questions` | Quiz questions |
| POST | `/quiz/submit/{id}` | Submit quiz |
| GET | `/quiz/review/{id}` | Review attempt |
| POST | `/quiz/retry/{id}` | Retry quiz |
| POST | `/reviews-store` | Create review |
| POST | `/reviews-update/{id}` | Update review |
| DELETE | `/reviews-delete/{id}` | Delete review |
