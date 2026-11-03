<footer class="mt-auto">
    <div class="mx-auto max-w-7xl px-4 py-12">
        <div class="flex flex-col items-center text-center">
            <a href="{{ route('home') }}" class="inline-block">
                <span class="text-lg font-medium tracking-tight">obyavi</span>
                <span class="mt-1 block text-xs text-muted">Обяви в България</span>
            </a>

            <p class="mt-4 max-w-xl text-sm leading-relaxed text-muted">
                Място за обяви в България. Всяка категория носи своите характеристики, за да може една обява за апартамент и една за телефон да не се мерят с едни и същи полета.
            </p>

            <nav class="mt-6 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm text-muted">
                <a href="{{ route('pages.about') }}" class="transition hover:text-paper">За нас</a>
                <a href="{{ route('pages.contact') }}" class="transition hover:text-paper">Контакти</a>
                <a href="{{ route('search') }}" class="transition hover:text-paper">Търсене</a>
                <a href="{{ route('pages.sitemap') }}" class="transition hover:text-paper">Карта на сайта</a>
                <a href="{{ route('ads.create') }}" class="transition hover:text-paper">Публикувай обява</a>
                @guest
                    <a href="{{ route('login') }}" class="transition hover:text-paper">Вход</a>
                @else
                    <form method="post" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="transition hover:text-paper">Изход</button>
                    </form>
                @endguest
            </nav>

            <nav class="mt-4 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm text-muted">
                <a href="{{ route('pages.privacy') }}" class="transition hover:text-paper">Поверителност</a>
                <a href="{{ route('pages.cookies') }}" class="transition hover:text-paper">Бисквитки</a>
                <button type="button" data-cookie-settings class="transition hover:text-paper">Настройки за бисквитки</button>
                <a href="{{ route('pages.terms') }}" class="transition hover:text-paper">Условия</a>
            </nav>

            @if($footerCategories->isNotEmpty())
                <nav class="mt-4 flex max-w-3xl flex-wrap justify-center gap-x-5 gap-y-2 text-sm text-muted">
                    @foreach($footerCategories as $category)
                        <a href="{{ route('categories.show', $category) }}" class="transition hover:text-paper">{{ $category->name }}</a>
                    @endforeach
                </nav>
            @endif

            <p class="mt-8 text-sm text-muted">&copy; {{ date('Y') }} obyavi. Всички права запазени.</p>
        </div>
    </div>
</footer>
