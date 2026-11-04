@extends('layouts.app')

@section('title', $title.' — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-2xl px-4 py-10">
    <article class="rounded-2xl border border-line bg-card px-6 py-8">
        <h1 class="text-3xl font-medium tracking-tight">{{ $title }}</h1>
        <div class="mt-6 space-y-4 text-sm leading-relaxed text-paper">
            @foreach($paragraphs as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
    </article>
    </div>
@endsection
