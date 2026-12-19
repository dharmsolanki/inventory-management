<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    protected $fillable = [
        'user_id',
        'purchase_seq',
        'purchase_no',
        'purchase_date',
        'supplier_name',
        'bill_no',
        'notes',
        'total',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'total'         => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}