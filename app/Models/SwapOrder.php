<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SwapOrder extends Model
{
    protected $fillable = [
        'public_id', 'user_id', 'pay_asset', 'receive_asset', 'pay_amount', 'expected_receive_amount',
        'quoted_rate', 'deposit_address', 'deposit_network', 'receive_address', 'receive_network',
        'status', 'quote_expires_at', 'deposit_transaction_hash', 'payout_transaction_hash',
    ];

    protected function casts(): array
    {
        return [
            'pay_amount' => 'decimal:18',
            'expected_receive_amount' => 'decimal:18',
            'quoted_rate' => 'decimal:18',
            'quote_expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
