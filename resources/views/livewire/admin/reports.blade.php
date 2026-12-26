<div class="stack">
    <h1>Reports</h1>
    @include('messages')
    <div class="card row">
        <button wire:click="range(1)">Today</button>
        <button wire:click="range(7)">Last 7 days</button>
        <button wire:click="range(30)">Last 30 days</button>
        <label>From <input type="date" wire:model.live="from"></label>
        <label>To <input type="date" wire:model.live="to"></label>
    </div>
    <div class="stats">
        <div class="card">Sales with GST <strong>@money($sales)</strong></div>
        <div class="card">Paid bills <strong>{{ $count }}</strong></div>
        <div class="card">Average bill <strong>@money($average)</strong></div>
        <div class="card">GST collected <strong>@money($gst)</strong></div>
        <div class="card">Discounts <strong>@money($discount)</strong></div>
    </div>
    <div class="two">
        <section class="card"><h2>Top items</h2>
            <table><thead><tr><th>Item</th><th class="num">Sold</th><th class="num">Amount before GST</th></tr></thead>
                @forelse ($topItems as $row) <tr><td>{{ $row->name }}</td><td class="num">{{ $row->sold }}</td><td class="num">@money($row->total)</td></tr>
                @empty <tr><td colspan="3" class="empty">No sales in these dates.</td></tr> @endforelse
            </table>
        </section>
        <div class="stack">
            <section class="card"><h2>Payments</h2>
                <table>
                    @forelse ($payments as $row) <tr><td>{{ $methods[$row->method] }}</td><td class="num">@money($row->total)</td></tr>
                    @empty <tr><td class="empty">No payments.</td></tr> @endforelse
                </table>
            </section>
            <section class="card"><h2>Sales by waiter</h2>
                <table><thead><tr><th>Waiter</th><th class="num">Bills</th><th class="num">Sales</th></tr></thead>
                    @forelse ($waiters as $row) <tr><td>{{ $row->name }}</td><td class="num">{{ $row->bills }}</td><td class="num">@money($row->total)</td></tr>
                    @empty <tr><td colspan="3" class="empty">No sales.</td></tr> @endforelse
                </table>
            </section>
        </div>
    </div>
    <section class="card scroll"><h2>Cancelled items</h2>
        <table><thead><tr><th>Time</th><th>Table</th><th>Item</th><th>By</th><th>Reason</th><th class="num">Amount</th></tr></thead>
            @forelse ($cancelled as $item)
                <tr><td>{{ $item->cancelled_at->format('d M, g:i a') }}</td><td>{{ $item->order->table->number }}</td><td>{{ $item->quantity }} x {{ $item->name }}</td><td>{{ $item->canceller?->name }}</td><td>{{ $item->cancel_reason }}</td><td class="num">@money($item->lineTotal())</td></tr>
            @empty <tr><td colspan="6" class="empty">Nothing was cancelled.</td></tr> @endforelse
        </table>
    </section>
</div>
