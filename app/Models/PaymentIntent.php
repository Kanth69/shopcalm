<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentIntent extends Model
{
    use HasFactory;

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
