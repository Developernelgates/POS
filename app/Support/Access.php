<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class Access
{
    /** Admin is always allowed. Everyone else must have one of the given roles. */
    public static function allows(?User $user, Role ...$roles): bool
    {
        return $user !== null && $user->active
            && ($user->role === Role::Admin || in_array($user->role, $roles, true));
    }

    public static function require(?User $user, Role ...$roles): void
    {
        if (! self::allows($user, ...$roles)) {
            throw new AuthorizationException('You are not allowed to do this.');
        }
    }
}
