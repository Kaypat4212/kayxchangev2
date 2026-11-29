<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResellerOrder extends Model
{
    protected $fillable = [
        'reseller_profile_id', 'external_reference', 'side', 'asset', 'network', 'amount',
        'customer_reference', 'status', 'quoted_ngn', 'admin_note', 'reviewed_by', 'reviewed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:12',
        'quoted_ngn' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function resellerProfile(): BelongsTo
    {
        return $this->belongsTo(ResellerProfile::class);
    }
}
