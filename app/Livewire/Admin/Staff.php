<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Exceptions\PosError;
use App\Livewire\Concerns\PosScreen;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Staff')]
class Staff extends Component
{
    use PosScreen;

    #[Locked]
    public ?int $editId = null;

    public string $name = '';

    public string $username = '';

    public string $role = 'waiter';

    public string $password = '';

    public function save(): void
    {
        $this->username = strtolower(trim($this->username));

        $data = $this->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'regex:/^[a-z0-9._-]{3,30}$/', Rule::unique('users')->ignore($this->editId)],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => [$this->editId ? 'nullable' : 'required', 'string', 'min:8', 'max:200'],
        ], ['username.regex' => 'Use 3 to 30 small letters, numbers, dots or dashes.']);

        $done = $this->attempt(function () use ($data) {
            if ($this->editId === auth()->id() && $data['role'] !== Role::Admin->value) {
                throw new PosError('You cannot remove your own admin role.');
            }

            $changedPassword = $data['password'] !== null && $data['password'] !== '';
            if (! $changedPassword) {
                unset($data['password']);
            }

            $user = $this->editId ? User::findOrFail($this->editId) : new User;
            $user->fill($data)->save();

            if ($this->editId && $changedPassword && $user->id !== auth()->id()) {
                $this->logOut($user);
            }
            AuditLog::record(auth()->user(), 'staff.saved', "{$user->name} ({$user->username}), {$user->role->label()}".($changedPassword ? ', password set' : ''));
        }, 'Staff member saved.');

        $this->password = '';
        if ($done) {
            $this->clear();
        }
    }

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->editId = $user->id;
        $this->name = $user->name;
        $this->username = $user->username;
        $this->role = $user->role->value;
        $this->password = $this->error = $this->notice = '';
        $this->resetValidation();
    }

    public function clear(): void
    {
        $this->reset('editId', 'name', 'username', 'role', 'password');
        $this->resetValidation();
    }

    public function toggleActive(int $id): void
    {
        $this->attempt(function () use ($id) {
            if ($id === auth()->id()) {
                throw new PosError('You cannot block yourself.');
            }
            $user = User::findOrFail($id);
            $user->update(['active' => ! $user->active]);
            if (! $user->active) {
                $this->logOut($user);
            }
            AuditLog::record(auth()->user(), $user->active ? 'staff.unblocked' : 'staff.blocked', $user->name);
        });
    }

    /** Ends the person's session on every device. */
    private function logOut(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    public function render()
    {
        return view('livewire.admin.staff', [
            'users' => User::orderByDesc('active')->orderBy('role')->orderBy('name')->get(),
            'roles' => Role::cases(),
        ]);
    }
}
