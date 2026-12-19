<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WithdrawalRecipient extends Model
{
    protected $fillable = [
        'user_id', 'label', 'bank_name', 'bank_code', 'account_name', 'account_number',
    ];

    protected $hidden = ['account_number'];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'first_used_at' => 'datetime',
            'first_use_hold_until' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
