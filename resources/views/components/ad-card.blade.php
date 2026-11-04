@props(['ad'])

<div class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-card transition hover:border-paper">
    <x-favorite-button :ad="$ad" class="absolute right-3 top-3 z-10" />
    <a href="{{ route('ads.show', $ad) }}" class="flex h-full flex-col">
        @if($ad->images->isNotEmpty())
            <img src="{{ $ad->images->first()->url() }}" alt="" class="h-44 w-full object-cover">
        @else
            <div class="flex h-36 items-center justify-center text-muted transition group-hover:text-paper">
                <x-icon :name="$ad->category->icon" class="h-12 w-12" />
            </div>
        @endif
        <div class="flex flex-1 flex-col p-4">
            <p class="text-xs text-muted">{{ $ad->category->name }}</p>
            <h3 class="mt-1 line-clamp-2 text-sm font-medium leading-5">{{ $ad->title }}</h3>
            @if($ad->sold_at)
                <span class="mt-2 inline-flex w-fit rounded-full border border-line px-2 py-0.5 text-[10px]">Продадена</span>
            @endif
            @if($ad->cardFacts()->isNotEmpty())
                <p class="mt-2 line-clamp-1 text-xs text-muted">{{ $ad->cardFacts()->map->display()->implode(' · ') }}</p>
            @endif
            <p class="mt-auto pt-3 text-base font-medium">{{ $ad->priceLabel() }}</p>
            <p class="mt-1 text-xs text-muted">{{ $ad->city->name }} · {{ $ad->published_at->diffForHumans() }}</p>
        </div>
    </a>
</div>
