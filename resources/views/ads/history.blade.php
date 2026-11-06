@extends('layouts.app')

@section('title', 'Твоите последни посещения — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-6xl px-4 py-8">
        <h1 class="text-3xl font-medium tracking-tight">Твоите последни посещения</h1>

        @if($ads->isEmpty())
            <p class="mt-6 text-sm text-muted">Няма разгледани обяви.</p>
        @else
            <ul class="mt-6 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-card">
                @foreach($ads as $ad)
                    <li>
                        <a href="{{ route('ads.show', $ad) }}" data-history-ad="{{ $ad->id }}" class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                            <span class="min-w-0 break-words font-medium">{{ $ad->title }}</span>
                            <span class="shrink-0 text-muted">{{ $ad->city->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
