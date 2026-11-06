@php
    $links = [
        ['href' => route('home'), 'icon' => 'search', 'label' => 'Търсене', 'active' => request()->routeIs('home')],
        ['href' => route('ads.create'), 'icon' => 'plus', 'label' => 'Публикувай', 'active' => request()->routeIs('ads.create')],
        [
            'href' => auth()->check() ? route('profile.edit') : route('login'),
            'icon' => 'user',
            'label' => 'Профил',
            'active' => auth()->check() ? request()->routeIs('profile.*') : request()->routeIs('login', 'register'),
        ],
    ];
@endphp

<nav data-bottom-nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-page pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Меню">
    <ul class="grid grid-cols-3">
        @foreach($links as $link)
            <li>
                <a href="{{ $link['href'] }}" @class([
                    'flex flex-col items-center gap-1 px-2 py-2.5 text-center text-[11px] leading-tight',
                    'text-paper' => $link['active'],
                    'text-muted' => ! $link['active'],
                ]) @if($link['active']) aria-current="page" @endif>
                    <x-icon :name="$link['icon']" class="h-5 w-5" />
                    <span>{{ $link['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
