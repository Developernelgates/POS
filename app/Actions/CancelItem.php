<?php

namespace App\Actions;

use App\Enums\Role;
use App\Exceptions\PosError;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\Access;
use App\Support\Transaction;
use App\Support\Money;

class CancelItem
{
    /**
     * Cancel an item that was sent to the kitchen. A reason is always needed.
     * Waiters may cancel only until the kitchen accepts it. After that, only the admin.
     */
    public function handle(User $user, int $itemId, string $reason): void
    {
        Access::require($user, Role::Waiter);

        $reason = trim($reason);
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            throw new PosError('Write a short reason for cancelling.');
        }

        Transaction::run(function () use ($user, $itemId, $reason) {
            $item = OrderItem::findOrFail($itemId);
            $order = Order::whereKey($item->order_id)->lockForUpdate()->firstOrFail();
            $ticket = $item->ticket()->lockForUpdate()->firstOrFail();
            $item->refresh();

            if ($item->cancelled_at) {
                return;
            }
            if ($order->status !== 'open') {
                throw new PosError('The bill is already made, so items cannot be cancelled.');
            }
            if ($ticket->status !== 'new' && $user->role !== Role::Admin) {
                throw new PosError('The kitchen has started this order. Only the admin can cancel it now.');
            }

            $item->update(['cancelled_at' => now(), 'cancelled_by' => $user->id, 'cancel_reason' => $reason]);

            AuditLog::record($user, 'item.cancelled', sprintf(
                'Table %s: %d x %s (%s). Reason: %s',
                $order->table->number, $item->quantity, $item->name, Money::format($item->lineTotal()), $reason,
            ));

            // Whole ticket cancelled: tell the kitchen to stop.
            if ($ticket->status !== 'served' && $ticket->items()->whereNull('cancelled_at')->doesntExist()) {
                $ticket->update(['status' => 'cancelled']);
            }

            // Nothing left on the order: free the table.
            if ($order->activeItems()->doesntExist()) {
                $order->close('cancelled');
            }
        });
    }
}
