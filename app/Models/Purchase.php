<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToStore;

class Purchase extends Model
{
    use BelongsToStore;
    protected $fillable = [
        'user_id',
        'purchase_seq',
        'purchase_no',
        'purchase_date',
        'supplier_name',
        'bill_no',
        'notes',
        'total',
        'store_id',
        'created_by',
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