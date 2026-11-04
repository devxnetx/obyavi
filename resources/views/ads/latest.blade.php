@extends('layouts.app')

@section('title', 'Нови обяви — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-6xl px-4 py-8">
        <h1 class="text-3xl font-medium tracking-tight">Нови обяви</h1>

        @if($ads->isEmpty())
            <p class="mt-6 text-muted">Няма обяви.</p>
        @else
            <div class="mt-8 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach($ads as $ad)
                    <x-ad-card :ad="$ad" />
                @endforeach
            </div>
            <div class="mt-8">{{ $ads->links() }}</div>
        @endif
    </div>
@endsection
