@extends('layouts.app')

@section('content')
    <div class="mx-auto flex w-full max-w-3xl flex-col items-center px-4 pt-10 sm:pt-16">
        <h1 class="text-5xl font-medium tracking-tight sm:text-6xl">obyavi</h1>

        <div class="mt-8 w-full">
            <x-search-bar :cities="$cities" />
        </div>
    </div>

    <nav class="mx-auto mt-12 w-full max-w-6xl px-4" aria-label="Категории">
        <ul class="grid grid-cols-1 items-stretch gap-6 md:grid-cols-3">
            @foreach($categories as $category)
                <li class="flex min-w-0">
                    <x-category-tile :category="$category" class="h-full w-full" />
                </li>
            @endforeach
        </ul>
    </nav>

    <section class="mx-auto mt-16 w-full max-w-6xl px-4 pb-16">
        <h2 class="text-sm tracking-wide text-muted">Нови обяви</h2>
        <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach($ads as $ad)
                <x-ad-card :ad="$ad" />
            @endforeach
        </div>
    </section>
@endsection
