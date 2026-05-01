<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Verify our Stripe webhook configuration is correct.
 * (Actual signature verification is done by stripe-php library;
 * here we sanity-check that our config is wired up properly.)
 */
class StripeConfigTest extends TestCase
{
    public function test_stripe_keys_are_configured_in_test_env(): void
    {
        $this->assertNotEmpty(config('services.stripe.secret'));
        $this->assertNotEmpty(config('services.stripe.key'));
        $this->assertNotEmpty(config('services.stripe.webhook_secret'));
    }

    public function test_plan_price_map_contains_all_three_plans(): void
    {
        config([
            'services.stripe.prices.starter' => 'price_starter_test',
            'services.stripe.prices.pro' => 'price_pro_test',
            'services.stripe.prices.business' => 'price_business_test',
        ]);

        // Resolve service via container so we get a fresh instance
        $stripe = app(\App\Services\StripeService::class);
        $map = $stripe->planPriceMap();

        $this->assertArrayHasKey('starter', $map);
        $this->assertArrayHasKey('pro', $map);
        $this->assertArrayHasKey('business', $map);
        $this->assertSame('price_starter_test', $map['starter']);
    }
}
