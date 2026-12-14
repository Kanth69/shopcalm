<?php

namespace Tests\Feature;

use App\Models\PaymentIntent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentIntentPruningTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_prune_cleans_old_expired_failed_and_abandoned_intents_while_keeping_paid_and_recent(): void
    {
        $user = User::factory()->create(['status' => 'Active']);

        // 1. Should be pruned: 15-day-old expired intent
        $oldExpired = PaymentIntent::create([
            'user_id' => $user->id,
            'intent_reference' => 'INT-OLD-EXP',
            'amount' => 500,
            'status' => 'expired',
            'checkout_payload' => ['cart_items' => []],
            'expires_at' => now()->subDays(15),
        ]);
        $oldExpired->forceFill(['created_at' => now()->subDays(15)])->saveQuietly();

        // 2. Should be pruned: 15-day-old failed intent
        $oldFailed = PaymentIntent::create([
            'user_id' => $user->id,
            'intent_reference' => 'INT-OLD-FAIL',
            'amount' => 500,
            'status' => 'failed',
            'checkout_payload' => ['cart_items' => []],
            'expires_at' => now()->subDays(15),
        ]);
        $oldFailed->forceFill(['created_at' => now()->subDays(15)])->saveQuietly();

        // 3. Should be pruned: pending intent expired 8 days ago
        $abandonedPending = PaymentIntent::create([
            'user_id' => $user->id,
            'intent_reference' => 'INT-OLD-PEND',
            'amount' => 500,
            'status' => 'pending',
            'checkout_payload' => ['cart_items' => []],
            'expires_at' => now()->subDays(8),
        ]);

        // 4. Should be KEPT: paid intent even if 30 days old
        $oldPaid = PaymentIntent::create([
            'user_id' => $user->id,
            'intent_reference' => 'INT-OLD-PAID',
            'amount' => 500,
            'status' => 'paid',
            'checkout_payload' => ['cart_items' => []],
            'expires_at' => now()->subDays(30),
        ]);
        $oldPaid->forceFill(['created_at' => now()->subDays(30)])->saveQuietly();

        // 5. Should be KEPT: recent pending & recent expired intents
        $recentPending = PaymentIntent::create([
            'user_id' => $user->id,
            'intent_reference' => 'INT-REC-PEND',
            'amount' => 500,
            'status' => 'pending',
            'checkout_payload' => ['cart_items' => []],
            'expires_at' => now()->addMinutes(20),
        ]);

        $recentExpired = PaymentIntent::create([
            'user_id' => $user->id,
            'intent_reference' => 'INT-REC-EXP',
            'amount' => 500,
            'status' => 'expired',
            'checkout_payload' => ['cart_items' => []],
            'expires_at' => now()->subDays(2),
        ]);

        $this->artisan('model:prune', ['--model' => [PaymentIntent::class]])
            ->assertExitCode(0);

        $this->assertDatabaseMissing('payment_intents', ['id' => $oldExpired->id]);
        $this->assertDatabaseMissing('payment_intents', ['id' => $oldFailed->id]);
        $this->assertDatabaseMissing('payment_intents', ['id' => $abandonedPending->id]);

        $this->assertDatabaseHas('payment_intents', ['id' => $oldPaid->id]);
        $this->assertDatabaseHas('payment_intents', ['id' => $recentPending->id]);
        $this->assertDatabaseHas('payment_intents', ['id' => $recentExpired->id]);
    }
}
