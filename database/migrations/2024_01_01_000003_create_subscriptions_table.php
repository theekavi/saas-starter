<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('stripe_customer_id')->nullable()->index();
            $table->string('stripe_subscription_id')->nullable()->unique();
            $table->string('plan')->default('starter');
            $table->string('status')->default('incomplete');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
            $table->unique('workspace_id');
        });

        // Idempotency table for Stripe webhooks — prevents double-processing
        // when Stripe retries the same event.
        Schema::create('processed_stripe_events', function (Blueprint $table) {
            $table->string('event_id')->primary();
            $table->string('event_type');
            $table->timestamp('processed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_stripe_events');
        Schema::dropIfExists('subscriptions');
    }
};
