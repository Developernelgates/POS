<?php

use App\Enums\Role;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a super admin on a live server.
 * On your own server it asks for a password. Where questions are not possible, for example the
 * Commands page of Laravel Cloud, it makes a random password and shows it once.
 */
Artisan::command('pos:admin {username} {--name=Owner}', function () {
    $username = strtolower(trim($this->argument('username')));
    $name = trim((string) $this->option('name'));

    if ($name === '' || ! preg_match('/^[a-z0-9._-]{3,30}$/', $username)) {
        $this->error('The username needs 3 to 30 letters, numbers, dots or dashes.');

        return 1;
    }
    if (User::where('username', $username)->exists()) {
        $this->error('That username is already used.');

        return 1;
    }

    $password = $this->input->isInteractive() && stream_isatty(STDIN)
        ? (string) $this->secret('Password (at least 8 characters, or empty for a random one)')
        : '';
    $random = $password === '';
    $password = $random ? Str::password(14, symbols: false) : $password;

    if (strlen($password) < 8) {
        $this->error('Use at least 8 characters.');

        return 1;
    }

    User::create(['name' => $name, 'username' => $username, 'role' => Role::Admin, 'password' => $password]);
    $this->info("Admin created. Username: {$username}");
    if ($random) {
        $this->line("Password: {$password}");
        $this->warn('Log in and change this password now: Staff > Edit.');
    }

    return 0;
})->purpose('Create a super admin account');

/** Loads sample tables and menu. No logins are created. */
Artisan::command('pos:sample', function () {
    if (Category::exists() || DiningTable::exists()) {
        $this->error('There is already a menu or a table, so nothing was changed.');

        return 1;
    }

    DB::transaction(fn () => (new MenuSeeder)->run());
    $this->info('Sample tables and menu added.');

    return 0;
})->purpose('Add sample tables and menu to an empty system');
