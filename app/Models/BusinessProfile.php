<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessProfile extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'owner_name',
        'phone',
        'email',
        'address',
        'city',
        'state',
        'pincode',
        'gst_registered',
        'gstin',
        'logo_path',
        'invoice_prefix',
        'invoice_footer',
    ];

    protected $casts = [
        'gst_registered' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}