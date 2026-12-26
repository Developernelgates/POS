<?php

namespace App\Livewire;

use App\Actions\CancelItem;
use App\Actions\PlaceOrder;
use App\Enums\Role;
use App\Livewire\Concerns\PosScreen;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Support\BillTotals;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Take order')]
class TakeOrder extends Component
{
    use PosScreen;

    #[Locked]
    public int $tableId;

    /** @var array<int, array{quantity: int, notes: string}> keyed by menu item id */
    public array $cart = [];

    /** Unique for each cart. See PlaceOrder. */
    #[Locked]
    public string $token = '';

    public string $search = '';

    public ?int $categoryId = null;

    /** all, veg or nonveg */
    public string $diet = 'all';

    public ?int $cancelId = null;

    public string $cancelReason = '';

    protected function roles(): array
    {
        return [Role::Waiter];
    }

    public function mount(DiningTable $table): void
    {
        abort_unless($table->active, 404);

        $this->tableId = $table->id;

        // Bring back an unsent cart if the page was closed by mistake.
        $saved = session("cart.{$table->id}", []);
        $this->cart = $saved['cart'] ?? [];
        $this->token = $saved['token'] ?? (string) Str::uuid();
    }

    /** Livewire runs this at the end of every request. */
    public function dehydrate(): void
    {
        session(["cart.{$this->tableId}" => ['cart' => $this->cart, 'token' => $this->token]]);
    }

    public function add(int $itemId): void
    {
        $this->notice = '';
        $this->cart[$itemId] ??= ['quantity' => 0, 'notes' => ''];
        $this->cart[$itemId]['quantity'] = min(99, (int) $this->cart[$itemId]['quantity'] + 1);
    }

    public function clearCart(): void
    {
        $this->cart = [];
    }

    public function remove(int $itemId): void
    {
        if (! isset($this->cart[$itemId])) {
            return;
        }
        if (--$this->cart[$itemId]['quantity'] < 1) {
            unset($this->cart[$itemId]);
        }
    }

    public function send(): void
    {
        $lines = [];
        foreach ($this->cart as $id => $line) {
            $lines[] = ['menu_item_id' => (int) $id, 'quantity' => (int) ($line['quantity'] ?? 0), 'notes' => (string) ($line['notes'] ?? '')];
        }

        $sent = $this->attempt(
            fn () => app(PlaceOrder::class)->handle(auth()->user(), $this->tableId, $lines, $this->token),
            'Sent to the kitchen.',
        );

        if ($sent) {
            $this->cart = [];
            $this->dispatch('order-sent');
        }
        // A new token starts a new cart. Not needed on ordinary errors, where nothing was saved.
        if ($sent || str_contains($this->error, 'already reached the kitchen')) {
            $this->token = (string) Str::uuid();
        }
    }

    public function askCancel(int $itemId): void
    {
        $this->cancelId = $itemId;
        $this->cancelReason = '';
        $this->error = $this->notice = '';
    }

    public function confirmCancel(): void
    {
        $done = $this->attempt(
            fn () => app(CancelItem::class)->handle(auth()->user(), (int) $this->cancelId, $this->cancelReason),
            'Item cancelled.',
        );

        if ($done) {
            $this->cancelId = null;
        }
    }

    public function render()
    {
        $order = Order::with(['tickets.items', 'waiter'])->where('active_table_id', $this->tableId)->first();
        $search = trim($this->search);
        $cartItems = MenuItem::findMany(array_keys($this->cart))->keyBy('id');

        // GST estimate for the unsent items
        $preview = $cartItems->map(fn ($item) => (object) [
            'price' => $item->price,
            'tax_percent' => $item->tax_percent,
            'quantity' => (int) ($this->cart[$item->id]['quantity'] ?? 0),
        ]);

        return view('livewire.take-order', [
            'table' => DiningTable::findOrFail($this->tableId),
            'order' => $order,
            'categories' => Category::withCount(['items' => fn ($q) => $q->where('active', true)])->orderBy('position')->orderBy('name')->get(),
            'totals' => BillTotals::for($preview->values()),
            'items' => MenuItem::with('category')->where('active', true)
                ->when($this->diet !== 'all', fn ($q) => $q->where('is_veg', $this->diet === 'veg'))
                ->when($search !== '', fn ($q) => $q->whereLike('name', '%'.$search.'%'))
                ->when($search === '' && $this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
                ->orderBy('category_id')->orderBy('name')->get(),
            'cartItems' => $cartItems,
        ]);
    }
}
