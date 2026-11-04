@extends('layouts.app')

@section('title', 'Регистрация — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-md px-4 py-16">
        <h1 class="text-center text-3xl font-medium tracking-tight">Регистрация</h1>
        <p class="mt-2 text-center text-sm text-muted">С имейл или със същия вход като Google, Facebook и Apple.</p>

        @if(session('error'))
            <p class="mt-4 text-center text-sm text-red-400">{{ session('error') }}</p>
        @endif

        <div class="mt-8 rounded-2xl border border-line bg-card p-6">
        <form method="post" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="mb-1.5 block text-sm text-muted">Име</label>
                <input id="name" name="name" value="{{ old('name') }}" class="field" autocomplete="name" maxlength="80" required>
                @error('name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="mb-1.5 block text-sm text-muted">Имейл</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="email" required>
                @error('email') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-sm text-muted">Парола</label>
                <input id="password" name="password" type="password" class="field" autocomplete="new-password" minlength="8" required>
                @error('password') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm text-muted">Повтори паролата</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="field" autocomplete="new-password" required>
            </div>
            <button type="submit" class="w-full rounded-lg bg-paper px-4 py-2.5 text-sm font-medium text-ink">Създай профил</button>
        </form>

        <p class="mt-4 text-center text-sm text-muted">
            Вече имате профил?
            <a href="{{ route('login') }}" class="text-paper">Вход</a>
        </p>

        <div class="mt-8 border-t border-line pt-8">
            <x-social-buttons />
        </div>
        </div>
    </div>
@endsection
