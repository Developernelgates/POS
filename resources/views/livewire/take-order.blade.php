@php
    $cartCount = collect($cart)->sum(fn ($line) => (int) $line['quantity']);
    $sentCount = $order ? $order->tickets->flatMap->items->whereNull('cancelled_at')->sum('quantity') : 0;
    $billed = $order?->status === 'billed';
@endphp
<div class="pos" wire:poll.6s x-data="{ tab: '{{ $cart || ! $order ? 'new' : 'sent' }}' }" x-on:order-sent.window="tab = 'sent'">
    <aside class="cats" aria-label="Categories">
        <button wire:click="$set('categoryId', null)" @class(['on' => ! $categoryId && $search === ''])><b>All items</b><small>{{ $categories->sum('items_count') }}</small></button>
        @foreach ($categories as $category)
            <button wire:key="cat-{{ $category->id }}" wire:click="$set('categoryId', {{ $category->id }})" @class(['on' => $categoryId === $category->id && $search === ''])><b>{{ $category->name }}</b><small>{{ $category->items_count }}</small></button>
        @endforeach
    </aside>

    <section class="shelf">
        <div class="row finder">
            <label class="searchbox"><x-icon name="search"/><input type="search" wire:model.live.debounce.300ms="search" placeholder="Search the menu" aria-label="Search the menu"></label>
            <div class="seg" role="group" aria-label="Veg or non-veg">
                <button wire:click="$set('diet', 'all')" @class(['on' => $diet === 'all'])>All</button>
                <button wire:click="$set('diet', 'veg')" @class(['on' => $diet === 'veg'])><span class="veg"></span> Veg</button>
                <button wire:click="$set('diet', 'nonveg')" @class(['on' => $diet === 'nonveg'])><span class="veg non"></span> Non-veg</button>
            </div>
        </div>
        <div class="menu">
            @forelse ($items as $item)
                @php($picked = (int) ($cart[$item->id]['quantity'] ?? 0))
                <button wire:key="item-{{ $item->id }}" @class(['dish', 'picked' => $picked]) wire:click="add({{ $item->id }})" x-on:click="tab = 'new'" @disabled(! $item->available || $billed)>
                    <x-food :item="$item" :category="$item->category->name"/>
                    @if ($picked) <span class="count">{{ $picked }}</span> @endif
                    <span class="dish-name"><span @class(['veg', 'non' => ! $item->is_veg]) title="{{ $item->is_veg ? 'Veg' : 'Non-veg' }}"></span>{{ $item->name }}</span>
                    <span class="price">@if ($item->available) @money($item->price) @else Out of stock @endif</span>
                </button>
            @empty
                <p class="muted">Nothing found. Try another word or category.</p>
            @endforelse
        </div>
        @if ($cart) <a class="btn primary big jump" href="#order">Review {{ $cartCount }} new {{ Str::plural('item', $cartCount) }}</a> @endif
    </section>

    <aside class="slip" id="order">
        <header class="row">
            <a class="round btn" href="{{ route('waiter.tables') }}" aria-label="Back to tables"><x-icon name="back"/></a>
            <div><h1>Table {{ $table->number }}</h1><span class="small muted">{{ $table->area }}{{ $order ? ', '.$order->waiter->name : '' }}</span></div>
            @if ($order) <span @class(['tag right', 'ready' => $billed, 'busy' => ! $billed])>{{ $billed ? 'Bill pending' : (int) $order->created_at->diffInMinutes(now()).' min' }}</span> @endif
        </header>
        <div class="tabs" role="group" aria-label="Order">
            <button x-on:click="tab = 'new'" x-bind:class="tab === 'new' && 'on'">New <b>{{ $cartCount }}</b></button>
            <button x-on:click="tab = 'sent'" x-bind:class="tab === 'sent' && 'on'">Already ordered <b>{{ $sentCount }}</b></button>
        </div>
        @include('messages')

        <div class="slip-body" x-show="tab === 'new'">
            @forelse ($cart as $id => $line)
                @continue(! $cartItems->has($id))
                @php($food = $cartItems[$id])
                <div class="line" wire:key="line-{{ $id }}">
                    <div class="line-top"><span>{{ $food->name }}</span><b class="num">@money($food->price * (int) $line['quantity'])</b></div>
                    <div class="line-low">
                        <input wire:model.blur="cart.{{ $id }}.notes" maxlength="120" placeholder="Add a note" aria-label="Note for {{ $food->name }}">
                        <span class="qty">
                            <button wire:click="remove({{ $id }})" aria-label="One less {{ $food->name }}">&minus;</button>
                            <b>{{ (int) $line['quantity'] }}</b>
                            <button wire:click="add({{ $id }})" aria-label="One more {{ $food->name }}">+</button>
                        </span>
                    </div>
                </div>
            @empty
                <p class="empty">{{ $billed ? 'The bill is made. Ask the cashier before adding items.' : 'Tap items on the menu to add them.' }}</p>
            @endforelse
        </div>

        <div class="slip-body" x-show="tab === 'sent'" x-cloak>
            @if ($order)
                @foreach ($order->tickets->sortByDesc('round') as $ticket)
                    <section class="sent" wire:key="ticket-{{ $ticket->id }}">
                        <div class="row small">
                            <b>Round {{ $ticket->round }}</b><span class="muted">{{ $ticket->created_at->format('g:i a') }}</span>
                            <span @class(['tag right', 'ready' => $ticket->status === 'ready', 'busy' => in_array($ticket->status, ['accepted', 'preparing']), 'off' => in_array($ticket->status, ['cancelled', 'dismissed'])])>{{ $ticket->status === 'dismissed' ? 'Cancelled' : ucfirst($ticket->status) }}</span>
                        </div>
                        @foreach ($ticket->items as $item)
                            <div class="row sent-item" wire:key="sent-{{ $item->id }}">
                                <span @class(['gone' => $item->cancelled_at])>{{ $item->quantity }} x {{ $item->name }}</span>
                                <span class="right num">@money($item->lineTotal())</span>
                                @if (! $item->cancelled_at && $order->status === 'open' && ($ticket->status === 'new' || auth()->user()->role === \App\Enums\Role::Admin))
                                    <button class="link danger" wire:click="askCancel({{ $item->id }})" aria-label="Cancel {{ $item->name }}"><x-icon name="bin"/></button>
                                @endif
                            </div>
                            @if ($cancelId === $item->id && ! $item->cancelled_at)
                                <form class="stack cancel" wire:submit="confirmCancel">
                                    <label>Why cancel {{ $item->name }}? <input wire:model="cancelReason" maxlength="150" autofocus></label>
                                    <div class="row">
                                        <button class="danger">Cancel item</button>
                                        <button type="button" wire:click="$set('cancelId', null)">Keep it</button>
                                    </div>
                                </form>
                            @endif
                        @endforeach
                    </section>
                @endforeach
            @else
                <p class="empty">Nothing sent to the kitchen yet.</p>
            @endif
        </div>

        <footer x-show="tab === 'new'">
            <dl>
                <div><dt>Subtotal</dt><dd>@money($totals->subtotal)</dd></div>
                <div><dt>GST</dt><dd>@money($totals->cgst + $totals->sgst)</dd></div>
                <div class="grand"><dt>New items total</dt><dd>@money($totals->total)</dd></div>
            </dl>
            <div class="row nowrap">
                <button wire:click="clearCart" wire:confirm="Remove all new items?" aria-label="Clear new items" @disabled(! $cart)><x-icon name="bin"/></button>
                <button class="primary big" wire:click="send" wire:loading.attr="disabled" wire:target="send" @disabled(! $cart)>Send to kitchen</button>
            </div>
        </footer>
        @if ($order && \App\Support\Access::allows(auth()->user(), \App\Enums\Role::Cashier))
            <footer x-show="tab === 'sent'" x-cloak><a class="btn primary big" href="{{ route('cashier.bill', $order) }}">{{ $billed ? 'Take payment' : 'Go to bill' }}</a></footer>
        @endif
    </aside>
</div>
