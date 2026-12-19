<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'product_id',
        'name',
        'barcode',
        'hsn_code',
        'unit',
        'qty',
        'price',
        'discount_type',
        'discount_value',
        'discount_amount',
        'bill_discount_share',
        'gst_rate',
        'taxable_amount',
        'cgst',
        'sgst',
        'igst',
        'line_total',
    ];

    protected $casts = [
        'qty'            => 'decimal:3',
        'price'          => 'decimal:2',
        'discount_value'  => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'gst_rate'       => 'decimal:2',
        'taxable_amount' => 'decimal:2',
        'cgst'           => 'decimal:2',
        'sgst'           => 'decimal:2',
        'igst'           => 'decimal:2',
        'line_total'     => 'decimal:2',
        'bill_discount_share' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function getTotalDiscountAttribute(): float
    {
        return (float) $this->discount_amount + (float) $this->bill_discount_share;
    }
}