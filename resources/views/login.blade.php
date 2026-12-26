@php($restaurant = App\Models\Setting::allValues()['restaurant_name'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in - {{ $restaurant }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="login">
    <section class="login-side" aria-hidden="true">
        <div class="floor-art">@foreach ([4, 6, 2, 6, 4, 4, 2, 4, 6] as $i => $n) <x-seats :seats="$n" @class(['open' => in_array($i, [1, 4, 6]), 'billed' => $i === 5])/> @endforeach</div>
    </section>
    <form method="post" action="{{ route('login') }}">
        @csrf
        <span class="logo" aria-hidden="true">{{ mb_strtoupper(mb_substr($restaurant, 0, 1)) }}</span>
        <h1>{{ $restaurant }}</h1>
        <p class="muted">Log in to start your shift.</p>
        @error('username') <p class="msg bad" role="alert">{{ $message }}</p> @enderror
        <label>Username <input name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" required autofocus></label>
        <label>Password <input name="password" type="password" autocomplete="current-password" required></label>
        <button class="primary big">Log in</button>
    </form>
</body>
</html>
