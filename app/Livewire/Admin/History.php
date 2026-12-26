<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\PosScreen;
use App\Models\AuditLog;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('History')]
class History extends Component
{
    use PosScreen;

    public function render()
    {
        return view('livewire.admin.history', [
            'logs' => AuditLog::with('user')->latest('id')->limit(200)->get(),
        ]);
    }
}
