@props(['break' => 1024, 'inline' => false])

<div data-filters-root>
    <button
        type="button"
        data-filters-open
        class="{{ $inline ? 'h-9 rounded-full border border-line bg-panel px-4 text-sm lg:hidden' : 'h-9 rounded-full border border-line bg-panel px-4 text-sm' }}"
        aria-haspopup="dialog"
        aria-controls="filters-modal"
        aria-expanded="false"
    >Филтри</button>

    @if($inline)
        <div data-filters-slot class="hidden lg:block">
            {{ $slot }}
        </div>
    @endif

    <dialog id="filters-modal" data-filters-modal data-filters-break="{{ $break }}" aria-labelledby="filters-modal-title">
        <div class="flex shrink-0 items-center justify-between border-b border-line px-4 py-3 pt-[max(0.75rem,env(safe-area-inset-top))]">
            <h2 id="filters-modal-title" class="text-base font-medium">Филтри</h2>
            <button type="button" data-filters-close aria-label="Затвори" class="flex h-9 w-9 items-center justify-center rounded-full text-xl leading-none">×</button>
        </div>
        @unless($inline)
            {{ $slot }}
        @endunless
    </dialog>
</div>
