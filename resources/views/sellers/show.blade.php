@extends('layouts.app')

@section('title', $seller->name.' — obyavi')

@php
    $count = (int) $seller->published_ads_count;
    $countLabel = $count === 1 ? 'обява' : 'обяви';
    $resultCount = $ads->total();
    $resultLabel = $resultCount === 1 ? 'резултат' : 'резултата';
    $initial = mb_strtoupper(mb_substr($seller->name, 0, 1));
    $phone = $seller->phoneDisplay();
    $tel = $seller->phoneTel();
    $location = $seller->locationLabel();
@endphp

@section('content')
    <div class="mx-auto w-full max-w-6xl px-4 py-6" data-seller-profile>
        @if(session('status'))
            <p data-flash class="mb-4 rounded-xl border border-line bg-card px-4 py-3 text-sm">{{ session('status') }}</p>
        @endif

        <section class="rounded-2xl border border-line bg-card">
            <div class="overflow-hidden rounded-t-2xl bg-panel">
                @if($seller->coverUrl())
                    <img src="{{ $seller->coverUrl() }}" alt="" class="aspect-[3/1] min-h-28 w-full object-cover">
                @else
                    <div class="aspect-[3/1] min-h-28 bg-gradient-to-br from-panel to-panel-2"></div>
                @endif
            </div>

            <div class="px-4 pb-6 sm:px-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="flex min-w-0 items-end gap-4">
                        <div class="-mt-10 flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-line bg-card text-2xl sm:h-24 sm:w-24">
                            @if($seller->logoUrl())
                                <img src="{{ $seller->logoUrl() }}" alt="" class="h-full w-full object-cover">
                            @else
                                {{ $initial }}
                            @endif
                        </div>
                        <div class="min-w-0 pb-1">
                            <h1 class="truncate text-2xl font-medium tracking-tight">{{ $seller->name }}</h1>
                            <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted">
                                @if($seller->is_verified)
                                    <span data-verified class="inline-flex items-center gap-1 text-paper">
                                        <x-icon name="badge" class="h-3.5 w-3.5" />
                                        Проверен продавач
                                    </span>
                                @endif
                                <span>В obyavi от {{ $seller->memberSinceYear() }}</span>
                                <span>· {{ $count }} {{ $countLabel }}</span>
                            </p>
                        </div>
                    </div>
                    @if($tel)
                        <a href="tel:{{ $tel }}" data-phone class="inline-flex items-center justify-center gap-2 rounded-lg bg-paper px-4 py-2.5 text-sm font-medium text-ink sm:shrink-0">
                            <x-icon name="phone" class="h-4 w-4" />
                            Обади се · {{ $phone }}
                        </a>
                    @endif
                </div>

                @if($location || $seller->email || $seller->websiteLabel())
                    <dl class="mt-6 grid gap-4 border-t border-line pt-6 text-sm sm:grid-cols-3">
                        @if($location)
                            <div>
                                <dt class="text-muted">Локация</dt>
                                <dd class="mt-1 font-medium">{{ $location }}</dd>
                            </div>
                        @endif
                        @if($seller->email)
                            <div>
                                <dt class="text-muted">Имейл</dt>
                                <dd class="mt-1 font-medium"><a href="mailto:{{ $seller->email }}" class="transition hover:text-muted">{{ $seller->email }}</a></dd>
                            </div>
                        @endif
                        @if($seller->websiteLabel())
                            <div>
                                <dt class="text-muted">Уебсайт</dt>
                                <dd class="mt-1 font-medium"><a href="{{ $seller->website }}" target="_blank" rel="noopener noreferrer" class="transition hover:text-muted">{{ $seller->websiteLabel() }}</a></dd>
                            </div>
                        @endif
                    </dl>
                @endif

                @if(filled($seller->about))
                    <div class="mt-6" data-seller-about>
                        <h2 class="text-sm font-medium">За нас</h2>
                        <p class="mt-2 whitespace-pre-line leading-relaxed text-muted">{{ $seller->about }}</p>
                    </div>
                @endif
            </div>
        </section>

        <form method="get" class="mt-8 flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-card p-4">
            <div class="min-w-48 flex-1">
                <label for="category" class="mb-1.5 block text-sm text-muted">Категория</label>
                <select id="category" name="category" class="field">
                    <option value="">Всички</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected($categoryId === $category->id)>
                            {{ $category->parent ? $category->parent->name.' · '.$category->name : $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="w-36">
                <label for="ad" class="mb-1.5 block text-sm text-muted">Обява №</label>
                <input id="ad" name="ad" value="{{ $adNumber ?: '' }}" inputmode="numeric" class="field" placeholder="12">
            </div>
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="view" value="{{ $viewMode }}">
            <button type="submit" class="h-11 rounded-xl bg-paper px-4 text-sm font-medium text-ink">Търси</button>
        </form>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted">{{ $resultCount }} {{ $resultLabel }}</p>
            <div class="flex flex-wrap items-center gap-2">
                <div class="flex rounded-lg border border-line text-xs">
                    <a href="{{ request()->fullUrlWithQuery(['view' => 'list', 'page' => null]) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-2 {{ $viewMode === 'list' ? 'bg-paper text-ink' : 'text-muted' }}">
                        <x-icon name="list" class="h-4 w-4" /> Списък
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['view' => 'grid', 'page' => null]) }}" class="inline-flex items-center gap-1 rounded-lg px-3 py-2 {{ $viewMode === 'grid' ? 'bg-paper text-ink' : 'text-muted' }}">
                        <x-icon name="grid" class="h-4 w-4" /> Карти
                    </a>
                </div>
                <form method="get">
                    @foreach(request()->except('sort', 'page') as $key => $value)
                        @if(is_array($value))
                            @foreach($value as $item)
                                <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                            @endforeach
                        @elseif($value !== null && $value !== '')
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label for="sort" class="sr-only">Подредба</label>
                    <select id="sort" name="sort" class="field h-9 w-auto" onchange="this.form.submit()">
                        <option value="newest" @selected($sort === 'newest')>Най-нови</option>
                        <option value="price_asc" @selected($sort === 'price_asc')>Цена ↑</option>
                        <option value="price_desc" @selected($sort === 'price_desc')>Цена ↓</option>
                        <option value="year_desc" @selected($sort === 'year_desc')>Година ↓</option>
                        <option value="mileage_asc" @selected($sort === 'mileage_asc')>Пробег ↑</option>
                    </select>
                </form>
            </div>
        </div>

        @if($ads->isEmpty())
            <p class="mt-6 rounded-2xl border border-line bg-card px-4 py-10 text-center text-sm text-muted">Няма обяви по тези филтри.</p>
        @elseif($viewMode === 'grid')
            <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4" data-seller-grid>
                @foreach($ads as $ad)
                    <x-ad-card :ad="$ad" />
                @endforeach
            </div>
        @else
            <div class="mt-6 flex flex-col gap-3" data-seller-list>
                @foreach($ads as $ad)
                    <x-ad-row :ad="$ad" />
                @endforeach
            </div>
        @endif

        <div class="mt-8">{{ $ads->links() }}</div>
    </div>
@endsection
