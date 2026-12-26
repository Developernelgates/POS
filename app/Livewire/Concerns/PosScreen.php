<?php

namespace App\Livewire\Concerns;

use App\Enums\Role;
use App\Exceptions\PosError;
use App\Support\Access;
use Closure;

/** Shared by every screen: checks the role on each request and shows messages. */
trait PosScreen
{
    public string $error = '';

    public string $notice = '';

    /** @return array<Role> roles that may use this screen. Empty means admin only. */
    protected function roles(): array
    {
        return [];
    }

    public function bootPosScreen(): void
    {
        Access::require(auth()->user(), ...$this->roles());
    }

    /** Run something, and show a friendly message if a rule is broken. */
    protected function attempt(Closure $work, string $success = ''): bool
    {
        $this->error = $this->notice = '';

        try {
            $work();
        } catch (PosError $e) {
            $this->error = $e->getMessage();

            return false;
        }

        $this->notice = $success;

        return true;
    }
}
