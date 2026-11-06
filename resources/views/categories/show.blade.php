@extends('layouts.app')

@section('title', $category->name.' — obyavi')

@php
    $subcategories = $category->children->isNotEmpty()
        ? $category->children
        : ($category->parent->children ?? collect());
    $locationQuery = array_filter(
        request()->only('cities'),
        fn ($value) => $value !== null && $value !== '' && $value !== [],
    );
    $withLocation = function ($item) use ($locationQuery) {
        return route('categories.show', array_merge(['category' => $item], $locationQuery));
    };
@endphp

@section('content')
    <div class="mx-auto w-full max-w-6xl px-4 pt-3 pb-8 md:py-8">
        @if($category->parent)
            <a href="{{ $withLocation($category->parent) }}" class="text-sm text-muted transition hover:text-paper">{{ $category->parent->name }}</a>
        @endif

        <h1 class="mt-1 text-2xl font-medium tracking-tight md:mt-2 md:text-3xl">{{ $category->name }}</h1>

        @if($subcategories->isNotEmpty())
            <nav class="mt-3 flex flex-wrap gap-2 md:mt-4" aria-label="Подкатегории">
                @foreach($subcategories as $child)
                    <a
                        href="{{ $withLocation($child) }}"
                        data-subcategory
                        data-count="{{ $child->ads_count ?? 0 }}"
                        @class([
                            'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm transition',
                            'border-paper bg-paper text-ink' => $child->is($category),
                            'border-line bg-card text-paper hover:border-paper' => ! $child->is($category),
                        ])
                    >
                        <span>{{ $child->name }}</span>
                        <span @class(['text-xs', 'text-ink/70' => $child->is($category), 'text-muted' => ! $child->is($category)])>{{ $child->ads_count ?? 0 }}</span>
                    </a>
                @endforeach
            </nav>
        @endif

        <div class="mt-3 flex flex-col gap-3 md:mt-8 md:gap-8 lg:flex-row lg:items-start">
            <aside class="w-full shrink-0 lg:sticky lg:top-4 lg:w-72">
                <x-filter-modal break="1024" inline>
                    <form id="listing-filters" method="get" data-filters class="flex min-h-0 flex-1 flex-col lg:block lg:rounded-2xl lg:border lg:border-line lg:bg-card lg:p-4">
                        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-4 py-4 lg:overflow-visible lg:p-0">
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
                                @if($filter['kind'] === 'number')
                                    <div>
                                        <p class="mb-2 flex items-center gap-1.5 text-sm font-medium"><x-icon :name="$filter['icon']" class="h-4 w-4 text-muted" /> {{ $filter['name'] }}@if($filter['unit']) , {{ $filter['unit'] }}@endif</p>
                                        <div class="grid grid-cols-2 gap-2">
                                            <input type="number" name="n[{{ $filter['key'] }}][min]" value="{{ $filter['min'] }}" placeholder="от" aria-label="{{ $filter['name'] }} от" class="field">
                                            <input type="number" name="n[{{ $filter['key'] }}][max]" value="{{ $filter['max'] }}" placeholder="до" aria-label="{{ $filter['name'] }} до" class="field">
                                        </div>
                                    </div>
                                @else
                                    <x-filter-picker :filter="$filter" />
                                @endif
                            @endforeach
                        </div>
                        <div class="shrink-0 border-t border-line px-4 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:border-0 lg:p-0 lg:pt-5">
                            <button type="submit" class="h-10 w-full rounded-full bg-paper text-sm font-medium text-ink transition hover:opacity-80">Покажи</button>
                        </div>
                    </form>
                </x-filter-modal>
            </aside>

            <div class="min-w-0 flex-1">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                        <p class="text-sm text-muted">{{ $ads->total() }} {{ $ads->total() === 1 ? 'обява' : 'обяви' }}</p>
                        @foreach($pills as $pill)
                            <a href="{{ $pill['url'] }}" data-filter-pill class="inline-flex items-center gap-1.5 rounded-full bg-paper py-1 pl-3 pr-2 text-sm text-ink">
                                {{ $pill['label'] }}
                                <span aria-hidden="true" class="text-base leading-none">×</span>
                                <span class="sr-only">Премахни</span>
                            </a>
                        @endforeach
                        @if($pills !== [])
                            <a href="{{ route('categories.show', $category).($sort !== 'newest' ? '?sort='.$sort : '') }}" class="text-sm text-muted transition hover:text-paper">Изчисти</a>
                        @endif
                    </div>
                    <label class="shrink-0">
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
                    <p class="text-muted">Няма обяви за тези филтри.</p>
                @else
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                        @foreach($ads as $ad)
                            <x-ad-card :ad="$ad" />
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $ads->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
