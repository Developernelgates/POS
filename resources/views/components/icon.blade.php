@props(['name'])
<svg {{ $attributes->merge(['class' => 'icon']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
    @case('dashboard') <path d="M4 4h7v9H4zM13 4h7v5h-7zM13 11h7v9h-7zM4 15h7v5H4z"/> @break
    @case('tables') <path d="M4 9h16M6 9v10M18 9v10M9 5h6"/> @break
    @case('kitchen') <path d="M7 14h10v6H7zM7 14a4 4 0 0 1-1-7.9A5 5 0 0 1 12 4a5 5 0 0 1 6 2.1A4 4 0 0 1 17 14M7 17h10"/> @break
    @case('cashier') <path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6"/> @break
    @case('reports') <path d="M4 20h16M7 16v-5M12 16V6M17 16v-8"/> @break
    @case('menu') <path d="M7 3v18M4 3v5a3 3 0 0 0 6 0V3M17 21v-7M17 14c-2 0-3-2-3-5s1-6 3-6z"/> @break
    @case('floor') <path d="M4 4h16v16H4zM4 12h7M11 4v5M15 20v-6h5"/> @break
    @case('staff') <path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7M18 14.5a7 7 0 0 1 4 6.5"/> @break
    @case('settings') <path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/> @break
    @case('history') <path d="M12 7v5l3 2M4 12a8 8 0 1 0 3-6.2L4 8M4 4v4h4"/> @break
    @case('search') <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/> @break
    @case('back') <path d="M15 5l-7 7 7 7"/> @break
    @case('logout') <path d="M14 4h5v16h-5M4 12h11M8 8l-4 4 4 4"/> @break
    @case('clock') <circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/> @break
    @case('print') <path d="M7 8V3h10v5M7 17H4V8h16v9h-3M7 14h10v7H7z"/> @break
    @case('bin') <path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/> @break
    @case('erase') <path d="M9 6h11v12H9l-6-6zM12 10l4 4M16 10l-4 4"/> @break
@endswitch
</svg>
