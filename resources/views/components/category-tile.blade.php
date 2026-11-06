@props(['category', 'to' => null, 'childLimit' => 5, 'city' => null])

@php
    $link = function ($item) use ($to, $city) {
        if ($to === 'location') {
            return route('cities.index', ['category' => $item->slug]);
        }

        if ($city) {
            return route('categories.show', ['category' => $item, 'cities' => [(int) $city]]);
        }

        return route('categories.show', $item);
    };
    $children = (int) $childLimit === 0 ? $category->children : $category->children->take((int) $childLimit);
@endphp

<div data-home-category {{ $attributes->merge(['class' => 'flex h-full flex-col rounded-xl border border-line bg-card p-5']) }}>
    <a href="{{ $link($category) }}" class="flex items-center gap-2 text-paper">
        <x-icon :name="$category->icon" class="h-5 w-5 shrink-0" />
        <span class="min-w-0 truncate text-sm font-medium">{{ $category->name }}</span>
        <span class="shrink-0 text-sm text-muted">({{ $category->ads_count ?? 0 }})</span>
    </a>
    @if($children->isNotEmpty())
        <ul class="mt-4 flex flex-wrap gap-x-3 gap-y-1.5">
            @foreach($children as $child)
                <li class="max-w-full">
                    <a href="{{ $link($child) }}" data-home-subcategory class="block break-words text-sm text-muted transition hover:text-paper">
                        {{ $child->name }}
                        @if($city)
                            <span data-child-count="{{ $child->ads_count ?? 0 }}">({{ $child->ads_count ?? 0 }})</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
