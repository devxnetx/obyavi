@props(['cities', 'term' => '', 'cityId' => null])

@php
    $selectedCity = $cities->first(fn ($city) => (string) $city->id === (string) $cityId);
    $cityLabel = $selectedCity->name ?? 'Цяла България';
@endphp

<form action="{{ route('search') }}" method="get" class="relative w-full" role="search" data-search-suggest data-suggest-url="{{ route('search.suggest') }}">
    <div class="flex h-12 w-full border border-line bg-card sm:h-14">
        <div class="relative w-36 shrink-0 border-r border-line sm:w-52" data-picker data-search-city data-show-empty data-key="city" data-name="Цяла България">
            <button type="button" data-picker-toggle aria-expanded="false" aria-label="Град" class="flex h-full w-full items-center gap-2 px-3 text-left text-sm">
                <span data-picker-value class="flex min-w-0 flex-1 items-center"><span class="truncate">{{ $cityLabel }}</span></span>
                <svg class="h-4 w-4 shrink-0 text-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path d="M5 7.5 10 12.5 15 7.5" />
                </svg>
            </button>
            <div data-picker-panel hidden class="absolute left-0 top-full z-30 mt-1 max-h-72 w-64 overflow-auto border border-line bg-card p-2 shadow-lg">
                <input type="search" data-picker-search placeholder="Град" autocomplete="off" class="mb-1 h-9 w-full border border-line bg-card px-2 text-sm outline-none placeholder:text-muted">
                <div data-picker-options>
                    <label data-picker-row data-all data-label="Цяла България" class="flex cursor-pointer items-center px-2 py-1.5 text-sm hover:bg-panel">
                        <input type="radio" name="city" value="" class="sr-only" @checked($selectedCity === null)>
                        <span>Цяла България</span>
                    </label>
                    @foreach($cities as $city)
                        <label data-picker-row data-label="{{ $city->name }}" class="flex cursor-pointer items-center px-2 py-1.5 text-sm hover:bg-panel">
                            <input type="radio" name="city" value="{{ $city->id }}" class="sr-only" @checked($selectedCity?->id === $city->id)>
                            <span>{{ $city->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
        <label class="sr-only" for="q">Търсене</label>
        <input id="q" name="q" value="{{ $term }}" placeholder="Какво търсите?" autocomplete="off" class="h-full min-w-0 flex-1 bg-transparent px-4 text-sm outline-none placeholder:text-muted">
        <button type="submit" class="h-full shrink-0 bg-paper px-4 text-sm font-medium text-ink sm:px-6">Търсене</button>
    </div>
    <div data-suggest-panel hidden class="absolute left-0 right-0 top-full z-40 mt-1 max-h-96 overflow-auto rounded-xl border border-line bg-card py-1 shadow-lg"></div>
</form>
