<?php

namespace App\Services;

use App\Models\Ad;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class SavedAds
{
    public const FAVORITES = 'favorite_ad_ids';

    public const COMPARE = 'compare_ad_ids';

    public const COMPARE_MAX = 4;

    /** @return list<int> */
    public function favoriteIds(Request $request): array
    {
        return $this->cached($request, 'favorites', function () use ($request): array {
            if ($user = $request->user()) {
                return $user->favorites()
                    ->published()
                    ->orderByPivot('created_at', 'desc')
                    ->pluck('ads.id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            return $this->keepPublished(array_reverse($this->sessionIds($request, self::FAVORITES)));
        });
    }

    /** @return list<int> */
    public function compareIds(Request $request): array
    {
        return $this->cached($request, 'compare', function () use ($request): array {
            return $this->keepPublished($this->sessionIds($request, self::COMPARE));
        });
    }

    public function toggleFavorite(Request $request, Ad $ad): bool
    {
        if (in_array($ad->id, $this->favoriteIds($request), true)) {
            $this->removeFavorite($request, $ad->id);

            return false;
        }

        $this->addFavorite($request, $ad);

        return true;
    }

    /**
     * @return array{compared: bool, message: ?string}
     */
    public function toggleCompare(Request $request, Ad $ad): array
    {
        $ids = $this->compareIds($request);

        if (in_array($ad->id, $ids, true)) {
            $this->putSession($request, self::COMPARE, 'compare', array_values(array_filter(
                $this->sessionIds($request, self::COMPARE),
                fn (int $id) => $id !== $ad->id,
            )));

            return ['compared' => false, 'message' => null];
        }

        if (count($ids) >= self::COMPARE_MAX) {
            return ['compared' => false, 'message' => 'Можете да сравните до 4 обяви.'];
        }

        $stored = $this->sessionIds($request, self::COMPARE);
        $stored[] = $ad->id;
        $this->putSession($request, self::COMPARE, 'compare', $stored);

        return ['compared' => true, 'message' => null];
    }

    public function clearCompare(Request $request): void
    {
        $this->putSession($request, self::COMPARE, 'compare', []);
    }

    public function claim(Request $request, User $user): void
    {
        if (! $request->hasSession()) {
            return;
        }

        $ids = $this->keepPublished($this->sessionIds($request, self::FAVORITES));

        if ($ids !== []) {
            $user->favorites()->syncWithoutDetaching($ids);
        }

        $request->session()->forget(self::FAVORITES);
        $request->attributes->remove($this->cacheKey('favorites'));
    }

    /** @param list<int> $ids */
    public function ads(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        return Ad::query()
            ->published()
            ->with(['city', 'category', 'images', 'values.attribute', 'values.option'])
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Ad $ad) => array_search($ad->id, $ids, true))
            ->values();
    }

    /**
     * @param  Collection<int, Ad>  $ads
     * @return list<array{0: string, 1: list<string>}>
     */
    public function compareRows(Collection $ads): array
    {
        if ($ads->count() < 2) {
            return [];
        }

        $rows = [
            ['Цена', $ads->map(fn (Ad $ad) => $ad->priceLabel())->all()],
            ['Град', $ads->map(fn (Ad $ad) => $ad->city->name)->all()],
            ['Категория', $ads->map(fn (Ad $ad) => $ad->category->name)->all()],
        ];

        $facts = [];

        foreach ($ads as $ad) {
            foreach ($ad->pageFacts() as $fact) {
                $name = $fact->attribute->name;
                $facts[$name]['sort'] = min($facts[$name]['sort'] ?? $fact->attribute->sort, $fact->attribute->sort);
                $facts[$name]['values'][$ad->id] = $fact->display();
            }
        }

        uasort($facts, fn (array $left, array $right) => $left['sort'] <=> $right['sort']);

        foreach ($facts as $name => $fact) {
            $rows[] = [$name, $ads->map(fn (Ad $ad) => $fact['values'][$ad->id] ?? '—')->all()];
        }

        return $rows;
    }

    private function addFavorite(Request $request, Ad $ad): void
    {
        if ($user = $request->user()) {
            $user->favorites()->syncWithoutDetaching([$ad->id]);
            $request->attributes->remove($this->cacheKey('favorites'));

            return;
        }

        $ids = $this->sessionIds($request, self::FAVORITES);

        if (! in_array($ad->id, $ids, true)) {
            $ids[] = $ad->id;
        }

        $this->putSession($request, self::FAVORITES, 'favorites', $ids);
    }

    private function removeFavorite(Request $request, int $adId): void
    {
        if ($user = $request->user()) {
            $user->favorites()->detach($adId);
            $request->attributes->remove($this->cacheKey('favorites'));

            return;
        }

        $this->putSession($request, self::FAVORITES, 'favorites', array_values(array_filter(
            $this->sessionIds($request, self::FAVORITES),
            fn (int $id) => $id !== $adId,
        )));
    }

    /** @return list<int> */
    private function sessionIds(Request $request, string $key): array
    {
        if (! $request->hasSession()) {
            return [];
        }

        return array_values(array_unique(array_map('intval', (array) $request->session()->get($key, []))));
    }

    /** @param list<int> $ids */
    private function putSession(Request $request, string $key, string $cache, array $ids): void
    {
        $request->session()->put($key, array_values($ids));
        $request->attributes->remove($this->cacheKey($cache));
    }

    /** @param list<int> $ids
     * @return list<int>
     */
    private function keepPublished(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $existing = array_map('intval', Ad::query()->published()->whereIn('id', $ids)->pluck('id')->all());

        return array_values(array_filter($ids, fn (int $id) => in_array($id, $existing, true)));
    }

    /** @param callable(): list<int> $resolve
     * @return list<int>
     */
    private function cached(Request $request, string $name, callable $resolve): array
    {
        $key = $this->cacheKey($name);

        if ($request->attributes->has($key)) {
            return $request->attributes->get($key);
        }

        $ids = $resolve();
        $request->attributes->set($key, $ids);

        return $ids;
    }

    private function cacheKey(string $name): string
    {
        return 'saved_ads.'.$name;
    }
}
