<?php

namespace App\Livewire\Admin;

use App\Exceptions\PosError;
use App\Livewire\Concerns\PosScreen;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\MenuItem;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Menu')]
class Menu extends Component
{
    use PosScreen, WithFileUploads;

    #[Locked]
    public ?int $editId = null;

    public string $name = '';

    public string $price = '';

    public string $tax = '5';

    public string $categoryId = '';

    public bool $isVeg = true;

    /** The chosen photo, before it is saved. */
    public $photo = null;

    public string $newCategory = '';

    public function save(): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:100',
            'price' => 'required|string',
            'tax' => 'required|numeric|min:0|max:100|decimal:0,2',
            'categoryId' => 'required|exists:categories,id',
            'isVeg' => 'boolean',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ], ['photo.max' => 'Use a photo smaller than 4 MB.'], attributes: ['categoryId' => 'category', 'tax' => 'GST']);

        $done = $this->attempt(function () use ($data) {
            $price = Money::toPaise($data['price']);
            $item = $this->editId ? MenuItem::findOrFail($this->editId) : new MenuItem;
            $oldPrice = $item->exists ? $item->price : null;

            $item->fill([
                'name' => trim($data['name']), 'price' => $price, 'tax_percent' => $data['tax'],
                'category_id' => $data['categoryId'], 'is_veg' => $data['isVeg'],
            ]);

            if ($this->photo) {
                $old = $item->photo;
                $item->photo = $this->photo->store('', 'menu');
            }
            $item->save();
            if (! empty($old)) {
                Storage::disk('menu')->delete($old);
            }

            if ($oldPrice !== null && $oldPrice !== $price) {
                AuditLog::record(auth()->user(), 'menu.price', "{$item->name}: ".Money::format($oldPrice).' changed to '.Money::format($price));
            }
        }, 'Item saved.');

        if ($done) {
            $this->clear();
        }
    }

    public function edit(int $id): void
    {
        $item = MenuItem::findOrFail($id);
        $this->editId = $item->id;
        $this->name = $item->name;
        $this->price = Money::input($item->price);
        $this->tax = (string) (float) $item->tax_percent;
        $this->categoryId = (string) $item->category_id;
        $this->isVeg = $item->is_veg;
        $this->photo = null;
        $this->error = $this->notice = '';
        $this->resetValidation();
    }

    public function removePhoto(int $id): void
    {
        $item = MenuItem::findOrFail($id);
        if ($item->photo) {
            Storage::disk('menu')->delete($item->photo);
            $item->update(['photo' => null]);
        }
        $this->notice = 'Photo removed.';
    }

    public function clear(): void
    {
        $this->reset('photo', 'editId', 'name', 'price', 'isVeg'); // category and GST stay, handy when adding many items
        $this->resetValidation();
    }

    public function toggleStock(int $id): void
    {
        $item = MenuItem::findOrFail($id);
        $item->update(['available' => ! $item->available]);
    }

    public function delete(int $id): void
    {
        $item = MenuItem::findOrFail($id);
        $item->update(['active' => false]); // hidden, not erased, so old bills stay correct
        AuditLog::record(auth()->user(), 'menu.removed', $item->name);
        $this->notice = "{$item->name} removed from the menu.";
        if ($this->editId === $id) {
            $this->clear();
        }
    }

    public function addCategory(): void
    {
        $this->newCategory = trim($this->newCategory);
        $this->validate(['newCategory' => 'required|string|max:60|unique:categories,name'], attributes: ['newCategory' => 'category']);
        Category::create(['name' => $this->newCategory, 'position' => (int) Category::max('position') + 1]);
        $this->newCategory = '';
        $this->notice = 'Category added.';
    }

    public function deleteCategory(int $id): void
    {
        $this->attempt(function () use ($id) {
            if (MenuItem::where('category_id', $id)->exists()) {
                throw new PosError('This category has been used for items, so it cannot be deleted.');
            }
            Category::whereKey($id)->delete();
        }, 'Category deleted.');
    }

    public function render()
    {
        return view('livewire.admin.menu', [
            'editing' => $this->editId ? MenuItem::find($this->editId) : null,
            'categories' => Category::with(['items' => fn ($q) => $q->where('active', true)->orderBy('name')])
                ->orderBy('position')->get(),
        ]);
    }
}
