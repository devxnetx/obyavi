@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="Страници">
        <p class="text-muted">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} от {{ $paginator->total() }}</p>
        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="rounded-full px-3 py-1.5 text-muted">Назад</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="rounded-full border border-line px-3 py-1.5 transition hover:border-paper">Назад</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-muted">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="rounded-full bg-paper px-3 py-1.5 text-ink">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="rounded-full border border-line px-3 py-1.5 transition hover:border-paper">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="rounded-full border border-line px-3 py-1.5 transition hover:border-paper">Напред</a>
            @else
                <span class="rounded-full px-3 py-1.5 text-muted">Напред</span>
            @endif
        </div>
    </nav>
@endif
