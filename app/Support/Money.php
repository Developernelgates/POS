<?php

namespace App\Support;

use App\Exceptions\PosError;

class Money
{
    /** 12050 becomes "₹120.50" */
    public static function format(int $paise): string
    {
        $sign = $paise < 0 ? '-' : '';
        $rupees = (string) intdiv(abs($paise), 100);
        $rest = str_pad((string) (abs($paise) % 100), 2, '0', STR_PAD_LEFT);

        // Indian commas: 12,34,567
        if (strlen($rupees) > 3) {
            $rupees = preg_replace('/\B(?=(\d{2})+$)/', ',', substr($rupees, 0, -3)).','.substr($rupees, -3);
        }

        return $sign.'₹'.$rupees.'.'.$rest;
    }

    /** 12050 becomes "120.50", for input boxes */
    public static function input(int $paise): string
    {
        return intdiv($paise, 100).'.'.str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);
    }

    /** "120.5" becomes 12050 */
    public static function toPaise(string|int|null $rupees): int
    {
        $text = str_replace([',', '₹', ' '], '', (string) $rupees);

        if (! preg_match('/^(\d{1,7})(?:\.(\d{1,2}))?$/', $text, $m)) {
            throw new PosError('Enter a valid amount, for example 120 or 120.50.');
        }

        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }
}
