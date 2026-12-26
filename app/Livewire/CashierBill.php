<?php

namespace App\Livewire;

use App\Actions\CreateBill;
use App\Actions\TakePayment;
use App\Actions\VoidBill;
use App\Enums\Role;
use App\Exceptions\PosError;
use App\Livewire\Concerns\PosScreen;
use App\Models\Order;
use App\Support\BillTotals;
use App\Support\Money;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Bill')]
class CashierBill extends Component
{
    use PosScreen;

    #[Locked]
    public int $orderId;

    public string $discountType = 'percent';

    public string $discountValue = '';

    public string $discountReason = '';

    public string $method = 'cash';

    public string $amount = '';

    public string $cashGiven = '';

    public string $reference = '';

    /** The balance shown on screen. */
    #[Locked]
    public int $balance = 0;

    public string $voidReason = '';

    protected function roles(): array
    {
        return [Role::Cashier];
    }

    public function mount(Order $order): void
    {
        $this->orderId = $order->id;
        $this->refreshBalance($order);
    }

    public function createBill(): void
    {
        $this->attempt(function () {
            $order = Order::findOrFail($this->orderId);
            $subtotal = BillTotals::for($order->activeItems)->subtotal;
            app(CreateBill::class)->handle(auth()->user(), $this->orderId, $this->discount($subtotal), $this->discountReason);
        }, 'Bill created.');

        $this->refreshBalance(Order::findOrFail($this->orderId));
    }

    public function pay(): void
    {
        $this->attempt(function () {
            $bill = Order::findOrFail($this->orderId)->bill ?? throw new PosError('Create the bill first.');
            app(TakePayment::class)->handle(
                auth()->user(), $bill->id, $this->method, Money::toPaise($this->amount), $this->balance, $this->reference,
            );
        }, 'Payment saved.');

        $this->refreshBalance(Order::findOrFail($this->orderId));
    }

    public function voidBill(): void
    {
        $done = $this->attempt(function () {
            $bill = Order::findOrFail($this->orderId)->bill ?? throw new PosError('There is no bill to cancel.');
            app(VoidBill::class)->handle(auth()->user(), $bill->id, $this->voidReason);
        }, 'Bill cancelled. The order is open again.');

        if ($done) {
            $this->reset('voidReason', 'discountValue', 'discountReason');
        }
    }

    private function refreshBalance(Order $order): void
    {
        $this->balance = $order->bill?->balance() ?? 0;
        $this->amount = $this->balance > 0 ? Money::input($this->balance) : '';
        $this->cashGiven = $this->reference = '';
    }

    private function discount(int $subtotal): int
    {
        if (trim($this->discountValue) === '') {
            return 0;
        }
        $value = Money::toPaise($this->discountValue); // "10" becomes 1000, for percent too

        if ($this->discountType === 'percent') {
            if ($value > 10000) {
                throw new PosError('A discount cannot be more than 100%.');
            }

            return (int) round($subtotal * $value / 10000);
        }

        return $value;
    }

    /** Change to give back, or null when it does not apply. */
    private function change(): ?int
    {
        try {
            $change = Money::toPaise($this->cashGiven) - Money::toPaise($this->amount);
        } catch (PosError) {
            return null;
        }

        return $this->method === 'cash' && $change >= 0 ? $change : null;
    }

    public function render()
    {
        $order = Order::with(['table', 'waiter', 'activeItems', 'tickets', 'bill.payments'])->findOrFail($this->orderId);

        // Another cashier may have billed or taken a payment on this order.
        if (($order->bill?->balance() ?? 0) !== $this->balance) {
            $this->refreshBalance($order);
        }

        try {
            $discount = $this->discount(BillTotals::for($order->activeItems)->subtotal);
        } catch (PosError) {
            $discount = 0; // still typing
        }

        return view('livewire.cashier-bill', [
            'order' => $order,
            'bill' => $order->bill,
            'totals' => BillTotals::for($order->activeItems, $order->bill?->discount ?? $discount),
            'waiting' => $order->tickets->whereIn('status', ['new', 'accepted', 'preparing', 'ready'])->count(),
            'change' => $this->change(),
            'methods' => TakePayment::METHODS,
        ]);
    }
}
