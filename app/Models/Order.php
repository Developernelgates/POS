<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = ['dining_table_id', 'waiter_id', 'status', 'active_table_id', 'closed_at'];

    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function waiter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'waiter_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(KitchenTicket::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Items the customer must pay for. */
    public function activeItems(): HasMany
    {
        return $this->items()->whereNull('cancelled_at');
    }

    /** The current bill. Void bills are kept in the database but not returned here. */
    public function bill(): HasOne
    {
        return $this->hasOne(Bill::class)->where('status', '!=', 'void');
    }

    /** Finish the order and free the table. */
    public function close(string $status): void
    {
        $this->update(['status' => $status, 'active_table_id' => null, 'closed_at' => now()]);
    }
}
