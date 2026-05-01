<?php

use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

// --- Public ---

// Stripe webhooks (CSRF disabled, signature-verified)
Route::post('/webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');

Route::middleware('auth:sanctum')->group(function () {
    // Workspaces
    Route::apiResource('workspaces', WorkspaceController::class);

    // Invitations
    Route::post('/workspaces/{workspace}/invitations', [InvitationController::class, 'store']);
    Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept']);

    // Projects (auto-scoped to current workspace)
    Route::apiResource('projects', ProjectController::class);

    // Subscriptions
    Route::get('/subscription', [SubscriptionController::class, 'show']);
    Route::post('/subscription/checkout', [SubscriptionController::class, 'checkout']);
    Route::post('/subscription/portal', [SubscriptionController::class, 'portal']);
});
