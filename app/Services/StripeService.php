<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\Workspace;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\Customer;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeService
{
    public function __construct(
        private readonly StripeClient $stripe,
        private readonly AuditService $audit,
    ) {}

    /**
     * Map our internal plan keys to Stripe price IDs.
     *
     * @return array<string, string>
     */
    public function planPriceMap(): array
    {
        return [
            Subscription::PLAN_STARTER => config('services.stripe.prices.starter'),
            Subscription::PLAN_PRO => config('services.stripe.prices.pro'),
            Subscription::PLAN_BUSINESS => config('services.stripe.prices.business'),
        ];
    }

    public function ensureCustomer(Workspace $workspace): string
    {
        $subscription = $workspace->subscription;

        if ($subscription?->stripe_customer_id) {
            return $subscription->stripe_customer_id;
        }

        /** @var Customer $customer */
        $customer = $this->stripe->customers->create([
            'email' => $workspace->owner->email,
            'name' => $workspace->name,
            'metadata' => ['workspace_id' => $workspace->id],
        ]);

        Subscription::updateOrCreate(
            ['workspace_id' => $workspace->id],
            ['stripe_customer_id' => $customer->id, 'plan' => Subscription::PLAN_STARTER, 'status' => Subscription::STATUS_INCOMPLETE],
        );

        return $customer->id;
    }

    public function createCheckoutSession(Workspace $workspace, string $plan): CheckoutSession
    {
        $priceMap = $this->planPriceMap();
        if (! isset($priceMap[$plan])) {
            throw new \InvalidArgumentException("Unknown plan: {$plan}");
        }

        $customerId = $this->ensureCustomer($workspace);

        return $this->stripe->checkout->sessions->create([
            'mode' => 'subscription',
            'customer' => $customerId,
            'line_items' => [['price' => $priceMap[$plan], 'quantity' => 1]],
            'subscription_data' => [
                'trial_period_days' => (int) config('services.stripe.trial_days', 14),
                'metadata' => ['workspace_id' => $workspace->id, 'plan' => $plan],
            ],
            'success_url' => config('app.url').'/billing/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => config('app.url').'/billing/canceled',
            'allow_promotion_codes' => true,
        ]);
    }

    public function createBillingPortalSession(Workspace $workspace): string
    {
        $subscription = $workspace->subscription;
        if (! $subscription?->stripe_customer_id) {
            throw new \RuntimeException('No Stripe customer for workspace');
        }

        $session = $this->stripe->billingPortal->sessions->create([
            'customer' => $subscription->stripe_customer_id,
            'return_url' => config('app.url').'/billing',
        ]);

        return $session->url;
    }

    /**
     * Verify Stripe webhook signature and return the event.
     * Throws on invalid signature.
     */
    public function verifyWebhook(string $payload, string $signature): \Stripe\Event
    {
        return Webhook::constructEvent(
            $payload,
            $signature,
            config('services.stripe.webhook_secret'),
        );
    }

    /**
     * Update local subscription state from a Stripe subscription object.
     */
    public function syncSubscription(\Stripe\Subscription $stripeSub): Subscription
    {
        $workspaceId = $stripeSub->metadata->workspace_id ?? null;
        if (! $workspaceId) {
            throw new \RuntimeException("No workspace_id in Stripe subscription {$stripeSub->id}");
        }

        $plan = $stripeSub->metadata->plan ?? Subscription::PLAN_STARTER;

        $subscription = Subscription::updateOrCreate(
            ['workspace_id' => $workspaceId],
            [
                'stripe_customer_id' => $stripeSub->customer,
                'stripe_subscription_id' => $stripeSub->id,
                'plan' => $plan,
                'status' => $stripeSub->status,
                'trial_ends_at' => $stripeSub->trial_end ? now()->setTimestamp($stripeSub->trial_end) : null,
                'current_period_end' => $stripeSub->current_period_end
                    ? now()->setTimestamp($stripeSub->current_period_end)
                    : null,
                'canceled_at' => $stripeSub->canceled_at
                    ? now()->setTimestamp($stripeSub->canceled_at)
                    : null,
            ],
        );

        $this->audit->log(
            "subscription.{$stripeSub->status}",
            $subscription,
            ['plan' => $plan, 'status' => $stripeSub->status],
            workspace: $subscription->workspace,
        );

        return $subscription;
    }
}
