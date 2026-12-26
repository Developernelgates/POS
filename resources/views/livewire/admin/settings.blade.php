<form class="stack" wire:submit="save" style="max-width:620px">
    <h1>Settings</h1>
    @include('messages')
    <div class="card stack">
        @foreach ([
            'restaurant_name' => 'Restaurant name', 'address' => 'Address', 'phone' => 'Phone', 'gstin' => 'GSTIN',
            'bill_prefix' => 'Bill number prefix', 'cashier_discount_limit' => 'Highest discount a cashier can give (%)', 'bill_footer' => 'Message at the end of the bill',
        ] as $key => $label)
            <label>{{ $label }} <input wire:model="values.{{ $key }}">@error('values.'.$key) <span class="err">{{ $message }}</span> @enderror</label>
        @endforeach
        <button class="primary">Save settings</button>
    </div>
</form>
