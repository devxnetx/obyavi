<div class="space-y-3">
    <a href="{{ route('auth.redirect', 'google') }}" class="flex w-full items-center justify-center gap-3 rounded-full border border-line px-5 py-3 text-sm transition hover:border-paper">
        <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="currentColor" d="M21.35 11.1H12v2.8h5.35c-.23 1.5-1.6 4.1-5.35 4.1A6.1 6.1 0 1 1 12 5.9c1.75 0 2.92.75 3.59 1.4l2.45-2.36C16.7 3.5 14.55 2.5 12 2.5 6.75 2.5 2.5 6.75 2.5 12S6.75 21.5 12 21.5c5.5 0 9.15-3.86 9.15-9.3 0-.63-.07-1.1-.15-1.1Z"/>
        </svg>
        Вход с Google
    </a>
    <a href="{{ route('auth.redirect', 'facebook') }}" class="flex w-full items-center justify-center gap-3 rounded-full border border-line px-5 py-3 text-sm transition hover:border-paper">
        <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="currentColor" d="M14 9h3V6h-3c-1.7 0-3 1.3-3 3v2H8v3h3v7h3v-7h3l1-3h-4V9c0-.6.4-1 1-1Z"/>
        </svg>
        Вход с Facebook
    </a>
    <a href="{{ route('auth.redirect', 'apple') }}" class="flex w-full items-center justify-center gap-3 rounded-full border border-line px-5 py-3 text-sm transition hover:border-paper">
        <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="currentColor" d="M16.4 12.6c0-2.2 1.8-3.3 1.9-3.4-1-1.5-2.6-1.7-3.2-1.7-1.3-.1-2.6.8-3.3.8s-1.7-.8-2.9-.8c-1.5 0-2.9.9-3.6 2.2-1.6 2.7-.4 6.7 1.1 8.9.7 1.1 1.6 2.3 2.7 2.2 1.1 0 1.5-.7 2.8-.7s1.7.7 2.9.7 1.9-1.1 2.6-2.2c.8-1.2 1.1-2.3 1.2-2.4-.1 0-2.2-.8-2.2-3.6Zm-2-6.6c.6-.7 1-1.7.9-2.7-1 .1-2.1.6-2.7 1.4-.6.7-1.1 1.7-.9 2.6 1 .1 2.1-.5 2.7-1.3Z"/>
        </svg>
        Вход с Apple
    </a>
</div>
