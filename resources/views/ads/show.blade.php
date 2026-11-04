@extends('layouts.app')

@section('title', $ad->title.' — obyavi')

@php
    $sellerCount = (int) $ad->user->published_ads_count;
    $initial = mb_strtoupper(mb_substr($ad->user->name, 0, 1));
    $phone = $ad->user->phoneDisplay();
    $tel = $ad->user->phoneTel();
    $shareUrl = route('ads.show', $ad);
    $shareText = $ad->title.' '.$shareUrl;
    $specs = collect([['label' => 'Локация', 'value' => $ad->city->name, 'icon' => 'pin']])
        ->concat($ad->pageFacts()->map(fn ($fact) => [
            'label' => $fact->attribute->name,
            'value' => $fact->display(),
            'icon' => \App\Models\Attribute::iconFor($fact->attribute->key),
        ]));
@endphp

@section('content')
    <article class="mx-auto w-full max-w-6xl px-4 py-8">
        @if(session('success'))
            <p data-flash class="mb-4 rounded-xl border border-line bg-card px-4 py-3 text-sm">{{ session('success') }}</p>
        @endif
        <p class="text-sm text-muted">
            <a href="{{ route('home') }}" class="transition hover:text-paper">Начало</a>
            @if($ad->category->parent)
                <span class="px-1">/</span>
                <a href="{{ route('categories.show', $ad->category->parent) }}" class="transition hover:text-paper">{{ $ad->category->parent->name }}</a>
            @endif
            <span class="px-1">/</span>
            <a href="{{ route('categories.show', $ad->category) }}" class="transition hover:text-paper">{{ $ad->category->name }}</a>
        </p>

        <div class="mt-6 grid items-start gap-8 lg:grid-cols-3">
            <div class="order-2 space-y-6 lg:order-1 lg:col-span-2">
                @if($ad->images->isNotEmpty())
                    <section data-gallery data-images='@json($ad->images->map(fn ($image) => $image->url())->values())' class="overflow-hidden rounded-xl border border-line bg-card">
                        <div class="relative" data-gallery-stage>
                            <button type="button" data-gallery-open class="block w-full cursor-zoom-in" aria-label="Отвори галерията">
                                <img data-gallery-main src="{{ $ad->images->first()->url() }}" alt="{{ $ad->title }}" class="aspect-[16/10] w-full object-cover">
                            </button>
                            @if($ad->images->count() > 1)
                                <div class="pointer-events-none absolute inset-0">
                                    <div class="flex h-full items-center justify-between px-3">
                                        <button type="button" data-gallery-prev class="pointer-events-auto flex h-10 w-10 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/70" aria-label="Предишна снимка">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m14 6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        </button>
                                        <button type="button" data-gallery-next class="pointer-events-auto flex h-10 w-10 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/70" aria-label="Следваща снимка">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m10 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        </button>
                                    </div>
                                    <span data-gallery-count class="absolute bottom-3 right-3 rounded-md bg-black/60 px-2.5 py-1 text-xs font-medium text-white">1 / {{ $ad->images->count() }}</span>
                                </div>
                            @endif
                        </div>
                        @if($ad->images->count() > 1)
                            <div class="flex gap-2 overflow-x-auto border-t border-line p-3">
                                @foreach($ad->images as $image)
                                    <button type="button" data-gallery-thumb data-index="{{ $loop->index }}" class="h-16 w-24 shrink-0 overflow-hidden rounded-lg border {{ $loop->first ? 'border-paper' : 'border-line' }}" aria-label="Снимка {{ $loop->iteration }}">
                                        <img src="{{ $image->url() }}" alt="" class="h-full w-full object-cover">
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <div data-lightbox hidden class="fixed inset-0 z-[100] flex flex-col bg-black/95">
                            <div class="flex items-center justify-between px-4 py-3 text-white">
                                <span data-lightbox-count class="text-sm">1 / {{ $ad->images->count() }}</span>
                                <button type="button" data-lightbox-close class="flex h-10 w-10 items-center justify-center rounded-full hover:bg-white/10" aria-label="Затвори">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                                </button>
                            </div>
                            <div data-lightbox-stage class="relative flex flex-1 items-center justify-center px-4 pb-4">
                                <img data-lightbox-image src="{{ $ad->images->first()->url() }}" alt="" class="max-h-[75vh] max-w-full object-contain">
                                @if($ad->images->count() > 1)
                                    <div class="pointer-events-none absolute inset-0 flex items-center justify-between px-4">
                                        <button type="button" data-lightbox-prev class="pointer-events-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Предишна снимка">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m14 6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        </button>
                                        <button type="button" data-lightbox-next class="pointer-events-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Следваща снимка">
                                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m10 6 6 6-6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                        </button>
                                    </div>
                                @endif
                            </div>
                            @if($ad->images->count() > 1)
                                <div class="flex shrink-0 gap-2 overflow-x-auto px-4 pb-4">
                                    @foreach($ad->images as $image)
                                        <button type="button" data-lightbox-thumb data-index="{{ $loop->index }}" class="shrink-0 overflow-hidden rounded {{ $loop->first ? 'ring-2 ring-white' : 'opacity-50' }}" aria-label="Снимка {{ $loop->iteration }}">
                                            <img src="{{ $image->url() }}" alt="" class="h-14 w-20 object-cover sm:h-16 sm:w-24">
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>
                @endif

                @if($specs->isNotEmpty())
                    <section data-specs>
                        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            @foreach($specs as $fact)
                                <div class="rounded-2xl border border-line bg-card px-4 py-3" data-spec-icon="{{ $fact['icon'] }}">
                                    <dt class="flex items-center gap-1.5 text-xs text-muted">
                                        <x-icon :name="$fact['icon']" class="h-3.5 w-3.5 shrink-0" />
                                        <span>{{ $fact['label'] }}</span>
                                    </dt>
                                    <dd class="mt-1 text-sm font-medium">{{ $fact['value'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endif

                @if(filled($ad->description))
                    <section data-description class="rounded-xl border border-line bg-card p-6">
                        <h2 class="text-lg font-medium">Описание</h2>
                        <div class="ad-copy mt-4 leading-relaxed">{{ $ad->descriptionHtml() }}</div>
                    </section>
                @endif
            </div>

            <div class="order-1 space-y-4 lg:sticky lg:top-4 lg:order-2 lg:self-start">
                <section data-ad-summary class="rounded-xl border border-line bg-card p-6">
                    <h1 class="text-xl font-medium leading-tight">{{ $ad->title }}</h1>
                    <p class="mt-2 text-sm text-muted">{{ $ad->city->name }}</p>
                    <p class="mt-4 text-3xl font-medium tracking-tight">{{ $ad->priceLabel() }}</p>
                    @if($ad->isSold())
                        <p class="mt-3 inline-flex rounded-full border border-line px-3 py-1 text-xs">Продадена</p>
                    @endif

                    <div class="mt-5 flex flex-wrap gap-2">
                        <x-favorite-button :ad="$ad" labeled />
                        <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-lg border border-line bg-card px-3 py-2 text-xs text-muted transition hover:text-paper"><x-icon name="print" class="h-4 w-4" /> Печат</button>
                        <div class="relative" data-share>
                            <button type="button" data-share-toggle class="inline-flex items-center gap-2 rounded-lg border border-line bg-card px-3 py-2 text-xs text-muted transition hover:text-paper"><x-icon name="share" class="h-4 w-4" /> Сподели</button>
                            <div data-share-menu hidden class="absolute right-0 z-20 mt-2 w-48 rounded-xl border border-line bg-card p-2 shadow-lg">
                                <button type="button" data-copy="{{ $shareUrl }}" class="flex w-full rounded-lg px-3 py-2 text-left text-xs hover:text-paper">Копирай връзката</button>
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener" class="flex rounded-lg px-3 py-2 text-xs hover:text-paper">Facebook</a>
                                <a href="https://wa.me/?text={{ urlencode($shareText) }}" target="_blank" rel="noopener" class="flex rounded-lg px-3 py-2 text-xs hover:text-paper">WhatsApp</a>
                                <a href="viber://forward?text={{ urlencode($shareText) }}" class="flex rounded-lg px-3 py-2 text-xs hover:text-paper">Viber</a>
                            </div>
                        </div>
                        <div class="relative" data-report>
                            <button type="button" data-report-toggle class="inline-flex items-center gap-2 rounded-lg border border-line bg-card px-3 py-2 text-xs text-muted transition hover:text-paper"><x-icon name="flag" class="h-4 w-4" /> Докладвай проблем</button>
                            <div data-report-menu @unless($errors->has('reason') || $errors->has('details')) hidden @endunless class="absolute right-0 z-20 mt-2 w-72 max-w-[calc(100vw-2rem)] rounded-xl border border-line bg-card p-4 shadow-lg">
                                <form method="post" action="{{ route('ads.report', $ad) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label for="report-reason" class="mb-1.5 block text-xs text-muted">Причина</label>
                                        <select id="report-reason" name="reason" class="field" required>
                                            @foreach(['scam' => 'Подозрение за измама', 'wrong_info' => 'Грешна информация', 'duplicate' => 'Дублирана обява', 'other' => 'Друго'] as $value => $label)
                                                <option value="{{ $value }}" @selected(old('reason', 'scam') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        @error('reason') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="report-details" class="mb-1.5 block text-xs text-muted">Детайли (по избор)</label>
                                        <textarea id="report-details" name="details" rows="3" class="field h-auto py-2" maxlength="2000" placeholder="Опишете проблема...">{{ old('details') }}</textarea>
                                        @error('details') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                    <button type="submit" class="w-full rounded-lg border border-line px-3 py-2 text-xs">Изпрати сигнал</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <dl class="mt-6 space-y-2 border-t border-line pt-6 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Обява №</dt>
                            <dd class="font-medium">#{{ $ad->id }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Преглеждания</dt>
                            <dd class="font-medium" data-views="{{ $ad->views_count }}">{{ number_format($ad->views_count, 0, ',', ' ') }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Публикувана</dt>
                            <dd class="font-medium">{{ $ad->published_at->format('d.m.Y') }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-muted">Обновена</dt>
                            <dd class="font-medium">{{ $ad->updated_at->format('d.m.Y H:i') }}</dd>
                        </div>
                    </dl>
                </section>

                <section data-seller-card class="rounded-xl border border-line bg-card p-6">
                    <div class="flex items-center gap-3">
                        @if($ad->user->logoUrl())
                            <img src="{{ $ad->user->logoUrl() }}" alt="" class="h-14 w-14 rounded-full object-cover">
                        @else
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border border-line bg-card text-lg" aria-hidden="true">{{ $initial }}</span>
                        @endif
                        <div class="min-w-0">
                            @if($ad->user->slug)
                                <a href="{{ route('sellers.show', $ad->user) }}" data-seller-link class="block truncate font-medium hover:underline">{{ $ad->user->name }}</a>
                            @else
                                <p class="truncate font-medium">{{ $ad->user->name }}</p>
                            @endif
                            @if($ad->user->is_verified)
                                <p class="mt-1 text-sm">Проверен продавач</p>
                            @endif
                            <p class="mt-1 text-sm text-muted">В obyavi от {{ $ad->user->created_at->locale('bg')->isoFormat('MMMM YYYY') }}</p>
                            <p class="text-sm text-muted">{{ $sellerCount }} {{ $sellerCount === 1 ? 'обява' : 'обяви' }}</p>
                        </div>
                    </div>
                </section>
                @if($tel)
                    <a href="tel:{{ $tel }}" data-phone class="flex w-full items-center justify-center gap-2 rounded-lg bg-paper px-4 py-2.5 text-sm font-medium text-ink">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path d="M7 3.5h3l1.5 4-2 1.5a12 12 0 0 0 5.5 5.5l1.5-2 4 1.5v3A2 2 0 0 1 19 19 16 16 0 0 1 5 5a2 2 0 0 1 2-1.5Z" stroke-linejoin="round" />
                        </svg>
                        Обади се · {{ $phone }}
                    </a>
                @endif

                @include('ads.message')

                @if($ad->price !== null)
                    @php
                        $leaseBanks = collect(config('leasing.banks'))->map(fn ($bank) => [
                            'slug' => $bank['slug'],
                            'name' => $bank['name'],
                            'annual_rate' => $bank['annual_rate'],
                            'min_down_payment' => $bank['min_down_payment'],
                            'max_months' => $bank['max_months'],
                        ])->values();
                        $leaseConfig = [
                            'default_down_payment_percent' => config('leasing.default_down_payment_percent'),
                            'max_months' => config('leasing.max_months'),
                            'min_months' => config('leasing.min_months'),
                            'eur_to_bgn' => config('leasing.eur_to_bgn'),
                        ];
                    @endphp
                    <button type="button" data-lease-open class="w-full rounded-xl border border-line bg-card px-6 py-5 text-left transition hover:border-paper" aria-haspopup="dialog" aria-expanded="false">
                        <span class="block text-sm font-medium">Лизинг калкулатор</span>
                        <span class="mt-1 block text-xs text-muted">Ориентировъчна месечна вноска</span>
                    </button>
                    <div
                        data-lease
                        hidden
                        data-price="{{ $ad->price }}"
                        data-banks='@json($leaseBanks)'
                        data-lease-config='@json($leaseConfig)'
                        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 p-4"
                    >
                        <div data-lease-dialog class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-xl border border-line bg-card p-6" role="dialog" aria-modal="true" aria-labelledby="lease-title">
                            <div class="flex items-start justify-between gap-4">
                                <h2 id="lease-title" class="text-lg font-medium">Лизинг калкулатор</h2>
                                <button type="button" data-lease-close class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-line" aria-label="Затвори">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
                                </button>
                            </div>
                            <p class="mt-1 text-xs text-muted">Ориентировъчни изчисления по банкови програми. За точна оферта се свържете с банка или дилъра.</p>

                            <div class="mt-4 space-y-3">
                                <div>
                                    <label for="lease-bank" class="mb-1.5 block text-sm text-muted">Банка</label>
                                    <select id="lease-bank" data-lease-bank class="field">
                                        @foreach($leaseBanks as $bank)
                                            <option value="{{ $bank['slug'] }}">{{ $bank['name'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="lease-down" class="mb-1.5 block text-sm text-muted">Първоначална вноска (<span data-lease-down-label>{{ config('leasing.default_down_payment_percent') }}</span>%)</label>
                                    <input id="lease-down" data-lease-down type="range" min="0" max="50" step="5" value="{{ config('leasing.default_down_payment_percent') }}" class="w-full accent-paper">
                                    <p class="mt-1 text-xs text-muted"><span data-lease-down-amount></span> €</p>
                                </div>
                                <div>
                                    <label for="lease-months" class="mb-1.5 block text-sm text-muted">Срок (<span data-lease-months-label>60</span> месеца)</label>
                                    <input id="lease-months" data-lease-months type="range" min="{{ config('leasing.min_months') }}" max="{{ config('leasing.max_months') }}" step="6" value="60" class="w-full accent-paper">
                                </div>
                            </div>

                            <div class="mt-5 rounded-lg border border-line p-4">
                                <div class="text-xs text-muted">Месечна вноска</div>
                                <div class="text-3xl font-medium tracking-tight"><span data-lease-monthly></span> €</div>
                                <div class="mt-1 text-xs text-muted">≈ <span data-lease-monthly-bgn></span> лв. / месеца</div>
                                <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-muted">
                                    <div>Общо: <strong class="font-medium text-paper" data-lease-total></strong> €</div>
                                    <div>Лихва: <strong class="font-medium text-paper" data-lease-interest></strong> €</div>
                                </div>
                                <p class="mt-2 text-[10px] text-muted">Годишен лихвен процент (ориентировъчно): <span data-lease-rate></span>%</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if($sellerAds->isNotEmpty())
            <section class="mt-12" data-seller-ads>
                <h2 class="text-lg font-medium">
                    @if($ad->user->slug)
                        <a href="{{ route('sellers.show', $ad->user) }}" class="transition hover:text-muted">Още от {{ $ad->user->name }}</a>
                    @else
                        Още от {{ $ad->user->name }}
                    @endif
                </h2>
                <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    @foreach($sellerAds as $item)
                        <x-ad-card :ad="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </article>
@endsection
