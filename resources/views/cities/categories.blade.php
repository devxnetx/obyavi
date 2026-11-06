@extends('layouts.app')

@section('title', 'Категория в '.$city->name.' — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-6xl px-4 py-8">
        <a href="{{ route('cities.index') }}" class="text-sm text-muted transition hover:text-paper">Всички градове</a>
        <h1 class="mt-2 text-3xl font-medium tracking-tight">{{ $city->name }}</h1>
        <p class="mt-2 text-sm text-muted">Изберете категория, за да видите обявите.</p>

        <a href="{{ route('search', ['city' => $city->id]) }}" data-all-categories class="mt-6 flex items-center justify-between rounded-2xl border border-line px-4 py-4 text-sm font-medium md:hidden">
            <span>Всички категории</span>
            <span class="text-muted">Всички обяви</span>
        </a>

        <ul class="mt-6 grid grid-cols-1 items-stretch gap-6 md:grid-cols-3">
            @foreach($categories as $category)
                <li class="flex min-w-0">
                    <x-category-tile :category="$category" :city="$city->id" child-limit="0" class="h-full w-full" />
                </li>
            @endforeach
        </ul>
    </div>
@endsection
