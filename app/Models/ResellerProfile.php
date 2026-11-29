<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResellerProfile extends Model
{
    protected $fillable = [
        'user_id', 'business_name', 'support_email', 'website_url', 'status',
        'markup_percent', 'monthly_request_limit', 'api_enabled', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'markup_percent' => 'decimal:2',
        'monthly_request_limit' => 'integer',
        'api_enabled' => 'boolean',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(ResellerOrder::class);
    }
}
