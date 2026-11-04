@extends('layouts.app')

@section('title', 'Известия — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-2xl px-4 py-8">
        <h1 class="text-3xl font-medium tracking-tight">Имейл известия</h1>
        <p class="mt-2 text-sm text-muted">Изберете какви имейл известия искате. Изборът се запазва. Писмо още не се изпраща.</p>

        @if(session('status'))
            <p class="mt-4 rounded-xl border border-line bg-card px-4 py-3 text-sm">{{ session('status') }}</p>
        @endif

        <form method="post" action="{{ route('notifications.update') }}" class="mt-8 space-y-4 rounded-2xl border border-line bg-card p-5 sm:p-6">
            @csrf
            @method('put')

            <label class="flex gap-3">
                <input type="checkbox" name="subscribe_price_digest" value="1" class="mt-1 accent-paper" @checked(old('subscribe_price_digest', $user->subscribe_price_digest))>
                <span>
                    <span class="block text-sm font-medium">Дневни промени в цените</span>
                    <span class="mt-1 block text-sm text-muted">Обобщение, когато цена на обява се промени.</span>
                </span>
            </label>

            <label class="flex gap-3">
                <input type="checkbox" name="subscribe_new_listings_digest" value="1" class="mt-1 accent-paper" @checked(old('subscribe_new_listings_digest', $user->subscribe_new_listings_digest))>
                <span>
                    <span class="block text-sm font-medium">Нови обяви от вчера</span>
                    <span class="mt-1 block text-sm text-muted">Обобщение с обяви, публикувани през последния ден.</span>
                </span>
            </label>

            <label class="flex gap-3">
                <input type="checkbox" name="subscribe_news" value="1" class="mt-1 accent-paper" @checked(old('subscribe_news', $user->subscribe_news))>
                <span>
                    <span class="block text-sm font-medium">Новини от сайта</span>
                    <span class="mt-1 block text-sm text-muted">Съобщения за промени по obyavi.</span>
                </span>
            </label>

            <button type="submit" class="rounded-full bg-paper px-5 py-2.5 text-sm font-medium text-ink">Запази</button>
        </form>
    </div>
@endsection
