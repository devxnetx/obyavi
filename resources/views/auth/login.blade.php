@extends('layouts.app')

@section('title', 'Вход — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-md px-4 py-0 md:py-16">
        <h1 class="text-center text-3xl font-medium tracking-tight">Вход</h1>
        <p class="mt-2 text-center text-sm text-muted">С имейл, Google, Facebook или Apple.</p>

        @if(session('error'))
            <p class="mt-4 text-center text-sm text-red-400">{{ session('error') }}</p>
        @endif

        <div class="mt-8 rounded-2xl border border-line bg-card p-6">
        <form method="post" action="{{ route('login') }}" class="space-y-4">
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

        <div class="mt-8 border-t border-line pt-8">
            <x-social-buttons />
        </div>
        </div>
    </div>
@endsection
