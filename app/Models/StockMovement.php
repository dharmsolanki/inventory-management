<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'type',
        'qty',
        'balance_after',
        'cost_price',
        'note',
        'reference_type',
        'reference_id',
    ];

    protected $casts = [
        'qty'           => 'decimal:3',
        'balance_after' => 'decimal:3',
        'cost_price'    => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}