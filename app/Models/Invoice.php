<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\BelongsToStore;

class Invoice extends Model
{
    use BelongsToStore;
    public const PAYMENT_METHODS = ['cash', 'upi', 'card'];

    public const SNAPSHOT_FIELDS = ['name', 'phone', 'email', 'address', 'city', 'state', 'pincode', 'gstin', 'logo_path', 'invoice_footer'];

    public function printProfile(): ?BusinessProfile
    {
        return $this->business_snapshot
            ? (new BusinessProfile())->forceFill($this->business_snapshot)
            : null;
    }

    protected $fillable = [
        'user_id',
        'customer_id',
        'invoice_seq',
        'invoice_no',
        'invoice_date',
        'customer_name',
        'customer_phone',
        'customer_gstin',
        'customer_state',
        'is_gst_invoice',
        'is_igst',
        'discount_total',
        'bill_discount_type',
        'bill_discount_value',
        'bill_discount_amount',
        'taxable_total',
        'cgst_total',
        'sgst_total',
        'igst_total',
        'tax_total',
        'round_off',
        'total',
        'payment_method',
        'notes',
        'status',
        'cancelled_at',
        'cancel_reason',
        'store_id',
        'created_by',
        'business_snapshot',
    ];

    protected $casts = [
        'invoice_date'   => 'date',
        'is_gst_invoice' => 'boolean',
        'is_igst'        => 'boolean',
        'discount_total' => 'decimal:2',
        'taxable_total'  => 'decimal:2',
        'cgst_total'     => 'decimal:2',
        'sgst_total'     => 'decimal:2',
        'igst_total'     => 'decimal:2',
        'tax_total'      => 'decimal:2',
        'round_off'      => 'decimal:2',
        'total'          => 'decimal:2',
        'cancelled_at'   => 'datetime',
        'bill_discount_value'  => 'decimal:2',
        'bill_discount_amount' => 'decimal:2',
        'business_snapshot' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
