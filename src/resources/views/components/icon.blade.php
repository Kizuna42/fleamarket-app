@props(['name'])
<svg aria-hidden="true" focusable="false" width="21" height="21" viewBox="0 0 24 24"
     stroke="currentColor" stroke-width="1.8" fill="none" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('heart') <path d="M20.5 5.9a5.3 5.3 0 0 0-7.6 0L12 7l-1-1.1a5.3 5.3 0 1 0-7.5 7.5L12 21l8.5-7.6a5.3 5.3 0 0 0 0-7.5Z"/> @break
        @case('plus') <path d="M12 4v16M4 12h16"/> @break
        @case('search') <circle cx="10.5" cy="10.5" r="7.4"/><path d="m16 16 5 5"/> @break
        @case('user') <circle cx="12" cy="8" r="4"/><path d="M4 21v-2a7 6 0 0 1 7-5h2a7 6 0 0 1 7 5v2"/> @break
        @case('back') <path d="m15 5-7 7 7 7"/> @break
        @case('next') <path d="m9 5 7 7-7 7"/> @break
        @case('check') <path d="m4 12 5 5L20 6"/> @break
        @case('filter') <path d="M4 7h5m4 0h7M4 17h10m4 0h2"/><circle cx="11" cy="7" r="2.3"/><circle cx="16" cy="17" r="2.3"/> @break
        @case('message') <path d="M4 4h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1h-9l-6 4v-4H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1Z"/> @break
        @case('cart') <path d="M3 4h3l3 12h10l2-9H7"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/> @break
    @endswitch
</svg>
