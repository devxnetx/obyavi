@extends('layouts.app')

@section('title', 'Вход — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-md px-4 py-16">
        <h1 class="text-center text-3xl font-medium tracking-tight">Вход</h1>
        <p class="mt-2 text-center text-sm text-muted">С имейл или със същия Google профил като другия проект.</p>

        @if(session('error'))
            <p class="mt-4 text-center text-sm text-red-400">{{ session('error') }}</p>
        @endif

        <form method="post" action="{{ route('login') }}" class="mt-8 space-y-4">
            @csrf
            <div>
                <label for="email" class="mb-1.5 block text-sm text-muted">Имейл</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="email" required>
                @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm text-muted">Парола</label>
                <input id="password" name="password" type="password" class="field" autocomplete="current-password" required>
                @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-muted">
                <input type="checkbox" name="remember" value="1" class="accent-paper" @checked(old('remember'))>
                Запомни ме
            </label>
            <button type="submit" class="w-full rounded-lg bg-paper px-4 py-2.5 text-sm font-medium text-ink">Влез</button>
        </form>

        <p class="mt-4 text-center text-sm text-muted">
            Нямате профил?
            <a href="{{ route('register') }}" class="text-paper">Регистрация</a>
        </p>

        <div class="mt-8 border-t border-line pt-8 text-center">
            <a href="{{ route('auth.google') }}" class="inline-flex items-center gap-3 rounded-full border border-line px-5 py-3 text-sm transition hover:border-paper">
                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="currentColor" d="M21.35 11.1H12v2.8h5.35c-.23 1.5-1.6 4.1-5.35 4.1A6.1 6.1 0 1 1 12 5.9c1.75 0 2.92.75 3.59 1.4l2.45-2.36C16.7 3.5 14.55 2.5 12 2.5 6.75 2.5 2.5 6.75 2.5 12S6.75 21.5 12 21.5c5.5 0 9.15-3.86 9.15-9.3 0-.63-.07-1.1-.15-1.1Z"/>
                </svg>
                Вход с Google
            </a>
        </div>
    </div>
@endsection
