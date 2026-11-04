@extends('layouts.app')

@section('title', 'API — obyavi')

@section('content')
    <div class="mx-auto w-full max-w-2xl px-4 py-8">
        <h1 class="text-3xl font-medium tracking-tight">API ключ</h1>
        <p class="mt-2 text-sm text-muted">С ключа публикувате обяви от друга система. Активен е един ключ. Новият спира предишния.</p>

        @if(session('status'))
            <p class="mt-4 rounded-xl border border-line bg-card px-4 py-3 text-sm">{{ session('status') }}</p>
        @endif

        @if($plainKey)
            <div class="mt-6 rounded-2xl border border-line bg-card p-5">
                <p class="text-sm font-medium">Копирайте ключа сега. После няма да се покаже отново.</p>
                <p class="mt-3 break-all rounded-xl bg-panel px-3 py-2 font-mono text-sm">{{ $plainKey }}</p>
            </div>
        @endif

        <div class="mt-6 rounded-2xl border border-line bg-card p-5">
            @if($apiKey)
                <p class="text-sm">Активен ключ: <span class="font-mono">{{ $apiKey->key_prefix }}…</span></p>
                <p class="mt-1 text-sm text-muted">
                    Последно ползван:
                    {{ $apiKey->last_used_at ? $apiKey->last_used_at->diffForHumans() : 'още не' }}
                </p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <form method="post" action="{{ route('api-keys.store') }}">
                        @csrf
                        <button type="submit" class="rounded-full bg-paper px-4 py-2 text-sm font-medium text-ink">Нов ключ</button>
                    </form>
                    <form method="post" action="{{ route('api-keys.destroy') }}">
                        @csrf
                        @method('delete')
                        <button type="submit" class="rounded-full border border-line px-4 py-2 text-sm text-muted">Спри ключа</button>
                    </form>
                </div>
            @else
                <p class="text-sm text-muted">Няма активен ключ.</p>
                <form method="post" action="{{ route('api-keys.store') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="rounded-full bg-paper px-4 py-2 text-sm font-medium text-ink">Създай ключ</button>
                </form>
            @endif
        </div>

        <div class="mt-6 space-y-3 rounded-2xl border border-line bg-card p-5 text-sm leading-relaxed">
            <p class="font-medium">Публикуване</p>
            <p class="text-muted">Изпратете <span class="font-mono text-paper">Authorization: Bearer ob_…</span> или заглавие <span class="font-mono text-paper">X-API-Key</span>.</p>
            <p class="text-muted"><span class="font-mono text-paper">GET /api/catalog</span> връща градове и категории. За падащи полета подайте <span class="font-mono text-paper">id</span> на опцията, не текста. Числата са цели. Текстът е до 120 знака.</p>
            <p class="text-muted"><span class="font-mono text-paper">POST /api/ads</span> създава обява. <span class="font-mono text-paper">GET /api/ads</span> връща вашите последни обяви. Телефонът се записва и в профила.</p>
            <pre class="overflow-x-auto rounded-xl bg-panel p-3 text-xs text-paper">{
  "category": "obuchenie",
  "city": "sofia",
  "title": "Уроци по английски",
  "description": "Индивидуални уроци.",
  "phone": "0888123456",
  "price": 30,
  "values": { "place": 1, "kind": 2 }
}</pre>
        </div>
    </div>
@endsection
