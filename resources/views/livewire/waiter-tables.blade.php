<div class="stack" wire:poll.4s x-data="{ area: 'all', state: 'all' }">
    @include('messages')

    @if ($ready->isNotEmpty())
        <section class="ready-list">
            <h2>Ready to serve</h2>
            <div class="ready-row">
                @foreach ($ready as $ticket)
                    <div class="one" wire:key="ready-{{ $ticket->id }}">
                        <strong>{{ $ticket->order->table->number }}</strong>
                        <span class="small">{{ $ticket->items->whereNull('cancelled_at')->map(fn ($i) => $i->quantity.' x '.$i->name)->join(', ') }}</span>
                        <button class="primary" wire:click="served({{ $ticket->id }})" wire:loading.attr="disabled">Served</button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="row toolbar">
        <h1>Tables</h1>
        <div class="seg right" role="group" aria-label="Show tables">
            @foreach (['all' => 'All', 'free' => 'Free', 'open' => 'Running', 'billed' => 'Bill pending'] as $key => $label)
                <button x-on:click="state = '{{ $key }}'" x-bind:class="state === '{{ $key }}' && 'on'">
                    @if ($key !== 'all') <i class="dot {{ $key }}"></i> @endif {{ $label }} <b>{{ $key === 'all' ? $counts->sum() : $counts->get($key, 0) }}</b>
                </button>
            @endforeach
        </div>
    </div>
    @if ($areas->count() > 1)
        <div class="chips">
            <button x-on:click="area = 'all'" x-bind:class="area === 'all' && 'on'">All areas</button>
            @foreach ($areas->keys() as $area)
                <button x-on:click="area = @js($area)" x-bind:class="area === @js($area) && 'on'">{{ $area }}</button>
            @endforeach
        </div>
    @endif

    @forelse ($areas as $area => $tables)
        <section class="stack" wire:key="area-{{ $area }}" x-show="area === 'all' || area === @js($area)">
            <h2 class="area">{{ $area }}</h2>
            <div class="tiles">
                @foreach ($tables as $table)
                    @php($order = $table->currentOrder)
                    <a class="tile {{ $table->state() }}" href="{{ route('waiter.order', $table) }}" wire:key="table-{{ $table->id }}" x-show="state === 'all' || state === '{{ $table->state() }}'">
                        <x-seats :seats="$table->seats" :class="$table->state()"><strong>{{ $table->number }}</strong></x-seats>
                        @if ($order)
                            <span class="tile-foot"><b class="num">@money($order->activeItems->sum(fn ($i) => $i->lineTotal()))</b>
                                <span>{{ $order->status === 'billed' ? 'To pay' : (int) $order->created_at->diffInMinutes(now()).' min' }}</span></span>
                            <span class="small muted">{{ $order->waiter->name }}</span>
                        @else
                            <span class="tile-foot muted"><span>Free</span><span>{{ $table->seats }} {{ Str::plural('seat', $table->seats) }}</span></span>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @empty
        <p class="card empty">No tables yet. The admin can add them under Floor.</p>
    @endforelse
</div>
