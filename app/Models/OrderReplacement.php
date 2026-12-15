<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderReplacement extends Model
{
    use HasFactory;

    protected $fillable = [
        'replacement_number',
        'order_id',
        'order_item_id',
        'product_id',
        'user_id',
        'quantity',
        'reason',
        'reason_label',
        'customer_notes',
        'proof_images',
        'status',
        'pickup_date',
        'rider_id',
        'rider_name',
        'rider_phone',
        'reviewed_by',
        'order_manager_notes',
        'rejection_reason',
        'reviewed_at',
        'picked_up_at',
        'completed_at',
    ];

    protected $casts = [
        'quantity'     => 'integer',
        'proof_images' => 'array',
        'pickup_date'  => 'date',
        'reviewed_at'  => 'datetime',
        'picked_up_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    /**
     * Standard Valid Replacement Reasons
     */
    public const VALID_REASONS = [
        'physical_damage' => [
            'label'           => 'Physical Damage / Broken Item',
            'photo_mandatory' => true,
            'description'     => 'Item received with physical crack, breakage, or damaged packaging seal.',
        ],
        'defective_not_working' => [
            'label'           => 'Manufacturing Defect / Product Not Working',
            'photo_mandatory' => false,
            'description'     => 'Product does not power on, function as expected, or has manufacturing defect.',
        ],
        'wrong_item' => [
            'label'           => 'Wrong Item Delivered / Mismatch with Order',
            'photo_mandatory' => false,
            'description'     => 'Item received is different from what was ordered (wrong model, variant, or size).',
        ],
        'missing_parts' => [
            'label'           => 'Missing Accessories / Parts Inside Box',
            'photo_mandatory' => false,
            'description'     => 'Box seal was intact or open, but accessories, manual, or charger were missing.',
        ],
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public static function booted(): void
    {
        static::created(function (self $replacement) {
            if (in_array($replacement->status, ['requested', 'approved', 'pickup_assigned', 'picked_up'], true)) {
                $replacement->holdSellerSettlement();
            }
        });

        static::updated(function (self $replacement) {
            if ($replacement->wasChanged('status')) {
                if (in_array($replacement->status, ['rejected', 'completed', 'cancelled'], true)) {
                    $replacement->releaseSellerSettlementHold();
                } elseif (in_array($replacement->status, ['requested', 'approved', 'pickup_assigned', 'picked_up'], true)) {
                    $replacement->holdSellerSettlement();
                }
            }
        });
    }

    /**
     * Put unpaid SellerSettlement for the replaced item on hold until dispute is resolved.
     */
    public function holdSellerSettlement(): void
    {
        if (!$this->order_item_id) {
            return;
        }

        SellerSettlement::where('order_item_id', $this->order_item_id)
            ->whereIn('status', ['pending_return_window', 'ready_for_payout'])
            ->update([
                'status'       => 'on_hold',
                'payout_notes' => "Held for Replacement #{$this->replacement_number} ({$this->reason_label}).",
            ]);
    }

    /**
     * Release SellerSettlement hold once replacement claim is rejected or exchange completed.
     */
    public function releaseSellerSettlementHold(): void
    {
        if (!$this->order_item_id) {
            return;
        }

        $stillHasOpen = static::where('order_item_id', $this->order_item_id)
            ->where('id', '!=', $this->id)
            ->whereIn('status', ['requested', 'approved', 'pickup_assigned', 'picked_up'])
            ->exists();

        if ($stillHasOpen) {
            return;
        }

        $settlements = SellerSettlement::with('seller')
            ->where('order_item_id', $this->order_item_id)
            ->where('status', 'on_hold')
            ->get();

        foreach ($settlements as $settle) {
            $cycleDays = $settle->seller?->payout_cycle_days ?? 7;
            $nextStatus = $settle->created_at->addDays($cycleDays)->lte(now())
                ? 'ready_for_payout'
                : 'pending_return_window';

            $settle->update([
                'status'       => $nextStatus,
                'payout_notes' => "Hold cleared after Replacement #{$this->replacement_number} ({$this->status}).",
            ]);
        }
    }

    public static function generateReplacementNumber(): string
    {
        return 'REP-' . strtoupper(substr(uniqid(), -6)) . rand(10, 99);
    }
}
