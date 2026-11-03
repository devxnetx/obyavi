@props(['category'])

<div data-home-category {{ $attributes->merge(['class' => 'flex h-full flex-col rounded-xl border border-line p-5']) }}>
    <a href="{{ route('categories.show', $category) }}" class="flex items-center gap-2 text-paper">
        <x-icon :name="$category->icon" class="h-5 w-5 shrink-0" />
        <span class="min-w-0 truncate text-sm font-medium">{{ $category->name }}</span>
        <span class="shrink-0 text-sm text-muted">({{ $category->ads_count ?? 0 }})</span>
    </a>
    @if($category->children->isNotEmpty())
        <ul class="mt-4 flex flex-wrap gap-x-3 gap-y-1.5">
            @foreach($category->children->take(5) as $child)
                <li class="max-w-full">
                    <a href="{{ route('categories.show', $child) }}" data-home-subcategory class="block break-words text-sm text-muted transition hover:text-paper">{{ $child->name }}</a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
