<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentIntent extends Model
{
    use HasFactory, MassPrunable;

    /**
     * Get the prunable model query for expired, failed, or long-abandoned payment intents.
     * Preserves all 'paid' intents for audit and reconciliation.
     */
    public function prunable(): Builder
    {
        return static::where(function (Builder $query) {
            $query->whereIn('status', ['expired', 'failed'])
                ->where('created_at', '<=', now()->subDays(14));
        })->orWhere(function (Builder $query) {
            $query->where('status', 'pending')
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now()->subDays(7));
        });
    }

    protected $fillable = [
        'user_id',
        'intent_reference',
        'razorpay_order_id',
        'razorpay_payment_id',
        'amount',
        'status',
        'checkout_payload',
        'order_id',
        'failure_reason',
        'expires_at',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'checkout_payload' => 'array',
        'expires_at'       => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
