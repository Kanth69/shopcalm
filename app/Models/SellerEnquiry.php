<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerEnquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'mobile_number',
        'email',
        'shop_name',
        'category_id',
        'city',
        'pincode',
        'notes',
        'status',
        'converted_seller_id',
        'handled_by',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function convertedSeller(): BelongsTo
    {
        return $this->belongsTo(SellerProfile::class, 'converted_seller_id');
    }

    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
