<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerSettlement extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_id',
        'order_id',
        'order_item_id',
        'gross_amount',
        'commission_percentage',
        'commission_amount',
        'gateway_fee',
        'shipping_fee',
        'net_payable',
        'status',
        'payout_reference_id',
        'payout_notes',
        'processed_by',
        'paid_at',
    ];

    protected $casts = [
        'gross_amount'          => 'decimal:2',
        'commission_percentage' => 'decimal:2',
        'commission_amount'     => 'decimal:2',
        'gateway_fee'           => 'decimal:2',
        'shipping_fee'          => 'decimal:2',
        'net_payable'           => 'decimal:2',
        'paid_at'               => 'datetime',
    ];

    public function seller(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class, 'seller_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
