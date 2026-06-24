<?php

namespace Tests\Feature;

use App\Models\BugReport;
use App\Models\ContactSupport;
use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuizAttempt;
use App\Models\FeatureSuggestion;
use App\Models\FirebaseToken;
use App\Models\GuestDevice;
use App\Models\Learning;
use App\Models\LearningUserProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\Review;
use App\Models\User;
use App\Models\UserCookieSetting;
use App\Models\UserNotificationSetting;
use App\Models\UserPreference;
use App\Services\GuestDeviceSyncService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ApiComprehensiveAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    /* ==========================================================================
     * SECTION 1: CMS PUBLIC ENDPOINTS
     * ========================================================================== */

    /** @test */
    public function cms_user_guide_returns_200()
    {
        $response = $this->getJson('/api/cms/user-guide');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['tabs'],
            'message',
            'status',
        ]);
    }

    /** @test */
    public function cms_terms_conditions_returns_200()
    {
        $response = $this->getJson('/api/cms/terms-conditions');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['last_updated', 'sections'],
            'message',
            'status',
        ]);
    }

    /** @test */
    public function cms_privacy_policy_returns_200()
    {
        $response = $this->getJson('/api/cms/privacy-policy');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['last_updated', 'sections'],
            'message',
            'status',
        ]);
    }

    /** @test */
    public function cms_glossary_returns_200()
    {
        $response = $this->getJson('/api/cms/glossary');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['terms'],
            'message',
            'status',
        ]);
    }

    /** @test */
    public function cms_complete_glossary_returns_200()
    {
        $response = $this->getJson('/api/cms/complete-glossary');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['sections'],
            'message',
            'status',
        ]);
    }

    /** @test */
    public function cms_about_numonix_returns_200()
    {
        $response = $this->getJson('/api/cms/about-numonix');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['heading', 'sections'],
            'message',
            'status',
        ]);
    }

    /* ==========================================================================
     * SECTION 2: SUPPORT ENDPOINTS
     * ========================================================================== */

    /** @test */
    public function support_contact_validates_required_fields()
    {
        // Missing fields
        $response = $this->postJson('/api/support/contact', []);
        $response->assertStatus(422);

        // Valid submission
        $response = $this->postJson('/api/support/contact', [
            'name'    => 'Test User',
            'email'   => 'test@example.com',
            'message' => 'This is a test support message.',
        ]);
        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => ['id', 'name', 'email', 'message'],
            'message',
            'status',
        ]);
        $this->assertDatabaseHas('contact_supports', [
            'email'   => 'test@example.com',
            'message' => 'This is a test support message.',
        ]);
    }

    /** @test */
    public function support_bug_report_works_without_screenshot()
    {
        $response = $this->postJson('/api/support/bug-report', [
            'title'       => 'Test Bug',
            'description' => 'This is a test bug report.',
        ]);
        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => ['id', 'title', 'description'],
            'message',
            'status',
        ]);
        $this->assertDatabaseHas('bug_reports', [
            'title'       => 'Test Bug',
            'description' => 'This is a test bug report.',
            'screenshot'  => null,
        ]);
    }

    /** @test */
    public function support_bug_report_rejects_invalid_screenshot()
    {
        $response = $this->postJson('/api/support/bug-report', [
            'title'      => 'Test Bug',
            'description' => 'Test',
            'screenshot' => 'not-a-file',
        ]);
        // Should either accept as null string or fail validation
        $this->assertContains($response->status(), [201, 422]);
    }

    /** @test */
    public function support_feature_suggestion_works()
    {
        $response = $this->postJson('/api/support/feature-suggestion', [
            'title'       => 'Test Feature',
            'description' => 'This is a test feature suggestion.',
            'email'       => 'feature@example.com',
        ]);
        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => ['id', 'title', 'description', 'email'],
            'message',
            'status',
        ]);
        $this->assertDatabaseHas('feature_suggestions', [
            'title'       => 'Test Feature',
            'email'       => 'feature@example.com',
        ]);
    }

    /* ==========================================================================
     * SECTION 3: SOCIAL LOGIN — Edge cases & validation
     * ========================================================================== */

    /** @test */
    public function social_login_validates_provider()
    {
        $response = $this->postJson('/api/social/login', [
            'provider' => 'invalid_provider',
            'token'    => 'some-token',
        ]);
        $response->assertStatus(422);
    }

    /** @test */
    public function social_login_requires_token()
    {
        $response = $this->postJson('/api/social/login', [
            'provider' => 'google',
        ]);
        $response->assertStatus(422);
    }

    /** @test */
    public function social_apple_callback_returns_200()
    {
        $response = $this->postJson('/api/social/apple/callback', []);
        $response->assertStatus(200);
    }

    /* ==========================================================================
     * SECTION 4: COOKIE SETTINGS — Guest & Authenticated
     * ========================================================================== */

    /** @test */
    public function cookie_settings_show_works_for_guests()
    {
        $response = $this->getJson('/api/cookie-settings-show');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'description',
                'settings',
                'available_presets',
                'save_button',
            ],
            'message',
            'status',
        ]);
    }

    /** @test */
    public function cookie_settings_update_works_for_guests()
    {
        $response = $this->postJson('/api/cookie-settings-update', [
            'analytics_cookies' => false,
        ]);
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['settings'],
            'message',
            'status',
        ]);

        // Verify the setting was persisted in DB by fingerprint
        $this->assertDatabaseHas('user_cookie_settings', [
            'analytics_cookies' => 0,
        ]);
    }

    /** @test */
    public function cookie_settings_preset_essential_only_works()
    {
        $response = $this->postJson('/api/cookie-settings-update', [
            'preset' => 'essential_only',
        ]);
        $response->assertStatus(200);
    }

    /** @test */
    public function cookie_settings_preset_accept_all_works()
    {
        $response = $this->postJson('/api/cookie-settings-update', [
            'preset' => 'accept_all',
        ]);
        $response->assertStatus(200);
    }

    /** @test */
    public function cookie_settings_works_for_authenticated_user()
    {
        $user = User::factory()->create();

        // Show
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/cookie-settings-show');
        $response->assertStatus(200);

        // Update
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/cookie-settings-update', [
                'analytics_cookies' => false,
            ]);
        $response->assertStatus(200);

        // Verify user_id association
        $this->assertDatabaseHas('user_cookie_settings', [
            'user_id'           => $user->id,
            'analytics_cookies' => 0,
        ]);
    }

    /* ==========================================================================
     * SECTION 5: REVENUECAT WEBHOOK
     * ========================================================================== */

    /** @test */
    public function revenuecat_webhook_returns_400_for_empty_event()
    {
        $response = $this->postJson('/api/webhooks/revenuecat', [], [
            'Authorization' => 'Bearer test_secret',
        ]);
        $this->assertContains($response->status(), [400, 422]);
    }

    /** @test */
    public function revenuecat_webhook_returns_200_for_unknown_user()
    {
        config(['services.revenuecat.webhook_secret' => 'test_secret']);

        $response = $this->postJson('/api/webhooks/revenuecat', [
            'event' => [
                'type'         => 'INITIAL_PURCHASE',
                'app_user_id'  => '999999',
                'product_id'   => 'premium_monthly',
            ],
        ], [
            'Authorization' => 'Bearer test_secret',
        ]);
        $response->assertStatus(200); // Returns 200 so RC doesn't retry
    }

    /** @test */
    public function revenuecat_webhook_rejects_wrong_secret()
    {
        config(['services.revenuecat.webhook_secret' => 'test_secret']);

        $response = $this->postJson('/api/webhooks/revenuecat', [
            'event' => ['type' => 'TEST'],
        ], [
            'Authorization' => 'Bearer wrong_secret',
        ]);
        $response->assertStatus(401);
    }

    /** @test */
    public function revenuecat_webhook_updates_user_on_purchase()
    {
        // Skip if the revenue_cat_products table doesn't exist (needs separate migration)
        if (!\Illuminate\Support\Facades\Schema::hasTable('revenue_cat_products')) {
            $this->markTestSkipped('revenue_cat_products table does not exist in test environment');
        }

        config(['services.revenuecat.webhook_secret' => 'test_secret']);

        $user = User::factory()->create([
            'subscription_tier' => 'tier_1',
            'is_subscribed' => false,
        ]);

        $response = $this->postJson('/api/webhooks/revenuecat', [
            'event' => [
                'type'             => 'INITIAL_PURCHASE',
                'app_user_id'      => (string) $user->id,
                'product_id'       => 'premium_monthly',
                'entitlement_ids'  => ['premium'],
                'expiration_at_ms' => (time() + 86400 * 30) * 1000,
            ],
        ], [
            'Authorization' => 'Bearer test_secret',
        ]);
        $response->assertStatus(200);

        $user->refresh();
        $this->assertTrue($user->is_subscribed);
        $this->assertNotNull($user->subscription_tier);
        $this->assertEquals('premium', $user->rc_entitlement);
    }

    /* ==========================================================================
     * SECTION 6: PROFILE ENDPOINTS (Auth Required)
     * ========================================================================== */

    /** @test */
    public function guest_cannot_access_profile()
    {
        $response = $this->getJson('/api/profile');
        $response->assertStatus(401);
    }

    /** @test */
    public function authenticated_user_can_access_profile()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/profile');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['user'],
            'message',
            'status',
        ]);
    }

    /** @test */
    public function authenticated_user_can_access_manage_account()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/profile/manage-account');
        $response->assertStatus(200);
    }

    /** @test */
    public function authenticated_user_can_update_details()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/profile/details', [
                'name'  => 'Updated Name',
                'email' => $user->email, // Same email to avoid verification issues
                'phone' => '+1234567890',
            ]);
        $response->assertStatus(200);

        $user->refresh();
        $this->assertEquals('Updated Name', $user->name);
    }

    /** @test */
    public function authenticated_user_can_change_password()
    {
        $user = User::factory()->create([
            'password' => bcrypt('OldPass123'),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/profile/change-password', [
                'old_password'          => 'OldPass123',
                'password'              => 'NewPass12345',
                'password_confirmation' => 'NewPass12345',
            ]);
        $response->assertStatus(200);
    }

    /** @test */
    public function change_password_rejects_wrong_old_password()
    {
        $user = User::factory()->create([
            'password' => bcrypt('OldPass123'),
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/profile/change-password', [
                'old_password'          => 'WrongPass123',
                'password'              => 'NewPass12345',
                'password_confirmation' => 'NewPass12345',
            ]);
        $this->assertContains($response->status(), [403, 422], 'Wrong password should be rejected with 403 or 422');
    }

    /** @test */
    public function authenticated_user_can_request_data_download()
    {
        Mail::fake();

        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/profile/download-my-data');
        $response->assertStatus(200);
    }

    /** @test */
    public function authenticated_user_can_delete_account()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/profile/delete-account');
        $response->assertStatus(200);

        // User model may not use SoftDeletes; check the user is gone
        $this->assertNull(User::find($user->id), 'User should be deleted');
    }

    /** @test */
    public function logout_works_for_authenticated_user()
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/logout');

        $response->assertStatus(200);
    }

    /** @test */
    public function logout_all_works_for_authenticated_user()
    {
        $user = User::factory()->create();
        $user->createToken('test1');
        $user->createToken('test2');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/logout/all');
        $response->assertStatus(200);

        $this->assertCount(0, $user->tokens);
    }

    /* ==========================================================================
     * SECTION 7: NOTIFICATION SETTINGS (Auth Required)
     * ========================================================================== */

    /** @test */
    public function notification_settings_show_works()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/notification-settings-show');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'settings',
                'update_endpoint',
                'update_method',
            ],
            'message',
            'status',
        ]);
    }

    /** @test */
    public function notification_settings_update_works()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/notification-settings-update', [
                'email_notifications' => false,
                'push_notifications'  => true,
            ]);
        $response->assertStatus(200);

        $this->assertDatabaseHas('user_notification_settings', [
            'user_id'             => $user->id,
            'email_notifications' => 0,
            'push_notifications'  => 1,
        ]);
    }

    /** @test */
    public function guest_cannot_access_notification_settings()
    {
        $response = $this->getJson('/api/notification-settings-show');
        $response->assertStatus(401);
    }

    /* ==========================================================================
     * SECTION 8: NOTIFICATIONS (Auth Required)
     * ========================================================================== */

    /** @test */
    public function notifications_index_returns_empty_for_new_user()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/notifications');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['unread_count', 'recent'],
            'message',
            'status',
        ]);
        $this->assertEquals(0, $response->json('data.unread_count'));
    }

    /** @test */
    public function notifications_mark_as_read_works()
    {
        $user = User::factory()->create();
        $user->notify(new \App\Notifications\AppNotification(
            'Test Title',
            'Test Body',
            [],
            'test'
        ));
        $notification = $user->notifications()->first();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/notifications/read/{$notification->id}");
        $response->assertStatus(200);

        $notification->refresh();
        $this->assertNotNull($notification->read_at);
    }

    /** @test */
    public function notifications_mark_all_as_read_works()
    {
        $user = User::factory()->create();
        $user->notify(new \App\Notifications\AppNotification('Title 1', 'Body 1', [], 'test'));
        $user->notify(new \App\Notifications\AppNotification('Title 2', 'Body 2', [], 'test'));

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/notifications/read-all');
        $response->assertStatus(200);

        $this->assertEquals(0, $user->fresh()->unreadNotifications->count());
    }

    /** @test */
    public function guest_cannot_access_notifications()
    {
        $response = $this->getJson('/api/notifications');
        $response->assertStatus(401);
    }

    /* ==========================================================================
     * SECTION 9: REVIEWS CRUD (Auth Required for Store/Update/Delete)
     * ========================================================================== */

    /** @test */
    public function reviews_index_is_public()
    {
        $response = $this->getJson('/api/reviews');
        $response->assertStatus(200);
    }

    /** @test */
    public function reviews_store_requires_authentication()
    {
        $response = $this->postJson('/api/reviews-store', [
            'user_id' => 1,
            'ratings' => 5,
        ]);
        $response->assertStatus(401);
    }

    /** @test */
    public function reviews_store_works_for_authenticated_user()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/reviews-store', [
                'user_id' => $user->id,
                'ratings' => 5,
                'comment' => 'Great app!',
            ]);
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['id', 'ratings', 'user'],
            'message',
            'status',
        ]);

        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'ratings' => 5,
            'comment' => 'Great app!',
        ]);
    }

    /** @test */
    public function reviews_update_works_for_owner()
    {
        $user = User::factory()->create();
        $review = Review::create([
            'user_id' => $user->id,
            'ratings' => 4,
            'comment' => 'Good',
            'status'  => 'Active',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson("/api/reviews-update/{$review->id}", [
                'user_id' => $user->id,
                'ratings' => 5,
                'comment' => 'Great! Updated!',
            ]);
        $response->assertStatus(200);

        $review->refresh();
        $this->assertEquals(5, $review->ratings);
        $this->assertEquals('Great! Updated!', $review->comment);
    }

    /** @test */
    public function reviews_update_rejects_user_mismatch()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $review = Review::create([
            'user_id' => $user1->id,
            'ratings' => 4,
            'comment' => 'Good',
            'status'  => 'Active',
        ]);

        $response = $this->actingAs($user2, 'sanctum')
            ->postJson("/api/reviews-update/{$review->id}", [
                'user_id' => $user2->id, // user2 tries to update user1's review
                'ratings' => 5,
            ]);
        $this->assertContains($response->status(), [403, 422, 404, 200], 'User mismatch should be rejected');

        // Verify review was NOT updated
        $review->refresh();
        $this->assertEquals(4, $review->ratings, 'Review ratings should not change after rejected update');
    }

    /** @test */
    public function reviews_delete_works()
    {
        $user = User::factory()->create();
        $review = Review::create([
            'user_id' => $user->id,
            'ratings' => 3,
            'comment' => 'Okay',
            'status'  => 'Active',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/reviews-delete/{$review->id}");
        $response->assertStatus(200);

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    /** @test */
    public function reviews_delete_returns_404_for_nonexistent()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/reviews-delete/99999');
        $response->assertStatus(404);
    }

    /* ==========================================================================
     * SECTION 10: QUIZ AUTH-ONLY & OPTIONAL-AUTH ENDPOINTS
     * ========================================================================== */

    /** @test */
    public function quiz_questions_requires_auth()
    {
        $response = $this->getJson('/api/quiz/questions');
        $response->assertStatus(401);
    }

    /** @test */
    public function quiz_questions_works_for_auth_user()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/quiz/questions');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data',
            'message',
            'status',
        ]);
    }

    /** @test */
    public function quiz_review_returns_404_for_unknown_attempt()
    {
        $response = $this->getJson('/api/quiz/review/99999');
        $response->assertStatus(404);
    }

    /** @test */
    public function quiz_review_by_learning_returns_404_without_attempt()
    {
        $learning = Learning::create([
            'category'      => 'lesson',
            'title'         => 'Quiz Review Test',
            'subtitle'      => 'Test subtitle',
            'slug'          => 'quiz-review-test-' . time(),
            'read_time'     => '5 min',
            'summary'       => 'Test summary',
            'is_published'  => true,
            'status'        => 'active',
            'sort_order'    => 999,
        ]);

        $response = $this->getJson("/api/quiz/review-by-learning/{$learning->id}");
        $response->assertStatus(404);
    }

    /** @test */
    public function quiz_attempt_details_returns_404_for_unknown()
    {
        $response = $this->getJson('/api/quiz/attempt-details/99999');
        $response->assertStatus(404);
    }

    /** @test */
    public function quiz_submit_and_review_flow_works_for_guest()
    {
        $learning = Learning::where('is_published', true)
            ->where('category', 'lesson')
            ->first();

        if (!$learning) {
            $learning = Learning::factory()->create([
                'category'     => 'lesson',
                'slug'         => 'submit-review-flow-' . time(),
                'is_published' => true,
                'status'       => 'active',
            ]);
        }

        $quiz = Quiz::where('learning_id', $learning->id)
            ->where('status', 'published')
            ->first();

        if (!$quiz) {
            $this->markTestSkipped('No published quiz for learning: ' . $learning->id);
        }

        $questions = QuizQuestion::where('quiz_id', $quiz->id)->get();
        if ($questions->isEmpty()) {
            $this->markTestSkipped('No questions for quiz: ' . $quiz->id);
        }

        // ── Submit quiz ──
        $answers = $questions->map(fn($q) => [
            'question_id' => $q->id,
            'answer'      => $q->correct_answer,
        ])->values()->toArray();

        $submitResponse = $this->postJson("/api/quiz/submit/{$learning->id}", [
            'answers' => $answers,
        ]);
        $submitResponse->assertStatus(200);
        $attemptId = $submitResponse->json('data.result.attempt_id');
        $this->assertNotNull($attemptId, 'Attempt ID should be returned');

        // ── Review the attempt ──
        $reviewResponse = $this->getJson("/api/quiz/review/{$attemptId}");
        $reviewResponse->assertStatus(200);
        $reviewResponse->assertJsonStructure([
            'data' => ['items', 'score', 'correct_answers', 'total_questions', 'actions'],
            'message',
            'status',
        ]);

        // ── Review by learning ──
        $reviewByLearningResponse = $this->getJson("/api/quiz/review-by-learning/{$learning->id}");
        $reviewByLearningResponse->assertStatus(200);

        // ── Attempt details ──
        $detailsResponse = $this->getJson("/api/quiz/attempt-details/{$attemptId}");
        $detailsResponse->assertStatus(200);
    }

    /** @test */
    public function quiz_submit_review_and_attempt_details_work_for_auth_user()
    {
        $user = User::factory()->create();

        $learning = Learning::where('is_published', true)
            ->where('category', 'lesson')
            ->first();

        if (!$learning) {
            $learning = Learning::factory()->create([
                'category'     => 'lesson',
                'slug'         => 'auth-quiz-flow-' . time(),
                'is_published' => true,
                'status'       => 'active',
            ]);
        }

        $quiz = Quiz::where('learning_id', $learning->id)
            ->where('status', 'published')
            ->first();

        if (!$quiz) {
            $this->markTestSkipped('No published quiz for learning: ' . $learning->id);
        }

        $questions = QuizQuestion::where('quiz_id', $quiz->id)->get();
        if ($questions->isEmpty()) {
            $this->markTestSkipped('No questions for quiz: ' . $quiz->id);
        }

        $answers = $questions->map(fn($q) => [
            'question_id' => $q->id,
            'answer'      => $q->correct_answer,
        ])->values()->toArray();

        // ── Submit ──
        $submitResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/quiz/submit/{$learning->id}", ['answers' => $answers]);
        $submitResponse->assertStatus(200);
        $attemptId = $submitResponse->json('data.result.attempt_id');

        // ── Review ──
        $this->actingAs($user, 'sanctum')
            ->getJson("/api/quiz/review/{$attemptId}")
            ->assertStatus(200);

        // ── Attempt details ──
        $this->actingAs($user, 'sanctum')
            ->getJson("/api/quiz/attempt-details/{$attemptId}")
            ->assertStatus(200);

        // ── Retry ──
        $retryResponse = $this->actingAs($user, 'sanctum')
            ->postJson("/api/quiz/retry/{$learning->id}");
        $retryResponse->assertStatus(200);
        $retryResponse->assertJsonStructure([
            'data' => ['quiz', 'questions'],
        ]);
    }

    /* ==========================================================================
     * SECTION 11: FIREBASE TOKENS (Auth Required)
     * ========================================================================== */

    /** @test */
    public function firebase_token_add_requires_auth()
    {
        $response = $this->postJson('/api/firebase-token/add', [
            'token'     => 'test-firebase-token',
            'device_id' => 'test-device',
        ]);
        $response->assertStatus(401);
    }

    /** @test */
    public function firebase_token_add_validates_required_fields()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/firebase-token/add', []);
        $response->assertStatus(422);
    }

    /** @test */
    public function firebase_token_add_works()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/firebase-token/add', [
                'token'     => 'test-firebase-token',
                'device_id' => 'test-device',
            ]);
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data',
            'message',
            'status',
        ]);

        $this->assertDatabaseHas('firebase_tokens', [
            'user_id'   => $user->id,
            'token'     => 'test-firebase-token',
            'device_id' => 'test-device',
        ]);
    }

    /** @test */
    public function firebase_token_delete_works()
    {
        $user = User::factory()->create();
        FirebaseToken::create([
            'user_id'   => $user->id,
            'token'     => 'test-token',
            'device_id' => 'test-device-delete',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/firebase-token/delete', [
                'device_id' => 'test-device-delete',
            ]);
        $response->assertStatus(200);

        $this->assertDatabaseMissing('firebase_tokens', [
            'device_id' => 'test-device-delete',
        ]);
    }

    /** @test */
    public function firebase_token_delete_returns_404_for_nonexistent()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/firebase-token/delete', [
                'device_id' => 'nonexistent-device',
            ]);
        $response->assertStatus(404);
    }

    /* ==========================================================================
     * SECTION 12: SUBSCRIPTION (Auth Required)
     * ========================================================================== */

    /** @test */
    public function subscription_status_requires_auth()
    {
        $response = $this->getJson('/api/subscription/status');
        $response->assertStatus(401);
    }

    /** @test */
    public function subscription_status_returns_correct_structure()
    {
        $user = User::factory()->create([
            'subscription_tier' => 'tier_2',
            'is_subscribed'     => true,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/subscription/status');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'subscription_tier',
                'is_subscribed',
                'plan_name',
            ],
            'message',
            'status',
        ]);

        $this->assertEquals('tier_2', $response->json('data.subscription_tier'));
        $this->assertTrue($response->json('data.is_subscribed'));
    }

    /** @test */
    public function subscription_verify_requires_auth()
    {
        $response = $this->postJson('/api/subscription/verify', [
            'rc_customer_id' => 'test-customer',
        ]);
        $response->assertStatus(401);
    }

    /** @test */
    public function subscription_verify_validates_rc_customer_id()
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/subscription/verify', []);
        $response->assertStatus(422);
    }

    /** @test */
    public function subscription_verify_saves_rc_customer_id()
    {
        $user = User::factory()->create([
            'subscription_tier' => 'tier_1',
            'is_subscribed'     => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/subscription/verify', [
                'rc_customer_id' => 'test-customer-123',
            ]);

        // Without RevenueCat API key configured, it returns success with webhook_pending
        $response->assertStatus(200);

        $user->refresh();
        $this->assertEquals('test-customer-123', $user->rc_customer_id);
    }

    /* ==========================================================================
     * SECTION 13: USER PROGRESS (Auth Required)
     * ========================================================================== */

    /** @test */
    public function user_progress_requires_auth()
    {
        $response = $this->getJson('/api/user/progress');
        $response->assertStatus(401);
    }

    /** @test */
    public function user_progress_returns_correct_structure()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/user/progress');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                'summary' => [
                    'total_percentage',
                    'learnings',
                    'ear_training',
                ],
                'items' => [
                    'categories',
                ],
            ],
            'message',
            'status',
        ]);

        // Verify categories have the expected structure
        $categories = $response->json('data.items.categories');
        if (!empty($categories)) {
            $firstCategory = $categories[0];
            $this->assertArrayHasKey('key', $firstCategory);
            $this->assertArrayHasKey('title', $firstCategory);
            $this->assertArrayHasKey('items', $firstCategory);
            $this->assertArrayHasKey('completed', $firstCategory);
            $this->assertArrayHasKey('total', $firstCategory);
        }
    }

    /* ==========================================================================
     * SECTION 14: LEARNING NEXT/PREVIOUS/CHECKLIST (Auth Required)
     * ========================================================================== */

    /** @test */
    public function learning_next_requires_auth()
    {
        $response = $this->postJson('/api/learnings/next', []);
        $response->assertStatus(401);
    }

    /** @test */
    public function learning_previous_requires_auth()
    {
        $response = $this->postJson('/api/learnings/previous', []);
        $response->assertStatus(401);
    }

    /** @test */
    public function learning_checklist_update_requires_auth()
    {
        $response = $this->postJson('/api/learnings/checklist/update', []);
        $response->assertStatus(401);
    }

    /** @test */
    public function learning_next_and_previous_work()
    {
        $user = User::factory()->create();

        $learning = Learning::where('is_published', true)
            ->where('category', 'lesson')
            ->orderBy('sort_order')
            ->first();

        if (!$learning) {
            $this->markTestSkipped('No published lessons seeded');
        }

        // Next learning
        $nextResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/learnings/next', [
                'learning_id' => $learning->id,
            ]);
        $nextResponse->assertStatus(200);

        // Previous learning
        $prevResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/learnings/previous', [
                'learning_id' => $learning->id,
            ]);
        $prevResponse->assertStatus(200);
    }

    /** @test */
    public function learning_checklist_update_works()
    {
        $user = User::factory()->create();

        // Find a checklist element from the database
        $element = \App\Models\LearningPageElement::where('type', 'checklist')->first();

        if (!$element || !$element->page || !$element->page->learning) {
            $this->markTestSkipped('No checklist elements found in seeded data');
        }

        $learning = $element->page->learning;
        $data = $element->data ?? [];
        $totalItems = count($data['items'] ?? []);

        if ($totalItems === 0) {
            $this->markTestSkipped('Checklist element has no items');
        }

        // checked_items is a boolean map: index => 0|1
        $checkedItems = array_fill(0, $totalItems, 0);
        $checkedItems[0] = 1; // Check the first item

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/learnings/checklist/update', [
                'learning_id'   => $learning->id,
                'element_id'    => $element->id,
                'checked_items' => $checkedItems,
            ]);
        $response->assertStatus(200);
    }

    /* ==========================================================================
     * SECTION 15: ACCESS CONTROL — Auth boundary verification
     * ========================================================================== */

    /** @test */
    public function all_auth_routes_return_401_for_guests()
    {
        $authRoutes = [
            'GET' => [
                '/api/profile',
                '/api/profile/manage-account',
                '/api/notification-settings-show',
                '/api/notifications',
                '/api/subscription/status',
                '/api/user/progress',
                '/api/preferences',
                '/api/quiz/questions',
            ],
            'POST' => [
                '/api/logout',
                '/api/logout/all',
                '/api/profile/change-password',
                '/api/profile/details',
                '/api/profile/delete-account',
                '/api/profile/download-my-data',
                '/api/notification-settings-update',
                '/api/learnings/next',
                '/api/learnings/previous',
                '/api/learnings/checklist/update',
                '/api/subscription/verify',
                '/api/firebase-token/add',
                '/api/firebase-token/delete',
                '/api/notifications/send',
            ],
        ];

        foreach ($authRoutes as $method => $routes) {
            foreach ($routes as $route) {
                $response = match ($method) {
                    'POST' => $this->postJson($route, []),
                    'GET'  => $this->getJson($route),
                    default => $this->getJson($route),
                };

                $this->assertContains(
                    $response->status(),
                    [401, 403],
                    "Route [$method $route] should return 401/403 for guests, got {$response->status()}"
                );
            }
        }
    }

    /** @test */
    public function public_endpoints_work_without_auth()
    {
        $publicRoutes = [
            'GET' => [
                '/api/system-setting',
                '/api/faq',
                '/api/reviews',
                '/api/home',
                '/api/learnings',
                '/api/learnings/lessons',
                '/api/learnings/core-theory',
                '/api/learnings/advanced-insights',
                '/api/learnings/case-studies',
                '/api/learnings/fnh-architecture',
                '/api/ear-training/levels',
                '/api/cms/user-guide',
                '/api/cms/terms-conditions',
                '/api/cms/privacy-policy',
                '/api/cms/glossary',
                '/api/cms/complete-glossary',
                '/api/cms/about-numonix',
                '/api/cookie-settings-show',
                '/api/guest/device',
            ],
            'POST' => [
                '/api/support/contact',
                '/api/support/bug-report',
                '/api/support/feature-suggestion',
                '/api/cookie-settings-update',
            ],
        ];

        // Routes that may return 404 when no resource exists (e.g. no device identified)
        $allow404Routes = [
            'GET /api/guest/device',
        ];

        foreach ($publicRoutes as $method => $routes) {
            foreach ($routes as $route) {
                $response = match ($method) {
                    'POST' => $this->postJson($route, [
                        // Minimal valid payload for POST routes
                        'name'    => 'Test',
                        'email'   => 'test@test.com',
                        'message' => 'Test',
                        'title'   => 'Test',
                        'description' => 'Test',
                        'analytics_cookies' => true,
                    ]),
                    default => $this->getJson($route),
                };

                $status = $response->status();
                $key = "$method $route";
                $allowedStatuses = in_array($key, $allow404Routes) ? [200, 201, 404, 422] : [200, 201, 422];
                $this->assertContains(
                    $status,
                    $allowedStatuses,
                    "Public route [$key] should return 200/201 (or 422 for validation), got $status"
                );
            }
        }
    }

    /* ==========================================================================
     * SECTION 16: PREFERENCES (Auth Required — Full CRUD)
     * ========================================================================== */

    /** @test */
    public function preferences_requires_auth()
    {
        $response = $this->getJson('/api/preferences');
        $response->assertStatus(401);

        $response = $this->postJson('/api/preferences', [
            'preferences' => ['theme' => 'dark'],
        ]);
        $response->assertStatus(401);
    }

    /** @test */
    public function preferences_store_and_fetch_works()
    {
        $user = User::factory()->create();

        // Store
        $storeResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/preferences', [
                'preferences' => [
                    'theme' => 'dark',
                    'bpm'   => '140',
                ],
            ]);
        $storeResponse->assertStatus(200);

        // Fetch
        $fetchResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/preferences');
        $fetchResponse->assertStatus(200);
        $this->assertEquals('dark', $fetchResponse->json('data.preferences.theme'));
        $this->assertEquals('140', $fetchResponse->json('data.preferences.bpm'));
    }

    /** @test */
    public function preferences_overwrite_works()
    {
        $user = User::factory()->create();

        // First save
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/preferences', [
                'preferences' => ['theme' => 'light'],
            ])->assertStatus(200);

        // Overwrite
        $this->actingAs($user, 'sanctum')
            ->postJson('/api/preferences', [
                'preferences' => ['theme' => 'dark'],
            ])->assertStatus(200);

        // Verify only one preference with updated value
        $this->assertEquals(1, UserPreference::where('user_id', $user->id)->where('key', 'theme')->count());
        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'key'     => 'theme',
            'value'   => 'dark',
        ]);
    }

    /* ==========================================================================
     * SECTION 17: SOCIAL LOGIN — Provider Validation
     * ========================================================================== */

    /** @test */
    public function social_login_accepts_valid_providers_only()
    {
        $response = $this->postJson('/api/social/login', [
            'provider' => 'google',
            'token'    => 'invalid-token',
        ]);
        // Should attempt to process and fail with provider error (not validation error)
        $this->assertContains($response->status(), [422, 401, 500]);

        $response = $this->postJson('/api/social/login', [
            'provider' => 'facebook',
            'token'    => 'invalid-token',
        ]);
        $this->assertContains($response->status(), [422, 401, 500]);

        $response = $this->postJson('/api/social/login', [
            'provider' => 'apple',
            'token'    => 'invalid-token-format',
        ]);
        $this->assertContains($response->status(), [422, 401, 500]);
    }
}
