@php
    $running = $tables->filter(fn ($table) => $table->currentOrder);
    $hourLabel = fn (int $hour) => ($hour % 12 ?: 12).($hour < 12 ? ' am' : ' pm');
@endphp
<div class="stack" wire:poll.15s>
    <div class="row"><h1>Today</h1><a class="btn right" href="{{ route('admin.reports') }}">All reports</a></div>

    <div class="stats">
        <div class="card lead">Sales <strong>@money($sales)</strong><span class="small">@money($yesterday) by this time yesterday</span></div>
        <div class="card">Paid bills <strong>{{ $billCount }}</strong><span class="small muted">@money($average) average</span></div>
        <div class="card">Running tables <strong>{{ $running->count() }} of {{ $tables->count() }}</strong><span class="small muted">{{ $running->filter(fn ($t) => $t->state() === 'billed')->count() }} waiting to pay</span></div>
        <div class="card">In the kitchen <strong>{{ $cooking }}</strong><span class="small muted">{{ Str::plural('order', $cooking) }} not ready yet</span></div>
    </div>

    <div class="dash">
        <section class="card">
            <h2>Sales by hour</h2>
            <p class="small muted">Paid bills today, with GST</p>
            <div class="chart" role="img" aria-label="Bar chart of sales by hour. The same numbers are in the table below.">
                @foreach ([1, .5, 0] as $part)
                    <span class="grid" style="bottom:{{ $part * 100 }}%"><i>₹{{ number_format($scale * $part / 100) }}</i></span>
                @endforeach
                <div class="bars">
                    @foreach ($hours as $hour => $amount)
                        <span class="slot" tabindex="0"><span class="bar-mark" style="height:{{ round($amount / $scale * 100, 2) }}%"></span><span class="tip">{{ $hourLabel($hour) }} to {{ $hourLabel(($hour + 1) % 24) }}<b>@money($amount)</b></span></span>
                    @endforeach
                </div>
            </div>
            <div class="hours" aria-hidden="true">@foreach ($hours as $hour => $amount) <span>{{ $loop->index % 2 === 0 ? $hourLabel($hour) : '' }}</span> @endforeach</div>
            <details wire:ignore.self><summary class="small">Show as a table</summary>
                <table>@foreach ($hours as $hour => $amount) <tr><td>{{ $hourLabel($hour) }}</td><td class="num">@money($amount)</td></tr> @endforeach</table>
            </details>
        </section>

        <section class="card">
            <h2>Running tables</h2>
            <table>
                @forelse ($running as $table)
                    <tr wire:key="run-{{ $table->id }}"><td><strong>{{ $table->number }}</strong></td><td class="small muted">{{ $table->currentOrder->waiter->name }}<br>{{ (int) $table->currentOrder->created_at->diffInMinutes(now()) }} min</td>
                        <td><span @class(['tag', 'ready' => $table->state() === 'billed', 'busy' => $table->state() === 'open'])>{{ $table->state() === 'billed' ? 'Bill pending' : 'Running' }}</span></td>
                        <td class="num">@money($table->currentOrder->activeItems->sum(fn ($i) => $i->lineTotal()))</td></tr>
                @empty <tr><td class="empty">All tables are free.</td></tr> @endforelse
            </table>
        </section>

        <section class="card">
            <h2>Top items</h2>
            <table><thead><tr><th>Item</th><th class="num">Sold</th><th class="num">Before GST</th></tr></thead>
                @forelse ($topItems as $row) <tr><td>{{ $row->name }}</td><td class="num">{{ $row->sold }}</td><td class="num">@money($row->total)</td></tr>
                @empty <tr><td colspan="3" class="empty">No sales yet today.</td></tr> @endforelse
            </table>
        </section>

        <section class="card">
            <h2>Payments</h2>
            <table>
                @forelse ($payments as $row) <tr><td>{{ $methods[$row->method] }}</td><td class="num">@money($row->total)</td></tr>
                @empty <tr><td class="empty">No payments yet today.</td></tr> @endforelse
            </table>
        </section>
    </div>
</div>
