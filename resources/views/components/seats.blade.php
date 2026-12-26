{{-- A table seen from above, with its chairs. --}}
@props(['seats' => 4])
@php($top = min(5, (int) ceil($seats / 2)))
@php($bottom = min(5, intdiv($seats, 2)))
<span {{ $attributes->merge(['class' => 'seats']) }}>
    <span class="chairs">@for ($i = 0; $i < $top; $i++)<i></i>@endfor</span>
    <span class="board-top">{{ $slot }}</span>
    <span class="chairs">@for ($i = 0; $i < $bottom; $i++)<i></i>@endfor</span>
</span>
