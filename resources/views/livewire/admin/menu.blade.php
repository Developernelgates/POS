<div class="stack">
    <h1>Menu</h1>
    @include('messages')
    <div class="split">
        <div class="stack">
            @forelse ($categories as $category)
                <section class="card scroll" wire:key="cat-{{ $category->id }}">
                    <div class="row"><h2>{{ $category->name }}</h2><span class="muted small">{{ $category->items->count() }} items</span>
                        @if ($category->items->isEmpty()) <button class="link danger right" wire:click="deleteCategory({{ $category->id }})">Delete category</button> @endif
                    </div>
                    <table>
                        @forelse ($category->items as $item)
                            <tr wire:key="item-{{ $item->id }}">
                                <td class="thumb"><x-food :item="$item" :category="$category->name"/></td>
                                <td><span @class(['veg', 'non' => ! $item->is_veg])></span> {{ $item->name }} @unless ($item->available) <span class="tag off">Out of stock</span> @endunless</td>
                                <td class="num">@money($item->price)</td>
                                <td class="num muted">{{ (float) $item->tax_percent }}% GST</td>
                                <td class="actions">
                                    <button class="link" wire:click="toggleStock({{ $item->id }})">{{ $item->available ? 'Out of stock' : 'In stock' }}</button>
                                    <button class="link" wire:click="edit({{ $item->id }})" onclick="document.getElementById('form').scrollIntoView({block:'center'})">Edit</button>
                                    <button class="link danger" wire:click="delete({{ $item->id }})" wire:confirm="Remove {{ $item->name }} from the menu?">Remove</button>
                                </td>
                            </tr>
                        @empty <tr><td class="muted">No items yet.</td></tr> @endforelse
                    </table>
                </section>
            @empty <p class="card empty">Add a category first, then add items to it.</p> @endforelse
        </div>
        <aside class="stack side" id="form">
            <form class="card stack" wire:submit="save">
                <h2>{{ $editId ? 'Edit item' : 'Add item' }}</h2>
                <label>Name <input wire:model="name" maxlength="100">@error('name') <span class="err">{{ $message }}</span> @enderror</label>
                <label>Category
                    <select wire:model="categoryId"><option value="">Choose</option>@foreach ($categories as $category) <option value="{{ $category->id }}">{{ $category->name }}</option> @endforeach</select>
                    @error('categoryId') <span class="err">{{ $message }}</span> @enderror
                </label>
                <div class="fields">
                    <label>Price before GST <input wire:model="price" inputmode="decimal">@error('price') <span class="err">{{ $message }}</span> @enderror</label>
                    <label>GST % <input wire:model="tax" inputmode="decimal">@error('tax') <span class="err">{{ $message }}</span> @enderror</label>
                </div>
                <label>Photo <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp">
                    <span class="small muted" wire:loading wire:target="photo">Uploading...</span>
                    @error('photo') <span class="err">{{ $message }}</span> @enderror
                </label>
                @if ($editing?->photoUrl())
                    <div class="row"><x-food :item="$editing" class="wide"/><button type="button" class="link danger" wire:click="removePhoto({{ $editing->id }})">Remove photo</button></div>
                @endif
                <label class="check"><input type="checkbox" wire:model="isVeg"> Vegetarian</label>
                <button class="primary" wire:loading.attr="disabled" wire:target="photo">Save item</button>
                @if ($editId) <button type="button" wire:click="clear">Stop editing</button> @endif
            </form>
            <form class="card stack" wire:submit="addCategory">
                <label>New category <input wire:model="newCategory" maxlength="60">@error('newCategory') <span class="err">{{ $message }}</span> @enderror</label>
                <button>Add category</button>
            </form>
        </aside>
    </div>
</div>
