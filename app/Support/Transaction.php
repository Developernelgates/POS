<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;

/** Save several things together: either everything is saved, or nothing is. */
class Transaction
{
    public static function run(Closure $work): mixed
    {
        return DB::transaction(function () use ($work) {
            // SQLite has one lock for the whole file. Any write takes it, even one that changes
            // nothing. Taking it first makes people saving together wait in line, not get an error.
            if (DB::getDriverName() === 'sqlite') {
                DB::update('update bill_counters set last_number = last_number where 1 = 0');
            }

            return $work();
        }, attempts: 3);
    }
}
