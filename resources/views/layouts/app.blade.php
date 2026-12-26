@php
    use App\Enums\Role;
    use App\Support\Access;
    $user = auth()->user();
    $admin = $user->role === Role::Admin;
    // address name => [label, icon, may this person see it?]
    $links = array_filter([
        'admin.dashboard' => ['Dashboard', 'dashboard', $admin],
        'waiter.tables' => ['Tables', 'tables', Access::allows($user, Role::Waiter)],
        'kitchen' => ['Kitchen', 'kitchen', Access::allows($user, Role::Kitchen)],
        'cashier' => ['Cashier', 'cashier', Access::allows($user, Role::Cashier)],
        'admin.reports' => ['Reports', 'reports', $admin],
        'admin.menu' => ['Menu', 'menu', $admin],
        'admin.tables' => ['Floor', 'floor', $admin],
        'admin.staff' => ['Staff', 'staff', $admin],
        'admin.settings' => ['Settings', 'settings', $admin],
        'admin.history' => ['History', 'history', $admin],
    ], fn ($link) => $link[2]);
    $on = fn (string $route) => request()->routeIs(...([
        'waiter.tables' => ['waiter.*'], 'cashier' => ['cashier', 'cashier.*'],
    ][$route] ?? [$route]));
    $restaurant = App\Models\Setting::allValues()['restaurant_name'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10231c">
    <title>{{ $title ?? 'POS' }} - {{ $restaurant }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
</head>
<body @class(['shell', 'kitchen' => request()->routeIs('kitchen'), 'fixed' => request()->routeIs('waiter.order')])>
    <nav class="rail" aria-label="Main">
        <span class="logo" aria-hidden="true">{{ mb_strtoupper(mb_substr($restaurant, 0, 1)) }}</span>
        @foreach ($links as $route => [$label, $icon])
            <a href="{{ route($route) }}" @class(['on' => $on($route)]) @if ($on($route)) aria-current="page" @endif><x-icon :name="$icon"/><span>{{ $label }}</span></a>
        @endforeach
    </nav>
    <header class="top">
        <strong>{{ $restaurant }}</strong>
        <span class="clock" data-clock>{{ now()->format('D, j M, g:i a') }}</span>
        <span class="person"><span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span><span class="who">{{ $user->name }}<small>{{ $user->role->label() }}</small></span></span>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="round" title="Log out" aria-label="Log out"><x-icon name="logout"/></button></form>
    </header>
    <main>{{ $slot }}</main>
</body>
</html>
