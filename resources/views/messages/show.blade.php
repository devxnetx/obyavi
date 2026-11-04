@extends('messages.frame')

@section('title', $conversation->ad->title.' — съобщения')

@section('thread')
    <div class="flex min-h-0 w-full flex-1 flex-col" data-chat>
        <div class="flex shrink-0 items-center gap-2 border-b border-line px-2 py-2">
            <a href="{{ route('messages.index') }}" data-chat-back class="inline-flex h-10 w-10 shrink-0 items-center justify-center" aria-label="Всички съобщения">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m14 6-6 6 6 6" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </a>
            <a href="{{ route('ads.show', $conversation->ad) }}" data-chat-head class="relative shrink-0">
                @if($conversation->ad->images->isNotEmpty())
                    <img src="{{ $conversation->ad->images->first()->url() }}" alt="" class="h-11 w-11 rounded-full object-cover">
                @else
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-panel text-sm font-medium">{{ mb_substr($other->name, 0, 1) }}</span>
                @endif
                @if($other->presenceLabel() === 'онлайн')
                    <span data-chat-online></span>
                @endif
            </a>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold">{{ $other->name }}</p>
                <p data-chat-presence class="truncate text-[10px] text-muted" @unless($other->presenceLabel()) hidden @endunless>{{ $other->presenceLabel() }}</p>
                <a href="{{ route('ads.show', $conversation->ad) }}" class="block truncate text-xs text-muted hover:underline">{{ $conversation->ad->title }}@if($conversation->isClosed()) · Продадена@endif</a>
            </div>
        </div>

        <div
            data-chat-log
            data-chat-thread="{{ $conversation->id }}"
            data-chat-url="{{ route('messages.poll', $conversation) }}"
            data-chat-after="{{ $messages->last()?->id ?? 0 }}"
            class="flex min-h-0 flex-1 flex-col overflow-y-auto px-3 py-2"
        >
            @php
                $previousDay = null;
                $previousUser = null;
                $items = $messages->values();
            @endphp
            @forelse($items as $index => $message)
                @php
                    $day = $message->created_at->toDateString();
                    $mine = $message->user_id === auth()->id();
                    $newDay = $previousDay !== $day;
                    $grouped = ! $newDay && $previousUser === $message->user_id;
                    $previousDay = $day;
                    $previousUser = $message->user_id;
                @endphp
                @if($newDay)
                    <p data-chat-day="{{ $day }}" class="py-3 text-center text-xs text-muted">{{ \App\Support\TimeAgo::day($message->created_at) }}</p>
                @endif
                <div data-message="{{ $message->id }}" data-mine="{{ $mine ? '1' : '0' }}" class="flex {{ $mine ? 'justify-end' : 'justify-start' }} {{ $grouped ? 'mt-0.5' : ($newDay ? '' : 'mt-3') }}">
                    <div class="max-w-[80%] rounded-[1.25rem] px-3.5 py-2 text-sm {{ $mine ? 'bg-paper text-ink' : 'bg-panel' }}">
                        @if(filled($message->body))
                            <p class="whitespace-pre-wrap">{{ $message->bodyHtml() }}</p>
                        @endif
                        @foreach($message->attachments as $file)
                            @if($file->kind === 'video')
                                <video controls preload="metadata" class="mt-2 max-h-64 w-full rounded-lg" src="{{ $file->url() }}"></video>
                            @else
                                <a href="{{ $file->url() }}" class="mt-2 block">
                                    <img src="{{ $file->url() }}" alt="{{ $file->name }}" class="max-h-64 rounded-lg object-cover">
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="px-4 py-8 text-center text-sm text-muted">Няма съобщения.</p>
            @endforelse
            <p data-chat-seen class="mt-1 text-right text-[10px] text-muted" @unless($seenLabel) hidden @endunless>{{ $seenLabel }}</p>
        </div>

        <div data-chat-compose class="shrink-0 px-3 pt-1 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
            @if($conversation->isClosed())
                <input disabled placeholder="{{ \App\Services\Conversations::SOLD_PLACEHOLDER }}" class="h-11 w-full rounded-full border border-line bg-panel px-4 text-sm" data-chat-locked>
            @else
                <form method="post" action="{{ route('messages.store', $conversation) }}" enctype="multipart/form-data" data-chat-form>
                    @csrf
                    <div data-emoji-panel hidden class="mb-2 flex flex-wrap gap-1 rounded-2xl border border-line bg-card p-2">
                        @foreach(\App\Support\ChatEmoji::picker() as $emoji)
                            <button type="button" data-emoji="{{ $emoji }}" class="rounded-lg px-2 py-1 text-lg leading-none hover:bg-panel">{{ $emoji }}</button>
                        @endforeach
                    </div>
                    <div data-chat-files-preview class="mb-2 hidden flex gap-2 overflow-x-auto"></div>
                    <p data-chat-error class="mb-2 hidden text-xs text-red-400"></p>
                    <div class="flex items-center gap-2">
                        <div class="flex h-11 min-w-0 flex-1 items-center rounded-full border border-line bg-panel pl-4">
                            <input name="body" data-chat-body type="text" maxlength="2000" enterkeyhint="send" autocomplete="off" value="{{ old('body') }}" placeholder="Съобщение" class="min-w-0 flex-1 bg-transparent text-base text-paper outline-none placeholder:text-muted">
                            <button type="button" data-attach class="inline-flex h-11 w-9 shrink-0 items-center justify-center text-muted transition hover:text-paper" aria-label="Снимка или видео">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m21.4 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.82-2.83l8.48-8.48" stroke-linecap="round" stroke-linejoin="round" /></svg>
                            </button>
                            <button type="button" data-emoji-toggle class="inline-flex h-11 w-9 shrink-0 items-center justify-center text-muted transition hover:text-paper" aria-label="Емоджи">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M8 14s1.5 2 4 2 4-2 4-2" stroke-linecap="round" /><path d="M9 9h.01M15 9h.01" stroke-linecap="round" /></svg>
                            </button>
                            <input data-chat-files name="attachments[]" type="file" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime,.mov" multiple class="sr-only">
                        </div>
                        <button type="submit" class="h-11 shrink-0 rounded-full bg-paper px-4 text-sm font-medium text-ink">Изпрати</button>
                    </div>
                    @error('body') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    @error('attachments') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                    @error('attachments.*') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
                </form>
            @endif
        </div>
    </div>
@endsection
