<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformNavLink extends Model
{
    protected $fillable = ['label', 'url', 'icon', 'audience', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];
}
