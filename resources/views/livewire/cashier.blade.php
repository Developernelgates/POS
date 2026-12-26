<div class="stack" wire:poll.5s>
    @include('messages')
    <h1>Cashier</h1>
    @if ($orders->isEmpty())
        <p class="card empty">No running orders. They appear here when a waiter sends the first order.</p>
    @else
        <div class="checks">
            @foreach ($orders as $order)
                <a wire:key="order-{{ $order->id }}" @class(['check', 'billed' => $order->bill]) href="{{ route('cashier.bill', $order) }}">
                    <span class="row"><strong>{{ $order->table->number }}</strong><span @class(['tag right', 'ready' => $order->bill, 'busy' => ! $order->bill])>{{ $order->bill ? 'Payment pending' : 'Running' }}</span></span>
                    <span class="small muted">{{ $order->waiter->name }}, {{ $order->activeItems->sum('quantity') }} items, {{ (int) $order->created_at->diffInMinutes(now()) }} min</span>
                    <b class="sum">@if ($order->bill) @money($order->bill->total - $order->bill->payments->sum('amount')) @else @money(\App\Support\BillTotals::for($order->activeItems)->total) @endif</b>
                    <span class="go">{{ $order->bill ? 'Take payment' : 'Make bill' }}</span>
                </a>
            @endforeach
        </div>
    @endif
    <section class="card scroll">
        <h2>Paid today</h2>
        @if ($paid->isEmpty())
            <p class="empty">No paid bills yet today.</p>
        @else
            <table>
                <thead><tr><th>Bill</th><th>Table</th><th>Time</th><th>Paid by</th><th class="num">Total</th><th></th></tr></thead>
                <tbody>
                @foreach ($paid as $bill)
                    <tr wire:key="paid-{{ $bill->id }}">
                        <td>{{ $bill->number }}</td><td>{{ $bill->order->table->number }}</td><td>{{ $bill->paid_at->format('g:i a') }}</td>
                        <td>{{ $bill->payments->pluck('method')->unique()->map(fn ($m) => \App\Actions\TakePayment::METHODS[$m])->join(' + ') }}</td>
                        <td class="num"><b>@money($bill->total)</b></td>
                        <td class="actions"><a class="btn" target="_blank" href="{{ route('bill.print', $bill) }}"><x-icon name="print"/> Print</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
