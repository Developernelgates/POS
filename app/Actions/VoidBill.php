<?php

namespace App\Actions;

use App\Exceptions\PosError;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\User;
use App\Support\Access;
use App\Support\Transaction;
use App\Support\Money;

class VoidBill
{
    /** Admin only. Cancels an unpaid bill and opens the order again. The bill number stays on record. */
    public function handle(User $user, int $billId, string $reason): void
    {
        Access::require($user); // no roles listed = admin only

        $reason = trim($reason);
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            throw new PosError('Write a short reason for cancelling the bill.');
        }

        Transaction::run(function () use ($user, $billId, $reason) {
            $bill = Bill::whereKey($billId)->lockForUpdate()->firstOrFail();

            if ($bill->status !== 'unpaid' || $bill->payments()->exists()) {
                throw new PosError('A bill with a payment cannot be cancelled.');
            }

            $bill->update(['status' => 'void', 'void_reason' => $reason]);
            $bill->order->update(['status' => 'open']);

            AuditLog::record($user, 'bill.void', "Bill {$bill->number} (".Money::format($bill->total)."). Reason: {$reason}");
        });
    }
}
