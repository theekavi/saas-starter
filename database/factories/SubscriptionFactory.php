<?php

namespace Database\Factories;

use App\Models\Subscription;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'stripe_customer_id' => 'cus_'.fake()->lexify('????????'),
            'stripe_subscription_id' => 'sub_'.fake()->lexify('????????'),
            'plan' => Subscription::PLAN_STARTER,
            'status' => Subscription::STATUS_ACTIVE,
            'current_period_end' => now()->addMonth(),
        ];
    }
}
