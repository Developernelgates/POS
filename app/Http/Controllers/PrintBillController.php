<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Setting;
use App\Support\BillTotals;
use Illuminate\View\View;

class PrintBillController extends Controller
{
    public function __invoke(Bill $bill): View
    {
        $bill->load(['order.table', 'order.waiter', 'order.activeItems', 'payments']);
        $items = $bill->order->activeItems;

        return view('print-bill', [
            'bill' => $bill,
            // The same item ordered in several rounds is printed as one line.
            'lines' => $items->groupBy(fn ($i) => $i->name.'|'.$i->price)->map(fn ($g) => [
                'name' => $g->first()->name,
                'price' => $g->first()->price,
                'quantity' => $g->sum('quantity'),
                'total' => $g->sum(fn ($i) => $i->lineTotal()),
            ]),
            'taxLines' => BillTotals::for($items, $bill->discount)->taxLines,
            'settings' => Setting::allValues(),
        ]);
    }
}
