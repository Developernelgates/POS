{{-- Food photo. Without a photo, a drawing that matches the category name. --}}
@props(['item', 'category' => ''])
@php
    $word = strtolower($category);
    $has = fn (string ...$words) => Illuminate\Support\Str::contains($word, $words);
    [$kind, $tone] = match (true) {
        $has('starter', 'snack', 'tandoor', 'grill') => ['skewer', 1],
        $has('rice', 'biryani') => ['pot', 2],
        $has('bread', 'roti', 'naan') => ['bread', 3],
        $has('drink', 'juice', 'beverage', 'tea', 'coffee', 'shake') => ['glass', 4],
        $has('dessert', 'sweet', 'ice') => ['sweet', 5],
        default => ['bowl', 0],
    };
@endphp
<span {{ $attributes->merge(['class' => 'food tone-'.$tone]) }}>
    @if ($item->photoUrl())
        <img src="{{ $item->photoUrl() }}" alt="" loading="lazy">
    @else
        <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            @switch($kind)
                @case('skewer') <path d="M8 40 40 8"/><rect x="13" y="22" width="10" height="10" rx="2.5" transform="rotate(-45 18 27)" fill="currentColor" fill-opacity=".3"/><rect x="21" y="14" width="10" height="10" rx="5" fill="currentColor" fill-opacity=".3"/><rect x="28" y="8" width="9" height="9" rx="2.5" transform="rotate(-45 32.5 12.5)" fill="currentColor" fill-opacity=".3"/> @break
                @case('pot') <path d="M9 20h30l-2.5 15a5 5 0 0 1-5 4h-15a5 5 0 0 1-5-4z" fill="currentColor" fill-opacity=".25"/><path d="M6 20h36M12 20c1-6 6-9 12-9s11 3 12 9M24 11V7"/> @break
                @case('bread') <path d="M12 8c10-2 27 12 28 21 1 8-9 12-18 10S8 27 7 18C6 12 8 9 12 8z" fill="currentColor" fill-opacity=".25"/><path d="M16 17h.1M25 20h.1M19 27h.1M32 28h.1M26 33h.1" stroke-width="4"/> @break
                @case('glass') <path d="m13 14 3 26h16l3-26z"/><path d="m14 22 2 18h16l2-18z" fill="currentColor" fill-opacity=".25"/><path d="m25 14 4-8 5-1"/> @break
                @case('sweet') <path d="M8 26h32a16 13 0 0 1-32 0z" fill="currentColor" fill-opacity=".25"/><circle cx="19" cy="20" r="6"/><circle cx="30" cy="20" r="6"/><path d="M18 40h12"/> @break
                @default <path d="M7 23h34a17 16 0 0 1-34 0z" fill="currentColor" fill-opacity=".25"/><path d="M18 40h12M17 16c-2-3 2-4 0-7M24 16c-2-3 2-4 0-7M31 16c-2-3 2-4 0-7"/>
            @endswitch
        </svg>
    @endif
</span>
