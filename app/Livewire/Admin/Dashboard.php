<?php

namespace App\Livewire\Admin;

use App\Actions\TakePayment;
use App\Livewire\Concerns\PosScreen;
use App\Models\Bill;
use App\Models\DiningTable;
use App\Models\KitchenTicket;
use App\Models\OrderItem;
use App\Models\Payment;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    use PosScreen;

    public function render()
    {
        $bills = Bill::where('status', 'paid')->where('paid_at', '>=', today())->get(['id', 'order_id', 'total', 'paid_at']);
        $sales = (int) $bills->sum('total');

        // Sales for each hour. Always shows 10 am to 10 pm, and more if there were sales outside it.
        $byHour = $bills->groupBy(fn ($bill) => $bill->paid_at->hour)->map(fn ($group) => (int) $group->sum('total'));
        $first = min(10, $byHour->keys()->min() ?? 10);
        $last = max(22, $byHour->keys()->max() ?? 22);
        $hours = collect(range($first, $last))->mapWithKeys(fn ($hour) => [$hour => $byHour->get($hour, 0)]);

        return view('livewire.admin.dashboard', [
            'sales' => $sales,
            'yesterday' => (int) Bill::where('status', 'paid')
                ->whereBetween('paid_at', [today()->subDay(), now()->subDay()])->sum('total'),
            'billCount' => $bills->count(),
            'average' => $bills->count() ? intdiv($sales, $bills->count()) : 0,
            'hours' => $hours,
            'scale' => $this->niceMaximum($hours->max()),
            'tables' => DiningTable::with(['currentOrder.activeItems', 'currentOrder.waiter'])->where('active', true)->orderBy('id')->get(),
            'cooking' => KitchenTicket::whereIn('status', ['new', 'accepted', 'preparing'])->count(),
            'methods' => TakePayment::METHODS,
            'payments' => Payment::whereIn('bill_id', $bills->pluck('id'))
                ->selectRaw('method, sum(amount) as total')->groupBy('method')->orderByDesc('total')->get(),
            'topItems' => OrderItem::whereIn('order_id', $bills->pluck('order_id'))->whereNull('cancelled_at')
                ->selectRaw('name, sum(quantity) as sold, sum(price * quantity) as total')
                ->groupBy('name')->orderByDesc('sold')->orderBy('name')->limit(6)->get(),
        ]);
    }

    /** A round number at or above the highest bar, for the chart scale. */
    private function niceMaximum(int $paise): int
    {
        $step = 100000; // ₹1,000
        while ($paise > $step) {
            foreach ([2, 2.5, 2] as $times) {
                $step = (int) ($step * $times);
                if ($paise <= $step) {
                    break;
                }
            }
        }

        return $step;
    }
}
