<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    protected $fillable = [
        'order_id', 'number', 'status', 'subtotal', 'discount', 'discount_reason', 'cgst', 'sgst',
        'round_off', 'total', 'created_by', 'paid_at', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer', 'discount' => 'integer', 'cgst' => 'integer', 'sgst' => 'integer',
            'round_off' => 'integer', 'total' => 'integer', 'paid_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function balance(): int
    {
        return $this->total - (int) $this->payments()->sum('amount');
    }
}
