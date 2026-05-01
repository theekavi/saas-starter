<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Services\StripeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function __construct(private readonly StripeService $stripe) {}

    public function show(Request $request): JsonResponse
    {
        $workspace = $request->user()->currentWorkspace();
        $subscription = $workspace?->subscription;

        return response()->json([
            'subscription' => $subscription,
            'plans' => array_keys($this->stripe->planPriceMap()),
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan' => 'required|in:'.implode(',', [
                Subscription::PLAN_STARTER,
                Subscription::PLAN_PRO,
                Subscription::PLAN_BUSINESS,
            ]),
        ]);

        $workspace = $request->user()->currentWorkspace();
        abort_unless($workspace, 403, 'No active workspace');

        $session = $this->stripe->createCheckoutSession($workspace, $validated['plan']);

        return response()->json([
            'checkout_url' => $session->url,
            'session_id' => $session->id,
        ]);
    }

    public function portal(Request $request): JsonResponse
    {
        $workspace = $request->user()->currentWorkspace();
        abort_unless($workspace, 403, 'No active workspace');

        $url = $this->stripe->createBillingPortalSession($workspace);

        return response()->json(['portal_url' => $url]);
    }
}
