@extends('layouts.app')

@section('title', 'Профил — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-2xl px-4 py-8">
        <h1 class="text-3xl font-medium tracking-tight">Профил на продавача</h1>
        <p class="mt-2 text-sm text-muted">Публичната страница показва корица, контакти, описание и обявите ви.</p>

        <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-8 space-y-5 rounded-2xl border border-line bg-card p-5 sm:p-6">
            @csrf
            @method('put')

            <div>
                <label for="name" class="mb-1.5 block text-sm text-muted">Име</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" class="field" maxlength="80" required>
                @error('name') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="slug" class="mb-1.5 block text-sm text-muted">Адрес</label>
                <input id="slug" name="slug" value="{{ old('slug', $suggestedSlug) }}" class="field" maxlength="80" required placeholder="demo">
                <p class="mt-1 text-xs text-muted">Страницата е /prodavach/{{ old('slug', $suggestedSlug) }}</p>
                @error('slug') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="phone" class="mb-1.5 block text-sm text-muted">Телефон</label>
                <input id="phone" name="phone" value="{{ old('phone', $user->phoneDisplay() ?? $user->phone) }}" inputmode="tel" class="field" required>
                @error('phone') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="city_id" class="mb-1.5 block text-sm text-muted">Град</label>
                <select id="city_id" name="city_id" class="field">
                    <option value="">Без град</option>
                    @foreach($cities as $city)
                        <option value="{{ $city->id }}" @selected((string) old('city_id', $user->city_id) === (string) $city->id)>{{ $city->name }}</option>
                    @endforeach
                </select>
                @error('city_id') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="address" class="mb-1.5 block text-sm text-muted">Адрес</label>
                <input id="address" name="address" value="{{ old('address', $user->address) }}" class="field" maxlength="160">
                @error('address') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="website" class="mb-1.5 block text-sm text-muted">Уебсайт</label>
                <input id="website" name="website" value="{{ old('website', $user->website) }}" class="field" placeholder="https://example.com">
                @error('website') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="about" class="mb-1.5 block text-sm text-muted">За нас</label>
                <textarea id="about" name="about" rows="5" class="field h-auto py-3" maxlength="2000">{{ old('about', $user->about) }}</textarea>
                @error('about') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="logo" class="mb-1.5 block text-sm text-muted">Лого</label>
                @if($user->logoUrl())
                    <img src="{{ $user->logoUrl() }}" alt="" class="mb-2 h-16 w-16 rounded-xl object-cover">
                @endif
                <input id="logo" name="logo" type="file" accept="image/*" class="block w-full text-sm text-muted file:mr-3 file:rounded-full file:border-0 file:bg-paper file:px-3 file:py-1.5 file:text-sm file:text-ink">
                @error('logo') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="cover" class="mb-1.5 block text-sm text-muted">Корица</label>
                @if($user->coverUrl())
                    <img src="{{ $user->coverUrl() }}" alt="" class="mb-2 h-24 w-full rounded-xl object-cover">
                @endif
                <input id="cover" name="cover" type="file" accept="image/*" class="block w-full text-sm text-muted file:mr-3 file:rounded-full file:border-0 file:bg-paper file:px-3 file:py-1.5 file:text-sm file:text-ink">
                @error('cover') <p class="mt-1 text-sm text-red-400">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="rounded-full bg-paper px-5 py-2.5 text-sm font-medium text-ink">Запази</button>
        </form>
    </div>
@endsection
