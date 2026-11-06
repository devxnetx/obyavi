@props(['name'])

<svg class="{{ $attributes->get('class') ?: 'h-6 w-6' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('home')
            <path d="M4 10.5 12 4l8 6.5" />
            <path d="M6 10v9h12v-9" />
            @break
        @case('device')
            <rect x="8" y="3" width="8" height="18" rx="2" />
            <path d="M11 18h2" />
            @break
        @case('sofa')
            <path d="M5 12V8a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v4" />
            <path d="M3 12h18v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-5Z" />
            <path d="M7 19v2M17 19v2" />
            @break
        @case('shirt')
            <path d="M8 6 4 8l2 3 2-1v8h8V10l2 1 2-3-4-2" />
            <path d="M9 6a3 3 0 0 0 6 0" />
            @break
        @case('baby')
            <circle cx="12" cy="8" r="3" />
            <path d="M6 20c1.2-3 3.2-4.5 6-4.5S16.8 17 18 20" />
            @break
        @case('sport')
            <circle cx="12" cy="12" r="8" />
            <path d="M12 4c2 2.5 2 13 0 16M4 12h16" />
            @break
        @case('paw')
            <circle cx="7" cy="9" r="1.4" />
            <circle cx="11" cy="6.5" r="1.4" />
            <circle cx="15" cy="7.2" r="1.4" />
            <circle cx="17.5" cy="11" r="1.3" />
            <path d="M8 14c1-2 2.2-3 4-3s3 1 4 3c1 2.2.2 4.5-1.5 5.2-1.2.5-2.2 0-2.5-.8-.3.8-1.3 1.3-2.5.8C7.8 18.5 7 16.2 8 14Z" />
            @break
        @case('briefcase')
            <rect x="3" y="7" width="18" height="12" rx="2" />
            <path d="M8 7V5h8v2M3 12h18" />
            @break
        @case('wrench')
            <path d="M14.5 6.5a4 4 0 0 0-5.6 5.6L4 17l3 3 4.9-4.9a4 4 0 0 0 5.6-5.6L15 12l-3-3 2.5-2.5Z" />
            @break
        @case('pin')
            <path d="M12 21s6-5.2 6-10a6 6 0 1 0-12 0c0 4.8 6 10 6 10Z" />
            <circle cx="12" cy="11" r="2" />
            @break
        @case('coin')
            <circle cx="12" cy="12" r="8" />
            <path d="M12 8v8M9.5 9.5c.6-.8 1.5-1.2 2.5-1.2 1.6 0 2.5.8 2.5 2s-.9 1.8-2.5 2-2.5.8-2.5 2 1 2 2.5 2c1 0 1.9-.4 2.5-1.2" />
            @break
        @case('badge')
            <circle cx="12" cy="12" r="8" />
            <path d="m8.5 12.2 2.2 2.2 4.8-5" />
            @break
        @case('tag')
            <path d="M4 12.5 12 4h7v7l-8.5 8.5L4 12.5Z" />
            <circle cx="16" cy="8" r="1" />
            @break
        @case('layers')
            <path d="m12 4 8 4-8 4-8-4 8-4Z" />
            <path d="m4 12 8 4 8-4M4 16l8 4 8-4" />
            @break
        @case('calendar')
            <rect x="4" y="5" width="16" height="15" rx="2" />
            <path d="M8 3v4M16 3v4M4 10h16" />
            @break
        @case('gauge')
            <path d="M5 16a8 8 0 1 1 14 0" />
            <path d="m12 15 4-4" />
            @break
        @case('fuel')
            <rect x="5" y="4" width="9" height="16" rx="1" />
            <path d="M14 8h2a2 2 0 0 1 2 2v6a2 2 0 0 0 2 2M8 8h3" />
            @break
        @case('cog')
            <circle cx="12" cy="12" r="3" />
            <path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1" />
            @break
        @case('bolt')
            <path d="M13 3 6 13h6l-1 8 7-10h-6l1-8Z" />
            @break
        @case('drive')
            <circle cx="7" cy="16" r="2" />
            <circle cx="17" cy="16" r="2" />
            <path d="M9 16h6M7 16V8h10v8" />
            @break
        @case('users')
            <circle cx="9" cy="9" r="2.5" />
            <circle cx="16" cy="10" r="2" />
            <path d="M4.5 18c.6-2.2 2.4-3.5 4.5-3.5s3.9 1.3 4.5 3.5M14 14.5c1.4 0 2.8.7 3.5 2" />
            @break
        @case('engine')
            <rect x="4" y="8" width="12" height="8" rx="1" />
            <path d="M16 11h3v4h-3M7 8V5h4v3M8 16v2M12 16v2" />
            @break
        @case('puzzle')
            <path d="M8 4h4v2a2 2 0 1 0 0 4v2H8v3a2 2 0 1 1-4 0V8h2a2 2 0 1 0 0-4H8Z" />
            @break
        @case('square')
            <rect x="5" y="5" width="14" height="14" rx="1" />
            @break
        @case('tree')
            <path d="M12 21v-6M8 15h8l-2-4h2L12 4 8 11h2l-2 4Z" />
            @break
        @case('stairs')
            <path d="M4 19h5v-4h5v-4h6V5" />
            @break
        @case('flame')
            <path d="M12 21c4 0 6-2.8 6-6.2 0-3.2-2-5-3.2-6.3.2 1.8-.4 3-1.6 3.5C12 8 13 4 10 3c0 3-2 4.5-3.2 6.5C5.5 12 5 14 5 15.5 5 18.4 7.6 21 12 21Z" />
            @break
        @case('door')
            <path d="M6 21V4h10v17" />
            <path d="M16 8h2v13M13 12h.5" />
            @break
        @case('bricks')
            <path d="M4 8h16M4 14h16M4 8v12h16V8M12 8v6M8 14v6M16 14v6" />
            @break
        @case('map')
            <path d="m9 5 6-2 5 2v14l-5-2-6 2-5-2V3l5 2Z" />
            <path d="M9 5v14M15 3v14" />
            @break
        @case('chip')
            <rect x="7" y="7" width="10" height="10" rx="1" />
            <path d="M9 3v4M12 3v4M15 3v4M9 17v4M12 17v4M15 17v4M3 9h4M3 12h4M3 15h4M17 9h4M17 12h4M17 15h4" />
            @break
        @case('memory')
            <rect x="6" y="4" width="12" height="16" rx="1" />
            <path d="M9 8h6M9 12h6M9 16h6" />
            @break
        @case('ruler')
            <path d="M4 16 16 4l4 4L8 20l-4-4Z" />
            <path d="m8 12 2 2M11 9l2 2M14 6l2 2" />
            @break
        @case('monitor')
            <rect x="3" y="5" width="18" height="12" rx="2" />
            <path d="M8 21h8M12 17v4" />
            @break
        @case('grid')
            <rect x="4" y="4" width="6" height="6" />
            <rect x="14" y="4" width="6" height="6" />
            <rect x="4" y="14" width="6" height="6" />
            <rect x="14" y="14" width="6" height="6" />
            @break
        @case('list')
            <path d="M9 6h11M9 12h11M9 18h11" />
            <path d="M4 6h.01M4 12h.01M4 18h.01" />
            @break
        @case('user')
            <circle cx="12" cy="8" r="3" />
            <path d="M6 19c1.2-3 3.2-4.5 6-4.5s4.8 1.5 6 4.5" />
            @break
        @case('phone')
            <path d="M7 3.5h3l1.5 4-2 1.5a12 12 0 0 0 5.5 5.5l1.5-2 4 1.5v3A2 2 0 0 1 19 19 16 16 0 0 1 5 5a2 2 0 0 1 2-1.5Z" />
            @break
        @case('clock')
            <circle cx="12" cy="12" r="8" />
            <path d="M12 8v5l3 2" />
            @break
        @case('card')
            <rect x="3" y="6" width="18" height="12" rx="2" />
            <path d="M7 11h6M7 15h4" />
            @break
        @case('print')
            <path d="M7 8V4h10v4" />
            <rect x="5" y="14" width="14" height="6" rx="1" />
            <path d="M5 16H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-1" />
            @break
        @case('share')
            <circle cx="6" cy="12" r="2" />
            <circle cx="16" cy="7" r="2" />
            <circle cx="16" cy="17" r="2" />
            <path d="m8 11 6-3M8 13l6 3" />
            @break
        @case('flag')
            <path d="M6 4v16" />
            <path d="M6 5h11l-2 3 2 3H6" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('search')
            <circle cx="11" cy="11" r="6" />
            <path d="m20 20-3.5-3.5" />
            @break
        @case('droplet')
            <path d="M12 3s6 6.2 6 10a6 6 0 0 1-12 0c0-3.8 6-10 6-10Z" />
            @break
        @case('wheel')
            <circle cx="12" cy="12" r="8" />
            <circle cx="12" cy="12" r="2" />
            <path d="M12 4v6M12 14v6M4 12h6M14 12h6" />
            @break
        @default
            <path d="M4 15h16" />
            <path d="M6 15v-2l3-5h6l3 5v2" />
            <circle cx="7.5" cy="16.5" r="1.5" />
            <circle cx="16.5" cy="16.5" r="1.5" />
    @endswitch
</svg>
