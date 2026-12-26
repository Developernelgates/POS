<?php

namespace App\Actions;

use App\Enums\Role;
use App\Exceptions\PosError;
use App\Models\DiningTable;
use App\Models\KitchenTicket;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Support\Access;
use App\Support\Transaction;

class PlaceOrder
{
    /**
     * Send items to the kitchen. Starts an order if the table is free.
     *
     * @param  array<int, array{menu_item_id: int, quantity: int, notes: ?string}>  $lines
     * @param  string  $token  unique per cart, so pressing Send twice saves only one order
     */
    public function handle(User $user, int $tableId, array $lines, string $token): KitchenTicket
    {
        Access::require($user, Role::Waiter);

        if ($lines === []) {
            throw new PosError('Add at least one item first.');
        }

        return Transaction::run(function () use ($user, $tableId, $lines, $token) {
            // Lock the table row, so two waiters are handled one after the other.
            $table = DiningTable::whereKey($tableId)->lockForUpdate()->firstOrFail();

            if ($existing = KitchenTicket::where('client_token', $token)->first()) {
                return $this->repeated($existing, $lines);
            }

            if (! $table->active) {
                throw new PosError('This table is no longer in use.');
            }

            // Also lock the order, so the cashier cannot bill it while items are being added.
            $order = Order::where('active_table_id', $table->id)->lockForUpdate()->first()
                ?? Order::create([
                    'dining_table_id' => $table->id,
                    'active_table_id' => $table->id,
                    'waiter_id' => $user->id,
                    'status' => 'open',
                ]);

            if ($order->status !== 'open') {
                throw new PosError('The bill for this table is already made. Ask the cashier before adding items.');
            }

            $ticket = $order->tickets()->create([
                'sent_by' => $user->id,
                'round' => (int) $order->tickets()->max('round') + 1,
                'status' => 'new',
                'client_token' => $token,
            ]);

            $menu = MenuItem::findMany(array_column($lines, 'menu_item_id'))->keyBy('id');

            foreach ($lines as $line) {
                $item = $menu->get($line['menu_item_id']);
                $quantity = (int) $line['quantity'];

                if (! $item || ! $item->active || ! $item->available) {
                    throw new PosError(($item->name ?? 'An item').' is not available now. Remove it and send again.');
                }
                if ($quantity < 1 || $quantity > 99) {
                    throw new PosError('Quantity must be between 1 and 99.');
                }

                // The price comes from the database, never from the browser.
                $ticket->items()->create([
                    'order_id' => $order->id,
                    'menu_item_id' => $item->id,
                    'name' => $item->name,
                    'price' => $item->price,
                    'tax_percent' => $item->tax_percent,
                    'quantity' => $quantity,
                    'notes' => mb_substr(trim($line['notes'] ?? ''), 0, 120) ?: null,
                ]);
            }

            return $ticket;
        });
    }

    /** This cart was saved before, usually because the internet dropped before the reply came back. */
    private function repeated(KitchenTicket $ticket, array $lines): KitchenTicket
    {
        $key = fn ($id, $quantity, $notes) => $id.'|'.$quantity.'|'.trim((string) $notes);

        $saved = $ticket->items->map(fn ($i) => $key($i->menu_item_id, $i->quantity, $i->notes))->sort()->values()->all();
        $sent = collect($lines)->map(fn ($l) => $key($l['menu_item_id'], $l['quantity'], $l['notes'] ?? ''))->sort()->values()->all();

        if ($saved !== $sent) {
            throw new PosError('An earlier version of this order already reached the kitchen. Check "Already ordered" and send only what is missing.');
        }

        return $ticket;
    }
}
