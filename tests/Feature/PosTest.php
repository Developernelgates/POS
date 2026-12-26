<?php

namespace Tests\Feature;

use App\Actions\AdvanceTicket;
use App\Actions\CancelItem;
use App\Actions\CreateBill;
use App\Actions\PlaceOrder;
use App\Actions\TakePayment;
use App\Actions\VoidBill;
use App\Exceptions\PosError;
use App\Livewire\Admin\Menu;
use App\Livewire\CashierBill;
use App\Livewire\TakeOrder;
use App\Models\AuditLog;
use App\Models\Bill;
use App\Models\DiningTable;
use App\Models\KitchenTicket;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PosTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $role): User
    {
        return User::where('username', $role)->firstOrFail();
    }

    private function item(string $name): MenuItem
    {
        return MenuItem::where('name', $name)->firstOrFail();
    }

    /** @param array<string, int> $items */
    private function order(array $items = ['Paneer tikka' => 1], ?string $token = null, int $table = 1): KitchenTicket
    {
        $lines = [];
        foreach ($items as $name => $quantity) {
            $lines[] = ['menu_item_id' => $this->item($name)->id, 'quantity' => $quantity, 'notes' => ''];
        }

        return app(PlaceOrder::class)->handle($this->user('waiter'), $table, $lines, $token ?? (string) Str::uuid());
    }

    private function bill(int $orderId, int $discount = 0, string $reason = '', string $by = 'cashier'): Bill
    {
        return app(CreateBill::class)->handle($this->user($by), $orderId, $discount, $reason);
    }

    private function assertRefused(callable $work, string $message): void
    {
        try {
            $work();
        } catch (PosError $e) {
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }
        $this->fail("Expected to be refused: {$message}");
    }

    public function test_full_journey_from_order_to_free_table(): void
    {
        $ticket = $this->order(['Paneer tikka' => 2, 'Butter naan' => 3]); // 480 + 150 = 630
        $this->order(['Masala chai' => 1]);                                // + 30 = 660
        $this->assertSame(1, Order::count());
        $this->assertSame([1, 2], KitchenTicket::orderBy('id')->pluck('round')->all());

        foreach (['accepted', 'preparing', 'ready'] as $status) {
            app(AdvanceTicket::class)->handle($this->user('kitchen'), $ticket->id, $status);
        }
        app(AdvanceTicket::class)->handle($this->user('waiter'), $ticket->id, 'served');

        $bill = $this->bill($ticket->order_id);
        $this->assertSame([66000, 1650, 1650, 69300], [$bill->subtotal, $bill->cgst, $bill->sgst, $bill->total]);

        app(TakePayment::class)->handle($this->user('cashier'), $bill->id, 'cash', 30000, 69300);
        $this->assertSame('unpaid', $bill->fresh()->status);
        app(TakePayment::class)->handle($this->user('cashier'), $bill->id, 'upi', 39300, 39300);

        $this->assertSame('paid', $bill->fresh()->status);
        $this->assertNull(DiningTable::find(1)->currentOrder);
        $this->assertNotSame($ticket->order_id, $this->order()->order_id); // the next guest gets a new order
    }

    public function test_sending_the_same_cart_twice_saves_it_once(): void
    {
        $token = (string) Str::uuid();
        $this->order(['Kulfi' => 1], $token);
        $this->order(['Kulfi' => 1], $token);
        $this->assertSame(1, OrderItem::count());

        $this->assertRefused(fn () => $this->order(['Kulfi' => 2], $token), 'already reached the kitchen');
    }

    public function test_menu_price_change_does_not_change_running_orders(): void
    {
        $ticket = $this->order(['Kulfi' => 1]);
        $this->item('Kulfi')->update(['price' => 99900]);
        $this->assertSame(9000, $this->bill($ticket->order_id)->subtotal);
    }

    public function test_unavailable_item_saves_nothing(): void
    {
        $this->item('Kulfi')->update(['available' => false]);
        $this->assertRefused(fn () => $this->order(['Paneer tikka' => 1, 'Kulfi' => 1]), 'Kulfi is not available');
        $this->assertSame([0, 0, 0], [Order::count(), KitchenTicket::count(), OrderItem::count()]);
    }

    public function test_cancel_rules(): void
    {
        $ticket = $this->order(['Paneer tikka' => 1, 'Kulfi' => 1]);
        [$first, $second] = $ticket->items()->orderBy('id')->get()->all();
        $cancel = app(CancelItem::class);

        $this->assertRefused(fn () => $cancel->handle($this->user('waiter'), $first->id, ' '), 'reason');
        $cancel->handle($this->user('waiter'), $first->id, 'Guest changed mind');

        app(AdvanceTicket::class)->handle($this->user('kitchen'), $ticket->id, 'accepted');
        $this->assertRefused(fn () => $cancel->handle($this->user('waiter'), $second->id, 'Too late'), 'Only the admin');

        $cancel->handle($this->user('admin'), $second->id, 'Wrong table');
        $this->assertSame('cancelled', $ticket->fresh()->status);
        $this->assertSame('cancelled', $ticket->order->fresh()->status);
        $this->assertNull(DiningTable::find(1)->currentOrder);
        $this->assertSame(2, AuditLog::where('action', 'item.cancelled')->count());
    }

    public function test_discount_limit_and_mixed_gst(): void
    {
        $this->item('Kulfi')->update(['tax_percent' => 18]);
        $ticket = $this->order(['Paneer tikka' => 1, 'Kulfi' => 1]); // 240 at 5%, 90 at 18%

        $this->assertRefused(fn () => $this->bill($ticket->order_id, 3301, 'Friend'), 'up to 10%');
        $this->assertRefused(fn () => $this->bill($ticket->order_id, 3300), 'reason');

        $bill = $this->bill($ticket->order_id, 3300, 'Regular guest');
        // Taxable: 216 at 5% = 10.80, and 81 at 18% = 14.58. 297 + 25.38 = 322.38, rounded to 322.
        $this->assertSame([1269, 1269, -38, 32200], [$bill->cgst, $bill->sgst, $bill->round_off, $bill->total]);
    }

    public function test_after_billing_nothing_can_be_added_until_admin_cancels_the_bill(): void
    {
        $ticket = $this->order();
        $bill = $this->bill($ticket->order_id);
        $this->assertSame($bill->id, $this->bill($ticket->order_id)->id); // pressed twice
        $this->assertRefused(fn () => $this->order(), 'already made');

        app(VoidBill::class)->handle($this->user('admin'), $bill->id, 'Guest wants more');
        $this->order();
        $new = $this->bill($ticket->order_id);
        $this->assertNotSame($bill->number, $new->number);
        $this->assertSame('void', $bill->fresh()->status);

        app(TakePayment::class)->handle($this->user('cashier'), $new->id, 'cash', 100, $new->total);
        $this->assertRefused(fn () => app(VoidBill::class)->handle($this->user('admin'), $new->id, 'Mistake'), 'with a payment');
    }

    public function test_payment_cannot_be_too_much_or_repeated(): void
    {
        $bill = $this->bill($this->order()->order_id); // 252
        $pay = fn (int $amount, int $seen) => app(TakePayment::class)->handle($this->user('cashier'), $bill->id, 'cash', $amount, $seen);

        $this->assertRefused(fn () => $pay(25201, 25200), 'up to');
        $pay(10000, 25200);
        $this->assertRefused(fn () => $pay(10000, 25200), 'just added');
        $this->assertSame(1, Payment::count());
    }

    public function test_bill_numbers_continue_and_restart_in_april(): void
    {
        Carbon::setTestNow('2027-03-31 22:00');
        $this->assertSame('INV/2627/00001', $this->bill($this->order(table: 1)->order_id)->number);
        $this->assertSame('INV/2627/00002', $this->bill($this->order(table: 2)->order_id)->number);
        Carbon::setTestNow('2027-04-01 10:00');
        $this->assertSame('INV/2728/00001', $this->bill($this->order(table: 3)->order_id)->number);
    }

    public function test_each_role_opens_only_its_own_pages(): void
    {
        $order = $this->order()->order_id;
        $bill = $this->bill($order)->id;
        $pages = [
            '/tables' => ['waiter'], '/tables/1' => ['waiter'], '/kitchen' => ['kitchen'],
            '/cashier' => ['cashier'], "/cashier/{$order}" => ['cashier'], "/bills/{$bill}/print" => ['cashier'],
            '/admin/dashboard' => [], '/admin/reports' => [], '/admin/menu' => [], '/admin/tables' => [], '/admin/staff' => [], '/admin/settings' => [], '/admin/history' => [],
        ];

        foreach (array_keys($pages) as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        foreach (['admin', 'waiter', 'kitchen', 'cashier'] as $role) {
            foreach ($pages as $url => $allowed) {
                $expected = $role === 'admin' || in_array($role, $allowed, true) ? 200 : 403;
                $this->assertSame($expected, $this->actingAs($this->user($role))->get($url)->status(), "{$role} on {$url}");
            }
        }
    }

    public function test_actions_also_check_the_role(): void
    {
        $ticket = $this->order();
        $this->expectException(AuthorizationException::class);
        app(CreateBill::class)->handle($this->user('waiter'), $ticket->order_id);
    }

    public function test_login(): void
    {
        $this->post('/login', ['username' => 'Waiter', 'password' => 'demo1234'])->assertRedirect('/tables');
        $this->post('/logout');

        $this->user('waiter')->update(['active' => false]);
        $this->post('/login', ['username' => 'waiter', 'password' => 'demo1234'])->assertSessionHasErrors('username');
        $this->assertGuest();

        foreach (range(1, 6) as $try) {
            $response = $this->post('/login', ['username' => 'admin', 'password' => 'wrong']);
        }
        $response->assertSessionHasErrors(['username']);
        $this->assertStringContainsString('Too many tries', session('errors')->first('username'));
    }

    public function test_a_blocked_person_is_logged_out(): void
    {
        $waiter = $this->user('waiter');
        $this->actingAs($waiter)->get('/tables')->assertOk();
        $waiter->update(['active' => false]);
        $this->get('/tables')->assertRedirect('/login');
    }

    public function test_waiter_and_cashier_screens(): void
    {
        $kulfi = $this->item('Kulfi');

        $this->actingAs($this->user('waiter'));
        Livewire::test(TakeOrder::class, ['table' => DiningTable::find(1)])
            ->call('add', $kulfi->id)->call('add', $kulfi->id)
            ->set("cart.{$kulfi->id}.notes", 'No nuts')
            ->call('send')->assertSet('cart', [])->assertSee('Sent to the kitchen');
        $this->assertSame('No nuts', OrderItem::first()->notes);

        $this->actingAs($this->user('cashier'));
        Livewire::test(CashierBill::class, ['order' => Order::first()])
            ->set('discountValue', '10')->set('discountReason', 'Regular guest')->call('createBill')
            ->assertSet('amount', '170.00') // 180 - 18 = 162, + 5% = 170.10, rounded
            ->set('cashGiven', '200')->assertSee('₹30.00')
            ->call('pay')->assertSee('The table is free');
    }

    public function test_reports_show_paid_sales(): void
    {
        $bill = $this->bill($this->order()->order_id);
        app(TakePayment::class)->handle($this->user('cashier'), $bill->id, 'upi', $bill->total, $bill->total);
        $this->actingAs($this->user('admin'))->get('/admin/reports')
            ->assertSee('₹252.00')->assertSee('Paneer tikka')->assertSee('Demo waiter');
    }

    public function test_dashboard_shows_today(): void
    {
        $bill = $this->bill($this->order()->order_id);
        app(TakePayment::class)->handle($this->user('cashier'), $bill->id, 'upi', $bill->total, $bill->total);
        $this->order(['Kulfi' => 1], table: 2);
        $this->actingAs($this->user('admin'))->get('/admin/dashboard')
            ->assertSee('₹252.00')->assertSee('1 of 11')->assertSee('Paneer tikka');
    }

    public function test_food_photo_can_be_added_changed_and_removed(): void
    {
        Storage::fake('menu');
        Storage::fake('local');
        $this->actingAs($this->user('admin'));
        $id = $this->item('Kulfi')->id;

        $screen = Livewire::test(Menu::class)->call('edit', $id)
            ->set('photo', UploadedFile::fake()->image('kulfi.jpg'))->call('save')->assertHasNoErrors();
        $first = MenuItem::find($id)->photo;
        Storage::disk('menu')->assertExists($first);

        $screen->call('edit', $id)->set('photo', UploadedFile::fake()->image('new.png'))->call('save')->assertHasNoErrors();
        Storage::disk('menu')->assertMissing($first);

        $screen->call('edit', $id)->set('photo', UploadedFile::fake()->create('bad.php', 5, 'text/php'))->call('save')->assertHasErrors('photo');

        $screen->call('removePhoto', $id);
        $this->assertSame([], Storage::disk('menu')->allFiles());
    }

    public function test_veg_filter(): void
    {
        $this->actingAs($this->user('waiter'));
        Livewire::test(TakeOrder::class, ['table' => DiningTable::find(1)])
            ->set('diet', 'veg')->assertSee('Gobi 65')->assertDontSee('Chicken 65')
            ->set('diet', 'nonveg')->assertSee('Chicken 65')->assertDontSee('Gobi 65');
    }

    public function test_live_server_commands(): void
    {
        $this->artisan('pos:sample')->assertFailed(); // never touches an existing menu
        $this->artisan('pos:admin', ['username' => 'admin'])->assertFailed();

        $this->artisan('pos:admin', ['username' => 'owner', '--no-interaction' => true])->assertSuccessful();
        $this->assertSame('admin', $this->user('owner')->role->value);
    }
}
