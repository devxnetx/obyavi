@if(session('status'))
    <p class="rounded-lg border border-line bg-card px-4 py-3 text-center text-sm text-muted">{{ session('status') }}</p>
@endif

@if($ad->isSold())
    <p class="rounded-lg border border-line bg-card px-4 py-3 text-center text-sm text-muted">Обявата е продадена.</p>
@elseif(auth()->id() === $ad->user_id)
    <a href="{{ route('messages.index', ['obiava' => $ad->slug]) }}" class="flex w-full items-center justify-center rounded-lg border border-line bg-card px-4 py-2.5 text-sm font-medium">Съобщения по обявата</a>
@elseif($conversation)
    <a href="{{ route('messages.show', $conversation) }}" class="flex w-full items-center justify-center rounded-lg border border-line bg-card px-4 py-2.5 text-sm font-medium">Продължи разговора</a>
@elseif(! auth()->check())
    <a href="{{ route('messages.compose', $ad) }}" class="flex w-full items-center justify-center rounded-lg border border-line bg-card px-4 py-2.5 text-sm font-medium">Изпрати съобщение</a>
@else
    <div class="relative" data-chat-anchor>
    <button type="button" data-chat-open class="flex w-full items-center justify-center rounded-lg border border-line bg-card px-4 py-2.5 text-sm font-medium" aria-haspopup="dialog" aria-expanded="{{ session('open_chat') ? 'true' : 'false' }}" aria-controls="chat-start-panel">Изпрати съобщение</button>
    <div id="chat-start-panel" data-chat-start role="dialog" aria-label="Съобщение до {{ $ad->user->name }}" @unless(session('open_chat')) hidden @endunless class="absolute bottom-full left-0 z-30 mb-2 max-h-[70vh] w-full overflow-y-auto rounded-2xl border border-line bg-card p-4 text-paper shadow-lg">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-medium">Съобщение до {{ $ad->user->name }}</h2>
                <p class="mt-1 text-sm text-muted">За {{ $ad->title }}</p>
            </div>
            <button type="button" data-chat-close class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-line" aria-label="Затвори">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round" /></svg>
            </button>
        </div>
        <div class="mt-5 space-y-2">
            @foreach(\App\Services\Conversations::PROMPTS as $key => $label)
                <form method="post" action="{{ route('messages.start', $ad) }}">
                    @csrf
                    <input type="hidden" name="prompt" value="{{ $key }}">
                    <button type="submit" class="w-full rounded-xl border border-line px-4 py-3 text-left text-sm transition hover:border-paper">{{ $label }}</button>
                </form>
            @endforeach
        </div>
        <form method="post" action="{{ route('messages.start', $ad) }}" class="mt-5 space-y-3 border-t border-line pt-5">
            @csrf
            <label for="chat-body" class="block text-sm text-muted">Започни сам</label>
            <textarea id="chat-body" name="body" rows="3" maxlength="2000" class="field h-auto py-3" placeholder="Напишете съобщение">{{ old('body') }}</textarea>
            @error('body') <p class="text-sm text-red-400">{{ $message }}</p> @enderror
            <button type="submit" class="rounded-full bg-paper px-5 py-2.5 text-sm font-medium text-ink">Изпрати</button>
        </form>
    </div>
    </div>
@endif
