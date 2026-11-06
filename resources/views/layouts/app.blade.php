<!DOCTYPE html>
<html lang="bg" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'obyavi')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <script>
        try {
            if (localStorage.getItem('obyavi-theme') === 'light') {
                document.documentElement.classList.remove('dark');
            }
        } catch (error) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(['flex min-h-screen flex-col', 'h-dvh overflow-hidden' => $__env->hasSection('bare')])>
    <header @class(['grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-x-3 px-5 py-4 text-sm', 'shrink-0' => $__env->hasSection('bare')])>
        <button type="button" data-theme-toggle role="switch" aria-checked="true" aria-label="Светла тема" class="relative h-6 w-12 rounded-full border border-line bg-panel justify-self-start">
            <span data-theme-knob class="pointer-events-none absolute left-0.5 h-5 w-5 rounded-full bg-paper transition-transform"></span>
            <svg data-theme-sun class="pointer-events-none absolute left-1.5 top-1/2 z-10 h-3 w-3 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="12" cy="12" r="4" />
                <path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M19.1 4.9l-1.4 1.4M6.3 17.7l-1.4 1.4" />
            </svg>
            <svg data-theme-moon class="pointer-events-none absolute right-1.5 top-1/2 z-10 h-3 w-3 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />
            </svg>
        </button>
        <nav class="hidden min-w-0 flex-wrap items-center justify-center gap-x-5 gap-y-2 text-muted md:flex">
            <a href="{{ route('home') }}" class="transition hover:text-paper">Начало</a>
            <a href="{{ route('cities.index') }}" class="transition hover:text-paper">Градове</a>
            <a href="{{ route('categories.index') }}" class="transition hover:text-paper">Категории</a>
            <a href="{{ route('ads.latest') }}" class="transition hover:text-paper">Нови обяви</a>
            <a href="{{ route('ads.create') }}" class="transition hover:text-paper">Публикувай</a>
            @guest
                <a href="{{ route('login') }}" class="transition hover:text-paper">Вход</a>
            @endguest
        </nav>
        <div class="flex items-center justify-end gap-1 justify-self-end text-muted">
            @auth
                <div class="relative mr-1" data-account-menu>
                    <button type="button" data-account-toggle class="inline-flex min-w-0 max-w-40 items-center gap-2 rounded-full py-1 pl-2 text-paper transition hover:text-paper" aria-expanded="false" aria-haspopup="menu">
                        <span class="hidden min-w-0 truncate sm:block sm:max-w-32">{{ auth()->user()->name }}</span>
                        @if(auth()->user()->logoUrl())
                            <img src="{{ auth()->user()->logoUrl() }}" alt="" class="h-7 w-7 shrink-0 rounded-full object-cover">
                        @else
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border border-line bg-card text-xs" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        @endif
                    </button>
                    <div data-account-panel hidden class="absolute right-0 z-30 mt-2 w-52 rounded-xl border border-line bg-card p-2 shadow-lg" role="menu">
                        @if(auth()->user()->slug)
                            <a href="{{ route('sellers.show', auth()->user()) }}" class="block rounded-lg px-3 py-2 text-left transition hover:text-paper" role="menuitem">Виж профила</a>
                        @endif
                        <a href="{{ route('profile.edit') }}" class="block rounded-lg px-3 py-2 text-left transition hover:text-paper" role="menuitem">Профил</a>
                        <a href="{{ route('profile.ads') }}" class="block rounded-lg px-3 py-2 text-left transition hover:text-paper" role="menuitem">Обяви</a>
                        <a href="{{ route('searches.index') }}" class="block rounded-lg px-3 py-2 text-left transition hover:text-paper" role="menuitem">Търсения</a>
                        <a href="{{ route('notifications.edit') }}" class="block rounded-lg px-3 py-2 text-left transition hover:text-paper" role="menuitem">Известия</a>
                        <a href="{{ route('api-keys.show') }}" class="block rounded-lg px-3 py-2 text-left transition hover:text-paper" role="menuitem">API</a>
                        <form method="post" action="{{ route('logout') }}" class="border-t border-line mt-1 pt-1">
                            @csrf
                            <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left transition hover:text-paper" role="menuitem">Изход</button>
                        </form>
                    </div>
                </div>
                <a href="{{ route('messages.index') }}" data-messages-link class="relative inline-flex h-10 w-10 items-center justify-center rounded-full transition hover:text-paper" aria-label="Съобщения">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                        <path d="M6 17.5 3.5 20V6.5A2 2 0 0 1 5.5 4.5h13a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H6Z" stroke-linejoin="round" />
                    </svg>
                    <span data-unread-count @if($unreadMessages < 1) hidden @endif class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-paper px-1 text-[10px] font-medium leading-none text-ink">{{ $unreadMessages > 99 ? '99+' : $unreadMessages }}</span>
                </a>
            @endauth
            <button type="button" data-open-drawer="compare" class="relative inline-flex h-10 w-10 items-center justify-center rounded-full transition hover:text-paper" aria-label="Сравнение" aria-expanded="false" aria-controls="drawer-compare-title">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M10 12H3" />
                    <path d="m6.5 8-4 4 4 4" />
                    <path d="M14 12h7" />
                    <path d="m17.5 8 4 4-4 4" />
                </svg>
                <span data-bag-count="compare" @if(count($compareIds) === 0) hidden @endif class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-paper px-1 text-[10px] font-medium leading-none text-ink">{{ count($compareIds) }}</span>
            </button>
            <button type="button" data-open-drawer="favorites" class="relative inline-flex h-10 w-10 items-center justify-center rounded-full transition hover:text-paper" aria-label="Любими" aria-expanded="false" aria-controls="drawer-favorites-title">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path d="M12 20s-7-4.4-7-9a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 4.6-7 9-7 9Z" />
                </svg>
                <span data-bag-count="favorites" @if(count($favoriteIds) === 0) hidden @endif class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-paper px-1 text-[10px] font-medium leading-none text-ink">{{ count($favoriteIds) }}</span>
            </button>
        </div>
    </header>

    <main @class(['flex-1', 'flex min-h-0 flex-col' => $__env->hasSection('bare'), 'pb-24 md:pb-0' => ! $__env->hasSection('bare')])>
        @yield('content')
    </main>

    @unless($__env->hasSection('bare'))
        <x-footer />
        <x-bottom-nav />
    @endunless

    <x-bag-drawer name="compare" title="Сравнение" side="left" />
    <x-bag-drawer name="favorites" title="Любими" side="right" />

    <dialog data-cookie-dialog class="w-[min(100%,28rem)] rounded-2xl border border-line bg-card p-6 text-paper backdrop:bg-black/70">
        <h2 class="text-lg font-medium">Бисквитки</h2>
        <p class="mt-2 text-sm leading-relaxed text-muted">Сесийната бисквитка държи входа. Друга аналитика няма.</p>
        <div class="mt-5 flex flex-wrap gap-3">
            <button type="button" data-cookie-choice="all" class="rounded-full bg-paper px-4 py-2 text-sm font-medium text-ink">Приемам</button>
            <button type="button" data-cookie-choice="essential" class="rounded-full border border-line px-4 py-2 text-sm text-muted">Само нужните</button>
        </div>
    </dialog>
</body>
</html>
