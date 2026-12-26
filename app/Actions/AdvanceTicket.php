<?php

namespace App\Actions;

use App\Enums\Role;
use App\Exceptions\PosError;
use App\Models\KitchenTicket;
use App\Models\User;
use App\Support\Access;
use App\Support\Transaction;

class AdvanceTicket
{
    /** Move a ticket one step: new, accepted, preparing, ready, served. */
    public function handle(User $user, int $ticketId, string $to): void
    {
        // The kitchen cooks, the waiter serves.
        Access::require($user, $to === 'served' ? Role::Waiter : Role::Kitchen);

        Transaction::run(function () use ($ticketId, $to) {
            $ticket = KitchenTicket::whereKey($ticketId)->lockForUpdate()->firstOrFail();

            if ($ticket->status === $to) {
                return; // someone else pressed it a moment ago
            }
            if ((KitchenTicket::NEXT[$ticket->status] ?? null) !== $to) {
                throw new PosError('This order was already updated. The screen now shows the latest status.');
            }

            $ticket->update(['status' => $to]);
        });
    }
}
