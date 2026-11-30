<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SellerProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'legal_business_name',
        'shop_name',
        'slug',
        'business_type',
        'category_id',
        'logo',
        'banner',
        'about_shop',
        'gstin',
        'pan_number',
        'gst_certificate_file',
        'pan_card_file',
        'is_gst_verified',
        'bank_account_holder_name',
        'bank_name',
        'bank_account_number',
        'bank_ifsc_code',
        'bank_cheque_file',
        'is_bank_verified',
        'pickup_contact_person',
        'pickup_mobile',
        'pickup_address_line1',
        'pickup_address_line2',
        'pickup_city',
        'pickup_state',
        'pickup_pincode',
        'latitude',
        'longitude',
        'custom_commission_percentage',
        'payout_cycle_days',
        'status',
        'rejection_reason',
        'approved_by',
        'approved_at',
        'suspended_reason',
        'rating',
        'total_orders_fulfilled',
    ];

    protected $casts = [
        'is_gst_verified'  => 'boolean',
        'is_bank_verified' => 'boolean',
        'latitude'         => 'decimal:8',
        'longitude'        => 'decimal:8',
        'custom_commission_percentage' => 'decimal:2',
        'payout_cycle_days' => 'integer',
        'rating'           => 'decimal:2',
        'total_orders_fulfilled' => 'integer',
        'approved_at'      => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function ($profile) {
            if (empty($profile->slug) && !empty($profile->shop_name)) {
                $slug = Str::slug($profile->shop_name);
                $originalSlug = $slug;
                $count = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = "{$originalSlug}-{$count}";
                    $count++;
                }
                $profile->slug = $slug;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'seller_id');
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(SellerSettlement::class, 'seller_id');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending_approval';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function getEffectiveCommissionPercentage(): float
    {
        if (!is_null($this->custom_commission_percentage)) {
            return (float) $this->custom_commission_percentage;
        }
        // Default marketplace commission (10.0%)
        return 10.0;
    }
}
