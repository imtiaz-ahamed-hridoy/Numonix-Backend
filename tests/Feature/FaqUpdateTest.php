<?php

use App\Models\Faq;
use App\Models\User;

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

    // Create an admin user and authenticate
    $this->admin = User::factory()->create([
        'role' => 'Admin',
        'status' => 'active',
    ]);

    $this->actingAs($this->admin);

    // Create a test FAQ
    $this->faq = Faq::create([
        'section' => 'General',
        'question' => 'Original question?',
        'answer' => 'Original answer.',
        'status' => 'Active',
    ]);
});

test('faq update route captures the id parameter and updates the record', function () {
    $response = $this->post(route('faq.update', $this->faq->id), [
        'section' => 'Billing',
        'question' => 'Updated question?',
        'answer' => 'Updated answer content.',
        'status' => 'Inactive',
    ]);

    $response->assertRedirect(route('faq.index'));
    $response->assertSessionHas('t-success');

    $this->assertDatabaseHas('faqs', [
        'id' => $this->faq->id,
        'section' => 'Billing',
        'question' => 'Updated question?',
        'answer' => 'Updated answer content.',
        'status' => 'Inactive',
    ]);
});

test('faq update fails validation with missing required fields', function () {
    $response = $this->post(route('faq.update', $this->faq->id), [
        'section' => 'General',
    ]);

    $response->assertSessionHasErrors(['question', 'answer', 'status']);

    $this->assertDatabaseHas('faqs', [
        'id' => $this->faq->id,
        'question' => 'Original question?',
    ]);
});

test('faq update with non-existent id returns 404', function () {
    $response = $this->post(route('faq.update', 99999), [
        'section' => 'General',
        'question' => 'Test?',
        'answer' => 'Test answer.',
        'status' => 'Active',
    ]);

    $response->assertStatus(404);
});

test('faq update can toggle status', function () {
    $this->post(route('faq.update', $this->faq->id), [
        'section' => 'General',
        'question' => 'Test question?',
        'answer' => 'Test answer.',
        'status' => 'Inactive',
    ]);

    $this->assertDatabaseHas('faqs', [
        'id' => $this->faq->id,
        'status' => 'Inactive',
    ]);

    $this->post(route('faq.update', $this->faq->id), [
        'section' => 'General',
        'question' => 'Test question?',
        'answer' => 'Test answer.',
        'status' => 'Active',
    ]);

    $this->assertDatabaseHas('faqs', [
        'id' => $this->faq->id,
        'status' => 'Active',
    ]);
});
