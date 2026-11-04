<div data-chat-threads class="min-h-0 flex-1 overflow-y-auto">
    @forelse($threads as $thread)
        @php
            $count = $unread[$thread->id] ?? 0;
            $person = $thread->otherUser($user);
            $active = isset($conversation) && $conversation->id === $thread->id;
            $online = $person->presenceLabel();
        @endphp
        <a href="{{ route('messages.show', $thread) }}" data-chat-thread="{{ $thread->id }}" @class([
            'flex items-center gap-3 px-3 py-2.5 transition hover:bg-card',
            'bg-panel' => $active,
        ])>
            <span class="relative shrink-0">
                @if($thread->ad?->images->isNotEmpty())
                    <img src="{{ $thread->ad->images->first()->url() }}" alt="" class="h-14 w-14 rounded-full object-cover">
                @else
                    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-panel text-sm font-medium">{{ mb_substr($person->name, 0, 1) }}</span>
                @endif
                @if($online === 'онлайн')
                    <span data-chat-online></span>
                @endif
            </span>
            <span class="min-w-0 flex-1">
                <span class="flex items-baseline justify-between gap-2">
                    <span class="flex min-w-0 items-baseline gap-1.5">
                        <span class="truncate text-sm {{ $count > 0 ? 'font-semibold' : 'font-medium' }}">{{ $person->name }}</span>
                        <span data-chat-list-presence class="shrink-0 text-[10px] font-normal text-muted" @unless($online) hidden @endunless>{{ $online }}</span>
                    </span>
                    <span data-chat-sent class="shrink-0 text-[10px] text-muted">{{ $thread->latestMessage ? \App\Support\TimeAgo::short($thread->latestMessage->created_at) : '' }}</span>
                </span>
                <span class="mt-0.5 block truncate text-[11px] text-muted">{{ $thread->ad?->title }}@if($thread->isClosed()) · Продадена@endif</span>
                <span class="mt-0.5 flex items-center gap-2">
                    <span data-chat-preview class="min-w-0 flex-1 truncate text-xs {{ $count > 0 ? 'font-medium text-paper' : 'text-muted' }}">{{ $thread->latestMessage?->preview() }}</span>
                    @if($count > 0)
                        <span class="h-2 w-2 shrink-0 rounded-full bg-paper"></span>
                    @endif
                </span>
            </span>
        </a>
    @empty
        <p class="px-4 py-10 text-sm text-muted">Нямате съобщения.</p>
    @endforelse

    @if($threads->hasPages())
        <div class="px-4 py-4">{{ $threads->links() }}</div>
    @endif
</div>
