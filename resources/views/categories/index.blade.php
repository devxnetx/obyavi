@extends('layouts.app')

@section('title', 'Категории — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-6xl px-4 py-8">
        <h1 class="text-3xl font-medium tracking-tight">Категории</h1>
        <p class="mt-2 text-sm text-muted">Изберете категория. След това избирате град.</p>

        <ul class="mt-8 grid grid-cols-1 items-stretch gap-6 md:grid-cols-3">
            @foreach($categories as $category)
                <li class="flex min-w-0">
                    <x-category-tile :category="$category" to="location" child-limit="0" class="h-full w-full" />
                </li>
            @endforeach
        </ul>
    </div>
@endsection
