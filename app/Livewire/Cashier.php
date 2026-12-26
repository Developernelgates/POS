<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Livewire\Concerns\PosScreen;
use App\Models\Bill;
use App\Models\Order;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Cashier')]
class Cashier extends Component
{
    use PosScreen;

    protected function roles(): array
    {
        return [Role::Cashier];
    }

    public function render()
    {
        return view('livewire.cashier', [
            'orders' => Order::with(['table', 'waiter', 'activeItems', 'bill.payments'])
                ->whereNotNull('active_table_id')
                ->orderBy('status') // "billed" comes before "open"
                ->oldest('id')->get(),
            'paid' => Bill::with(['order.table', 'payments'])
                ->where('status', 'paid')->where('paid_at', '>=', today())
                ->latest('paid_at')->limit(30)->get(),
        ]);
    }
}
