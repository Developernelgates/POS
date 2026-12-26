<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public const DEFAULTS = [
        'restaurant_name' => 'My Restaurant',
        'address' => '',
        'phone' => '',
        'gstin' => '',
        'bill_prefix' => 'INV',
        'cashier_discount_limit' => '10', // percent
        'bill_footer' => 'Thank you! Please visit again.',
    ];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['key', 'value'];

    /** @return array<string, string> every setting, with defaults filled in */
    public static function allValues(): array
    {
        return array_merge(self::DEFAULTS, self::pluck('value', 'key')->map(fn ($v) => (string) $v)->all());
    }
}
