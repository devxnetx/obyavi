@extends('layouts.app')

@section('title', 'Карта на сайта — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-3xl px-4 py-10">
    <div class="rounded-2xl border border-line bg-card px-6 py-8">
        <h1 class="text-3xl font-medium tracking-tight">Карта на сайта</h1>
        <ul class="mt-8 space-y-6">
            @foreach($categories as $category)
                <li>
                    <a href="{{ route('categories.show', $category) }}" class="font-medium transition hover:text-paper">{{ $category->name }}</a>
                    <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted">
                        @foreach($category->children as $child)
                            <li><a href="{{ route('categories.show', $child) }}" class="transition hover:text-paper">{{ $child->name }}</a></li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    </div>
    </div>
@endsection
