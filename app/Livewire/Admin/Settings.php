<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\PosScreen;
use App\Models\AuditLog;
use App\Models\Setting;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Settings')]
class Settings extends Component
{
    use PosScreen;

    /** @var array<string, string> */
    public array $values = [];

    public function mount(): void
    {
        $this->values = Setting::allValues();
    }

    public function save(): void
    {
        foreach (['gstin', 'bill_prefix'] as $key) {
            $this->values[$key] = strtoupper(trim($this->values[$key] ?? ''));
        }

        $data = $this->validate([
            'values.restaurant_name' => 'required|string|max:80',
            'values.address' => 'nullable|string|max:200',
            'values.phone' => 'nullable|string|max:30',
            'values.gstin' => ['nullable', 'regex:/^[0-9A-Z]{15}$/'],
            'values.bill_prefix' => ['required', 'regex:/^[A-Z0-9]{1,4}$/'],
            'values.cashier_discount_limit' => 'required|integer|min:0|max:100',
            'values.bill_footer' => 'nullable|string|max:120',
        ], [
            'values.gstin.regex' => 'A GSTIN has 15 letters and numbers.',
            'values.bill_prefix.regex' => 'Use 1 to 4 letters or numbers.',
        ], ['values.restaurant_name' => 'restaurant name', 'values.cashier_discount_limit' => 'discount limit'])['values'];

        foreach (array_intersect_key($data, Setting::DEFAULTS) as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        AuditLog::record(auth()->user(), 'settings.saved', 'Settings updated');
        $this->notice = 'Settings saved.';
    }

    public function render()
    {
        return view('livewire.admin.settings');
    }
}
