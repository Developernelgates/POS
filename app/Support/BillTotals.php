<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Works out a bill. Nothing is saved here, so it is easy to test.
 *
 * Prices are before GST. The discount is shared across items before GST is added.
 */
readonly class BillTotals
{
    private function __construct(
        public int $subtotal,
        public int $discount,
        public int $cgst,
        public int $sgst,
        public int $roundOff,
        public int $total,
        /** @var array<string, array{taxable: int, half_tax: int}> keyed by GST percent */
        public array $taxLines,
    ) {}

    /** @param Collection<int, \App\Models\OrderItem> $items */
    public static function for(Collection $items, int $discount = 0): self
    {
        $groups = $items
            ->groupBy(fn ($item) => number_format((float) $item->tax_percent, 2, '.', ''))
            ->map(fn ($group) => $group->sum(fn ($item) => $item->price * $item->quantity))
            ->sortKeys();

        $subtotal = (int) $groups->sum();
        $discount = min(max($discount, 0), $subtotal);

        $amountLeft = $subtotal;
        $discountLeft = $discount;
        $half = 0;
        $lines = [];

        foreach ($groups as $percent => $amount) {
            // Share of what is left, so the shares always add up to the exact discount.
            $share = $amountLeft > 0 ? (int) round($discountLeft * $amount / $amountLeft) : 0;
            $amountLeft -= $amount;
            $discountLeft -= $share;

            $taxable = $amount - $share;
            $halfTax = (int) round($taxable * (float) $percent / 200); // half CGST, half SGST
            $half += $halfTax;
            $lines[$percent] = ['taxable' => $taxable, 'half_tax' => $halfTax];
        }

        $exact = $subtotal - $discount + 2 * $half;
        $total = (int) round($exact / 100) * 100; // nearest rupee

        return new self($subtotal, $discount, $half, $half, $total - $exact, $total, $lines);
    }
}
