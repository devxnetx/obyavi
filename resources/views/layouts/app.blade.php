<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'obyavi')</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <script>
        try {
            if (localStorage.getItem('obyavi-theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (error) {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <header class="flex items-center justify-between gap-4 px-5 py-4 text-sm">
        @if(request()->routeIs('home'))
            <span></span>
        @else
            <a href="{{ route('home') }}" class="text-xl font-medium tracking-tight">obyavi</a>
        @endif
        <nav class="flex items-center gap-5 text-muted">
            <button type="button" data-theme-toggle class="transition hover:text-paper">Тъмна</button>
            <a href="{{ route('ads.create') }}" class="transition hover:text-paper">Публикувай</a>
            @auth
                <span class="inline-flex items-center gap-2 text-paper">
                    @if(auth()->user()->avatar)
                        <img src="{{ auth()->user()->avatar }}" alt="" class="h-7 w-7 rounded-full object-cover">
                    @endif
                    {{ auth()->user()->name }}
                </span>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="transition hover:text-paper">Изход</button>
                </form>
            @else
                <a href="{{ route('register') }}" class="transition hover:text-paper">Регистрация</a>
                <a href="{{ route('login') }}" class="transition hover:text-paper">Вход</a>
            @endauth
        </nav>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <x-footer />

    <dialog data-cookie-dialog class="w-[min(100%,28rem)] rounded-2xl border border-line bg-panel p-6 text-paper backdrop:bg-black/70">
        <h2 class="text-lg font-medium">Бисквитки</h2>
        <p class="mt-2 text-sm leading-relaxed text-muted">Сесийната бисквитка държи входа. Друга аналитика няма.</p>
        <div class="mt-5 flex flex-wrap gap-3">
            <button type="button" data-cookie-choice="all" class="rounded-full bg-paper px-4 py-2 text-sm font-medium text-ink">Приемам</button>
            <button type="button" data-cookie-choice="essential" class="rounded-full border border-line px-4 py-2 text-sm text-muted">Само нужните</button>
        </div>
    </dialog>
</body>
</html>
