<?php

namespace Tests\Feature\Security;

use App\Models\Review;
use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_password_reset_token_is_rejected_and_deleted(): void
    {
        $user = User::factory()->create([
            'email' => 'reset-expiry@numonix.test',
            'password' => Hash::make('OriginalPass123!'),
        ]);

        $plainToken = app(UserRepositoryInterface::class)->createResetPasswordToken($user->email);

        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(20)]);

        $response = $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
            'token' => $plainToken,
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('message', 'Password reset token has expired');

        $this->assertTrue(Hash::check('OriginalPass123!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_review_store_attributes_ownership_to_authenticated_user_not_request_user_id(): void
    {
        $victim = User::factory()->create();
        $attacker = User::factory()->create();

        Sanctum::actingAs($attacker);

        $response = $this->postJson('/api/reviews-store', [
            'user_id' => $victim->id,
            'ratings' => 5,
            'comment' => 'Spoof attempt',
        ]);

        $response->assertOk();

        $this->assertDatabaseHas('reviews', [
            'user_id' => $attacker->id,
            'comment' => 'Spoof attempt',
        ]);
        $this->assertDatabaseMissing('reviews', [
            'user_id' => $victim->id,
            'comment' => 'Spoof attempt',
        ]);
    }

    public function test_review_update_and_delete_block_idor_even_with_owner_user_id_in_payload(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();

        $review = Review::create([
            'user_id' => $owner->id,
            'ratings' => 5,
            'comment' => 'Original owner review',
            'status' => 'Active',
        ]);

        Sanctum::actingAs($attacker);

        // Attacker passes owner's user_id in body: must still return 403
        $this->postJson("/api/reviews-update/{$review->id}", [
            'user_id' => $owner->id,
            'ratings' => 1,
            'comment' => 'Tampered review',
            'status' => 'Inactive',
        ])->assertStatus(403);

        // Attacker tries to delete owner's review: must return 403
        $this->deleteJson("/api/reviews-delete/{$review->id}")
            ->assertStatus(403);

        $review->refresh();
        $this->assertSame('Original owner review', $review->comment);
        $this->assertSame('Active', $review->status);

        // Owner can update their own review (status cannot be tampered via user API) and delete it
        Sanctum::actingAs($owner);

        $this->postJson("/api/reviews-update/{$review->id}", [
            'ratings' => 4,
            'comment' => 'Updated by owner',
            'status' => 'Inactive',
        ])->assertOk();

        $review->refresh();
        $this->assertSame('Updated by owner', $review->comment);
        $this->assertSame('Active', $review->status);

        $this->deleteJson("/api/reviews-delete/{$review->id}")
            ->assertOk();

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    public function test_bug_report_rejects_oversized_screenshot_and_support_routes_are_throttled(): void
    {
        $oversized = UploadedFile::fake()->image('huge.png')->size(6000);

        $this->postJson('/api/support/bug-report', [
            'title' => 'Large file test',
            'description' => 'Should reject files over 5MB',
            'screenshot' => $oversized,
        ])->assertStatus(422);

        // bug-report above already counted as attempt 1 of the shared throttle:10,1 bucket
        for ($i = 0; $i < 9; $i++) {
            $this->postJson('/api/support/contact', [
                'name' => 'Test User',
                'email' => "spamcheck{$i}@example.com",
                'message' => 'Hello',
            ])->assertStatus(201);
        }

        $this->postJson('/api/support/contact', [
            'name' => 'Test User',
            'email' => 'spamcheck9@example.com',
            'message' => 'Rate limited attempt',
        ])->assertStatus(429);
    }
}
