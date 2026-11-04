@props(['filter'])

@if($filter['searchable'])
    <div
        class="relative w-full"
        data-picker
        data-key="{{ $filter['key'] }}"
        data-name="{{ $filter['name'] }}"
        @if($filter['multiple']) data-multiple @endif
        @if($filter['depends']) data-depends="{{ $filter['depends'] }}" @endif
    >
        <p class="mb-2 flex items-center gap-1.5 text-sm font-medium"><x-icon :name="$filter['icon']" class="h-4 w-4 text-muted" /> {{ $filter['name'] }}</p>
        <button type="button" data-picker-toggle aria-expanded="false" class="flex min-h-11 w-full items-center gap-2 rounded-xl border border-line bg-panel px-3 py-1.5 text-left text-sm text-paper">
            <span data-picker-value class="flex min-w-0 flex-1 flex-wrap items-center gap-1"></span>
            <svg class="h-4 w-4 shrink-0 text-muted" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path d="M5 7.5 10 12.5 15 7.5" />
            </svg>
        </button>
        <div data-picker-panel hidden class="absolute left-0 top-full z-30 mt-1 max-h-72 w-full overflow-auto rounded-xl border border-line bg-card p-2 shadow-lg">
            <input type="search" data-picker-search placeholder="Търсене" autocomplete="off" class="mb-1 h-9 w-full rounded-lg border border-line bg-card px-2 text-sm text-paper outline-none placeholder:text-muted">
            <div data-picker-options>
                @unless($filter['multiple'])
                    <label data-picker-row data-all class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-panel">
                        <input type="radio" name="{{ $filter['input'] }}" value="" @checked($filter['selected'] === [])>
                        <span>Всички</span>
                    </label>
                @endunless
                @foreach($filter['options'] as $option)
                    <label data-picker-row data-label="{{ $option['label'] }}" @if(isset($option['count'])) data-count="{{ $option['count'] }}" @endif @if($option['parent']) data-parent="{{ $option['parent'] }}" @endif class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-panel">
                        <input
                            type="{{ $filter['multiple'] ? 'checkbox' : 'radio' }}"
                            name="{{ $filter['input'] }}"
                            value="{{ $option['id'] }}"
                            @checked($option['selected'])
                        >
                        <span class="flex min-w-0 flex-1 items-center justify-between gap-3">
                            <span>{{ $option['label'] }}</span>
                            @isset($option['count'])
                                <span class="shrink-0 text-xs text-muted">{{ $option['count'] }}</span>
                            @endisset
                        </span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>
@else
    <div
        class="w-full"
        data-picker
        data-key="{{ $filter['key'] }}"
        data-name="{{ $filter['name'] }}"
        @if($filter['depends']) data-depends="{{ $filter['depends'] }}" @endif
    >
        <p class="mb-2 flex items-center gap-1.5 text-sm font-medium"><x-icon :name="$filter['icon']" class="h-4 w-4 text-muted" /> {{ $filter['name'] }}</p>
        <div data-picker-options class="space-y-0.5">
            @unless($filter['multiple'])
                <label data-picker-row data-all class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-panel">
                    <input type="radio" name="{{ $filter['input'] }}" value="" @checked($filter['selected'] === [])>
                    <span>Всички</span>
                </label>
            @endunless
            @foreach($filter['options'] as $option)
                <label data-picker-row data-label="{{ $option['label'] }}" @if(isset($option['count'])) data-count="{{ $option['count'] }}" @endif @if($option['parent']) data-parent="{{ $option['parent'] }}" @endif class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-panel">
                    <input
                        type="{{ $filter['multiple'] ? 'checkbox' : 'radio' }}"
                        name="{{ $filter['input'] }}"
                        value="{{ $option['id'] }}"
                        @checked($option['selected'])
                    >
                    <span class="flex min-w-0 flex-1 items-center justify-between gap-3">
                        <span>{{ $option['label'] }}</span>
                        @isset($option['count'])
                            <span class="shrink-0 text-xs text-muted">{{ $option['count'] }}</span>
                        @endisset
                    </span>
                </label>
            @endforeach
        </div>
    </div>
@endif
