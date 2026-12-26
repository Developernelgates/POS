<?php

namespace App\Livewire;

use App\Actions\AdvanceTicket;
use App\Enums\Role;
use App\Livewire\Concerns\PosScreen;
use App\Models\DiningTable;
use App\Models\KitchenTicket;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Tables')]
class WaiterTables extends Component
{
    use PosScreen;

    /** Ready tickets already announced with a sound. */
    #[Locked]
    public array $announced = [];

    protected function roles(): array
    {
        return [Role::Waiter];
    }

    public function served(int $ticketId): void
    {
        $this->attempt(fn () => app(AdvanceTicket::class)->handle(auth()->user(), $ticketId, 'served'));
    }

    public function render()
    {
        $ready = KitchenTicket::with(['order.table', 'items'])->where('status', 'ready')->oldest('updated_at')->get();

        if ($ready->pluck('id')->diff($this->announced)->isNotEmpty()) {
            $this->dispatch('pos-sound');
        }
        $this->announced = $ready->pluck('id')->all();

        $tables = DiningTable::with(['currentOrder.activeItems', 'currentOrder.waiter'])
            ->where('active', true)->orderBy('id')->get();

        return view('livewire.waiter-tables', [
            'ready' => $ready,
            'areas' => $tables->groupBy('area'),
            'counts' => $tables->countBy(fn ($table) => $table->state()),
        ]);
    }
}
