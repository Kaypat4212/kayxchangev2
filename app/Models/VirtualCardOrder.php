<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VirtualCardOrder extends Model
{
    protected $guarded = [];
    protected $casts = ['processed_at' => 'datetime', 'requested_cardholder_name' => 'encrypted', 'requested_billing_address' => 'encrypted:array'];
    public function user() { return $this->belongsTo(User::class); }
    public function card() { return $this->belongsTo(VirtualCard::class, 'virtual_card_id'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
}
