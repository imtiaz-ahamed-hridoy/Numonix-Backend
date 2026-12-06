<?php

namespace Tests\Feature\Founder;

use App\Models\User;
use App\Models\FounderReviewSubmission;
use App\Mail\FounderReviewCompletionEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class FounderReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_non_founder_cannot_access_review_form(): void
    {
        $user = User::factory()->create(['is_founder' => false]);

        $response = $this->actingAs($user)->get(route('founder.review.show'));

        $response->assertRedirect('/');
    }

    public function test_founder_can_view_review_form(): void
    {
        $user = User::factory()->create([
            'is_founder' => true,
            'founder_review_completed' => false,
        ]);

        $response = $this->actingAs($user)->get(route('founder.review.show'));

        $response->assertStatus(200);
        $response->assertViewIs('frontend.founder.review');
    }

    public function test_founder_submits_review_successfully(): void
    {
        $user = User::factory()->create([
            'is_founder' => true,
            'founder_review_completed' => false,
        ]);

        $response = $this->actingAs($user)->post(route('founder.review.submit'), [
            'rating' => 5,
            'feedback' => 'Amazing product for ear training!',
        ]);

        $response->assertRedirect(route('founder.review.thankyou'));

        $user->refresh();
        $this->assertTrue($user->founder_review_completed);

        $this->assertDatabaseHas('founder_review_submissions', [
            'user_id' => $user->id,
            'rating' => 5,
            'feedback' => 'Amazing product for ear training!',
        ]);

        Mail::assertNotSent(FounderReviewCompletionEmail::class);
    }

    public function test_founder_already_completed_redirects_to_thankyou(): void
    {
        $user = User::factory()->create([
            'is_founder' => true,
            'founder_review_completed' => true,
        ]);

        $response = $this->actingAs($user)->get(route('founder.review.show'));

        $response->assertRedirect(route('founder.review.thankyou'));
    }

    public function test_non_founder_cannot_access_thankyou_page(): void
    {
        $user = User::factory()->create(['is_founder' => false]);

        $response = $this->actingAs($user)->get(route('founder.review.thankyou'));

        $response->assertRedirect('/');
    }

    public function test_founder_can_access_thankyou_page(): void
    {
        $user = User::factory()->create(['is_founder' => true]);

        $response = $this->actingAs($user)->get(route('founder.review.thankyou'));

        $response->assertStatus(200);
        $response->assertViewIs('frontend.founder.review-thankyou');
    }

    public function test_review_submission_validation_fails_without_rating(): void
    {
        $user = User::factory()->create([
            'is_founder' => true,
            'founder_review_completed' => false,
        ]);

        $response = $this->actingAs($user)->post(route('founder.review.submit'), [
            'rating' => 0, // invalid: min is 1
            'feedback' => 'Too low rating test',
        ]);

        $response->assertSessionHasErrors('rating');
    }

    public function test_founder_can_submit_full_feedback_via_personalised_token_after_trial_expiry(): void
    {
        $trialEnd = now()->subDays(10);
        $offerEnd = now()->addDays(4);
        $user = User::factory()->create([
            'is_founder'               => true,
            'founder_trial_ends_at'    => $trialEnd,
            'founder_offer_expires_at' => $offerEnd,
            'founder_feedback_token'   => 'FEEDBACK_TOKEN_789',
            'founder_review_completed' => false,
            'subscription_tier'        => 'tier_1',
        ]);

        $page = $this->get(route('founder.feedback.show', ['token' => 'FEEDBACK_TOKEN_789']));
        $page->assertStatus(200);
        $page->assertSee('Founding Member Feedback');
        $page->assertSee('https://numonix.app/privacy-policy/');

        $submit = $this->postJson(route('founder.feedback.submit', ['token' => 'FEEDBACK_TOKEN_789']), [
            'role'          => 'producer',
            'overall'       => '5',
            'clarity'       => '4',
            'modules'       => ['lessons', 'quizzes', 'builder'],
            'recommend'     => 10,
            'subscription'  => 'very_likely',
            'improvement'   => 'More case studies please.',
            'consent'       => 'anonymous',
        ]);

        $submit->assertStatus(200)->assertJson(['success' => true]);

        $user->refresh();
        $this->assertTrue($user->founder_review_completed);
        $this->assertEquals($trialEnd->timestamp, $user->founder_trial_ends_at->timestamp);
        $this->assertEquals($offerEnd->timestamp, $user->founder_offer_expires_at->timestamp);
        $this->assertNull($user->founder_rate_revoked_at);

        $this->assertDatabaseHas('founder_review_submissions', [
            'user_id'             => $user->id,
            'role'                => 'producer',
            'overall'             => '5',
            'rating'              => 5,
            'recommend'           => 10,
            'subscription_intent' => 'very_likely',
            'consent'             => 'anonymous',
            'improvement'         => 'More case studies please.',
        ]);

        // Duplicate submission prevented with 409 Conflict
        $dup = $this->postJson(route('founder.feedback.submit', ['token' => 'FEEDBACK_TOKEN_789']), [
            'overall' => '4',
        ]);
        $dup->assertStatus(409);

        // No separate feedback confirmation email is ever sent
        Mail::assertNotSent(FounderReviewCompletionEmail::class);
    }
}
