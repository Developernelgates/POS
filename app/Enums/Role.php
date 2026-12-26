<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Waiter = 'waiter';
    case Kitchen = 'kitchen';
    case Cashier = 'cashier';

    public function label(): string
    {
        return $this === self::Admin ? 'Super admin' : ucfirst($this->value);
    }

    /** The screen each person sees after login. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Waiter => 'waiter.tables',
            self::Kitchen => 'kitchen',
            self::Cashier => 'cashier',
        };
    }
}
