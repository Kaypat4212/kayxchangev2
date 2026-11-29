<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VirtualCard extends Model
{
    protected $guarded = [];
    protected $casts = ['card_details' => 'encrypted:array', 'balance_usd' => 'decimal:2'];
    public function user() { return $this->belongsTo(User::class); }
    public function orders() { return $this->hasMany(VirtualCardOrder::class); }
}
