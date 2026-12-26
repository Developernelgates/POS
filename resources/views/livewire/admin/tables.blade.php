<div class="stack">
    <h1>Floor</h1>
    @include('messages')
    <div class="split">
        <section class="card scroll">
            <table><thead><tr><th>Table</th><th>Area</th><th class="num">Seats</th><th></th></tr></thead>
                @forelse ($tables as $table)
                    <tr wire:key="table-{{ $table->id }}"><td><strong>{{ $table->number }}</strong></td><td>{{ $table->area }}</td><td class="num">{{ $table->seats }}</td>
                        <td class="actions"><button class="link" wire:click="edit({{ $table->id }})">Edit</button><button class="link danger" wire:click="delete({{ $table->id }})" wire:confirm="Remove table {{ $table->number }}?">Remove</button></td></tr>
                @empty <tr><td colspan="4" class="empty">No tables yet. Add your first one.</td></tr> @endforelse
            </table>
        </section>
        <form class="card stack side" wire:submit="save">
            <h2>{{ $editId ? 'Edit table' : 'Add table' }}</h2>
            <label>Number or name <input wire:model="number" maxlength="20" placeholder="T7">@error('number') <span class="err">{{ $message }}</span> @enderror</label>
            <label>Area <input wire:model="area" maxlength="50">@error('area') <span class="err">{{ $message }}</span> @enderror</label>
            <label>Seats <input wire:model="seats" inputmode="numeric">@error('seats') <span class="err">{{ $message }}</span> @enderror</label>
            <button class="primary">Save table</button>
            @if ($editId) <button type="button" wire:click="clear">Stop editing</button> @endif
        </form>
    </div>
</div>
