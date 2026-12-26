<?php

namespace App\Livewire\Admin;

use App\Actions\TakePayment;
use App\Livewire\Concerns\PosScreen;
use App\Models\Bill;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Title('Reports')]
class Reports extends Component
{
    use PosScreen;

    public string $from = '';

    public string $to = '';

    public function mount(): void
    {
        $this->from = $this->to = today()->toDateString();
    }

    public function range(int $days): void
    {
        $this->to = today()->toDateString();
        $this->from = today()->subDays(max(0, min($days, 366)) - 1)->toDateString();
    }

    public function render()
    {
        try {
            $period = [Carbon::createFromFormat('!Y-m-d', $this->from), Carbon::createFromFormat('!Y-m-d', $this->to)->endOfDay()];
        } catch (Throwable) {
            $period = [today(), today()->endOfDay()];
        }

        $bills = Bill::where('status', 'paid')->whereBetween('paid_at', $period);
        $billIds = (clone $bills)->select('id');
        $orderIds = (clone $bills)->select('order_id');
        $sales = (int) (clone $bills)->sum('total');
        $count = (clone $bills)->count();

        return view('livewire.admin.reports', [
            'sales' => $sales,
            'count' => $count,
            'average' => $count ? intdiv($sales, $count) : 0,
            'gst' => (int) (clone $bills)->sum('cgst') + (int) (clone $bills)->sum('sgst'),
            'discount' => (int) (clone $bills)->sum('discount'),
            'methods' => TakePayment::METHODS,
            'payments' => Payment::whereIn('bill_id', $billIds)
                ->selectRaw('method, sum(amount) as total')->groupBy('method')->orderByDesc('total')->get(),
            'topItems' => OrderItem::whereIn('order_id', $orderIds)->whereNull('cancelled_at')
                ->selectRaw('name, sum(quantity) as sold, sum(price * quantity) as total')
                ->groupBy('name')->orderByDesc('sold')->orderBy('name')->limit(10)->get(),
            'waiters' => Bill::where('bills.status', 'paid')->whereBetween('paid_at', $period)
                ->join('orders', 'orders.id', '=', 'bills.order_id')->join('users', 'users.id', '=', 'orders.waiter_id')
                ->selectRaw('users.name, count(*) as bills, sum(bills.total) as total')
                ->groupBy('users.id', 'users.name')->orderByDesc('total')->get(),
            'cancelled' => OrderItem::with(['order.table', 'canceller'])
                ->whereBetween('cancelled_at', $period)->latest('cancelled_at')->limit(50)->get(),
        ]);
    }
}
