@props(['name'])

<svg {{ $attributes }} width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('overview')
            <rect x="3" y="3" width="7" height="8" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/>
            <rect x="3" y="15" width="7" height="6" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/>
            @break
        @case('inbox')
            <path d="M4 5h16l2 10v4H2v-4L4 5Zm-2 9h6l2 3h4l2-3h6"/>
            @break
        @case('ktm')
            <rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="8" cy="11" r="2"/><path d="M5 16c1-3 5-3 6 0m3-6h5m-5 4h4"/>
            @break
        @case('reports')
            <path d="M5 21V4c5-4 9 4 15 0v10c-6 4-10-4-15 0"/>
            @break
        @case('orders')
            <rect x="4" y="5" width="16" height="16" rx="2"/><path d="M9 5V3h6v2M8 10h8m-8 5h6"/>
            @break
        @case('moderation')
            <path d="m12 2 8 3v6c0 5-4 8-8 11-4-3-8-6-8-11V5l8-3Z"/><path d="m8 12 3 3 5-6"/>
            @break
        @case('categories')
            <path d="M3 4h8l10 10-8 8L3 12V4Z"/><circle cx="7.5" cy="8" r=".8"/>
            @break
        @case('audit')
            <path d="M5 3h14v18l-3-2-4 2-4-2-3 2V3Zm4 5h6m-6 4h6"/>
            @break
        @case('menu')
            <path d="M3 6h18M3 12h18M3 18h18"/>
            @break
        @case('close')
            <path d="m6 6 12 12M6 18 18 6"/>
            @break
        @case('arrow')
            <path d="M5 12h14m-6-6 6 6-6 6"/>
            @break
        @case('chevron')
            <path d="m9 6 6 6-6 6"/>
            @break
    @endswitch
</svg>
