<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Sample data for practice. Never used on a live server. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Sample data has simple passwords. On a live server run: php artisan pos:sample and php artisan pos:admin');
        }

        foreach (Role::cases() as $role) {
            User::create([
                'name' => 'Demo '.$role->value,
                'username' => $role->value,
                'role' => $role,
                'password' => 'demo1234',
            ]);
        }

        $this->call(MenuSeeder::class);
    }
}
