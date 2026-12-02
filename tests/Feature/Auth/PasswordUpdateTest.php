<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_change_password_accepts_old_password_field(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this
            ->actingAs($user, 'sanctum')
            ->postJson('/api/profile/change-password', [
                'old_password' => 'Password123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ]);

        $response->assertStatus(200);
        $this->assertTrue(Hash::check('NewPassword456!', $user->refresh()->password));
    }

    public function test_api_change_password_accepts_current_password_field(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this
            ->actingAs($user, 'sanctum')
            ->postJson('/api/profile/change-password', [
                'current_password' => 'Password123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ]);

        $response->assertStatus(200);
        $this->assertTrue(Hash::check('NewPassword456!', $user->refresh()->password));
    }
}
