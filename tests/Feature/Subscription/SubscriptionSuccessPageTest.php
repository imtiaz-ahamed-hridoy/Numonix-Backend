<?php

namespace Tests\Feature\Subscription;

use Tests\TestCase;

class SubscriptionSuccessPageTest extends TestCase
{
    public function test_checkout_return_page_does_not_claim_payment_or_tier_access_before_webhook_processing(): void
    {
        $response = $this->get('/subscription/success');

        $response->assertOk()
            ->assertSee('Checkout received')
            ->assertSee('Thanks for choosing NumoniX')
            ->assertSee('after NumoniX receives and processes the payment confirmation')
            ->assertDontSee('Payment Successful')
            ->assertDontSee('All premium lessons');

        $decodedHtml = html_entity_decode($response->getContent(), ENT_QUOTES | ENT_HTML5);

        $this->assertStringNotContainsString("£25/month Founder's rate", $decodedHtml);
        $this->assertStringNotContainsString('Tier 2 membership features', $decodedHtml);
    }
}
