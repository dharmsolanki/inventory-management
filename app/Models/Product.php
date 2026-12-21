<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Concerns\BelongsToStore;

class Product extends Model
{
    use SoftDeletes, BelongsToStore;

    public const UNITS = ['pcs', 'kg', 'g', 'litre', 'ml', 'box', 'pack', 'dozen', 'meter'];

    public const GST_RATES = ['0', '0.25', '3', '5', '18', '40'];

    protected $fillable = [
        'user_id',
        'name',
        'group_name',
        'variant_label',
        'image_path',
        'sku',
        'barcode',
        'unit',
        'price',
        'cost_price',
        'stock_qty',
        'low_stock_alert',
        'hsn_code',
        'gst_rate',
        'is_active',
    ];

    protected $casts = [
        'price'           => 'decimal:2',
        'cost_price'      => 'decimal:2',
        'stock_qty'       => 'decimal:3',
        'low_stock_alert' => 'decimal:3',
        'gst_rate'        => 'decimal:2',
        'is_active'       => 'boolean',
    ];

    protected static function booted(): void
    {
        // auto barcode: product id, 8 digits. id globally unique => barcode unique.
        static::created(function (Product $product) {
            if (! $product->barcode) {
                $product->barcode = str_pad((string) $product->id, 8, '0', STR_PAD_LEFT);
                $product->saveQuietly();
            }
        });
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(): bool
    {
        return $this->low_stock_alert > 0 && $this->stock_qty <= $this->low_stock_alert;
    }
}