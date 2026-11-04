@extends('layouts.app')

@section('title', 'Търсения — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-2xl px-4 py-8">
        <h1 class="text-3xl font-medium tracking-tight">Търсения</h1>
        <p class="mt-2 text-sm text-muted">Последните търсения от профила ви. Записват се до 20.</p>

        @if(session('status'))
            <p class="mt-4 rounded-xl border border-line bg-card px-4 py-3 text-sm">{{ session('status') }}</p>
        @endif

        @if($searches->isEmpty())
            <p class="mt-8 rounded-2xl border border-line bg-card px-4 py-10 text-center text-sm text-muted">Още няма търсения. Направете търсене, докато сте влезли.</p>
        @else
            <div class="mt-6 flex justify-end">
                <form method="post" action="{{ route('searches.destroy-all') }}">
                    @csrf
                    @method('delete')
                    <button type="submit" class="text-sm text-muted transition hover:text-paper">Изчисти всички</button>
                </form>
            </div>
            <ul class="mt-3 divide-y divide-line overflow-hidden rounded-2xl border border-line bg-card">
                @foreach($searches as $search)
                    <li class="flex items-center gap-3 px-4 py-3">
                        <a href="{{ $search->url }}" class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium">{{ $search->label }}</span>
                            <span class="mt-0.5 block text-xs text-muted">{{ $search->searched_at->diffForHumans() }}</span>
                        </a>
                        <form method="post" action="{{ route('searches.destroy', $search) }}">
                            @csrf
                            @method('delete')
                            <button type="submit" class="text-sm text-muted transition hover:text-paper">Изтрий</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
