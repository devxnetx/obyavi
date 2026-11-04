@props(['ad'])

<article data-ad-row class="relative flex flex-col gap-4 rounded-2xl border border-line bg-card p-3 transition hover:border-paper sm:flex-row">
    <x-favorite-button :ad="$ad" class="absolute right-3 top-3 z-10" />
    <a href="{{ route('ads.show', $ad) }}" class="flex min-w-0 flex-1 flex-col gap-4 sm:flex-row">
        <div class="relative h-44 overflow-hidden rounded-xl bg-panel sm:h-36 sm:w-52 sm:shrink-0">
            @if($ad->images->isNotEmpty())
                <img src="{{ $ad->images->first()->url() }}" alt="" class="h-full w-full object-cover">
                @if($ad->images->count() > 1)
                    <span class="absolute bottom-2 right-2 rounded-md bg-black/60 px-2 py-0.5 text-xs text-white">{{ $ad->images->count() }}</span>
                @endif
            @else
                <span class="flex h-full items-center justify-center text-muted">
                    <x-icon :name="$ad->category->icon" class="h-10 w-10" />
                </span>
            @endif
        </div>
        <div class="flex min-w-0 flex-1 flex-col pr-8">
            <p class="text-xs text-muted">{{ $ad->category->name }}</p>
            <h3 class="mt-1 text-base font-medium leading-snug">{{ $ad->title }}</h3>
            @if($ad->sold_at)
                <span class="mt-2 inline-flex w-fit rounded-full border border-line px-2 py-0.5 text-[10px]">Продадена</span>
            @endif
            @if($ad->cardFacts()->isNotEmpty())
                <p class="mt-2 line-clamp-2 text-sm text-muted">{{ $ad->cardFacts()->map->display()->implode(' · ') }}</p>
            @endif
            @if($ad->images->count() > 1)
                <div class="mt-3 flex gap-2">
                    @foreach($ad->images->take(4) as $image)
                        <img src="{{ $image->url() }}" alt="" class="h-12 w-16 rounded-md object-cover">
                    @endforeach
                </div>
            @endif
            <p class="mt-2 text-sm text-muted">{{ $ad->city->name }} · {{ $ad->published_at->diffForHumans() }}</p>
            <p class="mt-auto pt-3 text-lg font-medium">{{ $ad->priceLabel() }}</p>
        </div>
    </a>
</article>
