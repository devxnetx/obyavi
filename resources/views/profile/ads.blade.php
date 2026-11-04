@extends('layouts.app')

@section('title', 'Обяви — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-2xl px-4 py-8">
        <div class="flex items-end justify-between gap-4">
            <h1 class="text-3xl font-medium tracking-tight">Моите обяви</h1>
            <a href="{{ route('ads.create') }}" class="shrink-0 rounded-full bg-paper px-4 py-2 text-sm font-medium text-ink">Публикувай</a>
        </div>

        @if(session('status'))
            <p class="mt-4 text-sm text-muted">{{ session('status') }}</p>
        @endif

        <div class="mt-6 space-y-3" data-my-ads>
            @forelse($ads as $ad)
                <article class="flex items-center gap-3 rounded-2xl border border-line bg-card p-3">
                    @if($ad->images->isNotEmpty())
                        <img src="{{ $ad->images->first()->url() }}" alt="" class="h-16 w-20 shrink-0 rounded-xl object-cover">
                    @endif
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('ads.show', $ad) }}" class="block truncate text-sm font-medium hover:underline">{{ $ad->title }}</a>
                        <p class="mt-1 text-sm text-muted">{{ $ad->priceLabel() }}</p>
                    </div>
                    @if($ad->isSold())
                        <span class="shrink-0 rounded-full border border-line px-3 py-1 text-xs">Продадена</span>
                    @else
                        <form method="post" action="{{ route('ads.sold', $ad) }}" onsubmit="return confirm('Да маркирам ли обявата като продадена? Разговорите по нея ще се затворят.')">
                            @csrf
                            <button type="submit" class="shrink-0 rounded-full border border-line px-3 py-1.5 text-xs transition hover:text-paper">Маркирай като продадена</button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="text-sm text-muted">Нямате обяви.</p>
            @endforelse
        </div>
    </div>
@endsection