@if($ads->isEmpty())
    <p class="text-sm text-muted">Няма обяви за сравнение.</p>
@else
    <form method="post" action="{{ route('compare.clear') }}" data-compare-clear class="mb-4">
        @csrf
        <button type="submit" class="text-xs text-muted transition hover:text-paper">Изчисти</button>
    </form>

    @if($rows === [])
        <p class="mb-4 text-sm text-muted">Добавете още една обява, за да ги сравните.</p>
    @endif

    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left text-sm">
            <thead>
                <tr class="border-b border-line">
                    <th class="min-w-28 p-2"></th>
                    @foreach($ads as $ad)
                        <th class="min-w-40 p-2 align-top font-medium">
                            <a href="{{ route('ads.show', $ad) }}" class="line-clamp-3">{{ $ad->title }}</a>
                            <form method="post" action="{{ route('compare.toggle', $ad) }}" data-compare-form data-ad-id="{{ $ad->id }}" class="mt-2">
                                @csrf
                                <button type="submit" class="text-xs font-normal text-muted transition hover:text-paper">Премахни</button>
                            </form>
                        </th>
                    @endforeach
                </tr>
            </thead>
            @if($rows !== [])
                <tbody>
                    @foreach($rows as [$label, $values])
                        <tr class="border-b border-line">
                            <th class="p-2 text-xs font-normal text-muted">{{ $label }}</th>
                            @foreach($values as $value)
                                <td class="p-2">{{ $value }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            @endif
        </table>
    </div>
@endif
