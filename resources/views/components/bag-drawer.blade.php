@props(['name', 'title', 'side'])

<div
    data-drawer="{{ $name }}"
    data-url="{{ $side === 'right' ? route('favorites.drawer') : route('compare.drawer') }}"
    hidden
    class="fixed inset-0 z-50"
    role="dialog"
    aria-modal="true"
    aria-labelledby="drawer-{{ $name }}-title"
>
    <button type="button" data-drawer-close class="absolute inset-0 bg-black/40" aria-label="Затвори"></button>
    <aside @class([
        'absolute inset-y-0 flex h-full w-full flex-col bg-card shadow-xl',
        'right-0 max-w-md border-l border-line' => $side === 'right',
        'left-0 max-w-3xl border-r border-line' => $side === 'left',
    ])>
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <h2 id="drawer-{{ $name }}-title" class="text-lg font-medium">{{ $title }}</h2>
            <button type="button" data-drawer-close class="text-2xl leading-none text-muted transition hover:text-paper" aria-label="Затвори">&times;</button>
        </div>
        <p data-drawer-note hidden class="px-5 pt-4 text-sm text-muted"></p>
        <div data-drawer-body class="min-h-0 flex-1 overflow-y-auto px-5 py-4"></div>
    </aside>
</div>
