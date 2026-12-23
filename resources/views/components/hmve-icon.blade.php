@props(['name'])

<svg {{ $attributes->class(['size-5 shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('moon')
            <path d="M20.8 13.2A9 9 0 0 1 10.8 3.2a9 9 0 1 0 10 10Z"/>
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>
            @break
        @case('up-right')
            <path d="M5 19 19 5M6 5h13v13"/>
            @break
        @case('expand')
            <path d="M9 4H4v5m11-5h5v5M4 15v5h5m11-5v5h-5"/>
            @break
        @case('left')
            <path d="M20 12H4m7-7-7 7 7 7"/>
            @break
        @case('right')
            <path d="M4 12h16m-7-7 7 7-7 7"/>
            @break
        @case('down')
            <path d="M12 4v16m-7-7 7 7 7-7"/>
            @break
        @case('chevron')
            <path d="m6 9 6 6 6-6"/>
            @break
        @case('menu')
            <path d="M3 5h18M3 12h18M3 19h18"/>
            @break
        @case('search')
            <circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/>
            @break
        @case('eye')
            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
            @break
        @case('target')
            <circle cx="12" cy="12" r="3"/><path d="M21 12a9 9 0 1 1-9-9M12 12l5-5m-1 1V5l4-4v3h3l-4 4z"/>
            @break
        @case('units')
            <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
            <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
            @break
        @case('structure')
            <rect x="9" y="2" width="6" height="6" rx="1.5"/><rect x="2" y="16" width="6" height="6" rx="1.5"/>
            <rect x="16" y="16" width="6" height="6" rx="1.5"/><path d="M12 8v4m-7 4v-4h14v4"/>
            @break
        @case('people')
            <circle cx="9" cy="7" r="4"/><path d="M2 21v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2m0-18a4 4 0 0 1 0 8m2 3a5 5 0 0 1 4 5v2"/>
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/>
            @break
        @case('Instagram')
            <rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.1"/><circle cx="17.5" cy="6.5" r=".45"/>
            @break
        @case('YouTube')
            <rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3z" fill="currentColor" stroke="none"/>
            @break
        @case('TikTok')
            <path d="M14 3h3c0 2.5 1.7 4.7 4 5v3c-1.6 0-3-.5-4-1.3v5.8A6 6 0 1 1 10 9.6V13a2.8 2.8 0 1 0 4 2.5Z"/>
            @break
    @endswitch
</svg>
