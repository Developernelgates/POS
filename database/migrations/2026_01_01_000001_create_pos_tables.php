<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * All money columns are whole numbers in PAISE (₹120.50 is saved as 12050).
 * Whole numbers never have rounding errors, decimals do.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->unique();
            $table->string('area', 50)->default('Main hall');
            $table->unsignedSmallInteger('seats')->default(4);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->unsignedInteger('price');
            $table->decimal('tax_percent', 5, 2)->default(5);
            $table->boolean('is_veg')->default(true);
            $table->boolean('available')->default(true); // false = out of stock today
            $table->boolean('active')->default(true);    // false = removed from the menu
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dining_table_id')->constrained()->restrictOnDelete();
            $table->foreignId('waiter_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 20)->default('open')->index(); // open, billed, paid, cancelled
            // Same as dining_table_id while the table is in use, empty afterwards.
            // "unique" makes two running orders on one table impossible.
            $table->unsignedBigInteger('active_table_id')->nullable()->unique();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        // One ticket = one press of "Send to kitchen". An order can have many.
        Schema::create('kitchen_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('sent_by')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('round');
            $table->string('status', 20)->default('new')->index(); // new, accepted, preparing, ready, served, cancelled, dismissed
            $table->uuid('client_token')->unique(); // stops the same order being saved twice
            $table->timestamps();
            $table->unique(['order_id', 'round']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('kitchen_ticket_id')->constrained()->restrictOnDelete();
            $table->foreignId('menu_item_id')->constrained()->restrictOnDelete();
            // Copied from the menu, so later price changes never alter old bills.
            $table->string('name', 100);
            $table->unsignedInteger('price');
            $table->decimal('tax_percent', 5, 2);
            $table->unsignedSmallInteger('quantity');
            $table->string('notes', 120)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('cancel_reason', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('number', 16)->unique();
            $table->string('status', 20)->default('unpaid')->index(); // unpaid, paid, void
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('discount')->default(0);
            $table->string('discount_reason', 150)->nullable();
            $table->unsignedInteger('cgst');
            $table->unsignedInteger('sgst');
            $table->integer('round_off')->default(0);
            $table->unsignedInteger('total');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('paid_at')->nullable()->index();
            $table->string('void_reason', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bill_id')->constrained()->restrictOnDelete();
            $table->string('method', 20); // cash, upi, card
            $table->unsignedInteger('amount');
            $table->string('reference', 60)->nullable();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('bill_counters', function (Blueprint $table) {
            $table->string('financial_year', 4)->primary(); // 2627 = April 2026 to March 2027
            $table->unsignedInteger('last_number')->default(0);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 50)->primary();
            $table->text('value')->nullable();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50)->index();
            $table->string('details', 500);
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'settings', 'bill_counters', 'payments', 'bills', 'order_items', 'kitchen_tickets', 'orders', 'menu_items', 'categories', 'dining_tables'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
