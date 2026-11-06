@extends('layouts.app')

@section('content')
    <div class="mx-auto flex w-full max-w-3xl flex-col items-center px-4 pt-6 md:pt-16">
        <h1 class="text-4xl font-medium tracking-tight md:text-6xl">obyavi</h1>

        <div class="mt-5 w-full md:mt-8">
            <x-search-bar :cities="$cities" />
        </div>
    </div>

    <section data-mobile-home class="mx-auto w-full max-w-6xl px-4 pt-4 md:hidden">
        <div class="grid grid-cols-1 gap-6">
            <div data-mobile-cities class="flex flex-col rounded-xl border border-line bg-card p-5">
                <a href="{{ route('cities.index') }}" class="flex items-center gap-2 text-paper">
                    <x-icon name="pin" class="h-5 w-5 shrink-0" />
                    <span class="min-w-0 truncate text-sm font-medium">Градове</span>
                </a>
                <ul class="mt-4 flex flex-wrap gap-x-3 gap-y-1.5">
                    @foreach($cities->take(4) as $city)
                        <li class="max-w-full">
                            <a href="{{ route('cities.show', $city) }}" class="block break-words text-sm text-muted transition hover:text-paper">{{ $city->name }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div data-mobile-categories class="flex flex-col rounded-xl border border-line bg-card p-5">
                <a href="{{ route('categories.index') }}" class="flex items-center gap-2 text-paper">
                    <x-icon name="grid" class="h-5 w-5 shrink-0" />
                    <span class="min-w-0 truncate text-sm font-medium">Категории</span>
                </a>
                <ul class="mt-4 flex flex-wrap gap-x-3 gap-y-1.5">
                    @foreach($categories->take(4) as $category)
                        <li class="max-w-full">
                            <a href="{{ route('cities.index', ['category' => $category->slug]) }}" class="block break-words text-sm text-muted transition hover:text-paper">{{ $category->name }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div data-mobile-latest class="flex flex-col rounded-xl border border-line bg-card p-5">
                <a href="{{ route('ads.latest') }}" class="flex items-center gap-2 text-paper">
                    <x-icon name="clock" class="h-5 w-5 shrink-0" />
                    <span class="min-w-0 truncate text-sm font-medium">Нови обяви</span>
                </a>
                <ul class="mt-4 flex flex-col gap-y-1.5">
                    @foreach($latestAds as $ad)
                        <li class="max-w-full">
                            <a href="{{ route('ads.show', $ad) }}" data-latest-title class="block break-words text-sm text-muted transition hover:text-paper">{{ $ad->title }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
            <div data-mobile-visits class="flex flex-col rounded-xl border border-line bg-card p-5">
                <a href="{{ route('visits.index') }}" class="flex items-center gap-2 text-paper">
                    <x-icon name="clock" class="h-5 w-5 shrink-0" />
                    <span class="min-w-0 text-sm font-medium">Твоите последни посещения</span>
                </a>
                @if($viewedAds->isNotEmpty())
                    <ul class="mt-4 flex flex-col gap-y-1.5">
                        @foreach($viewedAds as $ad)
                            <li class="max-w-full">
                                <a href="{{ route('ads.show', $ad) }}" data-viewed-ad="{{ $ad->id }}" class="block break-words text-sm text-muted transition hover:text-paper">{{ $ad->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>

    <nav class="mx-auto mt-12 hidden w-full max-w-6xl px-4 md:block" aria-label="Категории">
        <ul class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-3">
            @foreach($categories->take(5) as $category)
                <li class="flex min-w-0">
                    <x-category-tile :category="$category" class="h-full w-full" />
                </li>
            @endforeach
            <li class="flex min-w-0">
                <div class="flex h-full w-full flex-col rounded-xl border border-line bg-card p-5">
                    <a href="{{ route('categories.index') }}" class="flex items-center gap-2 text-paper">
                        <x-icon name="grid" class="h-5 w-5 shrink-0" />
                        <span class="min-w-0 text-sm font-medium">Виж всички категории</span>
                    </a>
                    @if($categories->count() > 5)
                        <ul class="mt-4 flex flex-wrap gap-x-3 gap-y-1.5">
                            @foreach($categories->slice(5) as $category)
                                <li class="max-w-full">
                                    <a href="{{ route('categories.show', $category) }}" class="block break-words text-sm text-muted transition hover:text-paper">{{ $category->name }}</a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </li>
        </ul>
    </nav>

    <div class="mx-auto mt-16 hidden w-full max-w-6xl px-4 pb-16 md:block">
        @include('cities.map', ['cityLink' => fn (string $slug) => route('cities.show', $slug), 'mapCounts' => $mapCounts])
    </div>
@endsection
