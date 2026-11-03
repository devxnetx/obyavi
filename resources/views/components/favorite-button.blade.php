@props(['ad', 'labeled' => false])

@php($saved = (bool) $ad->favorited)

<form method="post" action="{{ route('ads.favorite', $ad) }}" {{ $attributes }}>
    @csrf
    <button
        type="submit"
        aria-label="{{ $saved ? 'Премахни от любими' : 'Добави в любими' }}"
        aria-pressed="{{ $saved ? 'true' : 'false' }}"
        @class([
            'transition hover:text-paper',
            'text-paper' => $saved,
            'text-muted' => ! $saved,
            'inline-flex items-center gap-2 rounded-lg border border-line bg-ink px-3 py-2 text-xs' => $labeled,
        ])
    >
        <svg @class(['h-4 w-4' => $labeled, 'h-5 w-5 drop-shadow' => ! $labeled]) viewBox="0 0 24 24" fill="{{ $saved ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 20s-7-4.4-7-9a4 4 0 0 1 7-2 4 4 0 0 1 7 2c0 4.6-7 9-7 9Z" />
        </svg>
        @if($labeled)
            <span>{{ $saved ? 'Запазено' : 'Запази' }}</span>
        @endif
    </button>
</form>
