@extends('layouts.app')

@section('title', 'Търсене — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-6xl px-4 pt-3 pb-8 md:py-8">
        <div class="mx-auto hidden max-w-3xl md:block">
            <x-search-bar :cities="$cities" :term="$term" :cityId="$cityId" />
        </div>

        <div class="md:hidden">
            <x-filter-modal break="768">
                <form id="listing-filters" method="get" data-filters class="flex min-h-0 flex-1 flex-col">
                    <input type="hidden" name="q" value="{{ $term }}">
                    <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-4 py-4">
                        <div>
                            <p class="mb-2 flex items-center gap-1.5 text-sm font-medium"><x-icon name="coin" class="h-4 w-4 text-muted" /> Цена, €</p>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="block text-xs text-muted">
                                    Цена от
                                    <input type="number" name="price_min" value="{{ $priceMin }}" min="0" inputmode="numeric" placeholder="от" class="field mt-1">
                                </label>
                                <label class="block text-xs text-muted">
                                    Цена до
                                    <input type="number" name="price_max" value="{{ $priceMax }}" min="0" inputmode="numeric" placeholder="до" class="field mt-1">
                                </label>
                            </div>
                        </div>
                        @foreach($filters as $filter)
                            <x-filter-picker :filter="$filter" />
                        @endforeach
                    </div>
                    <div class="shrink-0 border-t border-line px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                        <button type="submit" class="h-10 w-full rounded-full bg-paper text-sm font-medium text-ink transition hover:opacity-80">Покажи</button>
                    </div>
                </form>
            </x-filter-modal>
        </div>

        <div class="mt-3 flex items-start justify-between gap-3 md:mt-10">
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                <h1 class="text-sm tracking-wide text-muted">
                    {{ $ads->total() }} {{ $ads->total() === 1 ? 'обява' : 'обяви' }}
                </h1>
                @foreach($pills as $pill)
                    <a href="{{ $pill['url'] }}" data-filter-pill class="inline-flex items-center gap-1.5 rounded-full bg-paper py-1 pl-3 pr-2 text-sm text-ink">
                        {{ $pill['label'] }}
                        <span aria-hidden="true" class="text-base leading-none">×</span>
                        <span class="sr-only">Премахни</span>
                    </a>
                @endforeach
                @if($pills !== [])
                    <a href="{{ route('search', array_filter(['q' => $term !== '' ? $term : null, 'sort' => $sort !== 'newest' ? $sort : null])) }}" class="text-sm text-muted transition hover:text-paper">Изчисти</a>
                @endif
            </div>
            <label class="shrink-0 md:hidden">
                <span class="sr-only">Подредба</span>
                <select form="listing-filters" name="sort" data-sort class="h-9 rounded-full border border-line bg-panel px-3 text-sm outline-none">
                    <option value="newest" @selected($sort === 'newest')>Най-нови</option>
                    <option value="oldest" @selected($sort === 'oldest')>Най-стари</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Най-ниска цена</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Най-висока цена</option>
                </select>
            </label>
        </div>

        @if($ads->isEmpty())
            <p class="mt-6 text-muted">Няма обяви за това търсене.</p>
        @else
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                @foreach($ads as $ad)
                    <x-ad-card :ad="$ad" />
                @endforeach
            </div>
            <div class="mt-8">{{ $ads->links() }}</div>
        @endif
    </div>
@endsection
