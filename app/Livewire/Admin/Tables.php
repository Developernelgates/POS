<?php

namespace App\Livewire\Admin;

use App\Exceptions\PosError;
use App\Livewire\Concerns\PosScreen;
use App\Models\DiningTable;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Floor')]
class Tables extends Component
{
    use PosScreen;

    #[Locked]
    public ?int $editId = null;

    public string $number = '';

    public string $area = 'Main hall';

    public string $seats = '4';

    public function save(): void
    {
        $data = $this->validate([
            'number' => 'required|string|max:20',
            'area' => 'required|string|max:50',
            'seats' => 'required|integer|min:1|max:100',
        ]);

        $done = $this->attempt(function () use ($data) {
            $data['number'] = strtoupper(trim($data['number']));
            $same = DiningTable::where('number', $data['number'])->first();

            if ($same && $same->active && $same->id !== $this->editId) {
                throw new PosError("Table {$data['number']} already exists.");
            }
            if ($this->editId) {
                if ($same && $same->id !== $this->editId) {
                    throw new PosError("Table {$data['number']} was used before. Add it as a new table instead.");
                }
                DiningTable::findOrFail($this->editId)->update($data);
            } else {
                // A removed table with the same number is brought back.
                ($same ?? new DiningTable)->fill([...$data, 'active' => true])->save();
            }
        }, 'Table saved.');

        if ($done) {
            $this->clear();
        }
    }

    public function edit(int $id): void
    {
        $table = DiningTable::findOrFail($id);
        $this->editId = $table->id;
        $this->number = $table->number;
        $this->area = $table->area;
        $this->seats = (string) $table->seats;
        $this->error = $this->notice = '';
    }

    public function clear(): void
    {
        $this->reset('editId', 'number');
        $this->resetValidation();
    }

    public function delete(int $id): void
    {
        $this->attempt(function () use ($id) {
            $table = DiningTable::findOrFail($id);
            if ($table->currentOrder) {
                throw new PosError("Table {$table->number} has a running order.");
            }
            $table->update(['active' => false]);
        }, 'Table removed.');
    }

    public function render()
    {
        return view('livewire.admin.tables', [
            'tables' => DiningTable::where('active', true)->orderBy('area')->orderBy('id')->get(),
        ]);
    }
}
