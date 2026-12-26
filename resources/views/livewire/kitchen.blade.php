<div class="stack" wire:poll.3s>
    @include('messages')
    <p class="muted" data-sound-hint wire:ignore>Tap the screen once to switch on the new order sound.</p>
    <div class="board">
        @foreach ($columns as $title => $tickets)
            <section class="stack" wire:key="col-{{ $title }}">
                <h2>{{ $title }} ({{ $tickets->count() }})</h2>
                @forelse ($tickets as $ticket)
                    @php($minutes = (int) $ticket->created_at->diffInMinutes(now()))
                    <article wire:key="ticket-{{ $ticket->id }}" @class(['ticket', 'cooking' => in_array($ticket->status, ['accepted', 'preparing']), 'ready' => $ticket->status === 'ready', 'cancelled' => $ticket->status === 'cancelled', 'late' => $minutes >= 20 && in_array($ticket->status, ['new', 'accepted', 'preparing'])])>
                        <header>
                            <strong>{{ $ticket->order->table->number }}</strong>
                            <span>{{ $ticket->status === 'cancelled' ? 'CANCELLED, stop cooking' : 'Round '.$ticket->round.', '.$ticket->sender->name }}</span>
                            <b class="right">{{ $minutes }} min</b>
                        </header>
                        <ul>
                            @foreach ($ticket->items as $item)
                                <li><span @class(['gone' => $item->cancelled_at])>{{ $item->quantity }} x {{ $item->name }}</span>
                                    @if ($item->notes && ! $item->cancelled_at) <span class="note">{{ $item->notes }}</span> @endif
                                </li>
                            @endforeach
                        </ul>
                        @php($action = ['new' => ['accepted', 'Accept'], 'accepted' => ['preparing', 'Start cooking'], 'preparing' => ['ready', 'Ready'], 'cancelled' => ['dismissed', 'OK, seen']][$ticket->status] ?? null)
                        @if ($action)
                            <footer><button @class(['big', 'primary' => $ticket->status !== 'cancelled']) wire:click="advance({{ $ticket->id }}, '{{ $action[0] }}')" wire:loading.attr="disabled">{{ $action[1] }}</button></footer>
                        @endif
                    </article>
                @empty
                    <p class="muted">Nothing here.</p>
                @endforelse
            </section>
        @endforeach
    </div>
</div>
