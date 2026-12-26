<?php

namespace App\Livewire;

use App\Actions\AdvanceTicket;
use App\Enums\Role;
use App\Livewire\Concerns\PosScreen;
use App\Models\KitchenTicket;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Kitchen')]
class Kitchen extends Component
{
    use PosScreen;

    /** New and cancelled tickets already announced with a sound. */
    #[Locked]
    public array $announced = [];

    protected function roles(): array
    {
        return [Role::Kitchen];
    }

    public function advance(int $ticketId, string $to): void
    {
        $this->attempt(fn () => app(AdvanceTicket::class)->handle(auth()->user(), $ticketId, $to));
    }

    public function render()
    {
        $tickets = KitchenTicket::with(['order.table', 'items', 'sender'])
            ->whereIn('status', ['new', 'accepted', 'preparing', 'ready', 'cancelled'])
            ->oldest('id')->get();

        $alerts = $tickets->whereIn('status', ['new', 'cancelled'])->map(fn ($t) => $t->id.$t->status)->values();
        if ($alerts->diff($this->announced)->isNotEmpty()) {
            $this->dispatch('pos-sound');
        }
        $this->announced = $alerts->all();

        return view('livewire.kitchen', [
            'columns' => [
                'New' => $tickets->whereIn('status', ['cancelled', 'new']),
                'Cooking' => $tickets->whereIn('status', ['accepted', 'preparing']),
                'Ready to serve' => $tickets->where('status', 'ready'),
            ],
        ]);
    }
}
