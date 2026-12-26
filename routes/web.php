<?php

use App\Http\Controllers\LoginController;
use App\Http\Controllers\PrintBillController;
use App\Livewire\Admin;
use App\Livewire\Cashier;
use App\Livewire\CashierBill;
use App\Livewire\Kitchen;
use App\Livewire\TakeOrder;
use App\Livewire\WaiterTables;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login']);

Route::middleware('auth')->group(function () {
    Route::get('/', [LoginController::class, 'home'])->name('home');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // The admin may open every page below.
    Route::middleware('role:waiter')->group(function () {
        Route::get('/tables', WaiterTables::class)->name('waiter.tables');
        Route::get('/tables/{table}', TakeOrder::class)->name('waiter.order');
    });

    Route::get('/kitchen', Kitchen::class)->middleware('role:kitchen')->name('kitchen');

    Route::middleware('role:cashier')->group(function () {
        Route::get('/cashier', Cashier::class)->name('cashier');
        Route::get('/cashier/{order}', CashierBill::class)->name('cashier.bill');
        Route::get('/bills/{bill}/print', PrintBillController::class)->name('bill.print');
    });

    Route::prefix('admin')->name('admin.')->middleware('role')->group(function () {
        Route::get('/dashboard', Admin\Dashboard::class)->name('dashboard');
        Route::get('/reports', Admin\Reports::class)->name('reports');
        Route::get('/menu', Admin\Menu::class)->name('menu');
        Route::get('/tables', Admin\Tables::class)->name('tables');
        Route::get('/staff', Admin\Staff::class)->name('staff');
        Route::get('/settings', Admin\Settings::class)->name('settings');
        Route::get('/history', Admin\History::class)->name('history');
    });
});
