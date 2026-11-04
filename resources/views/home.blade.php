@extends('layouts.app')

@section('content')
    <div class="mx-auto flex w-full max-w-3xl flex-col items-center px-4 pt-10 sm:pt-16">
        <h1 class="text-5xl font-medium tracking-tight sm:text-6xl">obyavi</h1>

        <div class="mt-8 w-full">
            <x-search-bar :cities="$cities" />
        </div>
    </div>

    <nav class="mx-auto mt-12 w-full max-w-6xl px-4 pb-16 md:pb-0" aria-label="Категории">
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
        @include('cities.map', ['cityLink' => fn (string $slug) => route('cities.show', $slug)])
    </div>
@endsection
