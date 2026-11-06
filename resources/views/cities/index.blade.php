@extends('layouts.app')

@section('title', ($category ? $category->name.' · ' : '').'Градове — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-6xl px-4 py-8">
        @if($category)
            <a href="{{ route('categories.index') }}" class="text-sm text-muted transition hover:text-paper">Всички категории</a>
            <h1 class="mt-2 text-3xl font-medium tracking-tight">{{ $category->name }}</h1>
            <p class="mt-2 text-sm text-muted">Изберете град, за да видите обявите.</p>
        @else
            <h1 class="text-3xl font-medium tracking-tight">Градове</h1>
            <p class="mt-2 text-sm text-muted">Изберете град. След това избирате категория.</p>
        @endif

        @if($category)
            <a href="{{ route('categories.show', $category) }}" data-all-cities class="mt-6 flex items-center justify-between rounded-2xl border border-line px-4 py-4 text-sm font-medium md:hidden">
                <span>Всички градове</span>
                <span class="text-muted">{{ $category->name }}</span>
            </a>
        @endif

        <div class="mt-6 hidden md:block">
            @include('cities.map', ['cityLink' => $cityLink, 'mapCounts' => $mapCounts])
        </div>

        <ul class="mt-6 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-card md:hidden">
            @foreach($cities as $city)
                <li>
                    <a href="{{ $cityLink($city->slug) }}" class="flex items-center justify-between px-4 py-3 text-sm">
                        <span class="font-medium">{{ $city->name }}</span>
                        <span class="text-muted">{{ (int) ($counts[$city->id] ?? 0) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endsection
