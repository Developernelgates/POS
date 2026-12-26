<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItem extends Model
{
    protected $fillable = ['category_id', 'name', 'price', 'tax_percent', 'is_veg', 'available', 'active', 'photo'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'is_veg' => 'boolean', 'available' => 'boolean', 'active' => 'boolean'];
    }

    public function photoUrl(): ?string
    {
        $photo = $this->attributes['photo'] ?? null;

        return $photo ? '/uploads/menu/'.$photo : null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
