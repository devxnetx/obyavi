@if($ads->isEmpty())
    <p class="text-sm text-muted">Няма запазени обяви.</p>
@else
    <ul class="divide-y divide-line">
        @foreach($ads as $ad)
            <li class="flex gap-3 py-4">
                <a href="{{ route('ads.show', $ad) }}" class="h-16 w-20 shrink-0 overflow-hidden rounded-lg bg-panel">
                    @if($ad->images->isNotEmpty())
                        <img src="{{ $ad->images->first()->url() }}" alt="" class="h-full w-full object-cover">
                    @else
                        <span class="flex h-full items-center justify-center text-muted">
                            <x-icon :name="$ad->category->icon" class="h-6 w-6" />
                        </span>
                    @endif
                </a>
                <div class="min-w-0 flex-1">
                    <a href="{{ route('ads.show', $ad) }}" class="line-clamp-2 text-sm font-medium leading-5">{{ $ad->title }}</a>
                    <p class="mt-1 text-sm">{{ $ad->priceLabel() }}</p>
                    <p class="text-xs text-muted">{{ $ad->city->name }}</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <form method="post" action="{{ route('compare.toggle', $ad) }}" data-compare-form data-ad-id="{{ $ad->id }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-line px-2.5 py-1 text-xs text-muted transition hover:text-paper">
                                {{ in_array($ad->id, $compareIds, true) ? 'В сравнението' : 'Сравни' }}
                            </button>
                        </form>
                        <form method="post" action="{{ route('ads.favorite', $ad) }}" data-favorite-form data-ad-id="{{ $ad->id }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-line px-2.5 py-1 text-xs text-muted transition hover:text-paper">Премахни</button>
                        </form>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
@endif
