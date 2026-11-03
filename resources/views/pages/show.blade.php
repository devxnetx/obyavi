@extends('layouts.app')

@section('title', $title.' — obyavi')

@section('content')
    <article class="mx-auto w-full max-w-2xl px-4 py-10">
        <h1 class="text-3xl font-medium tracking-tight">{{ $title }}</h1>
        <div class="mt-6 space-y-4 text-sm leading-relaxed text-paper">
            @foreach($paragraphs as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
    </article>
@endsection
