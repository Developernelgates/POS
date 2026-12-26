<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DiningTable extends Model
{
    protected $fillable = ['number', 'area', 'seats', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'seats' => 'integer'];
    }

    /** free, open or billed */
    public function state(): string
    {
        return $this->currentOrder?->status ?? 'free';
    }

    /** The order running on this table now, if any. */
    public function currentOrder(): HasOne
    {
        return $this->hasOne(Order::class, 'active_table_id');
    }
}
