<?php

namespace App\Actions;

use App\Enums\Role;
use App\Exceptions\PosError;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Support\Access;
use App\Support\Transaction;
use App\Support\BillTotals;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

class CreateBill
{
    /** @param int $discount in paise */
    public function handle(User $user, int $orderId, int $discount = 0, string $discountReason = ''): Bill
    {
        Access::require($user, Role::Cashier);

        return Transaction::run(function () use ($user, $orderId, $discount, $discountReason) {
            $order = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();

            if ($order->status === 'billed') {
                return $order->bill; // someone else made it a moment ago
            }
            if ($order->status !== 'open') {
                throw new PosError('This order is already closed.');
            }

            $items = $order->activeItems()->get();
            if ($items->isEmpty()) {
                throw new PosError('There is nothing to bill.');
            }

            $settings = Setting::allValues();
            $totals = BillTotals::for($items, $discount);
            $discountReason = mb_substr(trim($discountReason), 0, 150);

            if ($discount > $totals->subtotal) {
                throw new PosError('The discount is more than the bill.');
            }
            if ($discount > 0) {
                $limit = (int) $settings['cashier_discount_limit'];

                if ($user->role !== Role::Admin && $discount * 100 > $totals->subtotal * $limit) {
                    throw new PosError("You can give up to {$limit}% discount. Ask the admin for more.");
                }
                if ($discountReason === '') {
                    throw new PosError('Write a reason for the discount.');
                }
            }

            $bill = Bill::create([
                'order_id' => $order->id,
                'number' => $this->nextNumber($settings['bill_prefix']),
                'subtotal' => $totals->subtotal,
                'discount' => $totals->discount,
                'discount_reason' => $discountReason ?: null,
                'cgst' => $totals->cgst,
                'sgst' => $totals->sgst,
                'round_off' => $totals->roundOff,
                'total' => $totals->total,
                'created_by' => $user->id,
            ]);

            $order->update(['status' => 'billed']);

            if ($discount > 0) {
                AuditLog::record($user, 'bill.discount', "Bill {$bill->number}: ".Money::format($discount)." discount. Reason: {$discountReason}");
            }

            // A 100% discount leaves nothing to pay.
            if ($bill->total === 0) {
                $bill->update(['status' => 'paid', 'paid_at' => now()]);
                $order->close('paid');
            }

            return $bill;
        });
    }

    /** INV/2627/00001. Restarts every 1 April. Runs inside the transaction, so no number is skipped. */
    private function nextNumber(string $prefix): string
    {
        $start = now()->month >= 4 ? now()->year : now()->year - 1;
        $year = sprintf('%02d%02d', $start % 100, ($start + 1) % 100);

        DB::table('bill_counters')->insertOrIgnore(['financial_year' => $year, 'last_number' => 0]);
        DB::table('bill_counters')->where('financial_year', $year)->increment('last_number');
        $number = DB::table('bill_counters')->where('financial_year', $year)->value('last_number');

        return sprintf('%s/%s/%05d', $prefix, $year, $number);
    }
}
