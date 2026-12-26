<div class="stack" wire:poll.8s>
    <div class="row">
        <a class="round btn" href="{{ route('cashier') }}" aria-label="Back to cashier"><x-icon name="back"/></a>
        <h1>Table {{ $order->table->number }}</h1>
        @if ($bill) <span class="muted">{{ $bill->number }}</span> @endif
    </div>
    @include('messages')
    @if ($waiting && $order->status === 'open')
        <p class="msg" style="background:var(--turmeric-soft)">{{ $waiting }} kitchen {{ Str::plural('order', $waiting) }} not served yet. Check before making the bill.</p>
    @endif

    <div class="split pay">
        <section class="card scroll">
            <table>
                <thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Amount</th></tr></thead>
                <tbody>
                @forelse ($order->activeItems as $item)
                    <tr wire:key="item-{{ $item->id }}"><td>{{ $item->name }}</td><td class="num">{{ $item->quantity }}</td><td class="num">@money($item->price)</td><td class="num">@money($item->lineTotal())</td></tr>
                @empty
                    <tr><td colspan="4" class="empty">No items.</td></tr>
                @endforelse
                </tbody>
            </table>
            <table class="totals" style="margin-top:1rem">
                <tr><td>Subtotal</td><td class="num">@money($totals->subtotal)</td></tr>
                @if ($totals->discount) <tr><td>Discount</td><td class="num">-@money($totals->discount)</td></tr> @endif
                <tr><td>CGST</td><td class="num">@money($totals->cgst)</td></tr>
                <tr><td>SGST</td><td class="num">@money($totals->sgst)</td></tr>
                @if ($totals->roundOff) <tr><td>Round off</td><td class="num">@money($totals->roundOff)</td></tr> @endif
                <tr class="grand"><td>Total</td><td class="num">@money($totals->total)</td></tr>
            </table>
        </section>

        <aside class="stack">
            @if ($order->status === 'open')
                <form class="card stack" wire:submit="createBill">
                    <h2>Make the bill</h2>
                    <div class="fields" style="grid-template-columns:1fr 1fr">
                        <label>Discount <input wire:model.live.debounce.400ms="discountValue" inputmode="decimal" placeholder="0"></label>
                        <label>Type <select wire:model.live="discountType"><option value="percent">Percent</option><option value="amount">Rupees</option></select></label>
                    </div>
                    <label>Reason for discount <input wire:model="discountReason" maxlength="150"></label>
                    <button class="primary big" wire:loading.attr="disabled" wire:target="createBill" @disabled($order->activeItems->isEmpty())>Make bill</button>
                    <p class="small muted">No items can be added after this.</p>
                </form>
            @elseif ($bill?->status === 'unpaid')
                <form class="card stack" wire:submit="pay">
                    <div class="row"><h2>To pay</h2><strong class="right due">@money($balance)</strong></div>
                    <div class="choice" role="group" aria-label="Payment method">
                        @foreach ($methods as $key => $label)
                            <button type="button" wire:click="$set('method', '{{ $key }}')" @class(['on' => $method === $key]) aria-pressed="{{ $method === $key ? 'true' : 'false' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <label>Amount <input wire:model.live.debounce.400ms="amount" inputmode="decimal"></label>
                    @if ($method === 'cash')
                        <div class="stack" x-data="keypad" style="gap:.6rem">
                            <label>Cash given by customer <input wire:model.live.debounce.400ms="cashGiven" inputmode="decimal" placeholder="Optional"></label>
                            <div class="notes">
                                @foreach ([100, 200, 500, 2000] as $note)
                                    <button type="button" x-on:click="add({{ $note }})">+₹{{ $note }}</button>
                                @endforeach
                            </div>
                            <div class="keys">
                                @foreach (['7', '8', '9', '4', '5', '6', '1', '2', '3', '.', '0'] as $key)
                                    <button type="button" x-on:click="press('{{ $key }}')">{{ $key }}</button>
                                @endforeach
                                <button type="button" x-on:click="erase()" aria-label="Erase"><x-icon name="erase"/></button>
                            </div>
                        </div>
                        @if ($change !== null) <p class="msg good change">Give back <b>@money($change)</b></p> @endif
                    @else
                        <label>Reference number <input wire:model="reference" maxlength="60" placeholder="Optional"></label>
                    @endif
                    <button class="primary big" wire:loading.attr="disabled" wire:target="pay">Save payment</button>
                    <p class="small muted">To split the bill, enter a smaller amount and save. Then take the rest.</p>
                </form>
                @if (auth()->user()->role === \App\Enums\Role::Admin && $bill->payments->isEmpty())
                    <form class="card stack" wire:submit="voidBill">
                        <label>Reason to cancel this bill <input wire:model="voidReason" maxlength="150"></label>
                        <button class="danger">Cancel bill and reopen order</button>
                    </form>
                @endif
            @else
                <p class="card msg good">{{ $order->status === 'paid' ? 'Paid. The table is free.' : 'This order was cancelled.' }}</p>
            @endif

            @if ($bill)
                <a class="btn" target="_blank" href="{{ route('bill.print', $bill) }}"><x-icon name="print"/> Print bill</a>
                @if ($bill->payments->isNotEmpty())
                    <section class="card">
                        <h2>Payments</h2>
                        <table>
                            @foreach ($bill->payments as $payment)
                                <tr><td>{{ $methods[$payment->method] }} <span class="muted small">{{ $payment->reference }}</span></td><td class="num">@money($payment->amount)</td></tr>
                            @endforeach
                        </table>
                    </section>
                @endif
            @endif
        </aside>
    </div>
</div>
