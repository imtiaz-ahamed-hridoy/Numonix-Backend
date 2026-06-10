<?php

use App\Models\User;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Mail\CustomUserMail;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

    Mail::fake();

    // Create an admin user and authenticate
    $this->admin = User::factory()->create([
        'role' => 'Admin',
        'status' => 'active',
    ]);

    $this->actingAs($this->admin);

    // Create a test user that will receive the email
    $this->testUser = User::factory()->create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'status' => 'active',
    ]);

    // Create an email template with placeholders
    $this->template = EmailTemplate::create([
        'name' => 'Welcome Template',
        'subject' => 'Welcome {{name}}!',
        'body' => "Dear {{name}},\n\nYour email is {{email}}.\n\nPlan: {{plan_name}}\nStart: {{start_date}}\nEnd: {{end_date}}\n\nThank you!",
    ]);
});

test('parseTemplate replaces basic user placeholders correctly', function () {
    $response = $this->post(route('send.bulk.mail'), [
        'user_ids' => [$this->testUser->id],
        'template_id' => $this->template->id,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('t-success');

    $log = EmailLog::where('user_id', $this->testUser->id)->first();
    expect($log)->not->toBeNull();
    expect($log->subject)->toBe('Welcome John Doe!');
    expect($log->body)->toContain('Dear John Doe');
    expect($log->body)->toContain('john@example.com');
    expect($log->body)->toContain('Plan: ');
    expect($log->body)->toContain('Start: ');
    expect($log->body)->toContain('End: ');
});

test('parseTemplate handles template without any placeholders', function () {
    $plainTemplate = EmailTemplate::create([
        'name' => 'Plain Template',
        'subject' => 'Plain Subject',
        'body' => 'Just a plain text body without any placeholders.',
    ]);

    $response = $this->post(route('send.bulk.mail'), [
        'user_ids' => [$this->testUser->id],
        'template_id' => $plainTemplate->id,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('t-success');

    $log = EmailLog::where('user_id', $this->testUser->id)
        ->where('template_id', $plainTemplate->id)
        ->first();
    expect($log)->not->toBeNull();
    expect($log->subject)->toBe('Plain Subject');
    expect($log->body)->toBe('Just a plain text body without any placeholders.');
});

test('parseTemplate does not crash when payment relationship does not exist on User', function () {
    $user = User::factory()->create([
        'name' => 'Payment Test User',
        'email' => 'paymenttest@example.com',
    ]);

    $response = $this->post(route('send.bulk.mail'), [
        'user_ids' => [$user->id],
        'template_id' => $this->template->id,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('t-success');

    $log = EmailLog::where('user_id', $user->id)->first();
    expect($log)->not->toBeNull();
    expect($log->body)->toContain('Payment Test User');
});

test('sendBulkMail creates email logs with correct status', function () {
    $response = $this->post(route('send.bulk.mail'), [
        'user_ids' => [$this->testUser->id],
        'template_id' => $this->template->id,
    ]);

    $response->assertRedirect();

    $log = EmailLog::where('user_id', $this->testUser->id)->first();
    expect($log)->not->toBeNull();
    expect($log->template_id)->toBe($this->template->id);
    expect($log->status)->toBe('sent');
    expect($log->sent_at)->not->toBeNull();
});

test('parseTemplate handles multiple users correctly', function () {
    $user2 = User::factory()->create([
        'name' => 'Jane Smith',
        'email' => 'jane@example.com',
    ]);

    $response = $this->post(route('send.bulk.mail'), [
        'user_ids' => [$this->testUser->id, $user2->id],
        'template_id' => $this->template->id,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('t-success');

    $log1 = EmailLog::where('user_id', $this->testUser->id)->first();
    $log2 = EmailLog::where('user_id', $user2->id)->first();

    expect($log1)->not->toBeNull();
    expect($log2)->not->toBeNull();
    expect($log1->subject)->toContain('John Doe');
    expect($log2->subject)->toContain('Jane Smith');
});
