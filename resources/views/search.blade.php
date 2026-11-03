@extends('layouts.app')

@section('title', 'Търсене — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-6xl px-4 py-8">
        <div class="mx-auto max-w-3xl">
            <x-search-bar :cities="$cities" :term="$term" :cityId="$cityId" />
        </div>

        <h1 class="mt-10 text-sm tracking-wide text-muted">
            {{ $ads->total() }} {{ $ads->total() === 1 ? 'обява' : 'обяви' }}
        </h1>

        @if($ads->isEmpty())
            <p class="mt-6 text-muted">Няма обяви за това търсене.</p>
        @else
            <div class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach($ads as $ad)
                    <x-ad-card :ad="$ad" />
                @endforeach
            </div>
            <div class="mt-8">{{ $ads->links() }}</div>
        @endif
    </div>
@endsection
