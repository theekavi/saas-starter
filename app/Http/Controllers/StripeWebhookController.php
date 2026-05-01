<?php

namespace App\Http\Controllers;

use App\Services\StripeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends Controller
{
    public function __construct(private readonly StripeService $stripe) {}

    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature') ?? '';

        try {
            $event = $this->stripe->verifyWebhook($payload, $signature);
        } catch (SignatureVerificationException $e) {
            Log::warning('stripe.webhook.invalid_signature', ['err' => $e->getMessage()]);
            return response()->json(['error' => 'invalid signature'], 400);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => 'invalid payload'], 400);
        }

        // Idempotency: skip events we've already processed.
        // Stripe will retry up to 3 days; we only act once.
        $alreadyProcessed = DB::table('processed_stripe_events')
            ->where('event_id', $event->id)
            ->exists();

        if ($alreadyProcessed) {
            return response()->json(['status' => 'already_processed']);
        }

        try {
            $this->dispatch($event);

            DB::table('processed_stripe_events')->insert([
                'event_id' => $event->id,
                'event_type' => $event->type,
                'processed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Don't mark processed — let Stripe retry.
            Log::error('stripe.webhook.handler_failed', [
                'event_id' => $event->id,
                'event_type' => $event->type,
                'err' => $e->getMessage(),
            ]);
            return response()->json(['error' => 'handler error'], 500);
        }

        return response()->json(['status' => 'ok']);
    }

    private function dispatch(\Stripe\Event $event): void
    {
        match ($event->type) {
            'customer.subscription.created',
            'customer.subscription.updated',
            'customer.subscription.deleted',
            'customer.subscription.trial_will_end' => $this->stripe->syncSubscription($event->data->object),

            // Add more handlers as your product grows:
            // 'invoice.payment_succeeded' => ...
            // 'invoice.payment_failed' => ...

            default => Log::info('stripe.webhook.unhandled', ['type' => $event->type, 'id' => $event->id]),
        };
    }
}
