<div class="stack">
    <h1>History</h1>
    <section class="card scroll">
        <table><thead><tr><th>Time</th><th>Who</th><th>Action</th><th>Details</th></tr></thead>
            @forelse ($logs as $log)
                <tr><td style="white-space:nowrap">{{ $log->created_at->format('d M Y, g:i a') }}</td><td>{{ $log->user?->name ?? 'Unknown' }}</td><td>{{ ['item.cancelled' => 'Item cancelled', 'bill.discount' => 'Discount', 'bill.void' => 'Bill cancelled', 'menu.price' => 'Price changed', 'menu.removed' => 'Item removed', 'staff.saved' => 'Staff saved', 'staff.blocked' => 'Staff blocked', 'staff.unblocked' => 'Staff unblocked', 'settings.saved' => 'Settings'][$log->action] ?? $log->action }}</td><td>{{ $log->details }}</td></tr>
            @empty <tr><td colspan="4" class="empty">Nothing recorded yet.</td></tr> @endforelse
        </table>
    </section>
</div>
