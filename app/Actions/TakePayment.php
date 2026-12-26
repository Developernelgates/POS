<?php

namespace App\Actions;

use App\Enums\Role;
use App\Exceptions\PosError;
use App\Models\Bill;
use App\Models\Payment;
use App\Models\User;
use App\Support\Access;
use App\Support\Transaction;
use App\Support\Money;

class TakePayment
{
    public const METHODS = ['cash' => 'Cash', 'upi' => 'UPI', 'card' => 'Card'];

    /**
     * Record money received. Call it more than once to split a bill.
     *
     * @param  int  $expectedBalance  the balance shown on the cashier's screen, so a double tap is refused
     */
    public function handle(User $user, int $billId, string $method, int $amount, int $expectedBalance, string $reference = ''): Payment
    {
        Access::require($user, Role::Cashier);

        if (! isset(self::METHODS[$method])) {
            throw new PosError('Choose cash, UPI or card.');
        }

        return Transaction::run(function () use ($user, $billId, $method, $amount, $expectedBalance, $reference) {
            $bill = Bill::whereKey($billId)->lockForUpdate()->firstOrFail();

            if ($bill->status !== 'unpaid') {
                throw new PosError('This bill is already closed.');
            }

            $balance = $bill->balance();
            if ($balance !== $expectedBalance) {
                throw new PosError('A payment was just added. Check the new balance.');
            }
            if ($amount < 1 || $amount > $balance) {
                throw new PosError('Enter an amount up to '.Money::format($balance).'.');
            }

            $payment = $bill->payments()->create([
                'method' => $method,
                'amount' => $amount,
                'reference' => mb_substr(trim($reference), 0, 60) ?: null,
                'received_by' => $user->id,
            ]);

            if ($amount === $balance) {
                $bill->update(['status' => 'paid', 'paid_at' => now()]);
                $bill->order->close('paid');
            }

            return $payment;
        });
    }
}
