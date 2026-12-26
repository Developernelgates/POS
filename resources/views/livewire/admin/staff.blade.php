<div class="stack">
    <h1>Staff</h1>
    @include('messages')
    <div class="split">
        <section class="card scroll">
            <table><thead><tr><th>Name</th><th>Username</th><th>Role</th><th></th></tr></thead>
                @foreach ($users as $user)
                    <tr wire:key="user-{{ $user->id }}"><td>{{ $user->name }} @unless ($user->active) <span class="tag off">Blocked</span> @endunless</td><td>{{ $user->username }}</td><td>{{ $user->role->label() }}</td>
                        <td class="actions"><button class="link" wire:click="edit({{ $user->id }})">Edit</button>
                            @if ($user->id !== auth()->id()) <button class="link {{ $user->active ? 'danger' : '' }}" wire:click="toggleActive({{ $user->id }})">{{ $user->active ? 'Block' : 'Unblock' }}</button> @endif</td></tr>
                @endforeach
            </table>
        </section>
        <form class="card stack side" wire:submit="save" autocomplete="off">
            <h2>{{ $editId ? 'Edit staff' : 'Add staff' }}</h2>
            <label>Name <input wire:model="name" maxlength="100">@error('name') <span class="err">{{ $message }}</span> @enderror</label>
            <label>Username <input wire:model="username" maxlength="30" autocapitalize="none">@error('username') <span class="err">{{ $message }}</span> @enderror</label>
            <label>Role <select wire:model="role">@foreach ($roles as $r) <option value="{{ $r->value }}">{{ $r->label() }}</option> @endforeach</select></label>
            <label>{{ $editId ? 'New password (empty keeps the old one)' : 'Password' }} <input type="password" wire:model="password" autocomplete="new-password">@error('password') <span class="err">{{ $message }}</span> @enderror</label>
            <button class="primary">Save staff</button>
            @if ($editId) <button type="button" wire:click="clear">Stop editing</button> @endif
        </form>
    </div>
</div>
